<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Plan;
use App\Models\RestaurantMaster;
use App\Models\Subscription;
use App\Models\Payment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;

class SubscriptionBillingGstTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeEnv(?string $gstin = null): array
    {
        $user = new User();
        $user->name = 'Test Owner';
        $user->email = 'subgst_' . uniqid() . '@example.com';
        $user->phone = '9876543210';
        $user->password = bcrypt('password');
        $user->role = 'admin';
        $user->save();

        $restaurant = RestaurantMaster::create([
            'name' => 'Royal Spice Pvt Ltd',
            'phone' => '9876543210',
            'email' => $user->email,
            'address' => '45 MG Road',
            'pincode' => '400001',
            'gstin' => $gstin,
            'owner_id' => $user->id,
            'status' => 'ACTIVE',
        ]);

        $user->restaurant_id = $restaurant->id;
        $user->save();

        $freePlan = new Plan();
        $freePlan->name = 'Starter Free ' . uniqid();
        $freePlan->price = 0;
        $freePlan->duration_days = 14;
        $freePlan->billing_cycle = 'monthly';
        $freePlan->is_delete = 'N';
        $freePlan->save();

        $paidPlan = new Plan();
        $paidPlan->name = 'Pro Plan ' . uniqid();
        $paidPlan->price = 999;
        $paidPlan->duration_days = 365;
        $paidPlan->billing_cycle = 'yearly';
        $paidPlan->is_delete = 'N';
        $paidPlan->save();

        return compact('user', 'restaurant', 'freePlan', 'paidPlan');
    }

    public function test_checkout_prefills_and_auto_checks_gst_when_restaurant_has_gstin()
    {
        $env = $this->makeEnv('27ABCDE1234F1Z5');

        $res = $this->actingAs($env['user'])->get(route('admin.subscriptions.create', $env['paidPlan']->id));
        $res->assertStatus(200);
        $res->assertSee('Do you have a GST?', false);
        $res->assertSee('id="checkout_has_gst_checkbox" value="1" checked', false);
        $res->assertSee('value="Royal Spice Pvt Ltd"', false);
        $res->assertSee('45 MG Road, 400001', false);
        $res->assertSee('value="27ABCDE1234F1Z5"', false);
    }

    public function test_checkout_leaves_gst_unchecked_when_restaurant_has_no_gstin()
    {
        $env = $this->makeEnv(null);

        $res = $this->actingAs($env['user'])->get(route('admin.subscriptions.create', $env['paidPlan']->id));
        $res->assertStatus(200);
        $res->assertSee('Do you have a GST?', false);
        $res->assertDontSee('id="checkout_has_gst_checkbox" value="1" checked', false);
        $res->assertSee('display: none', false);
    }

    public function test_store_validates_gst_fields_only_when_checked()
    {
        $env = $this->makeEnv(null);

        // Checked without filling required fields -> fails validation
        $failRes = $this->actingAs($env['user'])
            ->from(route('admin.subscriptions.create', $env['freePlan']->id))
            ->post(route('admin.subscriptions.store', $env['freePlan']->id), [
                'plan_id' => $env['freePlan']->id,
                'has_gst' => '1',
            ]);
        $failRes->assertSessionHasErrors(['billing_company_name', 'billing_company_details', 'billing_gst_number']);

        // Unchecked -> proceeds cleanly without GST fields
        $okRes = $this->actingAs($env['user'])->post(route('admin.subscriptions.store', $env['freePlan']->id), [
            'plan_id' => $env['freePlan']->id,
        ]);
        $okRes->assertRedirect(route('admin.subscriptions.index'));

        $sub = Subscription::where('user_id', $env['restaurant']->id)->latest('id')->first();
        $this->assertNotNull($sub);
        $this->assertFalse((bool) $sub->has_gst);
        $this->assertNull($sub->billing_company_name);
        $this->assertNull($sub->billing_gst_number);
    }

    public function test_each_subscription_and_upgrade_keeps_its_own_billing_gst_snapshot()
    {
        Mail::fake();
        $env = $this->makeEnv('27OLDGST1111A1Z1');

        // 1st subscription (free plan) with edited GST details
        $res1 = $this->actingAs($env['user'])->post(route('admin.subscriptions.store', $env['freePlan']->id), [
            'plan_id' => $env['freePlan']->id,
            'has_gst' => '1',
            'billing_company_name' => 'First Co LLP',
            'billing_company_details' => '11 First Lane, Mumbai',
            'billing_gst_number' => '27first1111a1z1',
        ]);
        $res1->assertRedirect(route('admin.subscriptions.index'));

        $sub1 = Subscription::where('user_id', $env['restaurant']->id)->latest('id')->first();
        $this->assertTrue((bool) $sub1->has_gst);
        $this->assertEquals('First Co LLP', $sub1->billing_company_name);
        $this->assertEquals('11 First Lane, Mumbai', $sub1->billing_company_details);
        $this->assertEquals('27FIRST1111A1Z1', $sub1->billing_gst_number);

        // 2nd subscription (upgrade via paymentSuccess) with DIFFERENT GST details
        $orderId = 'order_upg_' . uniqid();
        $paymentId = 'pay_upg_' . uniqid();
        $secret = config('services.razorpay.key_secret') ?: 'test_secret';
        config(['services.razorpay.key_secret' => $secret]);
        $signature = hash_hmac('sha256', $orderId . '|' . $paymentId, $secret);

        Payment::create([
            'user_id' => $env['restaurant']->id,
            'plan_id' => $env['paidPlan']->id,
            'razorpay_order_id' => $orderId,
            'amount' => 999,
            'currency' => 'INR',
            'status' => 'pending',
            'description' => 'Upgrade test',
        ]);

        $res2 = $this->actingAs($env['user'])
            ->withSession([
                'razorpay_order_id' => $orderId,
                'is_one_time' => true,
                'plan_id' => $env['paidPlan']->id,
                'user_id' => $env['restaurant']->id,
                'existing_subscription_id' => $sub1->id,
                'billing_gst_data' => [
                    'has_gst' => true,
                    'billing_company_name' => 'Upgraded Holdings Pvt Ltd',
                    'billing_company_details' => '99 Corporate Tower, Delhi',
                    'billing_gst_number' => '07UPGRD9999Z9Z9',
                ],
            ])
            ->postJson(route('admin.subscriptions.payment.success'), [
                'razorpay_payment_id' => $paymentId,
                'razorpay_order_id' => $orderId,
                'razorpay_signature' => $signature,
                'plan_id' => $env['paidPlan']->id,
                'user_id' => $env['restaurant']->id,
            ]);

        $res2->assertStatus(200);
        $res2->assertJson(['success' => true]);

        $sub1->refresh();
        $sub2 = Subscription::where('user_id', $env['restaurant']->id)->where('id', '!=', $sub1->id)->latest('id')->first();
        $this->assertNotNull($sub2);

        // First subscription retains its original GST snapshot
        $this->assertEquals('First Co LLP', $sub1->billing_company_name);
        $this->assertEquals('27FIRST1111A1Z1', $sub1->billing_gst_number);

        // Upgraded subscription stores the new GST snapshot
        $this->assertTrue((bool) $sub2->has_gst);
        $this->assertEquals('Upgraded Holdings Pvt Ltd', $sub2->billing_company_name);
        $this->assertEquals('99 Corporate Tower, Delhi', $sub2->billing_company_details);
        $this->assertEquals('07UPGRD9999Z9Z9', $sub2->billing_gst_number);
    }
}
