<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Plan;
use App\Models\RestaurantMaster;
use App\Models\Subscription;
use App\Models\Payment;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SubscriptionGstReportTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeSuperAdminAndData(): array
    {
        $admin = new User();
        $admin->name = 'Super Admin';
        $admin->email = 'sa_' . uniqid() . '@example.com';
        $admin->password = bcrypt('password');
        $admin->role = 'superadmin';
        $admin->save();

        $owner = new User();
        $owner->name = 'Rest Owner';
        $owner->email = 'owner_gst_' . uniqid() . '@example.com';
        $owner->phone = '9988776655';
        $owner->password = bcrypt('password');
        $owner->role = 'admin';
        $owner->save();

        $restaurant = RestaurantMaster::create([
            'name' => 'Golden Tandoor',
            'phone' => '9988776655',
            'email' => $owner->email,
            'address' => '77 Park Lane',
            'pincode' => '700016',
            'gstin' => '19RESTGST1234A1Z',
            'owner_id' => $owner->id,
            'status' => 'A',
        ]);
        $owner->restaurant_id = $restaurant->id;
        $owner->save();

        $plan = new Plan();
        $plan->name = 'Enterprise Annual';
        $plan->price = 1180.00;
        $plan->duration_days = 365;
        $plan->billing_cycle = 'yearly';
        $plan->plan_type = 'DOMESTIC';
        $plan->gst_percentage = 18;
        $plan->is_delete = 'N';
        $plan->plan_status = 'A';
        $plan->save();

        $sub = Subscription::create([
            'user_id' => $restaurant->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'start_date' => now()->startOfDay(),
            'end_date' => now()->addDays(365),
            'has_gst' => true,
            'billing_company_name' => 'Golden Tandoor Hospitality Pvt Ltd',
            'billing_company_details' => 'Tower B, Salt Lake Sector V, Kolkata',
            'billing_gst_number' => '19BILLGST9999Z1Z',
        ]);

        Payment::create([
            'user_id' => $restaurant->id,
            'plan_id' => $plan->id,
            'subscription_id' => $sub->id,
            'amount' => 1180.00,
            'gst_percentage' => '18',
            'currency' => 'INR',
            'status' => 'success',
            'description' => 'Enterprise Annual',
        ]);

        return compact('admin', 'restaurant', 'owner', 'plan', 'sub');
    }

    public function test_admin_gst_report_displays_all_restaurant_and_billing_gst_columns()
    {
        $env = $this->makeSuperAdminAndData();

        $res = $this->actingAs($env['admin'])->get(route('admin.gst.report', ['has_gst' => 'yes']));
        $res->assertStatus(200);
        $res->assertSee('Golden Tandoor', false);
        $res->assertSee('9988776655', false);
        $res->assertSee($env['owner']->email, false);
        $res->assertSee('77 Park Lane', false);
        $res->assertSee('700016', false);
        $res->assertSee('19RESTGST1234A1Z', false);
        $res->assertSee('Enterprise Annual', false);
        $res->assertSee('1,180.00', false);
        $res->assertSee('180.00', false);
        $res->assertSee('19BILLGST9999Z1Z', false);
        $res->assertSee('Golden Tandoor Hospitality Pvt Ltd', false);
        $res->assertSee('Tower B, Salt Lake Sector V, Kolkata', false);
        $res->assertSee(route('admin.gst.report.export'), false);
    }

    public function test_admin_gst_report_exports_valid_excel_file()
    {
        $env = $this->makeSuperAdminAndData();

        $res = $this->actingAs($env['admin'])->get(route('admin.gst.report.export', ['restaurant_id' => $env['restaurant']->id]));
        $res->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $res->headers->get('content-type')
        );

        $tmp = tempnam(sys_get_temp_dir(), 'gst_xlsx_');
        file_put_contents($tmp, $res->streamedContent());
        $sheet = IOFactory::load($tmp)->getActiveSheet();
        @unlink($tmp);

        $this->assertEquals('Restaurant Name', $sheet->getCell('C1')->getValue());
        $this->assertEquals('Golden Tandoor', $sheet->getCell('C2')->getValue());
        $this->assertEquals('19RESTGST1234A1Z', $sheet->getCell('H2')->getValue());
        $this->assertEquals('1,180.00', number_format((float) $sheet->getCell('K2')->getValue(), 2));
        $this->assertEquals('180.00', number_format((float) $sheet->getCell('M2')->getValue(), 2));
        $this->assertEquals('19BILLGST9999Z1Z', $sheet->getCell('O2')->getValue());
        $this->assertEquals('Golden Tandoor Hospitality Pvt Ltd', $sheet->getCell('P2')->getValue());
        $this->assertEquals('Tower B, Salt Lake Sector V, Kolkata', $sheet->getCell('Q2')->getValue());
    }
}
