<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\RestaurantMaster;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class AiMenuImportTest extends TestCase
{
    use DatabaseTransactions;

    protected function setupEnv(?int $maxDishes = null, ?string $gstin = '22AAAAA0000A1Z5'): array
    {
        $restaurant = RestaurantMaster::create([
            'name' => 'AI Test Kitchen',
            'phone' => '9876543210',
            'email' => 'aitest_' . uniqid() . '@example.com',
            'address' => '123 AI Street',
            'status' => 'ACTIVE',
            'gstin' => $gstin,
            'gst_percentage' => 12,
        ]);

        $user = new User();
        $user->name = 'Owner';
        $user->email = 'owner_' . uniqid() . '@example.com';
        $user->password = bcrypt('password');
        $user->restaurant_id = $restaurant->id;
        $user->role = 'admin';
        $user->save();

        if ($maxDishes !== null) {
            $plan = new Plan();
            $plan->name = 'AI Quota Plan ' . uniqid();
            $plan->price = 999;
            $plan->duration_days = 30;
            $plan->total_number_of_dishes = $maxDishes;
            $plan->save();

            $sub = new Subscription();
            $sub->user_id = $restaurant->id;
            $sub->plan_id = $plan->id;
            $sub->status = 'active';
            $sub->start_date = now()->subDay();
            $sub->end_date = now()->addDays(29);
            $sub->save();
        }

        $category = new Category();
        $category->restaurant_id = $restaurant->id;
        $category->name = 'Main Course';
        $category->status = 'A';
        $category->category_type = 'RES';
        $category->save();

        return compact('restaurant', 'user', 'category');
    }

    public function test_dish_management_page_includes_ai_import_modal_and_routes()
    {
        $env = $this->setupEnv();

        $res = $this->actingAs($env['user'])->get(route('manage.subcategory.category', $env['category']->id));
        $res->assertStatus(200);
        $res->assertSee('aiImportMenuModal', false);
        $res->assertSee('btnAiExtractDishes', false);
        $res->assertSee('btnAiSaveDishes', false);
        $res->assertSee(route('manage.subcategory.category.ai.extract'), false);
        $res->assertSee(route('manage.subcategory.category.ai.store'), false);
    }

    public function test_ai_extract_parses_menu_image_and_flags_existing_duplicates()
    {
        $env = $this->setupEnv();
        config(['services.gemini.api_key' => 'test-gemini-key', 'services.gemini.model' => 'gemini-2.5-flash']);

        $existing = new SubCategory();
        $existing->restaurant_id = $env['restaurant']->id;
        $existing->category_id = $env['category']->id;
        $existing->user_id = $env['user']->id;
        $existing->name = 'Paneer Butter Masala';
        $existing->price = 240;
        $existing->food_type = 'VEG';
        $existing->status = 'A';
        $existing->save();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'dishes' => [
                                    ['name' => 'Paneer Butter Masala', 'price' => 250, 'food_type' => 'VEG', 'gst_rate' => 5, 'is_raw_dish' => false],
                                    ['name' => 'Chicken Tikka Masala', 'price' => 310, 'food_type' => 'NON-VEG', 'gst_rate' => 5, 'is_raw_dish' => false],
                                ],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $fakeImage = UploadedFile::fake()->image('menu_page.jpg', 600, 800);

        $res = $this->actingAs($env['user'])->postJson(route('manage.subcategory.category.ai.extract'), [
            'category_id' => $env['category']->id,
            'menu_file'   => $fakeImage,
            'ai_hint'     => 'Extract curry items',
        ]);

        $res->assertStatus(200);
        $res->assertJson([
            'success' => true,
            'dishes'  => [
                ['name' => 'Paneer Butter Masala', 'price' => 250, 'food_type' => 'VEG', 'is_duplicate' => true],
                ['name' => 'Chicken Tikka Masala', 'price' => 310, 'food_type' => 'NON-VEG', 'is_duplicate' => false],
            ],
        ]);
    }

    public function test_ai_extract_parses_text_document()
    {
        $env = $this->setupEnv();
        config(['services.gemini.api_key' => 'test-gemini-key', 'services.gemini.model' => 'gemini-2.5-flash']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'dishes' => [
                                    ['name' => 'Dal Makhani', 'price' => 180, 'food_type' => 'VEG', 'gst_rate' => 0, 'is_raw_dish' => false],
                                ],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $txtFile = UploadedFile::fake()->createWithContent('menu.txt', "Dal Makhani - 180\n");

        $res = $this->actingAs($env['user'])->postJson(route('manage.subcategory.category.ai.extract'), [
            'category_id' => $env['category']->id,
            'menu_file'   => $txtFile,
        ]);

        $res->assertStatus(200);
        $res->assertJsonPath('success', true);
        $res->assertJsonPath('dishes.0.name', 'Dal Makhani');
        $res->assertJsonPath('dishes.0.gst_rate', 12);
    }

    public function test_ai_store_inserts_data_only_with_null_image_and_enforces_quota()
    {
        $env = $this->setupEnv(2);

        $res = $this->actingAs($env['user'])->postJson(route('manage.subcategory.category.ai.store'), [
            'category_id' => $env['category']->id,
            'dishes' => [
                ['name' => 'Veg Biryani', 'price' => 210, 'food_type' => 'VEG', 'is_raw_dish' => false],
                ['name' => 'Mutton Rogan Josh', 'price' => 380, 'food_type' => 'NON-VEG', 'gst_rate' => 5, 'is_raw_dish' => false],
            ],
        ]);

        $res->assertStatus(200);
        $res->assertJson(['success' => true, 'inserted' => 2, 'skipped' => 0]);

        $veg = SubCategory::where('restaurant_id', $env['restaurant']->id)->where('name', 'Veg Biryani')->first();
        $this->assertNotNull($veg);
        $this->assertNull($veg->image);
        $this->assertEquals('VEG', $veg->food_type);
        $this->assertEquals(210.00, (float) $veg->price);
        $this->assertEquals(12.00, (float) $veg->gst_rate);

        // Exceeding plan quota (2 max, 2 used) should fail cleanly with 422
        $overRes = $this->actingAs($env['user'])->postJson(route('manage.subcategory.category.ai.store'), [
            'category_id' => $env['category']->id,
            'dishes' => [
                ['name' => 'Extra Dish', 'price' => 100, 'food_type' => 'VEG'],
            ],
        ]);

        $overRes->assertStatus(422);
        $overRes->assertJson(['success' => false]);
    }

    public function test_gst_is_hidden_and_saved_as_zero_when_restaurant_has_no_gstin()
    {
        $env = $this->setupEnv(null, null);

        $page = $this->actingAs($env['user'])->get(route('manage.subcategory.category', $env['category']->id));
        $page->assertStatus(200);
        $page->assertDontSee('<th style="width: 85px;">GST %</th>', false);
        $page->assertSee('AI_IS_GST_ENABLED = false', false);

        $storeRes = $this->actingAs($env['user'])->postJson(route('manage.subcategory.category.ai.store'), [
            'category_id' => $env['category']->id,
            'dishes' => [
                ['name' => 'Plain Roti', 'price' => 30, 'food_type' => 'VEG', 'gst_rate' => 12],
            ],
        ]);

        $storeRes->assertStatus(200);
        $roti = SubCategory::where('restaurant_id', $env['restaurant']->id)->where('name', 'Plain Roti')->first();
        $this->assertNotNull($roti);
        $this->assertEquals(0.00, (float) $roti->gst_rate);
    }
}
