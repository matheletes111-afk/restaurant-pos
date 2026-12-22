<?php

namespace Tests\Feature;

use App\Models\DemoLead;
use App\Models\EuUsDemoLead;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShowingPlanRegionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_plan_create_and_edit_show_region_select_and_homepage_shows_only_ind_plans()
    {
        $sa = User::create([
            'name' => 'SA Region',
            'email' => 'sa_reg_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'SA',
            'role_type' => 'ADMIN',
        ]);

        $indPlan = Plan::create([
            'name' => 'IND Only Plan ' . uniqid(),
            'plan_type' => 'DOMESTIC',
            'showing_plan' => 'IND',
            'price' => 499,
            'duration_days' => 30,
            'billing_cycle' => 'monthly',
            'is_default_plan' => 'Y',
            'plan_status' => 'A',
            'is_delete' => 'N',
        ]);

        $euPlan = Plan::create([
            'name' => 'EU Only Plan ' . uniqid(),
            'plan_type' => 'INTERNATIONAL',
            'showing_plan' => 'EU',
            'price' => 19,
            'duration_days' => 30,
            'billing_cycle' => 'monthly',
            'is_default_plan' => 'Y',
            'plan_status' => 'A',
            'is_delete' => 'N',
        ]);

        $usPlan = Plan::create([
            'name' => 'US Only Plan ' . uniqid(),
            'plan_type' => 'INTERNATIONAL',
            'showing_plan' => 'US',
            'price' => 25,
            'duration_days' => 30,
            'billing_cycle' => 'monthly',
            'is_default_plan' => 'Y',
            'plan_status' => 'A',
            'is_delete' => 'N',
        ]);

        // Create & Edit pages show IND / EU / US options
        $this->actingAs($sa)
            ->get(route('plans.create'))
            ->assertStatus(200)
            ->assertSee('name="showing_plan"', false)
            ->assertSee('IND (India)')
            ->assertSee('EU (Europe)')
            ->assertSee('US (United States)');

        $this->actingAs($sa)
            ->get(route('plans.edit', $euPlan->id))
            ->assertStatus(200)
            ->assertSee('name="showing_plan"', false);

        // Homepage uses the EU/US design and links to /pricing, Terms, Privacy, and Indian contact details
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Bill&amp;Bite — Restaurant Growth Platform', false)
            ->assertSee('/pricing', false)
            ->assertSee('/book-demo', false)
            ->assertSee('+91 7001769472')
            ->assertSee('info@billnbite.com')
            ->assertSee('Siliguri, India')
            ->assertSee(route('terms.conditions'), false)
            ->assertSee(route('privacy.policy'), false);

        // Indian demo enquiry saves into demo_leads (Admin CRM)
        $this->postJson(route('book.demo'), [
            'full_name' => 'Aarav Sen',
            'restaurant_name' => 'Siliguri Spice',
            'phone_number' => '+91 7001769472',
            'city' => 'Siliguri',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('demo_leads', [
            'full_name' => 'Aarav Sen',
            'restaurant_name' => 'Siliguri Spice',
            'phone_number' => '+91 7001769472',
        ]);

        // /pricing shows ONLY IND plan, never EU or US
        $this->get('/pricing')
            ->assertStatus(200)
            ->assertSee($indPlan->name)
            ->assertDontSee($euPlan->name)
            ->assertDontSee($usPlan->name);
    }

    public function test_eu_us_landing_page_renders_successfully()
    {
        $this->get('/eu-us')
            ->assertStatus(200)
            ->assertSee('Bill&amp;Bite — Restaurant Growth Platform', false)
            ->assertSee('mobile-menu-toggle', false)
            ->assertSee('/eu-us/pricing', false)
            ->assertSee('/eu-us/book-demo', false);
    }

    public function test_eu_us_pricing_and_book_demo_pages_render_and_cross_link()
    {
        $this->get('/eu-us/pricing')
            ->assertStatus(200)
            ->assertSee('Subscription Pricing — Bill&amp;Bite Restaurant Growth Platform', false)
            ->assertSee('mobile-menu-toggle', false)
            ->assertSee('/eu-us', false)
            ->assertSee('/eu-us/book-demo', false);

        $this->get('/eu-us/book-demo')
            ->assertStatus(200)
            ->assertSee('Book a Demo — Bill&amp;Bite Restaurant Growth Platform', false)
            ->assertSee('mobile-menu-toggle', false)
            ->assertSee('/eu-us', false)
            ->assertSee('/eu-us/pricing', false);
    }

    public function test_eu_us_and_en_routes_filter_default_plans_by_region_with_welcome_card_design()
    {
        Plan::create([
            'name' => 'EU Default Growth',
            'plan_type' => 'paid',
            'showing_plan' => 'EU',
            'currency' => 'EUR',
            'price' => 49,
            'billing_cycle' => 'yearly',
            'duration_days' => 365,
            'category_number' => 25,
            'total_number_of_dishes' => 200,
            'total_number_of_table' => 40,
            'is_default_plan' => 'Y',
            'plan_status' => 'A',
            'is_delete' => 'N',
            'sort_order' => 1,
        ]);

        Plan::create([
            'name' => 'EU Non-Default Secret',
            'plan_type' => 'paid',
            'showing_plan' => 'EU',
            'currency' => 'EUR',
            'price' => 99,
            'billing_cycle' => 'yearly',
            'duration_days' => 365,
            'category_number' => 50,
            'total_number_of_dishes' => 500,
            'total_number_of_table' => 80,
            'is_default_plan' => 'N',
            'is_default_free' => 'N',
            'is_default_paid' => 'N',
            'plan_status' => 'A',
            'is_delete' => 'N',
            'sort_order' => 2,
        ]);

        Plan::create([
            'name' => 'IND Default Only',
            'plan_type' => 'paid',
            'showing_plan' => 'IND',
            'currency' => 'INR',
            'price' => 999,
            'billing_cycle' => 'yearly',
            'duration_days' => 365,
            'category_number' => 20,
            'total_number_of_dishes' => 150,
            'total_number_of_table' => 30,
            'is_default_plan' => 'Y',
            'plan_status' => 'A',
            'is_delete' => 'N',
            'sort_order' => 3,
        ]);

        // /eu and /en home + book-demo
        $this->get('/eu')->assertStatus(200)->assertSee('/eu/pricing', false)->assertSee('/eu/book-demo', false);
        $this->get('/en')->assertStatus(200)->assertSee('/en/pricing', false)->assertSee('/en/book-demo', false);
        $this->get('/us')->assertStatus(200)->assertSee('/us/pricing', false)->assertSee('/us/book-demo', false);
        $this->get('/eu/book-demo')->assertStatus(200)->assertSee('/eu/pricing', false);
        $this->get('/en/book-demo')->assertStatus(200)->assertSee('/en/pricing', false);
        $this->get('/us/book-demo')->assertStatus(200)->assertSee('/us/pricing', false);

        // /eu/pricing shows EU default plan with welcome card classes, hides non-default & IND plans
        $this->get('/eu/pricing')
            ->assertStatus(200)
            ->assertSee('plans-wrapper', false)
            ->assertSee('plan-card', false)
            ->assertSee('EU Default Growth')
            ->assertSee('Detailed Feature Comparison')
            ->assertDontSee('Basic (Mo / Yr)')
            ->assertDontSee('EU Non-Default Secret')
            ->assertDontSee('IND Default Only');

        // /us/pricing has no default US plan yet -> shows empty state, not EU or IND
        $this->get('/us/pricing')
            ->assertStatus(200)
            ->assertSee('No default plans are available for this region right now.')
            ->assertDontSee('Detailed Feature Comparison')
            ->assertDontSee('EU Default Growth')
            ->assertDontSee('IND Default Only');

        // Now add a US default plan and verify /us/pricing shows only US default plan
        Plan::create([
            'name' => 'US Default Starter',
            'plan_type' => 'paid',
            'showing_plan' => 'US',
            'currency' => 'USD',
            'price' => 59,
            'billing_cycle' => 'yearly',
            'duration_days' => 365,
            'category_number' => 30,
            'total_number_of_dishes' => 250,
            'total_number_of_table' => 50,
            'is_default_plan' => 'Y',
            'plan_status' => 'A',
            'is_delete' => 'N',
            'sort_order' => 1,
        ]);

        $this->get('/us/pricing')
            ->assertStatus(200)
            ->assertSee('US Default Starter')
            ->assertDontSee('EU Default Growth')
            ->assertDontSee('IND Default Only');
    }

    public function test_homepage_redirects_us_and_eu_ips_and_serves_normal_homepage_otherwise()
    {
        // Header-based country detection (Cloudflare / CDN)
        $this->withHeaders(['CF-IPCountry' => 'US'])
            ->get('/')
            ->assertRedirect('/us');

        $this->withHeaders(['CF-IPCountry' => 'DE'])
            ->get('/')
            ->assertRedirect('/eu');

        $this->withHeaders(['CF-IPCountry' => 'IN'])
            ->get('/')
            ->assertStatus(200);

        $this->flushHeaders();

        // Public IP lookup fallback
        Http::fake([
            'ip-api.com/json/8.8.8.8*' => Http::response([
                'status' => 'success',
                'countryCode' => 'US',
                'continentCode' => 'NA',
            ], 200),
            'ip-api.com/json/185.86.151.11*' => Http::response([
                'status' => 'success',
                'countryCode' => 'FR',
                'continentCode' => 'EU',
            ], 200),
            'ip-api.com/json/103.21.244.1*' => Http::response([
                'status' => 'success',
                'countryCode' => 'IN',
                'continentCode' => 'AS',
            ], 200),
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
            ->get('/')
            ->assertRedirect('/us');

        $this->withServerVariables(['REMOTE_ADDR' => '185.86.151.11'])
            ->get('/')
            ->assertRedirect('/eu');

        $this->withServerVariables(['REMOTE_ADDR' => '103.21.244.1'])
            ->get('/')
            ->assertStatus(200);
    }

    public function test_us_and_eu_demo_enquiries_save_to_eu_us_demo_leads_with_region()
    {
        $usResponse = $this->postJson('/us/book-demo', [
            'full_name' => 'John Carter',
            'restaurant_name' => 'Liberty Grill',
            'phone_number' => '+1 555 234 5678',
            'city' => 'Austin',
            'outlet_format' => 'Fine Dining / Casual Restaurant',
            'interested_plan' => 'Standard (Most Popular — ₹799/mo)',
            'notes' => 'Need multi-outlet inventory walkthrough.',
        ]);

        $usResponse->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('eu_us_demo_leads', [
            'region' => 'US',
            'full_name' => 'John Carter',
            'restaurant_name' => 'Liberty Grill',
            'phone_number' => '+1 555 234 5678',
            'city' => 'Austin',
            'outlet_format' => 'Fine Dining / Casual Restaurant',
            'interested_plan' => 'Standard (Most Popular — ₹799/mo)',
            'notes' => 'Need multi-outlet inventory walkthrough.',
            'status' => 'Contacted',
        ]);

        $euResponse = $this->postJson('/eu/book-demo', [
            'full_name' => 'Elena Rossi',
            'restaurant_name' => 'Trattoria Roma',
            'phone_number' => '+39 06 1234567',
            'city' => 'Rome',
            'outlet_format' => 'Café / Bakery / QSR',
            'interested_plan' => 'Premium (₹1,199/mo)',
            'notes' => 'QR ordering demo please.',
        ]);

        $euResponse->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('eu_us_demo_leads', [
            'region' => 'EU',
            'full_name' => 'Elena Rossi',
            'restaurant_name' => 'Trattoria Roma',
            'city' => 'Rome',
            'status' => 'Contacted',
        ]);

        $this->assertSame(0, DemoLead::whereIn('full_name', ['John Carter', 'Elena Rossi'])->count());
        $this->assertSame(2, EuUsDemoLead::whereIn('full_name', ['John Carter', 'Elena Rossi'])->count());

        $superAdmin = User::where('id', 1)->first() ?? User::factory()->create(['role' => 'SA']);

        $this->actingAs($superAdmin)
            ->get('/admin/eu-us-leads')
            ->assertStatus(200)
            ->assertSee('US / EU CRM')
            ->assertSee('US / EU Leads')
            ->assertSee('John Carter')
            ->assertSee('Elena Rossi');

        $this->actingAs($superAdmin)
            ->get('/admin/eu-us-leads?region=US')
            ->assertStatus(200)
            ->assertSee('John Carter')
            ->assertDontSee('Elena Rossi');

        $usLead = EuUsDemoLead::where('full_name', 'John Carter')->firstOrFail();
        $this->actingAs($superAdmin)
            ->get('/admin/eu-us-leads/' . $usLead->id)
            ->assertStatus(200)
            ->assertSee('John Carter')
            ->assertSee('US / EU CRM');

        $this->actingAs($superAdmin)
            ->get('/admin/crm')
            ->assertStatus(200)
            ->assertSee('Admin CRM');
    }
}
