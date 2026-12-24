<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\EmbedUrlService;
use App\Services\SeoMetaService;
use App\Services\SettingsService;
use App\Support\LocalizedUrl;
use Illuminate\View\View;

final class ContactController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly EmbedUrlService $embeds,
        private readonly SeoMetaService $seoMeta,
    ) {}

    public function index(): View
    {
        $siteSettings = $this->settings->all();
        $locale = app()->getLocale();

        $seoMeta = $this->seoMeta->forStaticPage('contact', $locale, [
            [
                '@context' => 'https://schema.org',
                '@type' => 'ContactPage',
                'name' => $locale === 'ar' ? 'تواصل مع مِلك' : 'Contact MELK',
                'url' => url()->current(),
            ],
            $this->seoMeta->breadcrumbSchema([
                ['name' => $locale === 'ar' ? 'الرئيسية' : 'Home', 'url' => LocalizedUrl::forLocale($locale, '/')],
                ['name' => $locale === 'ar' ? 'تواصل معنا' : 'Contact Us', 'url' => url()->current()],
            ]),
        ]);

        return view('public.contact', [
            'siteSettings' => $siteSettings,
            'mapEmbedUrl' => $this->embeds->googleMapEmbedUrl((string) data_get($siteSettings, 'contact.map_embed_url')),
            'seoMeta' => $seoMeta,
        ]);
    }
}
