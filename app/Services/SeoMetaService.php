<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BlogPost;
use App\Models\Project;
use App\Support\LocalizedUrl;
use Illuminate\Support\Facades\Storage;

final class SeoMetaService
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    /**
     * Validate and decode optional custom JSON-LD string.
     * Returns null when empty; throws ValidationException on malformed JSON.
     *
     * @return array<string, mixed>|null
     */
    public function parseCustomJsonLd(?string $raw): ?array
    {
        $trimmed = trim((string) $raw);
        if ($trimmed === '') {
            return null;
        }

        try {
            $decoded = json_decode($trimmed, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    public function isValidJsonLd(?string $raw): bool
    {
        $trimmed = trim((string) $raw);
        if ($trimmed === '') {
            return true;
        }

        try {
            $decoded = json_decode($trimmed, true, 16, JSON_THROW_ON_ERROR);

            return is_array($decoded);
        } catch (\JsonException) {
            return false;
        }
    }

    /**
     * Build complete SEO head payload for a static page (home, projects, blog, contact).
     *
     * @param  array<int, array<string, mixed>>  $extraSchemas
     * @return array<string, mixed>
     */
    public function forStaticPage(string $pageKey, string $locale, array $extraSchemas = []): array
    {
        $all = $this->settings->all();
        $seo = (array) ($all['seo'] ?? []);
        $page = (array) data_get($seo, "pages.{$pageKey}", []);

        $defaultTitle = (string) data_get($seo, "default_title.{$locale}", '');
        $defaultDesc = (string) data_get($seo, "default_description.{$locale}", '');
        $defaultKeywords = (string) data_get($seo, "default_keywords.{$locale}", '');

        $title = trim((string) data_get($page, "meta_title.{$locale}", '')) ?: $defaultTitle;
        $description = trim((string) data_get($page, "meta_description.{$locale}", '')) ?: $defaultDesc;
        $keywords = trim((string) data_get($page, "meta_keywords.{$locale}", '')) ?: $defaultKeywords;

        $ogTitle = trim((string) data_get($page, "og_title.{$locale}", ''))
            ?: (trim((string) data_get($seo, "og_title.{$locale}", '')) ?: $title);
        $ogDesc = trim((string) data_get($page, "og_description.{$locale}", ''))
            ?: (trim((string) data_get($seo, "og_description.{$locale}", '')) ?: $description);

        $globalIndex = (bool) ($seo['robots_index'] ?? true);
        $globalFollow = (bool) ($seo['robots_follow'] ?? true);
        $pageIndex = $globalIndex && (bool) ($page['robots_index'] ?? true);
        $pageFollow = $globalFollow && (bool) ($page['robots_follow'] ?? true);

        $canonical = trim((string) data_get($page, "canonical_url.{$locale}", '')) ?: url()->current();
        $ogImage = $this->defaultOgImageUrl($seo);

        $schemas = $extraSchemas;
        $globalCustom = $this->parseCustomJsonLd((string) ($seo['global_custom_json_ld'] ?? ''));
        if ($globalCustom !== null) {
            $schemas[] = $globalCustom;
        }

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'author' => (string) data_get($seo, "meta_author.{$locale}", data_get($all, "branding.site_name.{$locale}", 'MELK')),
            'robots' => ($pageIndex ? 'index' : 'noindex').', '.($pageFollow ? 'follow' : 'nofollow'),
            'canonical' => $canonical,
            'og_type' => (string) ($seo['og_type'] ?? 'website'),
            'og_title' => $ogTitle,
            'og_description' => $ogDesc,
            'og_image' => $ogImage,
            'twitter_handle' => $this->normalizeTwitterHandle((string) ($seo['twitter_handle'] ?? '')),
            'google_verification' => trim((string) ($seo['google_site_verification'] ?? '')),
            'bing_verification' => trim((string) ($seo['bing_site_verification'] ?? '')),
            'json_ld' => $schemas,
        ];
    }

    /**
     * Build complete SEO head payload for a Project detail page.
     *
     * @return array<string, mixed>
     */
    public function forProject(Project $project, string $locale): array
    {
        $all = $this->settings->all();
        $seo = (array) ($all['seo'] ?? []);
        $brand = $locale === 'ar' ? 'مِلك' : 'MELK';

        $entityTitle = $project->getTranslation('title', $locale);
        $entitySub = $project->getTranslation('subtitle', $locale);

        $rawMetaTitle = trim((string) $project->getTranslation('meta_title', $locale, false));
        $title = $rawMetaTitle !== '' ? $rawMetaTitle : ($entityTitle.' | '.$brand);

        $description = trim((string) $project->getTranslation('meta_description', $locale, false))
            ?: ($entitySub ?: (string) data_get($seo, "default_description.{$locale}", ''));

        $keywords = trim((string) $project->getTranslation('meta_keywords', $locale, false))
            ?: (string) data_get($seo, "default_keywords.{$locale}", '');

        $ogTitle = trim((string) $project->getTranslation('og_title', $locale, false)) ?: $title;
        $ogDesc = trim((string) $project->getTranslation('og_description', $locale, false)) ?: $description;
        $ogImage = $this->absoluteUrl($project->ogImageUrl() ?: $project->coverUrl()) ?: $this->defaultOgImageUrl($seo);

        $globalIndex = (bool) ($seo['robots_index'] ?? true);
        $globalFollow = (bool) ($seo['robots_follow'] ?? true);
        $index = $globalIndex && (bool) ($project->robots_index ?? true);
        $follow = $globalFollow && (bool) ($project->robots_follow ?? true);

        $canonical = trim((string) ($project->canonical_url ?? '')) ?: url()->current();

        $schemas = [
            array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'ApartmentComplex',
                'name' => $entityTitle,
                'description' => $description,
                'url' => $canonical,
                'image' => $ogImage,
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => $project->getTranslation('address', $locale),
                    'addressLocality' => $project->getTranslation('city', $locale),
                    'addressCountry' => 'EG',
                ],
            ], static fn ($v): bool => $v !== null && $v !== ''),
            $this->breadcrumbSchema([
                ['name' => $locale === 'ar' ? 'الرئيسية' : 'Home', 'url' => LocalizedUrl::forLocale($locale, '/')],
                ['name' => $locale === 'ar' ? 'المشاريع' : 'Projects', 'url' => LocalizedUrl::forLocale($locale, '/projects')],
                ['name' => $entityTitle, 'url' => $canonical],
            ]),
        ];

        $entityCustom = $this->parseCustomJsonLd($project->custom_json_ld);
        if ($entityCustom !== null) {
            $schemas[] = $entityCustom;
        }

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'author' => (string) data_get($seo, "meta_author.{$locale}", $brand),
            'robots' => ($index ? 'index' : 'noindex').', '.($follow ? 'follow' : 'nofollow'),
            'canonical' => $canonical,
            'og_type' => 'website',
            'og_title' => $ogTitle,
            'og_description' => $ogDesc,
            'og_image' => $ogImage,
            'twitter_handle' => $this->normalizeTwitterHandle((string) ($seo['twitter_handle'] ?? '')),
            'google_verification' => trim((string) ($seo['google_site_verification'] ?? '')),
            'bing_verification' => trim((string) ($seo['bing_site_verification'] ?? '')),
            'json_ld' => $schemas,
        ];
    }

    /**
     * Build complete SEO head payload for a Blog Post page.
     *
     * @return array<string, mixed>
     */
    public function forBlogPost(BlogPost $post, string $locale): array
    {
        $all = $this->settings->all();
        $seo = (array) ($all['seo'] ?? []);
        $brand = $locale === 'ar' ? 'مِلك' : 'MELK';
        $siteName = (string) data_get($all, "branding.site_name.{$locale}", $brand);

        $entityTitle = $post->getTranslation('title', $locale);
        $entityExcerpt = $post->getTranslation('excerpt', $locale);

        $rawMetaTitle = trim((string) $post->getTranslation('meta_title', $locale, false));
        $title = $rawMetaTitle !== '' ? $rawMetaTitle : ($entityTitle.' | '.$brand);

        $description = trim((string) $post->getTranslation('meta_description', $locale, false))
            ?: ($entityExcerpt ?: (string) data_get($seo, "default_description.{$locale}", ''));

        $keywords = trim((string) $post->getTranslation('meta_keywords', $locale, false))
            ?: (string) data_get($seo, "default_keywords.{$locale}", '');

        $ogTitle = trim((string) $post->getTranslation('og_title', $locale, false)) ?: $title;
        $ogDesc = trim((string) $post->getTranslation('og_description', $locale, false)) ?: $description;
        $ogImage = $this->absoluteUrl($post->ogImageUrl() ?: $post->imageUrl()) ?: $this->defaultOgImageUrl($seo);

        $globalIndex = (bool) ($seo['robots_index'] ?? true);
        $globalFollow = (bool) ($seo['robots_follow'] ?? true);
        $index = $globalIndex && (bool) ($post->robots_index ?? true);
        $follow = $globalFollow && (bool) ($post->robots_follow ?? true);

        $canonical = trim((string) ($post->canonical_url ?? '')) ?: url()->current();

        $schemas = [
            array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'BlogPosting',
                'headline' => $entityTitle,
                'description' => $description,
                'image' => $ogImage,
                'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
                'datePublished' => $post->published_at?->toIso8601String(),
                'dateModified' => $post->updated_at?->toIso8601String(),
                'inLanguage' => $locale === 'ar' ? 'ar-EG' : 'en-US',
                'author' => [
                    '@type' => 'Organization',
                    'name' => $siteName,
                    'url' => url('/'),
                ],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => $siteName,
                    'url' => url('/'),
                ],
            ], static fn ($v): bool => $v !== null && $v !== ''),
            $this->breadcrumbSchema([
                ['name' => $locale === 'ar' ? 'الرئيسية' : 'Home', 'url' => LocalizedUrl::forLocale($locale, '/')],
                ['name' => $locale === 'ar' ? 'المدونة' : 'Blog', 'url' => LocalizedUrl::forLocale($locale, '/blog')],
                ['name' => $entityTitle, 'url' => $canonical],
            ]),
        ];

        $entityCustom = $this->parseCustomJsonLd($post->custom_json_ld);
        if ($entityCustom !== null) {
            $schemas[] = $entityCustom;
        }

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $keywords,
            'author' => (string) data_get($seo, "meta_author.{$locale}", $siteName),
            'robots' => ($index ? 'index' : 'noindex').', '.($follow ? 'follow' : 'nofollow'),
            'canonical' => $canonical,
            'og_type' => 'article',
            'og_title' => $ogTitle,
            'og_description' => $ogDesc,
            'og_image' => $ogImage,
            'article_published_time' => $post->published_at?->toIso8601String(),
            'article_modified_time' => $post->updated_at?->toIso8601String(),
            'twitter_handle' => $this->normalizeTwitterHandle((string) ($seo['twitter_handle'] ?? '')),
            'google_verification' => trim((string) ($seo['google_site_verification'] ?? '')),
            'bing_verification' => trim((string) ($seo['bing_site_verification'] ?? '')),
            'json_ld' => $schemas,
        ];
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    public function breadcrumbSchema(array $items): array
    {
        $list = [];
        foreach (array_values($items) as $idx => $item) {
            $list[] = [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }

    /** @param array<string, mixed> $seo */
    private function defaultOgImageUrl(array $seo): ?string
    {
        $path = trim((string) ($seo['default_og_image'] ?? ''));
        if ($path === '') {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return $this->absoluteUrl(Storage::disk('public')->url($path));
    }

    private function absoluteUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return url($url);
    }

    private function normalizeTwitterHandle(string $handle): string
    {
        $clean = trim($handle);
        if ($clean === '') {
            return '';
        }

        return str_starts_with($clean, '@') ? $clean : '@'.$clean;
    }
}
