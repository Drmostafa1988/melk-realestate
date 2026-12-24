<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BlogPost;
use App\Models\Project;
use App\Support\LocalizedUrl;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

final class SitemapService
{
    private const CACHE_KEY = 'melk.seo.sitemap_xml';
    private const CACHE_TTL_SECONDS = 86400; // 24 hours

    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) data_get($this->settings->all(), 'seo.sitemap_enabled', true);
    }

    public function getXml(): string
    {
        $customXml = trim((string) data_get($this->settings->all(), 'seo.custom_sitemap_xml', ''));
        if ($customXml !== '' && str_contains($customXml, '<urlset')) {
            return $customXml;
        }

        /** @var string */
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function (): string {
            return $this->buildXml();
        });
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function isCached(): bool
    {
        return Cache::has(self::CACHE_KEY);
    }

    /** @return array<string, int|bool> */
    public function getStats(): array
    {
        $seo = (array) data_get($this->settings->all(), 'seo', []);
        $pagesSeo = (array) ($seo['pages'] ?? []);

        $staticCount = 0;
        foreach (['home', 'projects', 'blog', 'contact'] as $pageKey) {
            if ((bool) data_get($pagesSeo, "{$pageKey}.robots_index", true)) {
                $staticCount++;
            }
        }

        $projectsIndexed = 0;
        $projectsExcluded = 0;
        if (Schema::hasTable('projects')) {
            $hasRobotsCol = Schema::hasColumn('projects', 'robots_index');
            $projectsIndexed = Project::query()
                ->published()
                ->when($hasRobotsCol, static fn ($q) => $q->where('robots_index', true))
                ->count();
            $projectsExcluded = $hasRobotsCol
                ? Project::query()->published()->where('robots_index', false)->count()
                : 0;
        }

        $postsIndexed = 0;
        $postsExcluded = 0;
        if (Schema::hasTable('blog_posts')) {
            $hasRobotsCol = Schema::hasColumn('blog_posts', 'robots_index');
            $postsIndexed = BlogPost::query()
                ->published()
                ->when($hasRobotsCol, static fn ($q) => $q->where('robots_index', true))
                ->count();
            $postsExcluded = $hasRobotsCol
                ? BlogPost::query()->published()->where('robots_index', false)->count()
                : 0;
        }

        return [
            'enabled' => $this->isEnabled(),
            'cached' => $this->isCached(),
            'static_pages' => $staticCount,
            'projects_indexed' => $projectsIndexed,
            'projects_excluded' => $projectsExcluded,
            'posts_indexed' => $postsIndexed,
            'posts_excluded' => $postsExcluded,
            'total_urls' => ($staticCount + $projectsIndexed + $postsIndexed) * 2, // AR + EN hreflang variants
        ];
    }

    private function buildXml(): string
    {
        $seo = (array) data_get($this->settings->all(), 'seo', []);
        $globalIndex = (bool) ($seo['robots_index'] ?? true);
        $pagesSeo = (array) ($seo['pages'] ?? []);

        $urls = [];

        if (! $globalIndex) {
            return view('public.seo.sitemap', ['urls' => []])->render();
        }

        $staticMap = [
            'home' => ['path' => '/', 'priority' => '1.0', 'changefreq' => 'daily'],
            'projects' => ['path' => '/projects', 'priority' => '0.9', 'changefreq' => 'weekly'],
            'blog' => ['path' => '/blog', 'priority' => '0.8', 'changefreq' => 'weekly'],
            'contact' => ['path' => '/contact', 'priority' => '0.7', 'changefreq' => 'monthly'],
        ];

        foreach ($staticMap as $pageKey => $meta) {
            if (! (bool) data_get($pagesSeo, "{$pageKey}.robots_index", true)) {
                continue;
            }

            $urls[] = [
                'loc' => LocalizedUrl::forLocale('ar', $meta['path']),
                'ar' => LocalizedUrl::forLocale('ar', $meta['path']),
                'en' => LocalizedUrl::forLocale('en', $meta['path']),
                'lastmod' => now()->toAtomString(),
                'changefreq' => $meta['changefreq'],
                'priority' => $meta['priority'],
                'image' => null,
            ];
        }

        if (Schema::hasTable('projects')) {
            $hasRobotsCol = Schema::hasColumn('projects', 'robots_index');
            Project::query()
                ->published()
                ->when($hasRobotsCol, static fn ($q) => $q->where('robots_index', true))
                ->ordered()
                ->get(['slug', 'title', 'cover_image', 'cover_webp', 'updated_at'])
                ->each(static function (Project $p) use (&$urls): void {
                    $path = '/projects/'.rawurlencode($p->slug);
                    $cover = $p->coverUrl();
                    $urls[] = [
                        'loc' => LocalizedUrl::forLocale('ar', $path),
                        'ar' => LocalizedUrl::forLocale('ar', $path),
                        'en' => LocalizedUrl::forLocale('en', $path),
                        'lastmod' => ($p->updated_at ?? now())->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority' => '0.9',
                        'image' => $cover ? [
                            'loc' => str_starts_with($cover, 'http') ? $cover : url($cover),
                            'title' => $p->getTranslation('title', 'ar'),
                        ] : null,
                    ];
                });
        }

        if (Schema::hasTable('blog_posts')) {
            $hasRobotsCol = Schema::hasColumn('blog_posts', 'robots_index');
            BlogPost::query()
                ->published()
                ->when($hasRobotsCol, static fn ($q) => $q->where('robots_index', true))
                ->latest('published_at')
                ->get(['slug', 'title', 'featured_image', 'featured_webp', 'updated_at'])
                ->each(static function (BlogPost $b) use (&$urls): void {
                    $path = '/blog/'.rawurlencode($b->slug);
                    $img = $b->imageUrl();
                    $urls[] = [
                        'loc' => LocalizedUrl::forLocale('ar', $path),
                        'ar' => LocalizedUrl::forLocale('ar', $path),
                        'en' => LocalizedUrl::forLocale('en', $path),
                        'lastmod' => ($b->updated_at ?? now())->toAtomString(),
                        'changefreq' => 'monthly',
                        'priority' => '0.7',
                        'image' => $img ? [
                            'loc' => str_starts_with($img, 'http') ? $img : url($img),
                            'title' => $b->getTranslation('title', 'ar'),
                        ] : null,
                    ];
                });
        }

        return view('public.seo.sitemap', ['urls' => $urls])->render();
    }
}
