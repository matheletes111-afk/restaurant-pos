<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\RestaurantMaster;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class SubscriptionPaymentSyncTest extends TestCase
{
    use DatabaseTransactions;

    public function test_payment_captured_webhook_updates_pending_payment_by_order_or_subscription_id_and_activates_subscription()
    {
        Config::set('services.razorpay.webhook_secret', '');

        $restaurant = RestaurantMaster::create([
            'name' => 'Webhook Test Rest ' . uniqid(),
            'email' => 'wh_' . uniqid() . '@example.com',
            'phone' => '9876543210',
            'address' => 'Test St',
        ]);

        $plan = Plan::create([
            'name' => 'Pro Plan ' . uniqid(),
            'price' => 499,
            'duration_days' => 30,
            'billing_cycle' => 'monthly',
            'plan_status' => 'A',
            'is_delete' => 'N',
            'razorpay_plan_id' => 'plan_test_' . uniqid(),
        ]);

        // Pending payment created before checkout (razorpay_payment_id is null)
        $pending = Payment::create([
            'user_id' => $restaurant->id,
            'plan_id' => $plan->id,
            'razorpay_order_id' => 'sub_pending_' . uniqid(),
            'razorpay_payment_id' => null,
            'amount' => 499.00,
            'currency' => 'INR',
            'status' => 'pending',
        ]);

        $payload = [
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_captured_999',
                        'order_id' => 'order_rzp_999',
                        'subscription_id' => $pending->razorpay_order_id,
                        'amount' => 49900,
                        'currency' => 'INR',
                        'method' => 'upi',
                    ],
                ],
            ],
        ];

        $this->postJson(route('razorpay.webhook'), $payload)
            ->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $pending->refresh();
        $this->assertEquals('success', $pending->status);
        $this->assertEquals('pay_captured_999', $pending->razorpay_payment_id);
        $this->assertEquals('upi', $pending->payment_method);
        $this->assertNotNull($pending->subscription_id);

        $sub = Subscription::findOrFail($pending->subscription_id);
        $this->assertEquals('active', $sub->status);
        $this->assertEquals($restaurant->id, $sub->user_id);
        $this->assertEquals($plan->id, $sub->plan_id);
    }
}
