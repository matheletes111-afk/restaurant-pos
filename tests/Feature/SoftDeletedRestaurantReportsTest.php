<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\RestaurantMaster;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SoftDeletedRestaurantReportsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_soft_deleted_restaurant_is_kept_in_db_and_hidden_from_gst_report_and_payment_history()
    {
        $sa = User::create([
            'name' => 'Super Admin',
            'email' => 'sa_del_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'role' => 'SA',
            'role_type' => 'ADMIN',
        ]);

        $plan = Plan::create([
            'name' => 'Gold Plan ' . uniqid(),
            'price' => 1180,
            'gst_percentage' => 18,
            'duration_days' => 30,
            'billing_cycle' => 'monthly',
            'plan_status' => 'A',
            'is_delete' => 'N',
        ]);

        $activeRest = RestaurantMaster::create([
            'name' => 'Active Bistro ' . uniqid(),
            'email' => 'active_' . uniqid() . '@example.com',
            'phone' => '9876543211',
            'address' => 'Active Rd',
            'pincode' => '560001',
            'status' => 'A',
        ]);

        $deletedRest = RestaurantMaster::create([
            'name' => 'Deleted Bistro ' . uniqid(),
            'email' => 'deleted_' . uniqid() . '@example.com',
            'phone' => '9876543222',
            'address' => 'Deleted Rd',
            'pincode' => '560002',
            'status' => 'A',
        ]);

        $subActive = Subscription::create([
            'user_id' => $activeRest->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'start_date' => now()->subDay(),
            'end_date' => now()->addMonth(),
            'has_gst' => true,
            'billing_company_name' => 'Active Co ' . uniqid(),
            'billing_gst_number' => '29ABCDE1234F1Z5',
        ]);

        $subDeleted = Subscription::create([
            'user_id' => $deletedRest->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'start_date' => now()->subDay(),
            'end_date' => now()->addMonth(),
            'has_gst' => true,
            'billing_company_name' => 'Deleted Co ' . uniqid(),
            'billing_gst_number' => '27ZZZZZ9999Z1Z9',
        ]);

        Payment::create([
            'subscription_id' => $subActive->id,
            'user_id' => $activeRest->id,
            'plan_id' => $plan->id,
            'razorpay_payment_id' => 'pay_active_' . uniqid(),
            'amount' => 1180.00,
            'currency' => 'INR',
            'status' => 'success',
        ]);

        Payment::create([
            'subscription_id' => $subDeleted->id,
            'user_id' => $deletedRest->id,
            'plan_id' => $plan->id,
            'razorpay_payment_id' => 'pay_deleted_' . uniqid(),
            'amount' => 9999.00,
            'currency' => 'INR',
            'status' => 'success',
        ]);

        // Soft-delete Deleted Bistro via manage-restaurant/delete/{id}
        $this->actingAs($sa)
            ->get(route('manage.restaurant.delete', $deletedRest->id))
            ->assertRedirect();

        // Restaurant still exists in DB with status = 'D'
        $this->assertDatabaseHas('restaurant_master', [
            'id' => $deletedRest->id,
            'status' => 'D',
        ]);

        // 1. /admin/gst-report hides deleted restaurant & shows active one
        $this->actingAs($sa)
            ->get(route('admin.gst.report'))
            ->assertStatus(200)
            ->assertSee($activeRest->name)
            ->assertDontSee($deletedRest->name)
            ->assertDontSee('27ZZZZZ9999Z1Z9');

        // 2. /admin/payment-history hides deleted restaurant & its 9,999.00 amount
        $this->actingAs($sa)
            ->get(route('admin.payment.history'))
            ->assertStatus(200)
            ->assertSee($activeRest->name)
            ->assertDontSee($deletedRest->name)
            ->assertDontSee('9,999.00');
    }
}
