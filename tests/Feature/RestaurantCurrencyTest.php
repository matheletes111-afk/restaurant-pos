<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Currency;
use App\Models\RestaurantMaster;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\OrderManage;
use App\Models\OrderItems;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class RestaurantCurrencyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_currencies_table_seeded_with_inr_and_world_currencies()
    {
        $this->assertGreaterThanOrEqual(70, Currency::count());
        $inr = Currency::where('code', 'INR')->first();
        $usd = Currency::where('code', 'USD')->first();
        $this->assertNotNull($inr);
        $this->assertEquals('₹', $inr->symbol);
        $this->assertNotNull($usd);
        $this->assertEquals('$', $usd->symbol);
    }

    public function test_new_restaurant_defaults_to_inr_and_can_update_currency_from_profile()
    {
        $restaurant = RestaurantMaster::create([
            'name' => 'Default Currency Bistro',
            'phone' => '9876543210',
            'email' => 'curr_' . uniqid() . '@example.com',
            'address' => '100 Main St',
            'pincode' => '700001',
            'status' => 'ACTIVE',
        ]);

        $this->assertEquals('INR', $restaurant->currency_code);
        $this->assertEquals('₹', $restaurant->currency_symbol);
        $this->assertEquals('₹', restaurant_currency_symbol($restaurant));

        $user = new User();
        $user->name = 'Owner';
        $user->email = 'owner_curr_' . uniqid() . '@example.com';
        $user->password = bcrypt('password');
        $user->restaurant_id = $restaurant->id;
        $user->role = 'admin';
        $user->save();

        $restaurant->owner_id = $user->id;
        $restaurant->save();

        $usd = Currency::where('code', 'USD')->firstOrFail();

        $profilePage = $this->actingAs($user)->get(route('restaurant.profile.index'));
        $profilePage->assertStatus(200);
        $profilePage->assertSee('Restaurant Currency', false);
        $profilePage->assertSee('USD — US Dollar ($)', false);

        $updateRes = $this->actingAs($user)->post(route('restaurant.profile.update'), [
            'name' => 'Owner',
            'restaurant_name' => 'Default Currency Bistro',
            'phone' => '9876543210',
            'address' => '100 Main St',
            'pincode' => '700001',
            'currency_id' => $usd->id,
        ]);

        $updateRes->assertRedirect();
        $restaurant->refresh();
        $this->assertEquals($usd->id, $restaurant->currency_id);
        $this->assertEquals('USD', $restaurant->currency_code);
        $this->assertEquals('$', $restaurant->currency_symbol);
        $this->assertEquals('$', restaurant_currency_symbol($restaurant));
    }

    public function test_rapid_bill_and_invoice_use_restaurant_selected_currency_symbol()
    {
        $eur = Currency::where('code', 'EUR')->firstOrFail();

        $restaurant = RestaurantMaster::create([
            'name' => 'Euro Cafe',
            'phone' => '9876543210',
            'email' => 'euro_' . uniqid() . '@example.com',
            'address' => '22 Rue St',
            'pincode' => '700001',
            'status' => 'ACTIVE',
            'currency_id' => $eur->id,
            'currency_code' => $eur->code,
            'currency_symbol' => $eur->symbol,
        ]);

        $user = new User();
        $user->name = 'Euro Owner';
        $user->email = 'euro_owner_' . uniqid() . '@example.com';
        $user->password = bcrypt('password');
        $user->restaurant_id = $restaurant->id;
        $user->role = 'admin';
        $user->save();

        $cat = new Category();
        $cat->restaurant_id = $restaurant->id;
        $cat->name = 'Pasta';
        $cat->status = 'A';
        $cat->save();

        $dish = new SubCategory();
        $dish->restaurant_id = $restaurant->id;
        $dish->category_id = $cat->id;
        $dish->user_id = $user->id;
        $dish->name = 'Alfredo';
        $dish->price = 15.00;
        $dish->food_type = 'VEG';
        $dish->status = 'A';
        $dish->save();

        $rapidRes = $this->actingAs($user)->get(route('rapid.bill'));
        $rapidRes->assertStatus(200);
        $rapidRes->assertSee('€15.00', false);
        $rapidRes->assertSee('window.RAPID_CURRENCY_SYMBOL = "\u20ac"', false);

        $order = OrderManage::create([
            'restaurant_id' => $restaurant->id,
            'order_id' => 'EUR-001',
            'customer_name' => 'Alice',
            'order_type' => 'TAKEAWAY',
            'total_amount' => 15.00,
            'taxable_amount' => 15.00,
            'grand_total' => 15.00,
            'amount_paid' => 15.00,
            'payment_status' => 'PAID',
            'order_status' => 'COMPLETED',
            'order_complete' => 'DONE',
        ]);

        OrderItems::create([
            'restaurant_id' => $restaurant->id,
            'order_id' => $order->id,
            'subcategory_id' => $dish->id,
            'quantity' => 1,
            'price' => 15.00,
            'discounted_price' => 15.00,
            'taxable_amount' => 15.00,
            'total_amount' => 15.00,
            'order_status' => 'DONE',
        ]);

        $invRes = $this->actingAs($user)->get(route('order.invoice', $order->id));
        $invRes->assertStatus(200);
        $invRes->assertSee('€15.00', false);
    }
}
