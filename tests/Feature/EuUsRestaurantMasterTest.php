<?php

namespace Tests\Feature;

use App\Models\RestaurantMaster;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EuUsRestaurantMasterTest extends TestCase
{
    use DatabaseTransactions;

    public function test_restaurant_master_separates_ind_and_eu_us_with_region_dropdown_and_listing()
    {
        Mail::fake();

        $superAdmin = User::where('id', 1)->first() ?? User::factory()->create(['role' => 'SA']);

        $indOwner = User::factory()->create(['role' => 'RES', 'role_type' => 'ADMIN']);
        $indRest = RestaurantMaster::create([
            'name' => 'Mumbai Spice IND',
            'address' => 'MG Road, Mumbai',
            'pincode' => '400001',
            'owner_id' => $indOwner->id,
            'status' => 'A',
        ]);

        // Verify default region is IND
        $this->assertSame('IND', $indRest->fresh()->region);

        // Create US restaurant via EU/US Restaurant Master
        $this->actingAs($superAdmin)->post('/admin/eu-us-manage-restaurant/insert', [
            'region' => 'US',
            'restaurant_name' => 'Austin Smokehouse US',
            'address' => '100 Congress Ave, Austin',
            'pincode' => '78701',
            'name' => 'Sam Carter',
            'email' => 'sam.carter.test@example.com',
            'phone' => '15551234567',
            'password' => 'secret123',
        ])->assertRedirect();

        $usRest = RestaurantMaster::where('name', 'Austin Smokehouse US')->firstOrFail();
        $this->assertSame('US', $usRest->region);

        // Create EU restaurant via EU/US Restaurant Master
        $this->actingAs($superAdmin)->post('/admin/eu-us-manage-restaurant/insert', [
            'region' => 'EU',
            'restaurant_name' => 'Berlin Bistro EU',
            'address' => 'Friedrichstrasse 10, Berlin',
            'pincode' => '10117',
            'name' => 'Lukas Weber',
            'email' => 'lukas.weber.test@example.com',
            'phone' => '4915123456789',
            'password' => 'secret123',
        ])->assertRedirect();

        $euRest = RestaurantMaster::where('name', 'Berlin Bistro EU')->firstOrFail();
        $this->assertSame('EU', $euRest->region);

        // Existing Restaurant Master shows IND only + EU/US sidebar link
        $this->actingAs($superAdmin)
            ->get('/admin/manage-restaurant')
            ->assertStatus(200)
            ->assertSee('EU / US Restaurant Master')
            ->assertSee('Mumbai Spice IND')
            ->assertDontSee('Austin Smokehouse US')
            ->assertDontSee('Berlin Bistro EU');

        // EU/US Restaurant Master shows EU & US only + region dropdown
        $this->actingAs($superAdmin)
            ->get('/admin/eu-us-manage-restaurant')
            ->assertStatus(200)
            ->assertSee('EU / US Restaurant Master')
            ->assertSee('Austin Smokehouse US')
            ->assertSee('Berlin Bistro EU')
            ->assertDontSee('Mumbai Spice IND');

        // Region filter works
        $this->actingAs($superAdmin)
            ->get('/admin/eu-us-manage-restaurant?region=EU')
            ->assertStatus(200)
            ->assertSee('Berlin Bistro EU')
            ->assertDontSee('Austin Smokehouse US');

        // Update region from US to EU
        $this->actingAs($superAdmin)->post('/admin/eu-us-manage-restaurant/update', [
            'id' => $usRest->id,
            'owner_id' => $usRest->owner_id,
            'region' => 'EU',
            'restaurant_name' => 'Austin Smokehouse US',
            'address' => '100 Congress Ave, Austin',
            'pincode' => '78701',
            'name' => 'Sam Carter',
            'email' => 'sam.carter.test@example.com',
            'phone' => '15551234567',
        ])->assertRedirect();

        $this->assertSame('EU', $usRest->fresh()->region);
    }
}
