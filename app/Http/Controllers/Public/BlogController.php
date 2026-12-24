<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Enums\BlogPostStatus;
use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Project;
use App\Services\HtmlSanitizerService;
use App\Services\SeoMetaService;
use App\Services\SettingsService;
use App\Support\LocalizedUrl;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class BlogController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly HtmlSanitizerService $sanitizer,
        private readonly SeoMetaService $seoMeta,
    ) {}

    public function index(Request $request): View
    {
        $categorySlug = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('q', ''));

        $categories = BlogCategory::query()
            ->active()
            ->ordered()
            ->withCount(['posts' => static fn ($q) => $q->published()])
            ->get();

        $postsQuery = BlogPost::query()
            ->published()
            ->with(['category', 'author'])
            ->latest('published_at');

        if ($categorySlug !== '') {
            $postsQuery->whereHas('category', static fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($search !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
            $postsQuery->where(function ($q) use ($like): void {
                $q->where('title', 'like', $like)
                    ->orWhere('excerpt', 'like', $like);
            });
        }

        $locale = app()->getLocale();
        $seoMeta = $this->seoMeta->forStaticPage('blog', $locale, [
            [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => $locale === 'ar' ? 'مدونة مِلك' : 'MELK Blog',
                'url' => url()->current(),
            ],
            $this->seoMeta->breadcrumbSchema([
                ['name' => $locale === 'ar' ? 'الرئيسية' : 'Home', 'url' => LocalizedUrl::forLocale($locale, '/')],
                ['name' => $locale === 'ar' ? 'المدونة' : 'Blog', 'url' => url()->current()],
            ]),
        ]);

        return view('public.blog.index', [
            'siteSettings' => $this->settings->all(),
            'categories' => $categories,
            'posts' => $postsQuery->paginate(9)->withQueryString(),
            'activeCategory' => $categorySlug,
            'search' => $search,
            'seoMeta' => $seoMeta,
        ]);
    }

    public function show(BlogPost $post): View
    {
        $isLive = in_array($post->status, [BlogPostStatus::Published, BlogPostStatus::Scheduled], true)
            && ($post->published_at === null || $post->published_at->lte(now()));

        if (! $isLive || ($post->status === BlogPostStatus::Scheduled && $post->published_at === null)) {
            abort(404);
        }

        $post->load(['category', 'author']);
        $post->increment('views_count');

        $locale = app()->getLocale();
        $cleanContent = $this->sanitizer->clean($post->getTranslation('content', $locale));

        $relatedPosts = BlogPost::query()
            ->published()
            ->with(['category'])
            ->whereKeyNot($post->id)
            ->when($post->category_id, static fn ($q) => $q->where('category_id', $post->category_id))
            ->latest('published_at')
            ->take(3)
            ->get();

        $seoMeta = $this->seoMeta->forBlogPost($post, $locale);

        $featuredProjects = Project::query()
            ->published()
            ->current()
            ->ordered()
            ->take(2)
            ->get(['id', 'slug', 'code', 'title', 'city', 'completion_percentage', 'cover_image', 'cover_webp']);

        return view('public.blog.show', [
            'siteSettings' => $this->settings->all(),
            'post' => $post,
            'cleanContent' => $cleanContent,
            'relatedPosts' => $relatedPosts,
            'featuredProjects' => $featuredProjects,
            'seoMeta' => $seoMeta,
        ]);
    }
}
