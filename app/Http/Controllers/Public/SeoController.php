<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use App\Services\SitemapService;
use Illuminate\Http\Response;

final class SeoController extends Controller
{
    public function __construct(
        private readonly SitemapService $sitemap,
        private readonly SettingsService $settings,
    ) {}

    public function sitemap(): Response
    {
        if (! $this->sitemap->isEnabled()) {
            abort(404);
        }

        $xml = $this->sitemap->getXml();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function robots(): Response
    {
        $seo = (array) data_get($this->settings->all(), 'seo', []);
        $custom = trim((string) ($seo['custom_robots_txt'] ?? ''));

        if ($custom !== '') {
            return response($custom."\n", 200, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Cache-Control' => 'public, max-age=3600',
            ]);
        }

        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /admin/',
            'Disallow: /portal',
            'Disallow: /portal/',
            'Disallow: /t/',
        ];

        if (! (bool) ($seo['robots_index'] ?? true)) {
            $lines[] = 'Disallow: /';
        } elseif ($this->sitemap->isEnabled()) {
            $lines[] = 'Sitemap: '.url('/sitemap.xml');
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
