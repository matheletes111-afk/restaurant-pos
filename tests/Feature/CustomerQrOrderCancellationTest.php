<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\RestaurantMaster;
use App\Models\TableManage;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\TempOrder;
use App\Models\TempOrderItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class CustomerQrOrderCancellationTest extends TestCase
{
    use DatabaseTransactions;

    protected $restaurant;
    protected $table;
    protected $dish1;
    protected $dish2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->flushSession();

        $this->restaurant = RestaurantMaster::create([
            'name' => 'Cancel Test Cafe',
            'phone' => '9998887771',
            'email' => 'canceltest@example.com',
            'address' => '789 Test Road',
            'status' => 'ACTIVE',
        ]);

        $this->table = new TableManage();
        $this->table->restaurant_id = $this->restaurant->id;
        $this->table->name = '12';
        $this->table->status = 'AVAILABLE';
        $this->table->save();

        $category = new Category();
        $category->restaurant_id = $this->restaurant->id;
        $category->name = 'Starters';
        $category->status = 'active';
        $category->save();

        $this->dish1 = new SubCategory();
        $this->dish1->restaurant_id = $this->restaurant->id;
        $this->dish1->category_id = $category->id;
        $this->dish1->name = 'Paneer Tikka';
        $this->dish1->price = 200.00;
        $this->dish1->status = 'active';
        $this->dish1->save();

        $this->dish2 = new SubCategory();
        $this->dish2->restaurant_id = $this->restaurant->id;
        $this->dish2->category_id = $category->id;
        $this->dish2->name = 'Crispy Corn';
        $this->dish2->price = 150.00;
        $this->dish2->status = 'active';
        $this->dish2->save();
    }

    protected function tearDown(): void
    {
        $this->flushSession();
        parent::tearDown();
    }

    public function test_can_cancel_single_item_from_pending_temp_order()
    {
        $tempOrder = TempOrder::create([
            'restaurant_id' => $this->restaurant->id,
            'table_id' => $this->table->id,
            'customer_name' => 'Ayan Das',
            'customer_phone' => '9876543210',
            'order_type' => 'DINE_IN',
            'total_amount' => 350.00,
            'grand_total' => 350.00,
            'order_status' => 'PENDING',
        ]);

        $item1 = TempOrderItem::create([
            'temp_order_id' => $tempOrder->id,
            'subcategory_id' => $this->dish1->id,
            'quantity' => 1,
            'price' => 200.00,
            'total_amount' => 200.00,
            'order_status' => 'PENDING',
            'restaurant_id' => $this->restaurant->id,
        ]);

        $item2 = TempOrderItem::create([
            'temp_order_id' => $tempOrder->id,
            'subcategory_id' => $this->dish2->id,
            'quantity' => 1,
            'price' => 150.00,
            'total_amount' => 150.00,
            'order_status' => 'PENDING',
            'restaurant_id' => $this->restaurant->id,
        ]);

        // Customer session viewing order-success
        $session = [
            'customer_qr_order_id' => $tempOrder->id,
            'customer_qr_allowed_orders' => [$tempOrder->id],
            'customer_phone' => '9876543210',
        ];

        // Cancel item 1
        $response = $this->withSession($session)
            ->postJson("/order-customer/item/delete/{$item1->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'status' => true,
            'order_cancelled' => false,
        ]);

        $this->assertDatabaseMissing('temp_order_items', ['id' => $item1->id]);
        $this->assertDatabaseHas('temp_order_items', ['id' => $item2->id]);

        $tempOrder->refresh();
        $this->assertEquals(150.00, floatval($tempOrder->total_amount));
    }

    public function test_cancelling_last_item_cancels_entire_pending_order()
    {
        $tempOrder = TempOrder::create([
            'restaurant_id' => $this->restaurant->id,
            'table_id' => $this->table->id,
            'customer_name' => 'Ayan Das',
            'customer_phone' => '9876543210',
            'order_type' => 'DINE_IN',
            'total_amount' => 200.00,
            'grand_total' => 200.00,
            'order_status' => 'PENDING',
        ]);

        $item1 = TempOrderItem::create([
            'temp_order_id' => $tempOrder->id,
            'subcategory_id' => $this->dish1->id,
            'quantity' => 1,
            'price' => 200.00,
            'total_amount' => 200.00,
            'order_status' => 'PENDING',
            'restaurant_id' => $this->restaurant->id,
        ]);

        $session = [
            'customer_qr_order_id' => $tempOrder->id,
            'customer_qr_allowed_orders' => [$tempOrder->id],
            'customer_phone' => '9876543210',
        ];

        // Delete the only item
        $response = $this->withSession($session)
            ->postJson("/order-customer/item/delete/{$item1->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'status' => true,
            'order_cancelled' => true,
        ]);

        $tempOrder->refresh();
        $this->assertEquals('REJECTED', $tempOrder->order_status);
        $this->assertEquals(0, floatval($tempOrder->total_amount));
    }

    public function test_can_cancel_entire_pending_order_via_endpoint()
    {
        $tempOrder = TempOrder::create([
            'restaurant_id' => $this->restaurant->id,
            'table_id' => $this->table->id,
            'customer_name' => 'Ayan Das',
            'customer_phone' => '9876543210',
            'order_type' => 'DINE_IN',
            'total_amount' => 200.00,
            'grand_total' => 200.00,
            'order_status' => 'PENDING',
        ]);

        $item1 = TempOrderItem::create([
            'temp_order_id' => $tempOrder->id,
            'subcategory_id' => $this->dish1->id,
            'quantity' => 1,
            'price' => 200.00,
            'total_amount' => 200.00,
            'order_status' => 'PENDING',
            'restaurant_id' => $this->restaurant->id,
        ]);

        $session = [
            'customer_qr_order_id' => $tempOrder->id,
            'customer_qr_allowed_orders' => [$tempOrder->id],
            'customer_phone' => '9876543210',
        ];

        $response = $this->withSession($session)
            ->postJson("/order-customer/cancel/{$tempOrder->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'status' => true,
        ]);

        $tempOrder->refresh();
        $this->assertEquals('REJECTED', $tempOrder->order_status);
    }

    public function test_seller_can_reject_pending_temp_order_with_reason_and_customer_sees_it()
    {
        $plan = \App\Models\Plan::first() ?? \App\Models\Plan::create([
            'name' => 'Test Plan ' . uniqid(),
            'price' => 999,
            'duration_days' => 30,
            'billing_cycle' => 'monthly',
            'plan_status' => 'A',
        ]);

        \App\Models\Subscription::create([
            'user_id' => $this->restaurant->id,
            'plan_id' => $plan->id,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(29),
            'status' => 'active',
        ]);

        $seller = User::create([
            'name' => 'Restaurant Manager',
            'email' => 'seller_cancel_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'restaurant_id' => $this->restaurant->id,
            'role' => 'RES',
            'role_type' => 'ADMIN',
            'status' => 'A',
        ]);

        $tempOrder = TempOrder::create([
            'restaurant_id' => $this->restaurant->id,
            'table_id' => $this->table->id,
            'customer_name' => 'Ayan Das',
            'customer_phone' => '9876543210',
            'order_type' => 'DINE_IN',
            'total_amount' => 200.00,
            'grand_total' => 200.00,
            'order_status' => 'PENDING',
        ]);

        TempOrderItem::create([
            'temp_order_id' => $tempOrder->id,
            'subcategory_id' => $this->dish1->id,
            'quantity' => 1,
            'price' => 200.00,
            'total_amount' => 200.00,
            'order_status' => 'PENDING',
            'restaurant_id' => $this->restaurant->id,
        ]);

        // 1. Seller sees the pending order queue with cancel reason modal
        $queueRes = $this->actingAs($seller)->get(route('temp.orders'));
        $queueRes->assertStatus(200);
        $queueRes->assertSee('rejectTempOrderModal');
        $queueRes->assertSee('cancel_reason');

        // 2. Submitting empty reason fails validation
        $invalidRes = $this->actingAs($seller)
            ->post(route('admin.temporder.reject', $tempOrder->id), [
                'cancel_reason' => '',
            ]);
        $invalidRes->assertSessionHasErrors('cancel_reason');

        // 3. Submitting valid reason cancels the order and saves explanation
        $reason = 'Paneer Tikka is currently out of stock for today.';
        $rejectRes = $this->actingAs($seller)
            ->post(route('admin.temporder.reject', $tempOrder->id), [
                'cancel_reason' => $reason,
            ]);
        $rejectRes->assertRedirect(route('temp.orders'));

        $tempOrder->refresh();
        $this->assertEquals('REJECTED', $tempOrder->order_status);
        $this->assertEquals($reason, $tempOrder->cancel_reason);
        $this->assertEquals($seller->id, $tempOrder->cancelled_by);

        // Log out seller to simulate customer session
        $this->app['auth']->guard()->logout();
        $this->app['auth']->forgetGuards();

        $customerSession = [
            'customer_qr_order_id' => $tempOrder->id,
            'customer_qr_allowed_orders' => [$tempOrder->id],
            'customer_phone' => '9876543210',
        ];

        // 4. Customer status check returns cancel_reason and retains read-only access
        $statusRes = $this->withSession($customerSession)
            ->getJson(route('order.status.check', $tempOrder->id) . '?type=temp');
        $statusRes->assertStatus(200);
        $statusRes->assertJson([
            'status' => true,
            'order_status' => 'REJECTED',
            'cancel_reason' => $reason,
            'is_completed' => true,
        ]);

        // 5. Customer reloads order-success page and sees the restaurant's reason
        $customerPage = $this->get(route('order.success', $tempOrder->id));
        $customerPage->assertStatus(200);
        $customerPage->assertSee('Reason from Restaurant');
        $customerPage->assertSee($reason);
    }
}
