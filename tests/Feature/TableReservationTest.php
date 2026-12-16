<?php

namespace Tests\Feature;

use App\Mail\NewTableReservationMail;
use App\Models\Plan;
use App\Models\RestaurantMaster;
use App\Models\Subscription;
use App\Models\TableManage;
use App\Models\TableReservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TableReservationTest extends TestCase
{
    use DatabaseTransactions;

    protected function createRestaurantContext(): array
    {
        $owner = User::create([
            'name' => 'Res Owner',
            'email' => 'res_owner_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'phone' => '9876543210',
            'role' => 'RES',
            'role_type' => 'ADMIN',
        ]);

        $restaurant = RestaurantMaster::create([
            'name' => 'Royal Spice Bistro ' . uniqid(),
            'email' => 'royal_' . uniqid() . '@example.com',
            'phone' => '9876543210',
            'address' => '42 MG Road, Bengaluru',
            'pincode' => '560001',
            'owner_id' => $owner->id,
        ]);

        $owner->update(['restaurant_id' => $restaurant->id]);

        $plan = Plan::first() ?? Plan::create([
            'name' => 'Std Plan',
            'price' => 499,
            'duration_days' => 30,
            'billing_cycle' => 'monthly',
            'plan_status' => 'A',
            'is_delete' => 'N',
        ]);

        Subscription::create([
            'user_id' => $restaurant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'start_date' => now()->subDay(),
            'end_date' => now()->addMonth(),
        ]);

        $table = TableManage::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'VIP-1',
            'seating_capacity' => 4,
            'status' => 'A',
        ]);

        return compact('restaurant', 'owner', 'table');
    }

    public function test_public_reservation_submission_and_restaurant_accept_reject_allot_delete()
    {
        $ctx = $this->createRestaurantContext();

        // 1. Public reservation page renders restaurant details
        $this->get(route('public.reservation.form', $ctx['restaurant']->restaurant_id_unique))
            ->assertStatus(200)
            ->assertSee($ctx['restaurant']->name)
            ->assertSee('42 MG Road, Bengaluru')
            ->assertSee('9876543210');

        // Submit reservation (verifies email sent to restaurant email)
        Mail::fake();
        $today = Carbon::today()->format('Y-m-d');
        $this->post(route('public.reservation.store', $ctx['restaurant']->restaurant_id_unique), [
            'customer_name' => 'Aarav Verma',
            'customer_phone' => '9123456789',
            'reservation_date' => $today,
            'preferred_time' => '19:30',
            'guest_count' => 4,
            'special_message' => 'Window table please',
        ])->assertRedirect(route('public.reservation.form', $ctx['restaurant']->restaurant_id_unique));

        Mail::assertSent(NewTableReservationMail::class, function ($mail) use ($ctx) {
            return $mail->hasTo($ctx['owner']->email);
        });

        $res = TableReservation::where('restaurant_id', $ctx['restaurant']->id)->firstOrFail();
        $this->assertEquals('Pending', $res->status);
        $this->assertEquals('Aarav Verma', $res->customer_name);

        // 2. Restaurant panel listing & view
        $this->actingAs($ctx['owner'])
            ->get(route('restaurant.reservations.index'))
            ->assertStatus(200)
            ->assertSee('Aarav Verma')
            ->assertSee('Pending');

        $this->actingAs($ctx['owner'])
            ->get(route('restaurant.reservations.show', $res->id))
            ->assertStatus(200)
            ->assertSee('Window table please');

        // 3. Reject requires NO table
        $this->actingAs($ctx['owner'])
            ->post(route('restaurant.reservations.update', $res->id), [
                'action_type' => 'reject',
                'customer_name' => 'Aarav Verma',
                'customer_phone' => '9123456789',
                'reservation_date' => $today,
                'preferred_time' => '19:30',
                'guest_count' => 4,
                'restaurant_remarks' => 'Fully booked at 7:30 PM',
            ])
            ->assertRedirect(route('restaurant.reservations.show', $res->id));

        $res->refresh();
        $this->assertEquals('Rejected', $res->status);
        $this->assertNull($res->table_id);

        // 4. Accept requires table_id
        $this->actingAs($ctx['owner'])
            ->post(route('restaurant.reservations.update', $res->id), [
                'action_type' => 'accept',
                'customer_name' => 'Aarav Verma Updated',
                'customer_phone' => '9123456789',
                'reservation_date' => $today,
                'preferred_time' => '20:00',
                'guest_count' => 5,
                'restaurant_remarks' => 'Confirmed VIP-1',
            ])
            ->assertSessionHasErrors('table_id');

        // Accept with table_id
        $this->actingAs($ctx['owner'])
            ->post(route('restaurant.reservations.update', $res->id), [
                'action_type' => 'accept',
                'customer_name' => 'Aarav Verma Updated',
                'customer_phone' => '9123456789',
                'reservation_date' => $today,
                'preferred_time' => '20:00',
                'guest_count' => 5,
                'restaurant_remarks' => 'Confirmed VIP-1',
                'table_id' => $ctx['table']->id,
            ])
            ->assertRedirect(route('restaurant.reservations.show', $res->id));

        $res->refresh();
        $this->assertEquals('Accepted', $res->status);
        $this->assertEquals($ctx['table']->id, $res->table_id);

        // 5. Allot redirects to order.create with table_id & reservation_id and pre-fills customer details
        $allotResponse = $this->actingAs($ctx['owner'])
            ->post(route('restaurant.reservations.allot', $res->id));

        $expectedUrl = route('order.create', [
            'table_id' => $ctx['table']->id,
            'reservation_id' => $res->id,
        ]);
        $allotResponse->assertRedirect($expectedUrl);

        $res->refresh();
        $this->assertEquals('Allotted', $res->status);

        $this->actingAs($ctx['owner'])
            ->get($expectedUrl)
            ->assertStatus(200)
            ->assertSee('Aarav Verma Updated')
            ->assertSee('9123456789');

        // 6. Delete reservation
        $this->actingAs($ctx['owner'])
            ->delete(route('restaurant.reservations.destroy', $res->id))
            ->assertRedirect(route('restaurant.reservations.index'));

        $this->assertDatabaseMissing('table_reservations', ['id' => $res->id]);
    }

    public function test_two_hour_warning_applies_only_within_two_hours_before_reserved_time()
    {
        $ctx = $this->createRestaurantContext();
        $now = Carbon::parse('2026-12-10 13:00:00');
        Carbon::setTestNow($now);

        // Reservation at 14:30 (90 mins away -> WITHIN 2 hours => warning MUST trigger)
        $resSoon = TableReservation::create([
            'restaurant_id' => $ctx['restaurant']->id,
            'customer_name' => 'Priya Nair',
            'customer_phone' => '9988776655',
            'reservation_date' => '2026-12-10',
            'preferred_time' => '14:30',
            'guest_count' => 2,
            'status' => 'Accepted',
            'table_id' => $ctx['table']->id,
        ]);

        $this->assertTrue($resSoon->isWithinTwoHoursBefore($now));
        $this->assertNotNull(TableReservation::getUpcomingWarningForTable($ctx['table']->id, $ctx['restaurant']->id, $now));

        // Verify order management dashboard renders confirm warning for VIP-1
        $this->actingAs($ctx['owner'])
            ->get(route('order.management.dashboard'))
            ->assertStatus(200)
            ->assertSee('Priya Nair reserved this table today at');

        // Reservation at 16:30 (3.5 hours away -> > 2 hours => NO warning)
        $resSoon->update(['preferred_time' => '16:30']);
        $this->assertFalse($resSoon->fresh()->isWithinTwoHoursBefore($now));

        // Reservation at 12:30 (time already passed => NO warning)
        $resSoon->update(['preferred_time' => '12:30']);
        $this->assertFalse($resSoon->fresh()->isWithinTwoHoursBefore($now));

        Carbon::setTestNow();
    }
}
