<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\RestaurantMaster;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StripeSubscriptionFlowTest extends TestCase
{
    use DatabaseTransactions;

    private function createRestaurantOwner(string $region = 'EU'): array
    {
        $owner = User::create([
            'name' => 'Owner ' . $region,
            'email' => 'owner_' . strtolower($region) . '_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'role_type' => 'USER',
        ]);

        $restaurant = RestaurantMaster::create([
            'name' => 'Bistro ' . $region,
            'region' => $region,
            'owner_id' => $owner->id,
            'status' => 'A',
        ]);

        $owner->restaurant_id = $restaurant->id;
        $owner->save();

        return [$owner, $restaurant];
    }

    public function test_restaurant_plans_page_filters_by_restaurant_region()
    {
        [$euOwner] = $this->createRestaurantOwner('EU');

        $euPlan = Plan::create([
            'name' => 'EU Starter ' . uniqid(),
            'plan_type' => 'INTERNATIONAL',
            'showing_plan' => 'EU',
            'payment_gateway' => 'stripe',
            'currency' => 'EUR',
            'price' => 29.00,
            'billing_cycle' => 'monthly',
            'duration_days' => 30,
            'stripe_price_id' => 'price_eu_1',
            'is_default_plan' => 'Y',
            'plan_status' => 'A',
            'is_delete' => 'N',
        ]);

        $usPlan = Plan::create([
            'name' => 'US Starter ' . uniqid(),
            'plan_type' => 'INTERNATIONAL',
            'showing_plan' => 'US',
            'payment_gateway' => 'stripe',
            'currency' => 'USD',
            'price' => 35.00,
            'billing_cycle' => 'monthly',
            'duration_days' => 30,
            'stripe_price_id' => 'price_us_1',
            'is_default_plan' => 'Y',
            'plan_status' => 'A',
            'is_delete' => 'N',
        ]);

        $this->actingAs($euOwner)
            ->get(route('restaurant.plans'))
            ->assertStatus(200)
            ->assertSee($euPlan->name)
            ->assertDontSee($usPlan->name);
    }

    public function test_first_time_stripe_subscription_checkout_and_activation()
    {
        [$euOwner, $restaurant] = $this->createRestaurantOwner('EU');

        $plan = Plan::create([
            'name' => 'EU Pro Autopay',
            'plan_type' => 'INTERNATIONAL',
            'showing_plan' => 'EU',
            'payment_gateway' => 'stripe',
            'currency' => 'EUR',
            'price' => 49.00,
            'billing_cycle' => 'monthly',
            'duration_days' => 30,
            'stripe_product_id' => 'prod_eu_1',
            'stripe_price_id' => 'price_eu_pro_1',
            'is_default_plan' => 'Y',
            'plan_status' => 'A',
            'is_delete' => 'N',
        ]);

        Http::fake([
            'https://api.stripe.com/v1/customers' => Http::response(['id' => 'cus_eu_123'], 200),
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_first_1',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_first_1',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_test_first_1*' => Http::response([
                'id' => 'cs_test_first_1',
                'mode' => 'subscription',
                'payment_status' => 'paid',
                'customer' => 'cus_eu_123',
                'metadata' => [
                    'restaurant_id' => (string) $restaurant->id,
                    'plan_id' => (string) $plan->id,
                ],
                'subscription' => [
                    'id' => 'sub_stripe_1',
                    'customer' => 'cus_eu_123',
                    'current_period_start' => now()->timestamp,
                    'current_period_end' => now()->addDays(30)->timestamp,
                    'latest_invoice' => [
                        'id' => 'in_first_1',
                        'payment_intent' => ['id' => 'pi_first_1'],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($euOwner)->post(route('admin.subscriptions.store', $plan->id), [
            'plan_id' => $plan->id,
        ]);

        $response->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_first_1');

        $restaurant->refresh();
        $this->assertSame('cus_eu_123', $restaurant->stripe_customer_id);

        $successResponse = $this->actingAs($euOwner)->get(route('admin.subscriptions.stripe.success', [
            'session_id' => 'cs_test_first_1',
        ]));

        $sub = Subscription::where('stripe_subscription_id', 'sub_stripe_1')->first();
        $this->assertNotNull($sub);
        $this->assertSame('stripe', $sub->payment_gateway);
        $this->assertSame('active', $sub->status);
        $this->assertTrue((bool) $sub->auto_renew);

        $successResponse->assertRedirect(route('admin.subscriptions.index'));

        $payment = Payment::where('subscription_id', $sub->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame('success', $payment->status);
        $this->assertSame('pi_first_1', $payment->stripe_payment_intent_id);
        $this->assertSame('in_first_1', $payment->stripe_invoice_id);
    }

    public function test_stripe_upgrade_cancels_old_subscription_and_issues_prorated_refund()
    {
        [$usOwner, $restaurant] = $this->createRestaurantOwner('US');
        $restaurant->update(['stripe_customer_id' => 'cus_us_1']);

        $oldPlan = Plan::create([
            'name' => 'US Basic',
            'plan_type' => 'INTERNATIONAL',
            'showing_plan' => 'US',
            'payment_gateway' => 'stripe',
            'currency' => 'USD',
            'price' => 30.00,
            'billing_cycle' => 'monthly',
            'duration_days' => 30,
            'stripe_price_id' => 'price_us_basic',
            'plan_status' => 'A',
            'is_delete' => 'N',
        ]);

        $newPlan = Plan::create([
            'name' => 'US Enterprise',
            'plan_type' => 'INTERNATIONAL',
            'showing_plan' => 'US',
            'payment_gateway' => 'stripe',
            'currency' => 'USD',
            'price' => 99.00,
            'billing_cycle' => 'monthly',
            'duration_days' => 30,
            'stripe_price_id' => 'price_us_ent',
            'plan_status' => 'A',
            'is_delete' => 'N',
        ]);

        $oldSub = Subscription::create([
            'user_id' => $restaurant->id,
            'plan_id' => $oldPlan->id,
            'payment_gateway' => 'stripe',
            'stripe_subscription_id' => 'sub_old_us_1',
            'stripe_customer_id' => 'cus_us_1',
            'stripe_price_id' => 'price_us_basic',
            'status' => 'active',
            'start_date' => now()->subDays(10),
            'end_date' => now()->addDays(20),
            'renewal_date' => now()->addDays(20),
            'auto_renew' => 1,
        ]);

        $oldPayment = Payment::create([
            'subscription_id' => $oldSub->id,
            'user_id' => $restaurant->id,
            'plan_id' => $oldPlan->id,
            'payment_gateway' => 'stripe',
            'stripe_payment_intent_id' => 'pi_old_us_1',
            'amount' => 30.00,
            'currency' => 'USD',
            'status' => 'success',
        ]);

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_upg_1',
                'url' => 'https://checkout.stripe.com/c/pay/cs_upg_1',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_upg_1*' => Http::response([
                'id' => 'cs_upg_1',
                'mode' => 'subscription',
                'payment_status' => 'paid',
                'customer' => 'cus_us_1',
                'metadata' => [
                    'restaurant_id' => (string) $restaurant->id,
                    'plan_id' => (string) $newPlan->id,
                    'existing_subscription_id' => (string) $oldSub->id,
                    'refund_amount' => '20.00',
                ],
                'subscription' => [
                    'id' => 'sub_new_us_2',
                    'customer' => 'cus_us_1',
                    'current_period_start' => now()->timestamp,
                    'current_period_end' => now()->addDays(30)->timestamp,
                    'latest_invoice' => [
                        'id' => 'in_upg_2',
                        'payment_intent' => ['id' => 'pi_upg_2'],
                    ],
                ],
            ], 200),
            'https://api.stripe.com/v1/subscriptions/sub_old_us_1' => Http::response(['id' => 'sub_old_us_1', 'status' => 'canceled'], 200),
            'https://api.stripe.com/v1/refunds' => Http::response(['id' => 're_prorated_1', 'status' => 'succeeded'], 200),
        ]);

        $this->actingAs($usOwner)->post(route('admin.subscriptions.store', $newPlan->id), [
            'plan_id' => $newPlan->id,
        ])->assertRedirect('https://checkout.stripe.com/c/pay/cs_upg_1');

        $this->actingAs($usOwner)->get(route('admin.subscriptions.stripe.success', ['session_id' => 'cs_upg_1']));

        $oldSub->refresh();
        $oldPayment->refresh();
        $this->assertSame('expired', $oldSub->status);
        $this->assertFalse((bool) $oldSub->auto_renew);
        $this->assertSame('20.00', number_format((float) $oldPayment->refund_amount, 2, '.', ''));

        $newSub = Subscription::where('stripe_subscription_id', 'sub_new_us_2')->first();
        $this->assertNotNull($newSub);
        $this->assertSame('active', $newSub->status);
        $this->assertSame($newPlan->id, $newSub->plan_id);
    }

    public function test_toggle_auto_renew_and_webhook_renewal_extend_subscription()
    {
        [$euOwner, $restaurant] = $this->createRestaurantOwner('EU');

        $plan = Plan::create([
            'name' => 'EU Renewal Plan',
            'plan_type' => 'INTERNATIONAL',
            'showing_plan' => 'EU',
            'payment_gateway' => 'stripe',
            'currency' => 'EUR',
            'price' => 49.00,
            'billing_cycle' => 'monthly',
            'duration_days' => 30,
            'stripe_price_id' => 'price_eu_ren',
            'plan_status' => 'A',
            'is_delete' => 'N',
        ]);

        $sub = Subscription::create([
            'user_id' => $restaurant->id,
            'plan_id' => $plan->id,
            'payment_gateway' => 'stripe',
            'stripe_subscription_id' => 'sub_ren_1',
            'stripe_customer_id' => 'cus_ren_1',
            'status' => 'active',
            'start_date' => now()->subDays(30),
            'end_date' => now(),
            'renewal_date' => now(),
            'auto_renew' => 1,
        ]);

        Http::fake([
            'https://api.stripe.com/v1/subscriptions/sub_ren_1' => Http::response(['id' => 'sub_ren_1', 'cancel_at_period_end' => true], 200),
        ]);

        $this->actingAs($euOwner)
            ->postJson(route('admin.subscriptions.toggleAutoRenew', $sub->id))
            ->assertStatus(200)
            ->assertJson(['success' => true, 'auto_renew' => 0]);

        $sub->refresh();
        $this->assertFalse((bool) $sub->auto_renew);

        // Now simulate automatic renewal invoice.paid webhook
        $newPeriodEnd = now()->addDays(30)->timestamp;
        $payload = json_encode([
            'type' => 'invoice.paid',
            'data' => [
                'object' => [
                    'id' => 'in_auto_2',
                    'subscription' => 'sub_ren_1',
                    'payment_intent' => 'pi_auto_2',
                    'amount_paid' => 4900,
                    'currency' => 'eur',
                    'lines' => [
                        'data' => [
                            ['period' => ['end' => $newPeriodEnd]],
                        ],
                    ],
                ],
            ],
        ]);

        config(['services.stripe.webhook_secret' => 'whsec_test_123']);
        $ts = time();
        $sig = 't=' . $ts . ',v1=' . hash_hmac('sha256', $ts . '.' . $payload, 'whsec_test_123');

        $this->call('POST', route('stripe.webhook'), [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => $sig,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertStatus(200);

        $renewalPayment = Payment::where('stripe_invoice_id', 'in_auto_2')->first();
        $this->assertNotNull($renewalPayment);
        $this->assertSame('success', $renewalPayment->status);
        $this->assertSame('49.00', number_format((float) $renewalPayment->amount, 2, '.', ''));

        // Toggle AutoPay back ON (0 -> 1)
        Http::fake([
            'https://api.stripe.com/v1/subscriptions/sub_ren_1' => Http::response(['id' => 'sub_ren_1', 'cancel_at_period_end' => false], 200),
        ]);

        $this->actingAs($euOwner)
            ->postJson(route('admin.subscriptions.toggleAutoRenew', $sub->id))
            ->assertStatus(200)
            ->assertJson(['success' => true, 'auto_renew' => 1]);

        $sub->refresh();
        $this->assertTrue((bool) $sub->auto_renew);

        // Verify Billing Portal redirect for Change Payment Method
        Http::fake([
            'https://api.stripe.com/v1/billing_portal/sessions' => Http::response(['url' => 'https://billing.stripe.com/p/session/test_portal'], 200),
        ]);

        $this->actingAs($euOwner)
            ->get(route('admin.subscriptions.changePaymentMethod', $sub->id))
            ->assertRedirect('https://billing.stripe.com/p/session/test_portal');

        // Verify subscription details modal JSON returns Stripe IDs
        $this->actingAs($euOwner)
            ->getJson(route('admin.subscriptions.show', $sub->id))
            ->assertStatus(200)
            ->assertJsonPath('data.payment_gateway', 'stripe')
            ->assertJsonPath('data.stripe_subscription_id', 'sub_ren_1');

        // Verify cancel subscription calls Stripe DELETE and marks cancelled
        Http::fake([
            'https://api.stripe.com/v1/subscriptions/sub_ren_1' => Http::response(['id' => 'sub_ren_1', 'status' => 'canceled'], 200),
        ]);

        $this->actingAs($euOwner)
            ->delete(route('admin.subscriptions.cancel', $sub->id))
            ->assertRedirect(route('admin.subscriptions.index'));

        $sub->refresh();
        $this->assertSame('cancelled', $sub->status);
        $this->assertFalse((bool) $sub->auto_renew);
    }
}
