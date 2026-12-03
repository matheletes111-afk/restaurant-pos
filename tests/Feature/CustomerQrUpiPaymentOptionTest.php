<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\RestaurantMaster;
use App\Models\TableManage;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\TempOrder;
use App\Models\TempOrderItem;
use App\Models\OrderManage;
use App\Models\OrderItems;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class CustomerQrUpiPaymentOptionTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeEnv(?string $upiId): array
    {
        $restaurant = RestaurantMaster::create([
            'name' => 'Spice Garden Cafe',
            'phone' => '9998887700',
            'email' => 'upi_' . uniqid() . '@example.com',
            'address' => '10 Park Street',
            'status' => 'ACTIVE',
            'upi_id' => $upiId,
        ]);

        $table = new TableManage();
        $table->restaurant_id = $restaurant->id;
        $table->name = 'T-7';
        $table->status = 'AVAILABLE';
        $table->save();

        $cat = new Category();
        $cat->restaurant_id = $restaurant->id;
        $cat->name = 'Mains';
        $cat->status = 'active';
        $cat->save();

        $dish = new SubCategory();
        $dish->restaurant_id = $restaurant->id;
        $dish->category_id = $cat->id;
        $dish->name = 'Butter Naan';
        $dish->price = 250.00;
        $dish->status = 'active';
        $dish->save();

        return compact('restaurant', 'table', 'dish');
    }

    public function test_order_success_shows_upi_payment_link_when_restaurant_has_upi_id()
    {
        $env = $this->makeEnv('spicegarden@okaxis');

        $tempOrder = TempOrder::create([
            'restaurant_id' => $env['restaurant']->id,
            'table_id' => $env['table']->id,
            'customer_name' => 'Rohan Sen',
            'customer_phone' => '9876543210',
            'order_type' => 'DINE_IN',
            'total_amount' => 500.00,
            'grand_total' => 500.00,
            'order_status' => 'PENDING',
        ]);

        TempOrderItem::create([
            'restaurant_id' => $env['restaurant']->id,
            'temp_order_id' => $tempOrder->id,
            'subcategory_id' => $env['dish']->id,
            'quantity' => 2,
            'price' => 250.00,
            'total_amount' => 500.00,
            'order_status' => 'PENDING',
        ]);

        $res = $this->withSession([
            'customer_qr_order_id' => $tempOrder->id,
            'customer_qr_order_type' => 'temp',
            'customer_qr_allowed_orders' => [$tempOrder->id],
        ])->get(route('order.success', $tempOrder->id));

        $res->assertStatus(200);
        $res->assertSee('upi://pay?pa=spicegarden@okaxis', false);
        $res->assertSee('am=500.00', false);
        $res->assertSee('cu=INR', false);
        $res->assertSee('Make Payment', false);
        $res->assertSee('spicegarden@okaxis', false);
        $res->assertSee('Manual Verification', false);
    }

    public function test_order_details_shows_upi_payment_link_with_remaining_amount_and_hides_when_paid()
    {
        $env = $this->makeEnv('spicegarden@ybl');

        $order = OrderManage::create([
            'restaurant_id' => $env['restaurant']->id,
            'table_id' => $env['table']->id,
            'order_id' => 'SPI-2026-009',
            'customer_name' => 'Priya Roy',
            'customer_phone' => '9876543211',
            'order_type' => 'DINE_IN',
            'total_amount' => 500.00,
            'taxable_amount' => 500.00,
            'grand_total' => 500.00,
            'amount_paid' => 100.00,
            'payment_status' => 'PARTIAL',
            'order_status' => 'ACCEPTED',
            'order_complete' => 'DONE',
        ]);

        OrderItems::create([
            'restaurant_id' => $env['restaurant']->id,
            'order_id' => $order->id,
            'subcategory_id' => $env['dish']->id,
            'quantity' => 2,
            'price' => 250.00,
            'discounted_price' => 250.00,
            'taxable_amount' => 500.00,
            'total_amount' => 500.00,
            'order_status' => 'SERVED',
        ]);

        $session = [
            'customer_qr_order_id' => $order->id,
            'customer_qr_order_type' => 'main',
            'customer_qr_allowed_orders' => [$order->id],
        ];

        $res = $this->withSession($session)->get(route('order.details', $order->id));
        $res->assertStatus(200);
        $res->assertSee('upi://pay?pa=spicegarden@ybl', false);
        $res->assertSee('am=400.00', false);
        $res->assertSee('btnFloatingMakePayment', false);

        // Once restaurant marks order PAID, hide pay button and show Payment Completed
        $order->update(['payment_status' => 'PAID', 'amount_paid' => 500.00]);
        $paidRes = $this->withSession($session)->get(route('order.details', $order->id));
        $paidRes->assertStatus(200);
        $paidRes->assertSee('Payment Completed', false);
        $paidRes->assertDontSee('upi://pay?', false);
    }

    public function test_upi_payment_option_hidden_when_restaurant_has_no_upi_id()
    {
        $env = $this->makeEnv(null);

        $order = OrderManage::create([
            'restaurant_id' => $env['restaurant']->id,
            'table_id' => $env['table']->id,
            'order_id' => 'SPI-2026-010',
            'customer_name' => 'No UPI Guest',
            'customer_phone' => '9876543212',
            'order_type' => 'DINE_IN',
            'total_amount' => 250.00,
            'taxable_amount' => 250.00,
            'grand_total' => 250.00,
            'amount_paid' => 0,
            'payment_status' => 'PENDING',
            'order_status' => 'ACCEPTED',
            'order_complete' => 'DONE',
        ]);

        OrderItems::create([
            'restaurant_id' => $env['restaurant']->id,
            'order_id' => $order->id,
            'subcategory_id' => $env['dish']->id,
            'quantity' => 1,
            'price' => 250.00,
            'discounted_price' => 250.00,
            'taxable_amount' => 250.00,
            'total_amount' => 250.00,
            'order_status' => 'SERVED',
        ]);

        $res = $this->withSession([
            'customer_qr_order_id' => $order->id,
            'customer_qr_order_type' => 'main',
            'customer_qr_allowed_orders' => [$order->id],
        ])->get(route('order.details', $order->id));

        $res->assertStatus(200);
        $res->assertDontSee('upi://pay?', false);
        $res->assertDontSee('btnMakeUpiPayment', false);
        $res->assertSee('Pay at Counter / Table', false);
    }

    public function test_upi_payment_option_hidden_when_restaurant_currency_is_not_inr()
    {
        $env = $this->makeEnv('spicegarden@okaxis');
        $env['restaurant']->update([
            'currency_code' => 'USD',
            'currency_symbol' => '$',
        ]);

        $order = OrderManage::create([
            'restaurant_id' => $env['restaurant']->id,
            'table_id' => $env['table']->id,
            'order_id' => 'USD-2026-011',
            'customer_name' => 'Dollar Guest',
            'customer_phone' => '9876543213',
            'order_type' => 'DINE_IN',
            'total_amount' => 250.00,
            'taxable_amount' => 250.00,
            'grand_total' => 250.00,
            'amount_paid' => 0,
            'payment_status' => 'PENDING',
            'order_status' => 'ACCEPTED',
            'order_complete' => 'DONE',
        ]);

        OrderItems::create([
            'restaurant_id' => $env['restaurant']->id,
            'order_id' => $order->id,
            'subcategory_id' => $env['dish']->id,
            'quantity' => 1,
            'price' => 250.00,
            'discounted_price' => 250.00,
            'taxable_amount' => 250.00,
            'total_amount' => 250.00,
            'order_status' => 'SERVED',
        ]);

        $res = $this->withSession([
            'customer_qr_order_id' => $order->id,
            'customer_qr_order_type' => 'main',
            'customer_qr_allowed_orders' => [$order->id],
        ])->get(route('order.details', $order->id));

        $res->assertStatus(200);
        $res->assertDontSee('upi://pay?', false);
        $res->assertDontSee('btnMakeUpiPayment', false);
        $res->assertDontSee('btnFloatingMakePayment', false);
        $res->assertSee('Pay at Counter / Table', false);
    }
}
