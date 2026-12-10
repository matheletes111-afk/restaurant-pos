<?php

namespace Tests\Feature;

use App\Models\OrderManage;
use App\Models\Plan;
use App\Models\RestaurantMaster;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WhatsappCampaign;
use App\Models\WhatsappCampaignUser;
use App\Models\WhatsappSetting;
use App\Models\WhatsappWallet;
use App\Models\WhatsappWalletTransaction;
use App\Services\WhatsappWalletService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Tests\TestCase;

class WhatsappWalletManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected function createSuperAdmin(): User
    {
        return User::create([
            'name' => 'Super Admin',
            'email' => 'sa_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'SA',
            'role_type' => 'ADMIN',
        ]);
    }

    protected function createRestaurantUser(): array
    {
        $restaurant = RestaurantMaster::create([
            'name' => 'WA Test Kitchen ' . uniqid(),
            'email' => 'wa_' . uniqid() . '@example.com',
            'phone' => '9876543210',
            'address' => 'Test Address',
            'pincode' => '560001',
        ]);

        $plan = Plan::first() ?? Plan::create([
            'name' => 'WA Test Plan',
            'price' => 999,
            'duration_days' => 365,
            'billing_cycle' => 'yearly',
            'plan_status' => 'A',
            'is_delete' => 'N',
        ]);

        Subscription::create([
            'user_id' => $restaurant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'start_date' => now()->subDay(),
            'end_date' => now()->addYear(),
        ]);

        $user = User::create([
            'name' => 'WA Owner',
            'email' => 'wa_owner_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'phone' => '9876543210',
            'restaurant_id' => $restaurant->id,
            'role' => 'RES',
            'role_type' => 'ADMIN',
        ]);

        return compact('restaurant', 'user');
    }

    public function test_admin_can_manage_global_per_sms_rate_and_non_admin_is_blocked()
    {
        $admin = $this->createSuperAdmin();
        $res = $this->createRestaurantUser();

        // Non-SA blocked
        $this->actingAs($res['user'])
            ->get(route('admin.whatsapp.wallet.index'))
            ->assertStatus(403);

        // SA can view & update global per-SMS rate
        $this->actingAs($admin)
            ->get(route('admin.whatsapp.wallet.index'))
            ->assertStatus(200)
            ->assertSee('Global Rate Setting');

        $this->actingAs($admin)
            ->post(route('admin.whatsapp.wallet.rate.update'), [
                'per_sms_rate' => 0.75,
            ])
            ->assertRedirect(route('admin.whatsapp.wallet.index'));

        $this->assertEquals(0.75, WhatsappSetting::getGlobalRate());
    }

    public function test_admin_can_credit_and_debit_restaurant_wallet_and_service_deducts_global_rate()
    {
        $admin = $this->createSuperAdmin();
        $res = $this->createRestaurantUser();
        $restaurantId = $res['restaurant']->id;

        // Set global rate to 0.80
        WhatsappSetting::updateGlobalRate(0.80, $admin->id);

        // Admin credits 100.00
        $this->actingAs($admin)
            ->post(route('admin.whatsapp.wallet.adjust'), [
                'restaurant_id' => $restaurantId,
                'action_type' => 'credit',
                'amount' => 100,
                'description' => 'Initial top-up',
            ])
            ->assertRedirect(route('admin.whatsapp.wallet.index'));

        $wallet = WhatsappWallet::where('restaurant_id', $restaurantId)->firstOrFail();
        $this->assertEquals(100.00, (float) $wallet->balance);
        $this->assertEquals(100.00, (float) $wallet->total_credited);

        // Deduct 3 messages using global rate (3 * 0.80 = 2.40)
        $service = app(WhatsappWalletService::class);
        $tx = $service->debitForMessage($restaurantId, 3, 'wamid.test123', 'Order receipt WhatsApp');

        $wallet->refresh();
        $this->assertEquals(97.60, (float) $wallet->balance);
        $this->assertEquals(2.40, (float) $wallet->total_debited);
        $this->assertEquals(0.80, (float) $tx->rate_applied);

        // Admin debits 50.00
        $this->actingAs($admin)
            ->post(route('admin.whatsapp.wallet.adjust'), [
                'restaurant_id' => $restaurantId,
                'action_type' => 'debit',
                'amount' => 50,
                'description' => 'Manual adjustment',
            ])
            ->assertRedirect(route('admin.whatsapp.wallet.index'));

        $wallet->refresh();
        $this->assertEquals(47.60, (float) $wallet->balance);

        // Attempting to debit more than balance throws RuntimeException
        $this->expectException(RuntimeException::class);
        $service->debitForMessage($restaurantId, 100);
    }

    public function test_restaurant_user_can_view_whatsapp_wallet_and_global_rate()
    {
        $admin = $this->createSuperAdmin();
        $res = $this->createRestaurantUser();

        // 100 / 0.60 = 166.66 -> must floor to previous whole number 166
        WhatsappSetting::updateGlobalRate(0.60, $admin->id);
        app(WhatsappWalletService::class)->credit($res['restaurant']->id, 100, 'admin_adjustment', null, 'Welcome credit');

        $this->actingAs($res['user'])
            ->get(route('restaurant.whatsapp.wallet'))
            ->assertStatus(200)
            ->assertSee('100.00')
            ->assertSee('0.6000')
            ->assertSee('166')
            ->assertSee('previewRoundOff')
            ->assertSee('previewEstimatedSms')
            ->assertSee('Welcome credit');
    }

    public function test_whatsapp_campaign_checks_wallet_balance_and_auto_deducts()
    {
        $admin = $this->createSuperAdmin();
        $res = $this->createRestaurantUser();

        // Balance = 100.00, Rate = 0.60 => max sendable = floor(100 / 0.60) = 166
        WhatsappSetting::updateGlobalRate(0.60, $admin->id);
        app(WhatsappWalletService::class)->credit($res['restaurant']->id, 100, 'razorpay_recharge', 'pay_test_1', 'Razorpay recharge');

        $this->actingAs($res['user'])
            ->get(route('restaurant.whatsapp.campaigns.index'))
            ->assertStatus(200)
            ->assertSee('100.00')
            ->assertSee('166');

        // Create 100-message campaign => 100 * 0.60 = 60.00 deducted
        $this->actingAs($res['user'])
            ->post(route('restaurant.whatsapp.campaigns.store'), [
                'campaign_name' => 'Diwali Offer',
                'message_count' => 100,
                'message_content' => 'Flat 20% off tonight!',
            ])
            ->assertRedirect(route('restaurant.whatsapp.campaigns.index'))
            ->assertSessionHas('success');

        $wallet = WhatsappWallet::where('restaurant_id', $res['restaurant']->id)->firstOrFail();
        $this->assertEquals(40.00, (float) $wallet->balance);

        $campaign = WhatsappCampaign::where('restaurant_id', $res['restaurant']->id)->firstOrFail();
        $this->assertEquals('Diwali Offer', $campaign->campaign_name);
        $this->assertEquals(100, $campaign->message_count);
        $this->assertEquals(60.00, (float) $campaign->total_cost);
        $this->assertNotNull($campaign->wallet_transaction_id);

        // Attempt 100 more messages (needs 60.00, only 40.00 left) => blocked & balance untouched
        $this->actingAs($res['user'])
            ->post(route('restaurant.whatsapp.campaigns.store'), [
                'campaign_name' => 'Too Large Campaign',
                'message_count' => 100,
            ])
            ->assertRedirect(route('restaurant.whatsapp.campaigns.index'))
            ->assertSessionHasErrors('wallet');

        $wallet->refresh();
        $this->assertEquals(40.00, (float) $wallet->balance);
        $this->assertEquals(1, WhatsappCampaign::where('restaurant_id', $res['restaurant']->id)->count());
    }

    public function test_campaign_users_manual_edit_bulk_upload_import_existing_and_limit_enforcement()
    {
        $admin = $this->createSuperAdmin();
        $res = $this->createRestaurantUser();
        $restaurantId = $res['restaurant']->id;

        WhatsappSetting::updateGlobalRate(1.00, $admin->id);
        app(WhatsappWalletService::class)->credit($restaurantId, 10, 'admin_adjustment', null, 'Credit');

        // Create campaign with message_count = 3
        $this->actingAs($res['user'])->post(route('restaurant.whatsapp.campaigns.store'), [
            'campaign_name' => 'VIP 3 Limit',
            'message_count' => 3,
        ])->assertRedirect();

        $campaign = WhatsappCampaign::where('restaurant_id', $restaurantId)->firstOrFail();

        // 1. Add manual user #1
        $this->actingAs($res['user'])->post(route('restaurant.whatsapp.campaigns.users.store', $campaign->id), [
            'name' => 'Amit Kumar',
            'phone' => '+91 98765 43210',
        ])->assertRedirect();
        $this->assertEquals(1, WhatsappCampaignUser::where('campaign_id', $campaign->id)->count());

        // Duplicate normalized phone rejected
        $this->actingAs($res['user'])->post(route('restaurant.whatsapp.campaigns.users.store', $campaign->id), [
            'name' => 'Amit Duplicate',
            'phone' => '9876543210',
        ])->assertSessionHasErrors('user');
        $this->assertEquals(1, WhatsappCampaignUser::where('campaign_id', $campaign->id)->count());

        // Edit user #1
        $u1 = WhatsappCampaignUser::where('campaign_id', $campaign->id)->firstOrFail();
        $this->actingAs($res['user'])->put(route('restaurant.whatsapp.campaigns.users.update', [$campaign->id, $u1->id]), [
            'name' => 'Amit K.',
            'phone' => '9876543210',
        ])->assertRedirect();
        $u1->refresh();
        $this->assertEquals('Amit K.', $u1->name);

        // 2. Bulk upload CSV with 1 duplicate, 1 valid (#2), and 1 more valid (#3), plus 1 over-limit (#4)
        $csvContent = "name,phone\nAmit Dup,9876543210\nSneha Rao,9123456780\nVikram Singh,9988776655\nOver Limit,9000011111\n";
        $csvFile = UploadedFile::fake()->createWithContent('users.csv', $csvContent);

        $this->actingAs($res['user'])->post(route('restaurant.whatsapp.campaigns.users.bulk', $campaign->id), [
            'file' => $csvFile,
        ])->assertRedirect()->assertSessionHas('success');

        // Limit is 3, so total must be exactly 3
        $this->assertEquals(3, WhatsappCampaignUser::where('campaign_id', $campaign->id)->count());

        // Delete 1 user to free 1 slot (now 2 / 3)
        $uToDelete = WhatsappCampaignUser::where('campaign_id', $campaign->id)->where('phone', '9988776655')->firstOrFail();
        $this->actingAs($res['user'])->delete(route('restaurant.whatsapp.campaigns.users.destroy', [$campaign->id, $uToDelete->id]))->assertRedirect();
        $this->assertEquals(2, WhatsappCampaignUser::where('campaign_id', $campaign->id)->count());

        // 3. Create existing orders with repeated phone numbers
        OrderManage::create([
            'restaurant_id' => $restaurantId,
            'order_id' => 'ORD-C1',
            'customer_name' => 'Neha Patel',
            'customer_phone' => '9777788888',
            'grand_total' => 250,
            'order_status' => 'COMPLETED',
            'payment_status' => 'PAID',
        ]);
        OrderManage::create([
            'restaurant_id' => $restaurantId,
            'order_id' => 'ORD-C2',
            'customer_name' => 'Neha Patel Repeat',
            'customer_phone' => '+91 97777 88888',
            'grand_total' => 300,
            'order_status' => 'COMPLETED',
            'payment_status' => 'PAID',
        ]);

        // Import existing customers page deduplicates 9777788888
        $this->actingAs($res['user'])
            ->get(route('restaurant.whatsapp.campaigns.import_customers', $campaign->id))
            ->assertStatus(200)
            ->assertSee('9777788888')
            ->assertDontSee('Neha Patel</th>');

        // Import existing customer fills final slot (#3 of 3)
        $this->actingAs($res['user'])->postJson(route('restaurant.whatsapp.campaigns.import_customers.store', $campaign->id), [
            'customers' => [
                ['name' => 'Neha Patel', 'phone' => '9777788888'],
                ['name' => 'Extra Guest', 'phone' => '9666655555'],
            ],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertEquals(3, WhatsappCampaignUser::where('campaign_id', $campaign->id)->count());
        $this->assertTrue(WhatsappCampaignUser::where('campaign_id', $campaign->id)->where('phone', '9777788888')->exists());
        $this->assertFalse(WhatsappCampaignUser::where('campaign_id', $campaign->id)->where('phone', '9666655555')->exists());
    }

    public function test_bulk_upload_excel_xlsx_with_numeric_phones_works()
    {
        $admin = $this->createSuperAdmin();
        $res = $this->createRestaurantUser();
        $restaurantId = $res['restaurant']->id;

        WhatsappSetting::updateGlobalRate(1.00, $admin->id);
        app(WhatsappWalletService::class)->credit($restaurantId, 10, 'admin_adjustment', null, 'Credit');

        $this->actingAs($res['user'])->post(route('restaurant.whatsapp.campaigns.store'), [
            'campaign_name' => 'Excel Upload Test',
            'message_count' => 5,
        ])->assertRedirect();

        $campaign = WhatsappCampaign::where('restaurant_id', $restaurantId)->firstOrFail();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'Name');
        $sheet->setCellValue('B1', 'Phone');
        $sheet->setCellValue('A2', 'Rohan Mehta');
        $sheet->setCellValue('B2', 9876501234); // Numeric cell as Excel stores it
        $sheet->setCellValue('A3', 'Kavita Joshi');
        $sheet->setCellValue('B3', '919822334455');

        $tmpXlsx = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wa_test_' . uniqid() . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($tmpXlsx);

        $uploadedXlsx = new UploadedFile(
            $tmpXlsx,
            'contacts.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($res['user'])->post(route('restaurant.whatsapp.campaigns.users.bulk', $campaign->id), [
            'file' => $uploadedXlsx,
        ])->assertRedirect(route('restaurant.whatsapp.campaigns.users', $campaign->id))
          ->assertSessionHas('success');

        @unlink($tmpXlsx);

        $this->assertTrue(WhatsappCampaignUser::where('campaign_id', $campaign->id)->where('phone', '9876501234')->exists());
        $this->assertTrue(WhatsappCampaignUser::where('campaign_id', $campaign->id)->where('phone', '9822334455')->exists());
    }
}
