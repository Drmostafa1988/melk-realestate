<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\HousingModel;
use App\Models\Project;
use App\Models\VideoTestimonial;
use App\Services\CalculatorService;
use App\Services\EmbedUrlService;
use App\Services\SeoMetaService;
use App\Services\SettingsService;
use Illuminate\View\View;

final class HomeController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly CalculatorService $calculator,
        private readonly EmbedUrlService $embeds,
        private readonly SeoMetaService $seoMeta,
    ) {}

    public function index(): View
    {
        $locale = app()->getLocale();
        $siteSettings = $this->settings->all();
        $calculatorConfig = $this->calculator->config();
        $initialCalc = $this->calculator->evaluate((int) $calculatorConfig['default_budget_egp']);

        $currentProjects = Project::query()
            ->published()
            ->current()
            ->with(['units'])
            ->ordered()
            ->take(3)
            ->get();

        $completedProjectsCount = Project::query()
            ->published()
            ->completed()
            ->count();

        $testimonials = VideoTestimonial::query()
            ->active()
            ->ordered()
            ->get()
            ->map(function (VideoTestimonial $item) use ($locale): array {
                return [
                    'id' => $item->id,
                    'name' => $item->getTranslation('client_name', $locale),
                    'subtitle' => $item->getTranslation('client_subtitle', $locale),
                    'quote' => $item->getTranslation('quote', $locale),
                    'provider' => $item->video_provider,
                    'embed_url' => $this->embeds->videoEmbedUrl($item->video_url),
                    'raw_video_url' => $item->video_provider === 'mp4' ? $item->video_url : null,
                    'thumbnail' => $item->thumbnailUrl() ?: $this->embeds->youtubeThumbnailUrl($item->video_url),
                ];
            })
            ->values();

        $faqs = Faq::query()
            ->active()
            ->ordered()
            ->get();

        $housingModels = HousingModel::query()
            ->active()
            ->ordered()
            ->get();

        $latestPosts = BlogPost::query()
            ->published()
            ->with(['category'])
            ->latest('published_at')
            ->take(3)
            ->get();

        $conceptVideoEmbed = $this->embeds->videoEmbedUrl((string) data_get($siteSettings, 'landing.concept_video_url'));
        $conceptVideoThumb = $this->embeds->youtubeThumbnailUrl((string) data_get($siteSettings, 'landing.concept_video_url'));

        // Structured Data JSON-LD (RealEstateAgent + WebSite + FAQPage)
        $schemas = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'RealEstateAgent',
                'name' => data_get($siteSettings, "branding.site_name.{$locale}", config('app.name')),
                'url' => url('/'),
                'telephone' => data_get($siteSettings, 'contact.phone_primary'),
                'email' => data_get($siteSettings, 'contact.email'),
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => data_get($siteSettings, "contact.address.{$locale}"),
                    'addressCountry' => 'EG',
                ],
                'sameAs' => array_values(array_filter((array) ($siteSettings['social'] ?? []))),
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => data_get($siteSettings, "branding.site_name.{$locale}", config('app.name')),
                'url' => url('/'),
                'inLanguage' => $locale === 'ar' ? 'ar-EG' : 'en-US',
            ],
        ];

        if ($faqs->isNotEmpty()) {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $faqs->map(static fn (Faq $faq): array => [
                    '@type' => 'Question',
                    'name' => $faq->getTranslation('question', $locale),
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $faq->getTranslation('answer', $locale),
                    ],
                ])->all(),
            ];
        }

        $seoMeta = $this->seoMeta->forStaticPage('home', $locale, $schemas);

        return view('public.home', [
            'siteSettings' => $siteSettings,
            'calculatorConfig' => $calculatorConfig,
            'initialCalc' => $initialCalc,
            'currentProjects' => $currentProjects,
            'completedProjectsCount' => $completedProjectsCount,
            'testimonials' => $testimonials,
            'faqs' => $faqs,
            'housingModels' => $housingModels,
            'latestPosts' => $latestPosts,
            'conceptVideoEmbed' => $conceptVideoEmbed,
            'conceptVideoThumb' => $conceptVideoThumb,
            'seoMeta' => $seoMeta,
        ]);
    }
}
