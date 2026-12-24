<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\EmbedUrlService;
use App\Services\MediaOptimizationService;
use App\Services\PageContentService;
use App\Services\SettingsService;
use App\Services\SitemapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class SettingController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly PageContentService $pageContent,
        private readonly MediaOptimizationService $media,
        private readonly EmbedUrlService $embeds,
        private readonly SitemapService $sitemap,
        private readonly AuditLogService $audit,
    ) {}

    public function edit(): View
    {
        return view('admin.settings.edit', [
            'settings' => $this->settings->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'site_name_ar' => ['required', 'string', 'max:160'],
            'site_name_en' => ['required', 'string', 'max:160'],
            'tagline_ar' => ['nullable', 'string', 'max:160'],
            'tagline_en' => ['nullable', 'string', 'max:160'],
            'logo_file' => ['nullable', 'file', 'mimes:png,webp,jpg,jpeg', 'max:2048'],
            'reset_logo' => ['nullable', 'boolean'],

            'phone_primary' => ['nullable', 'string', 'max:30'],
            'phone_secondary' => ['nullable', 'string', 'max:30'],
            'whatsapp_number' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address_ar' => ['nullable', 'string', 'max:300'],
            'address_en' => ['nullable', 'string', 'max:300'],
            'working_hours_ar' => ['nullable', 'string', 'max:200'],
            'working_hours_en' => ['nullable', 'string', 'max:200'],
            'map_embed_url' => ['nullable', 'string', 'max:1500'],
            'map_link_url' => ['nullable', 'url:http,https', 'max:500'],

            'facebook' => ['nullable', 'url:http,https', 'max:255'],
            'instagram' => ['nullable', 'url:http,https', 'max:255'],
            'youtube' => ['nullable', 'url:http,https', 'max:255'],
            'tiktok' => ['nullable', 'url:http,https', 'max:255'],
            'linkedin' => ['nullable', 'url:http,https', 'max:255'],

            'hero_eyebrow_ar' => ['nullable', 'string', 'max:60'],
            'hero_eyebrow_en' => ['nullable', 'string', 'max:60'],
            'hero_title_ar' => ['required', 'string', 'max:70'],
            'hero_title_en' => ['required', 'string', 'max:80'],
            'hero_description_ar' => ['nullable', 'string', 'max:220'],
            'hero_description_en' => ['nullable', 'string', 'max:240'],
            'concept_video_url' => ['nullable', 'url:http,https', 'max:300'],
            'concept_video_title_ar' => ['nullable', 'string', 'max:250'],
            'concept_video_title_en' => ['nullable', 'string', 'max:250'],
            'concept_video_subtitle_ar' => ['nullable', 'string', 'max:500'],
            'concept_video_subtitle_en' => ['nullable', 'string', 'max:500'],

            'ga4_measurement_id' => ['nullable', 'string', 'max:40', 'regex:/^(G-[A-Z0-9]+)?$/i'],
            'meta_pixel_id' => ['nullable', 'string', 'max:30', 'regex:/^(\d{8,20})?$/'],
            'gtm_container_id' => ['nullable', 'string', 'max:30', 'regex:/^(GTM-[A-Z0-9]+)?$/i'],
            'turnstile_site_key' => ['nullable', 'string', 'max:120'],
            'turnstile_secret_key' => ['nullable', 'string', 'max:120'],

            'seo_title_ar' => ['nullable', 'string', 'max:200'],
            'seo_title_en' => ['nullable', 'string', 'max:200'],
            'seo_description_ar' => ['nullable', 'string', 'max:350'],
            'seo_description_en' => ['nullable', 'string', 'max:350'],
        ], [
            'hero_title_ar.max' => 'العنوان الرئيسي (عربي) يجب ألا يتجاوز 70 حرفاً للحفاظ على ظهور فورم التسجيل بالكامل في أول شاشة.',
            'hero_title_en.max' => 'العنوان الرئيسي (إنجليزي) يجب ألا يتجاوز 80 حرفاً للحفاظ على تناسق أول شاشة.',
            'hero_description_ar.max' => 'وصف Hero (عربي) يجب ألا يتجاوز 220 حرفاً للحفاظ على تناسق الشاشة الأولى.',
            'hero_description_en.max' => 'وصف Hero (إنجليزي) يجب ألا يتجاوز 240 حرفاً.',
        ]);

        $current = $this->settings->all();
        $logoPath = data_get($current, 'branding.logo_path');

        if ($request->boolean('reset_logo')) {
            $this->media->deleteIfLocal($logoPath);
            $logoPath = null;
        } elseif ($request->hasFile('logo_file')) {
            $this->media->deleteIfLocal($logoPath);
            $stored = $this->media->storeImage($request->file('logo_file'), 'branding', 600);
            $logoPath = $stored['webp'] ?: $stored['original'];
        }

        $cleanMap = ! empty($data['map_embed_url']) ? $this->embeds->googleMapEmbedUrl($data['map_embed_url']) : '';
        if (! empty($data['map_embed_url']) && $cleanMap === null) {
            return back()->withErrors(['map_embed_url' => 'رابط تضمين الخريطة يجب أن يكون من Google Maps HTTPS فقط.']);
        }

        if (! empty($data['concept_video_url']) && $this->embeds->videoEmbedUrl($data['concept_video_url']) === null) {
            return back()->withErrors(['concept_video_url' => 'رابط الفيديو يجب أن يكون من YouTube أو Vimeo فقط.']);
        }

        $this->settings->put('branding', 'branding', [
            'site_name' => ['ar' => $data['site_name_ar'], 'en' => $data['site_name_en']],
            'tagline' => ['ar' => (string) ($data['tagline_ar'] ?? ''), 'en' => (string) ($data['tagline_en'] ?? '')],
            'logo_path' => $logoPath,
            'logo_light_path' => $logoPath,
        ]);

        $this->settings->put('contact', 'contact', [
            'phone_primary' => (string) ($data['phone_primary'] ?? ''),
            'phone_secondary' => (string) ($data['phone_secondary'] ?? ''),
            'whatsapp_number' => (string) ($data['whatsapp_number'] ?? ''),
            'email' => (string) ($data['email'] ?? ''),
            'address' => ['ar' => (string) ($data['address_ar'] ?? ''), 'en' => (string) ($data['address_en'] ?? '')],
            'working_hours' => ['ar' => (string) ($data['working_hours_ar'] ?? ''), 'en' => (string) ($data['working_hours_en'] ?? '')],
            'map_embed_url' => (string) $cleanMap,
            'map_link_url' => (string) ($data['map_link_url'] ?? ''),
        ]);

        $this->settings->put('social', 'social', [
            'facebook' => (string) ($data['facebook'] ?? ''),
            'instagram' => (string) ($data['instagram'] ?? ''),
            'youtube' => (string) ($data['youtube'] ?? ''),
            'tiktok' => (string) ($data['tiktok'] ?? ''),
            'linkedin' => (string) ($data['linkedin'] ?? ''),
        ]);

        $this->settings->put('landing', 'landing', [
            'hero_eyebrow' => ['ar' => (string) ($data['hero_eyebrow_ar'] ?? ''), 'en' => (string) ($data['hero_eyebrow_en'] ?? '')],
            'hero_title' => ['ar' => $data['hero_title_ar'], 'en' => $data['hero_title_en']],
            'hero_description' => ['ar' => (string) ($data['hero_description_ar'] ?? ''), 'en' => (string) ($data['hero_description_en'] ?? '')],
            'concept_video_url' => (string) ($data['concept_video_url'] ?? ''),
            'concept_video_title' => ['ar' => (string) ($data['concept_video_title_ar'] ?? ''), 'en' => (string) ($data['concept_video_title_en'] ?? '')],
            'concept_video_subtitle' => ['ar' => (string) ($data['concept_video_subtitle_ar'] ?? ''), 'en' => (string) ($data['concept_video_subtitle_en'] ?? '')],
            'show_housing_models' => $request->boolean('show_housing_models'),
            'show_first_100' => $request->boolean('show_first_100'),
            'show_testimonials' => $request->boolean('show_testimonials'),
            'show_blog_preview' => $request->boolean('show_blog_preview'),
        ]);

        $existingTracking = (array) ($current['tracking'] ?? []);
        $existingSecret = (string) ($existingTracking['turnstile_secret_key'] ?? '');
        $this->settings->put('tracking', 'tracking', array_merge($existingTracking, [
            'ga4_measurement_id' => strtoupper(trim((string) ($data['ga4_measurement_id'] ?? ''))),
            'meta_pixel_id' => trim((string) ($data['meta_pixel_id'] ?? '')),
            'gtm_container_id' => strtoupper(trim((string) ($data['gtm_container_id'] ?? ''))),
            'tiktok_pixel_id' => '',
            'cookie_consent_enabled' => $request->boolean('cookie_consent_enabled'),
            'turnstile_site_key' => trim((string) ($data['turnstile_site_key'] ?? '')),
            'turnstile_secret_key' => ! empty($data['turnstile_secret_key']) ? trim((string) $data['turnstile_secret_key']) : $existingSecret,
        ]));

        $existingSeo = (array) ($current['seo'] ?? []);
        $existingSeo['default_title'] = ['ar' => (string) ($data['seo_title_ar'] ?? ''), 'en' => (string) ($data['seo_title_en'] ?? '')];
        $existingSeo['default_description'] = ['ar' => (string) ($data['seo_description_ar'] ?? ''), 'en' => (string) ($data['seo_description_en'] ?? '')];
        $this->settings->put('seo', 'seo', $existingSeo);
        $this->sitemap->flush();

        $this->pageContent->mergeAndSave([
            'hero' => [
                'eyebrow' => [
                    'ar' => (string) (! empty($data['hero_eyebrow_ar']) ? $data['hero_eyebrow_ar'] : data_get($this->pageContent->all(), 'hero.eyebrow.ar')),
                    'en' => (string) (! empty($data['hero_eyebrow_en']) ? $data['hero_eyebrow_en'] : data_get($this->pageContent->all(), 'hero.eyebrow.en')),
                ],
                'title' => ['ar' => $data['hero_title_ar'], 'en' => $data['hero_title_en']],
                'description' => [
                    'ar' => (string) (! empty($data['hero_description_ar']) ? $data['hero_description_ar'] : data_get($this->pageContent->all(), 'hero.description.ar')),
                    'en' => (string) (! empty($data['hero_description_en']) ? $data['hero_description_en'] : data_get($this->pageContent->all(), 'hero.description.en')),
                ],
            ],
            'video' => [
                'title' => [
                    'ar' => (string) (! empty($data['concept_video_title_ar']) ? $data['concept_video_title_ar'] : data_get($this->pageContent->all(), 'video.title.ar')),
                    'en' => (string) (! empty($data['concept_video_title_en']) ? $data['concept_video_title_en'] : data_get($this->pageContent->all(), 'video.title.en')),
                ],
                'subtitle' => [
                    'ar' => (string) (! empty($data['concept_video_subtitle_ar']) ? $data['concept_video_subtitle_ar'] : data_get($this->pageContent->all(), 'video.subtitle.ar')),
                    'en' => (string) (! empty($data['concept_video_subtitle_en']) ? $data['concept_video_subtitle_en'] : data_get($this->pageContent->all(), 'video.subtitle.en')),
                ],
            ],
        ]);

        $this->audit->record('settings.updated');

        return back()->with('success', 'تم حفظ إعدادات الموقع والهوية والتتبع بنجاح.');
    }
}
