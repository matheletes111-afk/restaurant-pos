<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\OrderManage;
use App\Models\Plan;
use App\Models\RestaurantMaster;
use App\Models\SubCategory;
use App\Models\Subscription;
use App\Models\TempOrder;
use App\Models\TempOrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HomeDeliveryAdminDisplayTest extends TestCase
{
    use DatabaseTransactions;

    public function test_home_delivery_shows_correctly_in_pending_orders_and_order_master_with_address()
    {
        $restaurant = RestaurantMaster::create([
            'name' => 'Delivery Bistro ' . uniqid(),
            'email' => 'delivery_' . uniqid() . '@example.com',
            'phone_number' => '9876543210',
            'address' => '123 Main Street',
            'status' => 'A',
        ]);

        $plan = Plan::first() ?? Plan::create([
            'name' => 'Pro Plan ' . uniqid(),
            'price' => 999,
            'duration_days' => 365,
            'billing_cycle' => 'yearly',
            'plan_status' => 'A',
        ]);

        Subscription::create([
            'user_id' => $restaurant->id,
            'plan_id' => $plan->id,
            'start_date' => now()->subDay(),
            'end_date' => now()->addYear(),
            'status' => 'active',
        ]);

        $admin = User::create([
            'name' => 'Owner Admin',
            'email' => 'owner_deliv_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'restaurant_id' => $restaurant->id,
            'role' => 'RES',
            'role_type' => 'ADMIN',
            'status' => 'A',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Mains',
            'status' => 'A',
        ]);

        $dish = SubCategory::create([
            'restaurant_id' => $restaurant->id,
            'category_id' => $category->id,
            'name' => 'Butter Naan Combo',
            'price' => 250.00,
            'food_type' => 'Veg',
            'status' => 'A',
        ]);

        $address = 'Flat 4B, Sunrise Residency, Park Street, Kolkata';

        $tempOrder = TempOrder::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => null,
            'customer_name' => 'Rahul Sen',
            'customer_phone' => '9876500001',
            'order_type' => 'DELIVERY',
            'delivery_address' => $address,
            'delivery_latitude' => 22.551200,
            'delivery_longitude' => 88.352100,
            'total_amount' => 250.00,
            'taxable_amount' => 250.00,
            'grand_total' => 250.00,
            'order_status' => 'PENDING',
        ]);

        TempOrderItem::create([
            'temp_order_id' => $tempOrder->id,
            'subcategory_id' => $dish->id,
            'quantity' => 1,
            'price' => 250.00,
            'discounted_price' => 250.00,
            'taxable_amount' => 250.00,
            'total_amount' => 250.00,
            'order_status' => 'PENDING',
            'restaurant_id' => $restaurant->id,
        ]);

        // 1. Pending orders list shows Home Delivery and address (not Takeaway badge for this row)
        $pendingIndex = $this->actingAs($admin)->get(route('temp.orders'));
        $pendingIndex->assertStatus(200);
        $pendingIndex->assertSee('Home Delivery');
        $pendingIndex->assertSee($address);

        // 2. Pending order review page shows Home Delivery and full address
        $pendingView = $this->actingAs($admin)->get(route('temp.orders.view', $tempOrder->id));
        $pendingView->assertStatus(200);
        $pendingView->assertSee('Home Delivery');
        $pendingView->assertSee('Home Delivery Address &amp; Location', false);
        $pendingView->assertSee($address);

        // 3. Approve temp order -> copies delivery fields to orders (OrderManage)
        $approveRes = $this->actingAs($admin)->get(route('admin.temporder.approve', $tempOrder->id));
        $approveRes->assertRedirect(route('temp.orders'));

        $tempOrder->refresh();
        $this->assertEquals('APPROVED', $tempOrder->order_status);
        $this->assertNotNull($tempOrder->order_id);

        $mainOrder = OrderManage::find($tempOrder->order_id);
        $this->assertNotNull($mainOrder);
        $this->assertEquals('DELIVERY', $mainOrder->order_type);
        $this->assertNull($mainOrder->table_id);
        $this->assertEquals($address, $mainOrder->delivery_address);
        $this->assertEquals(22.5512, round((float) $mainOrder->delivery_latitude, 4));
        $this->assertEquals(88.3521, round((float) $mainOrder->delivery_longitude, 4));

        // 4. Order Master Dashboard shows Active Home Delivery Orders & address
        $orderMaster = $this->actingAs($admin)->get(route('order.management.dashboard'));
        $orderMaster->assertStatus(200);
        $orderMaster->assertSee('Active Home Delivery Orders');
        $orderMaster->assertSee($mainOrder->order_id);
        $orderMaster->assertSee($address);

        // 5. Order Management Report shows Home Delivery & address
        $orderReport = $this->actingAs($admin)->get(route('order.report.management'));
        $orderReport->assertStatus(200);
        $orderReport->assertSee('Home Delivery');
        $orderReport->assertSee($address);
    }
}
