<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\OrderManage;
use App\Models\OrderToPayment;
use App\Models\Plan;
use App\Models\RestaurantMaster;
use App\Models\SubCategory;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RapidBillOfflineBatchSyncTest extends TestCase
{
    use DatabaseTransactions;

    protected function setupPosEnv(): array
    {
        $restaurant = RestaurantMaster::create([
            'name' => 'Offline Sync Cafe ' . uniqid(),
            'email' => 'offline_cafe_' . uniqid() . '@example.com',
            'phone_number' => '9876543210',
            'address' => 'POS Street 42',
            'status' => 'A',
            'is_gst_enable' => 1,
            'gstin' => '27ABCDE1234F1Z5',
            'gst_percentage' => 5,
            'thermal_print_size' => '80mm',
        ]);

        $plan = Plan::first() ?? Plan::create([
            'name' => 'POS Pro ' . uniqid(),
            'price' => 999,
            'duration_days' => 365,
            'billing_cycle' => 'yearly',
            'plan_status' => 'A',
            'is_delete' => 'N',
        ]);

        Subscription::create([
            'user_id' => $restaurant->id,
            'plan_id' => $plan->id,
            'start_date' => now()->subDay(),
            'end_date' => now()->addYear(),
            'status' => 'active',
        ]);

        $user = User::create([
            'name' => 'Cashier Offline',
            'email' => 'cashier_off_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'restaurant_id' => $restaurant->id,
            'role' => 'RES',
            'role_type' => 'ADMIN',
            'status' => 'A',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Snacks',
            'status' => 'A',
        ]);

        $dish = SubCategory::create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Paneer Roll',
            'price' => 100.00,
            'food_type' => 'veg',
            'status' => 'A',
        ]);

        return compact('restaurant', 'user', 'dish');
    }

    public function test_rapid_bill_ping_returns_online_and_csrf_token()
    {
        $env = $this->setupPosEnv();

        $res = $this->actingAs($env['user'])->getJson(route('rapid.bill.ping'));
        $res->assertStatus(200);
        $res->assertJson(['online' => true]);
        $res->assertJsonStructure(['online', 'csrf_token', 'server_time']);
    }

    public function test_rapid_bill_page_includes_offline_sync_ui_and_script()
    {
        $env = $this->setupPosEnv();

        $res = $this->actingAs($env['user'])->get(route('rapid.bill'));
        $res->assertStatus(200);
        $res->assertSee('rapid-bill-offline.js', false);
        $res->assertSee('rapidOfflineQueueModal', false);
        $res->assertSee('rapidNetStatusPill', false);
        $res->assertSee(route('rapid.bill.offline_invoice'), false);
    }

    public function test_offline_invoice_page_renders_with_local_offline_engine()
    {
        $env = $this->setupPosEnv();

        $res = $this->actingAs($env['user'])->get(route('rapid.bill.offline_invoice'));
        $res->assertStatus(200);
        $res->assertSee('rapid-bill-offline.js', false);
        $res->assertSee('btnPrintThermalOffline', false);
        $res->assertSee('receiptPaper80mm', false);
        $res->assertSee('80mm', false);
        $res->assertSee(route('rapid.bill'), false);
        $res->assertDontSee('code.jquery.com', false);

        $adminRes = $this->actingAs($env['user'])->get('/admin/rapid-bill/offline-invoice');
        $adminRes->assertStatus(200);
        $adminRes->assertSee('receiptPaper80mm', false);
        $adminRes->assertSee('admin/rapid-bill', false);
    }

    public function test_batch_sync_persists_multiple_offline_bills_and_is_idempotent_on_retry()
    {
        $env = $this->setupPosEnv();
        $bills = [];
        $uuids = [];

        for ($i = 1; $i <= 12; $i++) {
            $uuid = 'offline-test-' . uniqid() . '-' . $i;
            $uuids[] = $uuid;
            $isDelivery = ($i % 3 === 0);

            $bills[] = [
                'client_uuid' => $uuid,
                'offline_order_no' => 'OFF-261202-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'offline_created_at' => now()->subMinutes(60 - $i)->toIso8601String(),
                'customer_name' => 'Offline Guest ' . $i,
                'customer_phone' => '98765000' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'order_type' => $isDelivery ? 'DELIVERY' : 'TAKEAWAY',
                'delivery_address' => $isDelivery ? ('House #' . $i . ', Main Road') : null,
                'cash_amount' => 55,
                'upi_amount' => 50,
                'items' => [
                    [
                        'dish_id' => $env['dish']->id,
                        'name' => $env['dish']->name,
                        'quantity' => 1,
                        'price' => 100,
                        'discount_percentage' => 0,
                    ],
                ],
            ];
        }

        // First batch sync: all 12 bills synced cleanly
        $res = $this->actingAs($env['user'])->postJson(route('rapid.bill.sync_batch'), [
            'bills' => $bills,
        ]);

        $res->assertStatus(200);
        $res->assertJson([
            'success' => true,
            'synced_count' => 12,
            'duplicate_count' => 0,
            'failed_count' => 0,
        ]);

        $createdOrders = OrderManage::where('restaurant_id', $env['restaurant']->id)
            ->whereIn('client_uuid', $uuids)
            ->get();

        $this->assertCount(12, $createdOrders);
        // All 12 order_ids must be distinct
        $this->assertCount(12, $createdOrders->pluck('order_id')->unique());
        // Offline timestamps preserved
        $this->assertNotNull($createdOrders->first()->offline_created_at);
        // 12 orders * 2 split payments (CASH + UPI) = 24 payment rows
        $paymentCount = OrderToPayment::whereIn('order_id', $createdOrders->pluck('id'))->count();
        $this->assertEquals(24, $paymentCount);

        // Retry exact same batch: must be 100% idempotent (0 new inserts, 12 duplicates)
        $retryRes = $this->actingAs($env['user'])->postJson(route('rapid.bill.sync_batch'), [
            'bills' => $bills,
        ]);

        $retryRes->assertStatus(200);
        $retryRes->assertJson([
            'success' => true,
            'synced_count' => 0,
            'duplicate_count' => 12,
            'failed_count' => 0,
        ]);

        // Still exactly 12 orders and 24 payments in DB
        $this->assertEquals(12, OrderManage::whereIn('client_uuid', $uuids)->count());
        $this->assertEquals(24, OrderToPayment::whereIn('order_id', $createdOrders->pluck('id'))->count());
    }

    public function test_batch_sync_isolates_invalid_bill_without_blocking_valid_bills()
    {
        $env = $this->setupPosEnv();

        $uuidGood1 = 'good-1-' . uniqid();
        $uuidBad = 'bad-1-' . uniqid();
        $uuidGood2 = 'good-2-' . uniqid();

        $res = $this->actingAs($env['user'])->postJson(route('rapid.bill.sync_batch'), [
            'bills' => [
                [
                    'client_uuid' => $uuidGood1,
                    'customer_name' => 'Valid Guest 1',
                    'order_type' => 'TAKEAWAY',
                    'cash_amount' => 105,
                    'upi_amount' => 0,
                    'items' => [['dish_id' => $env['dish']->id, 'quantity' => 1, 'price' => 100]],
                ],
                [
                    'client_uuid' => $uuidBad,
                    'customer_name' => 'Empty Cart Guest',
                    'order_type' => 'TAKEAWAY',
                    'items' => [], // invalid
                ],
                [
                    'client_uuid' => $uuidGood2,
                    'customer_name' => 'Valid Guest 2',
                    'order_type' => 'TAKEAWAY',
                    'cash_amount' => 105,
                    'upi_amount' => 0,
                    'items' => [['dish_id' => $env['dish']->id, 'quantity' => 1, 'price' => 100]],
                ],
            ],
        ]);

        $res->assertStatus(200);
        $res->assertJson([
            'success' => true,
            'synced_count' => 2,
            'duplicate_count' => 0,
            'failed_count' => 1,
        ]);

        $this->assertDatabaseHas('orders', ['client_uuid' => $uuidGood1]);
        $this->assertDatabaseMissing('orders', ['client_uuid' => $uuidBad]);
        $this->assertDatabaseHas('orders', ['client_uuid' => $uuidGood2]);
    }

    public function test_batch_sync_rejects_oversized_batch_over_25_bills()
    {
        $env = $this->setupPosEnv();
        $oversized = array_fill(0, 26, ['client_uuid' => 'x', 'items' => []]);

        $res = $this->actingAs($env['user'])->postJson(route('rapid.bill.sync_batch'), [
            'bills' => $oversized,
        ]);

        $res->assertStatus(422);
        $res->assertJson(['success' => false]);
    }
}
