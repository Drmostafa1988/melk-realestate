<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\BlogPostStatus;
use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\SeoRedirect;
use App\Services\AuditLogService;
use App\Services\HtmlSanitizerService;
use App\Services\MediaOptimizationService;
use App\Services\SeoMetaService;
use App\Services\SitemapService;
use App\Support\SlugHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class BlogController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizerService $sanitizer,
        private readonly MediaOptimizationService $media,
        private readonly SeoMetaService $seoMeta,
        private readonly SitemapService $sitemap,
        private readonly AuditLogService $audit,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $categoryId = $request->query('category_id');
        $robots = $request->query('robots_index');
        $sort = (string) $request->query('sort', 'latest');

        $query = BlogPost::query()
            ->with(['category', 'author'])
            ->when(BlogPostStatus::tryFrom((string) $status) !== null, static fn ($q) => $q->where('status', $status))
            ->when(is_numeric($categoryId) && (int) $categoryId > 0, static fn ($q) => $q->where('category_id', (int) $categoryId))
            ->when(in_array($robots, ['1', '0'], true), static fn ($q) => $q->where('robots_index', $robots === '1'))
            ->when($search !== '', static function ($q) use ($search): void {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
                $q->where(static function ($inner) use ($like): void {
                    $inner->where('title', 'like', $like)
                        ->orWhere('slug', 'like', $like)
                        ->orWhere('excerpt', 'like', $like);
                });
            });

        if ($sort === 'views') {
            $query->orderByDesc('views_count')->orderByDesc('id');
        } else {
            $query->latest('id');
        }

        return view('admin.blog.index', [
            'posts' => $query->paginate(15)->withQueryString(),
            'categories' => BlogCategory::query()->withCount('posts')->ordered()->get(),
            'filters' => $request->only(['q', 'status', 'category_id', 'robots_index', 'sort']),
        ]);
    }

    public function create(): View
    {
        return view('admin.blog.form', [
            'post' => new BlogPost([
                'status' => BlogPostStatus::Draft,
                'reading_time_minutes' => 4,
                'robots_index' => true,
                'robots_follow' => true,
            ]),
            'categories' => BlogCategory::query()->ordered()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $payload = $this->validatePost($request);
        $payload['author_id'] = $request->user()->id;

        if ($request->hasFile('featured_image_file')) {
            $stored = $this->media->storeImage($request->file('featured_image_file'), 'blog', 1400);
            $payload['featured_image'] = $stored['original'];
            $payload['featured_webp'] = $stored['webp'];
        }

        if ($request->hasFile('og_image_file')) {
            $storedOg = $this->media->storeImage($request->file('og_image_file'), 'seo/blog', 1200);
            $payload['og_image'] = $storedOg['webp'] ?: $storedOg['original'];
        }

        $post = BlogPost::query()->create($payload);
        $this->sitemap->flush();
        $this->audit->record('blog.created', $post, null, ['slug' => $post->slug, 'status' => $post->status->value]);

        return redirect()->route('admin.blog.index')->with('success', 'تم حفظ المقال وإعدادات SEO الخاصة به بنجاح.');
    }

    public function edit(BlogPost $post): View
    {
        return view('admin.blog.form', [
            'post' => $post,
            'categories' => BlogCategory::query()->ordered()->get(),
        ]);
    }

    public function update(Request $request, BlogPost $post): RedirectResponse
    {
        $oldSlug = $post->slug;
        $wasPublished = $post->status === BlogPostStatus::Published;

        $payload = $this->validatePost($request, $post);

        if ($request->hasFile('featured_image_file')) {
            $this->media->deleteIfLocal($post->featured_image, $post->featured_webp);
            $stored = $this->media->storeImage($request->file('featured_image_file'), 'blog', 1400);
            $payload['featured_image'] = $stored['original'];
            $payload['featured_webp'] = $stored['webp'];
        }

        if ($request->boolean('remove_og_image')) {
            $this->media->deleteIfLocal($post->og_image);
            $payload['og_image'] = null;
        } elseif ($request->hasFile('og_image_file')) {
            $this->media->deleteIfLocal($post->og_image);
            $storedOg = $this->media->storeImage($request->file('og_image_file'), 'seo/blog', 1200);
            $payload['og_image'] = $storedOg['webp'] ?: $storedOg['original'];
        }

        $post->update($payload);
        $this->sitemap->flush();

        // Auto-create 301 SEO redirects when a published article's slug is intentionally changed
        if ($wasPublished && $oldSlug !== '' && $oldSlug !== $post->slug && $request->boolean('create_redirect_on_slug_change', true)) {
            $this->registerSlugRedirect('/blog/'.$oldSlug, '/blog/'.$post->slug, 'تحويل تلقائي بعد تغيير رابط المقال');
            $this->registerSlugRedirect('/en/blog/'.$oldSlug, '/en/blog/'.$post->slug, 'Auto 301 redirect after EN blog slug change');
        }

        $this->audit->record('blog.updated', $post, ['slug' => $oldSlug], ['slug' => $post->slug, 'status' => $post->status->value]);

        return redirect()->route('admin.blog.index')->with('success', 'تم تحديث المقال وإعدادات SEO بنجاح.');
    }

    public function destroy(BlogPost $post): RedirectResponse
    {
        $this->audit->record('blog.deleted', $post, ['slug' => $post->slug]);
        $post->delete();
        $this->sitemap->flush();

        return redirect()->route('admin.blog.index')->with('success', 'تم حذف المقال بنجاح.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:120'],
            'name_en' => ['nullable', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'regex:'.SlugHelper::REGEX, 'unique:blog_categories,slug'],
        ]);

        $slug = SlugHelper::uniqueFor(
            BlogCategory::class,
            $data['slug'] ?? null,
            $data['name_en'] ?? null,
            $data['name_ar'],
            'category'
        );

        BlogCategory::query()->create([
            'slug' => $slug,
            'name' => ['ar' => $data['name_ar'], 'en' => (string) (! empty($data['name_en']) ? $data['name_en'] : $data['name_ar'])],
            'is_active' => true,
            'sort_order' => (int) (BlogCategory::query()->max('sort_order') ?? 0) + 1,
        ]);

        return back()->with('success', 'تمت إضافة تصنيف المدونة بنجاح.');
    }

    public function destroyCategory(BlogCategory $category): RedirectResponse
    {
        $category->delete();

        return back()->with('success', 'تم حذف التصنيف بنجاح.');
    }

    /** @return array<string, mixed> */
    private function validatePost(Request $request, ?BlogPost $post = null): array
    {
        $rawSlug = trim((string) $request->input('slug', ''));
        if ($rawSlug !== '') {
            $request->merge(['slug' => SlugHelper::slugify($rawSlug)]);
        }

        $data = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:blog_categories,id'],
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:180', 'regex:'.SlugHelper::REGEX, Rule::unique('blog_posts', 'slug')->ignore($post?->id)],
            'excerpt_ar' => ['nullable', 'string', 'max:600'],
            'excerpt_en' => ['nullable', 'string', 'max:600'],
            'content_ar' => ['required', 'string', 'max:60000'],
            'content_en' => ['nullable', 'string', 'max:60000'],
            'reading_time_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'status' => ['required', Rule::enum(BlogPostStatus::class)],
            'published_at' => ['nullable', 'date'],
            'meta_title_ar' => ['nullable', 'string', 'max:180'],
            'meta_title_en' => ['nullable', 'string', 'max:180'],
            'meta_description_ar' => ['nullable', 'string', 'max:320'],
            'meta_description_en' => ['nullable', 'string', 'max:320'],
            'meta_keywords_ar' => ['nullable', 'string', 'max:400'],
            'meta_keywords_en' => ['nullable', 'string', 'max:400'],
            'og_title_ar' => ['nullable', 'string', 'max:180'],
            'og_title_en' => ['nullable', 'string', 'max:180'],
            'og_description_ar' => ['nullable', 'string', 'max:320'],
            'og_description_en' => ['nullable', 'string', 'max:320'],
            'canonical_url' => ['nullable', 'url:http,https', 'max:500'],
            'custom_json_ld' => ['nullable', 'string', 'max:15000'],
            'featured_image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'og_image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        if (! $this->seoMeta->isValidJsonLd($data['custom_json_ld'] ?? null)) {
            throw ValidationException::withMessages([
                'custom_json_ld' => 'كود JSON-LD المخصص غير صالح — يرجى التأكد من صحة صيغة JSON.',
            ]);
        }

        $slug = ! empty($data['slug'])
            ? $data['slug']
            : ($post?->slug ?: SlugHelper::uniqueFor(
                BlogPost::class,
                null,
                $data['title_en'] ?? null,
                $data['title_ar'],
                'article',
                $post?->id
            ));

        // Sanitize rich HTML content BEFORE storing (zero Stored XSS!)
        $cleanAr = $this->sanitizer->clean($data['content_ar']);
        $cleanEn = ! empty($data['content_en']) ? $this->sanitizer->clean($data['content_en']) : $cleanAr;

        return [
            'category_id' => $data['category_id'] ?? null,
            'slug' => $slug,
            'title' => ['ar' => $data['title_ar'], 'en' => (string) (! empty($data['title_en']) ? $data['title_en'] : $data['title_ar'])],
            'excerpt' => ['ar' => (string) ($data['excerpt_ar'] ?? ''), 'en' => (string) ($data['excerpt_en'] ?? '')],
            'content' => ['ar' => $cleanAr, 'en' => $cleanEn],
            'reading_time_minutes' => (int) $data['reading_time_minutes'],
            'status' => $data['status'],
            'published_at' => $data['published_at'] ?? ($data['status'] === BlogPostStatus::Published->value ? ($post?->published_at ?? now()) : null),
            'meta_title' => ['ar' => (string) ($data['meta_title_ar'] ?? ''), 'en' => (string) ($data['meta_title_en'] ?? '')],
            'meta_description' => ['ar' => (string) ($data['meta_description_ar'] ?? ''), 'en' => (string) ($data['meta_description_en'] ?? '')],
            'meta_keywords' => ['ar' => (string) ($data['meta_keywords_ar'] ?? ''), 'en' => (string) ($data['meta_keywords_en'] ?? '')],
            'og_title' => ['ar' => (string) ($data['og_title_ar'] ?? ''), 'en' => (string) ($data['og_title_en'] ?? '')],
            'og_description' => ['ar' => (string) ($data['og_description_ar'] ?? ''), 'en' => (string) ($data['og_description_en'] ?? '')],
            'robots_index' => $request->has('robots_index') ? $request->boolean('robots_index') : ($post?->exists ? false : true),
            'robots_follow' => $request->has('robots_follow') ? $request->boolean('robots_follow') : ($post?->exists ? false : true),
            'canonical_url' => ! empty($data['canonical_url']) ? trim((string) $data['canonical_url']) : null,
            'custom_json_ld' => ! empty($data['custom_json_ld']) ? trim((string) $data['custom_json_ld']) : null,
        ];
    }

    private function registerSlugRedirect(string $sourcePath, string $destPath, string $note): void
    {
        $normalized = SeoRedirect::normalizeUrl($sourcePath);
        if (SeoRedirect::wouldCreateLoop($normalized, $destPath)) {
            return;
        }

        SeoRedirect::query()->updateOrCreate(
            ['source_url_normalized' => $normalized],
            [
                'source_url' => $sourcePath,
                'destination_url' => $destPath,
                'redirect_type' => '301',
                'is_active' => true,
                'notes' => $note,
            ]
        );
    }
}
