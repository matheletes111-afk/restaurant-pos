<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\OrderItems;
use App\Models\OrderManage;
use App\Models\Plan;
use App\Models\RestaurantMaster;
use App\Models\SubCategory;
use App\Models\Subscription;
use App\Models\TableManage;
use App\Models\TempOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RestaurantRoundOffSettingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setupRestaurantContext(bool $roundOffEnabled = true): array
    {
        $restaurant = RestaurantMaster::create([
            'name' => 'RoundOff Test Bistro ' . uniqid(),
            'email' => 'roundoff_' . uniqid() . '@example.com',
            'phone' => '9876543210',
            'address' => '123 Test Street',
            'pincode' => '560001',
            'prefix' => 'RND',
            'gstin' => '29ABCDE1234F1Z5',
            'gst_percentage' => 5,
            'is_gst_enable' => 1,
            'round_off_enabled' => $roundOffEnabled,
        ]);

        $plan = Plan::first() ?? Plan::create([
            'name' => 'Test Plan',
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
            'name' => 'RoundOff Owner',
            'email' => 'owner_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'phone' => '9876543210',
            'restaurant_id' => $restaurant->id,
            'role' => 'RES',
            'role_type' => 'ADMIN',
        ]);

        $restaurant->update(['owner_id' => $user->id]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Snacks',
            'status' => 'ACTIVE',
        ]);

        // 105 + 5% GST = 110.25 (fractional paise to verify round-off ON vs OFF)
        $dish = SubCategory::create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Paneer Tikka',
            'price' => 105,
            'food_type' => 'veg',
            'status' => 'ACTIVE',
        ]);

        $table = TableManage::create([
            'restaurant_id' => $restaurant->id,
            'table_name' => 'T-1',
            'seating_capacity' => 4,
            'status' => 'AVAILABLE',
        ]);

        return compact('restaurant', 'user', 'category', 'dish', 'table');
    }

    public function test_restaurant_round_off_defaults_to_enabled_and_toggles_via_profile()
    {
        $ctx = $this->setupRestaurantContext(true);
        $freshRestaurant = RestaurantMaster::create([
            'name' => 'Default RoundOff Rest ' . uniqid(),
            'email' => 'def_' . uniqid() . '@example.com',
            'phone' => '9876500000',
            'address' => 'Default Rd',
        ]);
        $this->assertTrue($freshRestaurant->isRoundOffEnabled());

        $this->actingAs($ctx['user'])
            ->get(route('restaurant.profile.index'))
            ->assertStatus(200)
            ->assertSee('roundOffEnabledToggle');

        // Turn OFF via profile update (checkbox omitted)
        $this->actingAs($ctx['user'])
            ->post(route('restaurant.profile.update'), [
                'name' => 'RoundOff Owner',
                'phone' => '9876543210',
                'restaurant_name' => $ctx['restaurant']->name,
                'address' => $ctx['restaurant']->address,
                'pincode' => '560001',
                'gstin' => $ctx['restaurant']->gstin,
                'gst_percentage' => 5,
                'vat_percentage' => 0,
            ])
            ->assertRedirect();

        $ctx['restaurant']->refresh();
        $this->assertFalse($ctx['restaurant']->isRoundOffEnabled());

        // Turn ON via profile update
        $this->actingAs($ctx['user'])
            ->post(route('restaurant.profile.update'), [
                'name' => 'RoundOff Owner',
                'phone' => '9876543210',
                'restaurant_name' => $ctx['restaurant']->name,
                'address' => $ctx['restaurant']->address,
                'pincode' => '560001',
                'gstin' => $ctx['restaurant']->gstin,
                'gst_percentage' => 5,
                'vat_percentage' => 0,
                'round_off_enabled' => '1',
            ])
            ->assertRedirect();

        $ctx['restaurant']->refresh();
        $this->assertTrue($ctx['restaurant']->isRoundOffEnabled());
    }

    public function test_rapid_bill_respects_round_off_setting()
    {
        // ON => 110.25 rounds to 110.00 (-0.25)
        $ctxOn = $this->setupRestaurantContext(true);
        $resOn = $this->actingAs($ctxOn['user'])->postJson(route('rapid.bill.store'), [
            'order_type' => 'takeaway',
            'items' => [
                ['id' => $ctxOn['dish']->id, 'qty' => 1, 'price' => 105],
            ],
        ]);
        $resOn->assertStatus(200)->assertJson(['success' => true]);
        $orderOn = OrderManage::findOrFail($resOn->json('order_id'));
        $this->assertEquals(110.00, round((float) $orderOn->grand_total, 2));
        $this->assertEquals(-0.25, round((float) $orderOn->round_off, 2));

        // OFF => keeps 110.25 with 0.00 round_off
        $ctxOff = $this->setupRestaurantContext(false);
        $resOff = $this->actingAs($ctxOff['user'])->postJson(route('rapid.bill.store'), [
            'order_type' => 'takeaway',
            'items' => [
                ['id' => $ctxOff['dish']->id, 'qty' => 1, 'price' => 105],
            ],
        ]);
        $resOff->assertStatus(200)->assertJson(['success' => true]);
        $orderOff = OrderManage::findOrFail($resOff->json('order_id'));
        $this->assertEquals(110.25, round((float) $orderOff->grand_total, 2));
        $this->assertEquals(0.00, round((float) $orderOff->round_off, 2));
    }

    public function test_order_management_respects_round_off_setting()
    {
        // ON => 110.00
        $ctxOn = $this->setupRestaurantContext(true);
        $resOn = $this->actingAs($ctxOn['user'])->postJson(route('order.save'), [
            'table_id' => $ctxOn['table']->id,
            'order_type' => 'DINE_IN',
            'customer_name' => 'Walk-in',
            'order_items' => [
                ['id' => $ctxOn['dish']->id, 'qty' => 1, 'price' => 105],
            ],
        ]);
        $resOn->assertStatus(200)->assertJson(['success' => true]);
        $orderOn = OrderManage::where('restaurant_id', $ctxOn['restaurant']->id)->latest('id')->firstOrFail();
        $this->assertEquals(110.00, round((float) $orderOn->grand_total, 2));
        $this->assertEquals(-0.25, round((float) $orderOn->round_off, 2));

        // OFF => 110.25
        $ctxOff = $this->setupRestaurantContext(false);
        $resOff = $this->actingAs($ctxOff['user'])->postJson(route('order.save'), [
            'table_id' => $ctxOff['table']->id,
            'order_type' => 'DINE_IN',
            'customer_name' => 'Walk-in',
            'order_items' => [
                ['id' => $ctxOff['dish']->id, 'qty' => 1, 'price' => 105],
            ],
        ]);
        $resOff->assertStatus(200)->assertJson(['success' => true]);
        $orderOff = OrderManage::where('restaurant_id', $ctxOff['restaurant']->id)->latest('id')->firstOrFail();
        $this->assertEquals(110.25, round((float) $orderOff->grand_total, 2));
        $this->assertEquals(0.00, round((float) $orderOff->round_off, 2));
    }

    public function test_temp_and_qr_order_respects_round_off_setting()
    {
        // ON => TempOrder and OrderDetails round to 110.00
        $ctxOn = $this->setupRestaurantContext(true);
        $this->post(route('temp.order.store'), [
            'restaurant_id' => $ctxOn['restaurant']->id,
            'table_id' => $ctxOn['table']->id,
            'order_type' => 'DINE_IN',
            'customer_name' => 'QR Guest',
            'customer_phone' => '9999999999',
            'order_items' => [
                ['id' => $ctxOn['dish']->id, 'qty' => 1, 'price' => 105],
            ],
        ])->assertStatus(200);

        $tempOn = TempOrder::where('restaurant_id', $ctxOn['restaurant']->id)->latest('id')->firstOrFail();
        $this->assertEquals(110.00, round((float) $tempOn->grand_total, 2));
        $this->assertEquals(-0.25, round((float) $tempOn->round_off, 2));

        // OFF => TempOrder and OrderDetails keep exact 110.25 and 0.00 round_off
        $ctxOff = $this->setupRestaurantContext(false);
        $this->post(route('temp.order.store'), [
            'restaurant_id' => $ctxOff['restaurant']->id,
            'table_id' => $ctxOff['table']->id,
            'order_type' => 'DINE_IN',
            'customer_name' => 'QR Guest',
            'customer_phone' => '9999999999',
            'order_items' => [
                ['id' => $ctxOff['dish']->id, 'qty' => 1, 'price' => 105],
            ],
        ])->assertStatus(200);

        $tempOff = TempOrder::where('restaurant_id', $ctxOff['restaurant']->id)->latest('id')->firstOrFail();
        $this->assertEquals(110.25, round((float) $tempOff->grand_total, 2));
        $this->assertEquals(0.00, round((float) $tempOff->round_off, 2));

        // Verify QR orderDetails keeps 110.25 & round_off = 0 when OFF
        $orderOff = OrderManage::create([
            'restaurant_id' => $ctxOff['restaurant']->id,
            'table_id' => $ctxOff['table']->id,
            'order_id' => 'QR-TEST-' . uniqid(),
            'customer_name' => 'QR Guest',
            'customer_phone' => '9999999999',
            'order_type' => 'DINE_IN',
            'total_amount' => 105,
            'taxable_amount' => 105,
            'gst_amount' => 5.25,
            'cgst_amount' => 2.63,
            'sgst_amount' => 2.62,
            'igst_amount' => 0,
            'vat_amount' => 0,
            'discount' => 0,
            'discount_percentage' => 0,
            'grand_total' => 110.25,
            'round_off' => 0,
            'is_gst_bill' => 'YES',
            'restaurant_gst_percentage' => 5,
            'restaurant_gstin' => $ctxOff['restaurant']->gstin,
            'order_status' => 'ACCEPTED',
            'payment_status' => 'PENDING',
        ]);

        OrderItems::create([
            'order_id' => $orderOff->id,
            'restaurant_id' => $ctxOff['restaurant']->id,
            'subcategory_id' => $ctxOff['dish']->id,
            'dish_name' => $ctxOff['dish']->name,
            'price' => 105,
            'discounted_price' => 105,
            'quantity' => 1,
            'taxable_amount' => 105,
            'gst_rate' => 5,
            'gst_amount' => 5.25,
            'cgst_amount' => 2.63,
            'sgst_amount' => 2.62,
            'total_amount' => 110.25,
            'order_status' => 'PENDING',
        ]);

        $this->get(route('order.details', $orderOff->id))->assertStatus(200);
        $orderOff->refresh();
        $this->assertEquals(110.25, round((float) $orderOff->grand_total, 2));
        $this->assertEquals(0.00, round((float) $orderOff->round_off, 2));
    }
}
