@csrf
@if(isset($post))
    @method('PUT')
@endif

<div class="row g-3">
    <div class="col-12">
        <label class="form-label fw-semibold">Title</label>
        <input type="text" name="title" id="blog-title" class="form-control" value="{{ old('title', $post->title ?? '') }}" required placeholder="Enter blog title">
        @error('title') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label class="form-label fw-semibold">Description</label>
        <textarea name="content" id="blog-description" class="form-control" rows="16">{{ old('content', $post->content ?? '') }}</textarea>
        @error('content') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label class="form-label fw-semibold">Image</label>
        <input type="file" name="image" class="form-control" accept="image/*">
        @if(!empty($post->image))
            <div class="mt-2">
                <img src="{{ asset($post->image) }}" alt="{{ $post->title }}" style="max-height: 140px; border-radius: 8px; border: 1px solid #e2e8f0;">
            </div>
        @endif
        @error('image') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label class="form-label fw-semibold">Meta Title</label>
        <input type="text" name="meta_title" class="form-control" maxlength="255" value="{{ old('meta_title', $post->meta_title ?? '') }}" placeholder="Enter SEO meta title">
        @error('meta_title') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label class="form-label fw-semibold">Meta Description</label>
        <textarea name="meta_description" class="form-control" rows="3" maxlength="500" placeholder="Enter SEO meta description">{{ old('meta_description', $post->meta_description ?? '') }}</textarea>
        @error('meta_description') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label class="form-label fw-semibold">Schema Markup</label>
        <textarea name="schema_markup" class="form-control" rows="6" style="font-family: monospace; font-size: 13px;" placeholder='{"@context":"https://schema.org","@type":"BlogPosting","headline":"..."}'>{{ old('schema_markup', $post->schema_markup ?? '') }}</textarea>
        <div class="form-text">Paste JSON-LD or &lt;script type="application/ld+json"&gt;...&lt;/script&gt; schema markup.</div>
        @error('schema_markup') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    </div>
</div>

<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">
        <i class="fas fa-save me-1"></i> {{ isset($post) ? 'Save Changes' : 'Create Post' }}
    </button>
    <a href="{{ route('admin.blog.index') }}" class="btn btn-outline-secondary">Cancel</a>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.3/tinymce.min.js" referrerpolicy="origin"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof tinymce !== 'undefined') {
        tinymce.init({
            selector: '#blog-description',
            height: 420,
            menubar: true,
            plugins: 'anchor autolink charmap codesample emoticons image link lists media searchreplace table visualblocks wordcount code',
            toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | link image media table | align lineheight | numlist bullist indent outdent | emoticons charmap | removeformat | code',
            setup: function(editor) {
                editor.on('change', function() {
                    editor.save();
                });
            }
        });
    }

    var form = document.getElementById('blog-description').closest('form');
    if (form) {
        form.addEventListener('submit', function() {
            if (typeof tinymce !== 'undefined') {
                tinymce.triggerSave();
            }
        });
    }
});
</script>
