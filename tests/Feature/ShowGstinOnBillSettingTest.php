<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\OrderItems;
use App\Models\OrderManage;
use App\Models\Plan;
use App\Models\RestaurantMaster;
use App\Models\SubCategory;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ShowGstinOnBillSettingTest extends TestCase
{
    use DatabaseTransactions;

    protected function createOrderContext(bool $showGstinOnBill = true): array
    {
        $gstin = '29ABCDE1234F1Z5';
        $restaurant = RestaurantMaster::create([
            'name' => 'GST Display Test ' . uniqid(),
            'email' => 'gstdisp_' . uniqid() . '@example.com',
            'phone' => '9876543210',
            'address' => 'Test St',
            'pincode' => '560001',
            'gstin' => $gstin,
            'show_gstin_on_bill' => $showGstinOnBill,
            'gst_percentage' => 5,
            'is_gst_enable' => 1,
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
            'name' => 'Owner',
            'email' => 'gstowner_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'phone' => '9876543210',
            'restaurant_id' => $restaurant->id,
            'role' => 'RES',
            'role_type' => 'ADMIN',
        ]);

        $restaurant->update(['owner_id' => $user->id]);

        $cat = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Main',
            'status' => 'ACTIVE',
        ]);

        $dish = SubCategory::create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $cat->id,
            'name' => 'Paneer',
            'price' => 200,
            'food_type' => 'veg',
            'status' => 'ACTIVE',
        ]);

        $order = OrderManage::create([
            'restaurant_id' => $restaurant->id,
            'order_id' => 'ORD-GST-' . uniqid(),
            'customer_name' => 'Guest',
            'order_type' => 'TAKEAWAY',
            'total_amount' => 200,
            'taxable_amount' => 200,
            'gst_amount' => 10,
            'cgst_amount' => 5,
            'sgst_amount' => 5,
            'grand_total' => 210,
            'is_gst_bill' => 'YES',
            'restaurant_gst_percentage' => 5,
            'restaurant_gstin' => $gstin,
            'order_status' => 'COMPLETED',
            'payment_status' => 'PAID',
        ]);

        OrderItems::create([
            'order_id' => $order->id,
            'restaurant_id' => $restaurant->id,
            'subcategory_id' => $dish->id,
            'dish_name' => 'Paneer',
            'price' => 200,
            'discounted_price' => 200,
            'quantity' => 1,
            'taxable_amount' => 200,
            'gst_rate' => 5,
            'gst_amount' => 10,
            'cgst_amount' => 5,
            'sgst_amount' => 5,
            'total_amount' => 210,
        ]);

        return compact('restaurant', 'user', 'order', 'gstin');
    }

    public function test_show_gstin_on_bill_defaults_to_yes_and_toggles_via_profile()
    {
        $fresh = RestaurantMaster::create([
            'name' => 'Def GSTIN Rest ' . uniqid(),
            'email' => 'defg_' . uniqid() . '@example.com',
            'phone' => '9876500001',
            'address' => 'Rd 1',
        ]);
        $this->assertTrue($fresh->shouldShowGstinOnBill());

        $ctx = $this->createOrderContext(true);

        $this->actingAs($ctx['user'])
            ->post(route('restaurant.profile.update'), [
                'name' => 'Owner',
                'phone' => '9876543210',
                'restaurant_name' => $ctx['restaurant']->name,
                'address' => $ctx['restaurant']->address,
                'pincode' => '560001',
                'gstin' => $ctx['gstin'],
                'show_gstin_on_bill' => '0',
                'gst_percentage' => 5,
                'vat_percentage' => 0,
            ])
            ->assertRedirect();

        $this->assertFalse($ctx['restaurant']->fresh()->shouldShowGstinOnBill());

        $this->actingAs($ctx['user'])
            ->post(route('restaurant.profile.update'), [
                'name' => 'Owner',
                'phone' => '9876543210',
                'restaurant_name' => $ctx['restaurant']->name,
                'address' => $ctx['restaurant']->address,
                'pincode' => '560001',
                'gstin' => $ctx['gstin'],
                'show_gstin_on_bill' => '1',
                'gst_percentage' => 5,
                'vat_percentage' => 0,
            ])
            ->assertRedirect();

        $this->assertTrue($ctx['restaurant']->fresh()->shouldShowGstinOnBill());
    }

    public function test_invoice_and_public_invoice_hide_gstin_when_disabled()
    {
        $ctxYes = $this->createOrderContext(true);
        $this->actingAs($ctxYes['user'])
            ->get(route('order.invoice', $ctxYes['order']->id))
            ->assertStatus(200)
            ->assertSee($ctxYes['gstin']);

        $this->get(route('order.public.invoice', $ctxYes['order']->id))
            ->assertStatus(200)
            ->assertSee($ctxYes['gstin']);

        $ctxNo = $this->createOrderContext(false);
        $this->actingAs($ctxNo['user'])
            ->get(route('order.invoice', $ctxNo['order']->id))
            ->assertStatus(200)
            ->assertDontSee($ctxNo['gstin']);

        $this->get(route('order.public.invoice', $ctxNo['order']->id))
            ->assertStatus(200)
            ->assertDontSee($ctxNo['gstin']);
    }
}
