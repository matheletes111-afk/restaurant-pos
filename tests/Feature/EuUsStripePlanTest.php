<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\PlanHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EuUsStripePlanTest extends TestCase
{
    use DatabaseTransactions;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name' => 'SA Stripe',
            'email' => 'sa_stripe_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'SA',
            'role_type' => 'ADMIN',
        ]);
    }

    public function test_eu_us_plan_index_and_create_pages_render()
    {
        $sa = $this->createSuperAdmin();

        $this->actingAs($sa)
            ->get(route('eu-us-plans.index'))
            ->assertStatus(200)
            ->assertSee('EU / US Plan Master')
            ->assertSee('Stripe Price ID');

        $this->actingAs($sa)
            ->get(route('eu-us-plans.create'))
            ->assertStatus(200)
            ->assertSee('Create EU / US Plan')
            ->assertSee('EU (Europe)')
            ->assertSee('US (United States)');
    }

    public function test_creating_paid_eu_plan_saves_in_plans_table_with_stripe_ids_and_history()
    {
        $sa = $this->createSuperAdmin();

        Http::fake([
            'https://api.stripe.com/v1/products' => Http::response(['id' => 'prod_test_123'], 200),
            'https://api.stripe.com/v1/prices' => Http::response(['id' => 'price_test_456'], 200),
        ]);

        $response = $this->actingAs($sa)->post(route('eu-us-plans.store'), [
            'name' => 'EU Pro Stripe',
            'showing_plan' => 'EU',
            'currency' => 'EUR',
            'price' => 49.00,
            'billing_cycle' => 'monthly',
            'duration_days' => 30,
            'description' => 'EU Monthly Plan',
            'is_default_plan' => 'Y',
            'category_number' => 20,
            'total_number_of_dishes' => 200,
            'total_number_of_table' => 30,
        ]);

        $response->assertRedirect(route('eu-us-plans.index'));

        $plan = Plan::where('name', 'EU Pro Stripe')->first();
        $this->assertNotNull($plan);
        $this->assertSame('EU', $plan->showing_plan);
        $this->assertSame('stripe', $plan->payment_gateway);
        $this->assertSame('EUR', $plan->currency);
        $this->assertNull($plan->razorpay_plan_id);
        $this->assertSame('prod_test_123', $plan->stripe_product_id);
        $this->assertSame('price_test_456', $plan->stripe_price_id);
        $this->assertSame(30, (int) $plan->duration_days);

        $history = PlanHistory::where('plan_id', $plan->id)->first();
        $this->assertNotNull($history);
        $this->assertSame('C', $history->status);
        $this->assertSame('stripe', $history->payment_gateway);
        $this->assertSame('price_test_456', $history->stripe_price_id);

        // Verify /eu/pricing displays this default EU plan from the same plans table
        $this->get('/eu/pricing')
            ->assertStatus(200)
            ->assertSee('EU Pro Stripe');
    }

    public function test_updating_us_plan_price_creates_new_stripe_price_and_archives_old()
    {
        $sa = $this->createSuperAdmin();

        $plan = Plan::create([
            'name' => 'US Growth Stripe',
            'plan_type' => 'INTERNATIONAL',
            'showing_plan' => 'US',
            'payment_gateway' => 'stripe',
            'currency' => 'USD',
            'price' => 29.00,
            'billing_cycle' => 'monthly',
            'duration_days' => 30,
            'stripe_product_id' => 'prod_existing_1',
            'stripe_price_id' => 'price_old_1',
            'is_default_plan' => 'Y',
            'plan_status' => 'A',
            'is_delete' => 'N',
        ]);

        Http::fake([
            'https://api.stripe.com/v1/prices' => Http::response(['id' => 'price_new_2'], 200),
            'https://api.stripe.com/v1/prices/price_old_1' => Http::response(['id' => 'price_old_1', 'active' => false], 200),
        ]);

        $response = $this->actingAs($sa)->put(route('eu-us-plans.update', $plan->id), [
            'name' => 'US Growth Stripe',
            'showing_plan' => 'US',
            'currency' => 'USD',
            'price' => 39.00,
            'billing_cycle' => 'monthly',
            'duration_days' => 30,
            'description' => 'Updated US Monthly Plan',
        ]);

        $response->assertRedirect(route('eu-us-plans.index'));

        $plan->refresh();
        $this->assertSame('price_new_2', $plan->stripe_price_id);
        $this->assertSame('39.00', number_format((float) $plan->price, 2, '.', ''));

        $this->get('/us/pricing')
            ->assertStatus(200)
            ->assertSee('US Growth Stripe');
    }
}
