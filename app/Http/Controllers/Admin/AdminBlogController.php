<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AdminBlogController extends Controller
{
    public function index(Request $request)
    {
        $query = BlogPost::latest('id');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where('title', 'like', "%{$search}%");
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $posts = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => BlogPost::count(),
            'published' => BlogPost::where('status', 'published')->count(),
            'draft' => BlogPost::where('status', 'draft')->count(),
        ];

        return view('admin.blog.index', compact('posts', 'stats'));
    }

    public function create()
    {
        return view('admin.blog.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:4096',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'schema_markup' => 'nullable|string',
        ]);

        $data = [
            'title' => $validated['title'],
            'slug' => $this->generateUniqueSlug($validated['title']),
            'content' => $validated['content'],
            'excerpt' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($validated['content']))), 160),
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($validated['content']))), 160),
            'schema_markup' => $validated['schema_markup'] ?? null,
            'author_name' => Auth::user()->name ?? 'Bill & Bite',
            'status' => 'published',
            'published_at' => now(),
        ];

        if ($request->hasFile('image')) {
            $data['image'] = $this->uploadImage($request->file('image'));
        }

        BlogPost::create($data);

        return redirect()->route('admin.blog.index')->with('success', 'Blog post created.');
    }

    public function edit(BlogPost $post)
    {
        return view('admin.blog.edit', compact('post'));
    }

    public function update(Request $request, BlogPost $post)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:4096',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'schema_markup' => 'nullable|string',
        ]);

        $data = [
            'title' => $validated['title'],
            'content' => $validated['content'],
            'excerpt' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($validated['content']))), 160),
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($validated['content']))), 160),
            'schema_markup' => $validated['schema_markup'] ?? null,
        ];

        if ($request->hasFile('image')) {
            $this->deleteImage($post->image);
            $data['image'] = $this->uploadImage($request->file('image'));
        }

        $post->update($data);

        return redirect()->route('admin.blog.index')->with('success', 'Blog post updated.');
    }

    public function destroy(BlogPost $post)
    {
        $this->deleteImage($post->image);
        $post->delete();

        return redirect()->route('admin.blog.index')->with('success', 'Blog post deleted.');
    }

    public function togglePublish(BlogPost $post)
    {
        if ($post->status === 'published') {
            $post->update(['status' => 'draft', 'published_at' => null]);
        } else {
            $post->update(['status' => 'published', 'published_at' => now()]);
        }

        return redirect()->route('admin.blog.index')->with('success', 'Status updated.');
    }

    private function generateUniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        if ($base === '') {
            $base = 'blog-post';
        }

        $slug = $base;
        $counter = 2;
        while (BlogPost::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    private function uploadImage($file): string
    {
        $dir = public_path('uploads/blog');
        if (!File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $file->move($dir, $filename);

        return 'uploads/blog/' . $filename;
    }

    private function deleteImage(?string $relativePath): void
    {
        if ($relativePath && File::exists(public_path($relativePath))) {
            File::delete(public_path($relativePath));
        }
    }
}
