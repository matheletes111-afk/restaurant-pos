<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\RestaurantMaster;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PlanStaffLimitAndHrmTest extends TestCase
{
    use DatabaseTransactions;

    protected function createRestaurantWithPlan(?int $maxStaffCount, string $hrmEnabled = 'Y'): array
    {
        $restaurant = RestaurantMaster::create([
            'name' => 'PlanLimit Rest ' . uniqid(),
            'email' => 'planlim_' . uniqid() . '@example.com',
            'phone' => '9876543210',
            'address' => 'Test St',
            'pincode' => '560001',
        ]);

        $plan = Plan::create([
            'name' => 'Custom Plan ' . uniqid(),
            'price' => 499,
            'duration_days' => 30,
            'billing_cycle' => 'monthly',
            'plan_status' => 'A',
            'is_delete' => 'N',
            'max_staff_count' => $maxStaffCount,
            'hrm_management_checkbox' => $hrmEnabled,
        ]);

        Subscription::create([
            'user_id' => $restaurant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'start_date' => now()->subDay(),
            'end_date' => now()->addMonth(),
        ]);

        $owner = User::create([
            'name' => 'Rest Owner',
            'email' => 'owner_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'phone' => '9876543210',
            'restaurant_id' => $restaurant->id,
            'role' => 'RES',
            'role_type' => 'ADMIN',
        ]);

        $restaurant->update(['owner_id' => $owner->id]);

        return compact('restaurant', 'plan', 'owner');
    }

    public function test_staff_count_limit_enforced_when_set_and_unlimited_when_null()
    {
        // 1. Limit = 2
        $ctx = $this->createRestaurantWithPlan(2, 'Y');

        for ($i = 1; $i <= 2; $i++) {
            $this->actingAs($ctx['owner'])
                ->post(route('restaurant.staff.insert'), [
                    'name' => "Staff {$i}",
                    'email' => "staff_{$i}_" . uniqid() . '@example.com',
                    'phone' => '987650000' . $i,
                    'role_type' => 'WAITER',
                    'password' => 'secret123',
                ])
                ->assertRedirect();
        }

        // 3rd staff must be blocked
        $this->actingAs($ctx['owner'])
            ->post(route('restaurant.staff.insert'), [
                'name' => 'Staff 3 Blocked',
                'email' => 'staff_3_' . uniqid() . '@example.com',
                'phone' => '9876500003',
                'role_type' => 'WAITER',
                'password' => 'secret123',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $countLimited = User::where('restaurant_id', $ctx['restaurant']->id)
            ->where('role_type', '!=', 'ADMIN')
            ->where('status', '!=', 'D')
            ->count();
        $this->assertEquals(2, $countLimited);

        // 2. Null limit => unlimited
        $ctxUnlimited = $this->createRestaurantWithPlan(null, 'Y');
        for ($i = 1; $i <= 3; $i++) {
            $this->actingAs($ctxUnlimited['owner'])
                ->post(route('restaurant.staff.insert'), [
                    'name' => "Unlimited {$i}",
                    'email' => "unlim_{$i}_" . uniqid() . '@example.com',
                    'phone' => '987660000' . $i,
                    'role_type' => 'WAITER',
                    'password' => 'secret123',
                ])
                ->assertRedirect();
        }

        $countUnlimited = User::where('restaurant_id', $ctxUnlimited['restaurant']->id)
            ->where('role_type', '!=', 'ADMIN')
            ->where('status', '!=', 'D')
            ->count();
        $this->assertEquals(3, $countUnlimited);
    }

    public function test_hrm_disabled_plan_hides_menus_staff_actions_and_dashboard_hrm()
    {
        $ctx = $this->createRestaurantWithPlan(5, 'N');
        $this->assertFalse($ctx['owner']->hasHrmAccess());

        $staff = User::create([
            'name' => 'Waiter One',
            'email' => 'waiter_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'phone' => '9876543200',
            'restaurant_id' => $ctx['restaurant']->id,
            'role' => 'RES',
            'role_type' => 'WAITER',
            'permissions' => [],
        ]);

        // Staff management page hides Operations HRM button & Admin HRM / User HRM / Attendance Report sidebar links
        $this->actingAs($ctx['owner'])
            ->get(route('restaurant.staff.index'))
            ->assertStatus(200)
            ->assertDontSee('Admin HRM')
            ->assertDontSee('User HRM')
            ->assertDontSee('Attendance Report')
            ->assertDontSee('Operation Type (Salary Management)')
            ->assertDontSee('Daily Attendance');

        // Direct HRM operations page returns 403
        $this->actingAs($ctx['owner'])
            ->get(route('restaurant.staff.operations', $staff->id))
            ->assertStatus(403);

        // Staff welcome dashboard hides HRM cards when HRM disabled
        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertDontSee('Open Attendance')
            ->assertDontSee('Apply / View Leaves')
            ->assertDontSee('View My Salary');
    }
}
