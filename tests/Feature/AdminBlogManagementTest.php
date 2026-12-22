<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminBlogManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_blog_create_and_store_with_tinymce_image_meta_and_schema()
    {
        $superAdmin = User::where('id', 1)->first() ?? User::factory()->create(['role' => 'SA']);

        $this->actingAs($superAdmin)
            ->get('/admin/blog/create')
            ->assertStatus(200)
            ->assertSee('tinymce.min.js', false)
            ->assertSee('name="title"', false)
            ->assertSee('name="content"', false)
            ->assertSee('name="image"', false)
            ->assertSee('name="meta_title"', false)
            ->assertSee('name="meta_description"', false)
            ->assertSee('name="schema_markup"', false)
            ->assertDontSee('name="slug"', false)
            ->assertDontSee('name="excerpt"', false)
            ->assertDontSee('name="author_name"', false);

        $image = UploadedFile::fake()->image('pos-guide.jpg', 800, 500);
        $schema = '{"@context":"https://schema.org","@type":"BlogPosting","headline":"POS Guide"}';

        $response = $this->actingAs($superAdmin)->post('/admin/blog/store', [
            'title' => 'Restaurant POS Speed Guide',
            'content' => '<p>Faster billing for busy kitchens.</p>',
            'image' => $image,
            'meta_title' => 'Restaurant POS Speed Guide | SEO Title',
            'meta_description' => 'Learn how to speed up restaurant billing.',
            'schema_markup' => $schema,
        ]);

        $response->assertRedirect(route('admin.blog.index'));

        $post = BlogPost::where('title', 'Restaurant POS Speed Guide')->firstOrFail();
        $this->assertSame('restaurant-pos-speed-guide', $post->slug);
        $this->assertSame('Restaurant POS Speed Guide | SEO Title', $post->meta_title);
        $this->assertSame('Learn how to speed up restaurant billing.', $post->meta_description);
        $this->assertSame($schema, $post->schema_markup);
        $this->assertNotEmpty($post->image);
        $this->assertTrue(File::exists(public_path($post->image)));

        // Public blog show renders meta_title, schema_markup, and image
        $this->get('/blog/' . $post->slug)
            ->assertStatus(200)
            ->assertSee('<title>Restaurant POS Speed Guide | SEO Title</title>', false)
            ->assertSee($schema, false)
            ->assertSee(asset($post->image), false);

        // Clean up uploaded test image
        if (File::exists(public_path($post->image))) {
            File::delete(public_path($post->image));
        }
    }
}
