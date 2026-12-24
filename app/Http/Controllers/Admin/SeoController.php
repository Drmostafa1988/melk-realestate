<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SeoRedirect;
use App\Services\AuditLogService;
use App\Services\MediaOptimizationService;
use App\Services\SeoMetaService;
use App\Services\SettingsService;
use App\Services\SitemapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class SeoController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly SeoMetaService $seoMeta,
        private readonly SitemapService $sitemap,
        private readonly MediaOptimizationService $media,
        private readonly AuditLogService $audit,
    ) {}

    public function index(Request $request): View
    {
        $activeTab = in_array($request->query('tab'), ['global', 'pages', 'technical', 'redirects'], true)
            ? (string) $request->query('tab')
            : 'global';

        $rq = trim((string) $request->query('rq', ''));
        $rtype = (string) $request->query('rtype', '');
        $rstatus = (string) $request->query('rstatus', '');

        $redirects = SeoRedirect::query()
            ->when($rq !== '', static function ($q) use ($rq): void {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $rq).'%';
                $q->where(static function ($inner) use ($like): void {
                    $inner->where('source_url', 'like', $like)
                        ->orWhere('destination_url', 'like', $like)
                        ->orWhere('notes', 'like', $like);
                });
            })
            ->when(in_array($rtype, SeoRedirect::TYPES, true), static fn ($q) => $q->where('redirect_type', $rtype))
            ->when(in_array($rstatus, ['active', 'inactive'], true), static fn ($q) => $q->where('is_active', $rstatus === 'active'))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.seo.index', [
            'activeTab' => $activeTab,
            'seo' => (array) data_get($this->settings->all(), 'seo', []),
            'sitemapStats' => $this->sitemap->getStats(),
            'redirects' => $redirects,
            'redirectFilters' => $request->only(['rq', 'rtype', 'rstatus']),
            'staticPagesCatalog' => [
                'home' => ['label' => 'الصفحة الرئيسية (Landing Page)', 'path' => '/'],
                'projects' => ['label' => 'صفحة المشاريع (الحالية والسابقة)', 'path' => '/projects'],
                'blog' => ['label' => 'صفحة المدونة والمقالات', 'path' => '/blog'],
                'contact' => ['label' => 'صفحة تواصل معنا', 'path' => '/contact'],
            ],
        ]);
    }

    public function updateGlobal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'default_title_ar' => ['required', 'string', 'max:180'],
            'default_title_en' => ['required', 'string', 'max:180'],
            'default_description_ar' => ['nullable', 'string', 'max:350'],
            'default_description_en' => ['nullable', 'string', 'max:350'],
            'default_keywords_ar' => ['nullable', 'string', 'max:400'],
            'default_keywords_en' => ['nullable', 'string', 'max:400'],
            'meta_author_ar' => ['nullable', 'string', 'max:150'],
            'meta_author_en' => ['nullable', 'string', 'max:150'],
            'og_type' => ['required', Rule::in(['website', 'article', 'profile'])],
            'og_title_ar' => ['nullable', 'string', 'max:180'],
            'og_title_en' => ['nullable', 'string', 'max:180'],
            'og_description_ar' => ['nullable', 'string', 'max:350'],
            'og_description_en' => ['nullable', 'string', 'max:350'],
            'default_og_image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_default_og_image' => ['nullable', 'boolean'],
            'twitter_handle' => ['nullable', 'string', 'max:60', 'regex:/^@?[A-Za-z0-9_]*$/'],
            'google_site_verification' => ['nullable', 'string', 'max:200'],
            'bing_site_verification' => ['nullable', 'string', 'max:200'],
            'global_custom_json_ld' => ['nullable', 'string', 'max:15000'],
        ]);

        if (! $this->seoMeta->isValidJsonLd($data['global_custom_json_ld'] ?? null)) {
            return back()->withInput()->withErrors([
                'global_custom_json_ld' => 'كود JSON-LD المخصص غير صالح — يرجى التأكد من صحة صيغة JSON.',
            ]);
        }

        $seo = (array) data_get($this->settings->all(), 'seo', []);
        $ogImage = $seo['default_og_image'] ?? null;

        if ($request->boolean('remove_default_og_image')) {
            $this->media->deleteIfLocal($ogImage);
            $ogImage = null;
        } elseif ($request->hasFile('default_og_image_file')) {
            $this->media->deleteIfLocal($ogImage);
            $stored = $this->media->storeImage($request->file('default_og_image_file'), 'seo/og', 1200);
            $ogImage = $stored['webp'] ?: $stored['original'];
        }

        $seo['default_title'] = ['ar' => $data['default_title_ar'], 'en' => $data['default_title_en']];
        $seo['default_description'] = ['ar' => (string) ($data['default_description_ar'] ?? ''), 'en' => (string) ($data['default_description_en'] ?? '')];
        $seo['default_keywords'] = ['ar' => (string) ($data['default_keywords_ar'] ?? ''), 'en' => (string) ($data['default_keywords_en'] ?? '')];
        $seo['meta_author'] = ['ar' => (string) ($data['meta_author_ar'] ?? ''), 'en' => (string) ($data['meta_author_en'] ?? '')];
        $seo['og_type'] = $data['og_type'];
        $seo['og_title'] = ['ar' => (string) ($data['og_title_ar'] ?? ''), 'en' => (string) ($data['og_title_en'] ?? '')];
        $seo['og_description'] = ['ar' => (string) ($data['og_description_ar'] ?? ''), 'en' => (string) ($data['og_description_en'] ?? '')];
        $seo['default_og_image'] = $ogImage;
        $seo['twitter_handle'] = trim((string) ($data['twitter_handle'] ?? ''));
        $seo['robots_index'] = $request->boolean('robots_index');
        $seo['robots_follow'] = $request->boolean('robots_follow');
        $seo['google_site_verification'] = trim((string) ($data['google_site_verification'] ?? ''));
        $seo['bing_site_verification'] = trim((string) ($data['bing_site_verification'] ?? ''));
        $seo['global_custom_json_ld'] = trim((string) ($data['global_custom_json_ld'] ?? ''));

        $this->settings->put('seo', 'seo', $seo);
        $this->sitemap->flush();
        $this->audit->record('seo.global_updated');

        return redirect()->route('admin.seo.index', ['tab' => 'global'])
            ->with('success', 'تم حفظ إعدادات SEO العامة وأكواد التحقق وصورة OpenGraph بنجاح.');
    }

    public function updatePages(Request $request): RedirectResponse
    {
        $pageKeys = ['home', 'projects', 'blog', 'contact'];
        $rules = [];
        foreach ($pageKeys as $key) {
            $rules["pages.{$key}.meta_title_ar"] = ['nullable', 'string', 'max:180'];
            $rules["pages.{$key}.meta_title_en"] = ['nullable', 'string', 'max:180'];
            $rules["pages.{$key}.meta_description_ar"] = ['nullable', 'string', 'max:350'];
            $rules["pages.{$key}.meta_description_en"] = ['nullable', 'string', 'max:350'];
            $rules["pages.{$key}.meta_keywords_ar"] = ['nullable', 'string', 'max:400'];
            $rules["pages.{$key}.meta_keywords_en"] = ['nullable', 'string', 'max:400'];
            $rules["pages.{$key}.canonical_ar"] = ['nullable', 'url:http,https', 'max:500'];
            $rules["pages.{$key}.canonical_en"] = ['nullable', 'url:http,https', 'max:500'];
        }

        $validated = $request->validate($rules);
        $seo = (array) data_get($this->settings->all(), 'seo', []);
        $pagesPayload = (array) ($seo['pages'] ?? []);

        foreach ($pageKeys as $key) {
            $input = (array) data_get($validated, "pages.{$key}", []);
            $pagesPayload[$key] = [
                'meta_title' => ['ar' => (string) ($input['meta_title_ar'] ?? ''), 'en' => (string) ($input['meta_title_en'] ?? '')],
                'meta_description' => ['ar' => (string) ($input['meta_description_ar'] ?? ''), 'en' => (string) ($input['meta_description_en'] ?? '')],
                'meta_keywords' => ['ar' => (string) ($input['meta_keywords_ar'] ?? ''), 'en' => (string) ($input['meta_keywords_en'] ?? '')],
                'canonical_url' => ['ar' => (string) ($input['canonical_ar'] ?? ''), 'en' => (string) ($input['canonical_en'] ?? '')],
                'robots_index' => $request->boolean("pages.{$key}.robots_index"),
                'robots_follow' => $request->boolean("pages.{$key}.robots_follow"),
            ];
        }

        $seo['pages'] = $pagesPayload;
        $this->settings->put('seo', 'seo', $seo);
        $this->sitemap->flush();
        $this->audit->record('seo.pages_updated');

        return redirect()->route('admin.seo.index', ['tab' => 'pages'])
            ->with('success', 'تم حفظ إعدادات SEO لكل صفحة رئيسية بنجاح.');
    }

    public function updateTechnical(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'custom_robots_txt' => ['nullable', 'string', 'max:8000'],
            'custom_sitemap_xml' => ['nullable', 'string', 'max:60000'],
        ]);

        $customXml = trim((string) ($data['custom_sitemap_xml'] ?? ''));
        if ($customXml !== '' && ! str_contains($customXml, '<urlset')) {
            return back()->withInput()->withErrors([
                'custom_sitemap_xml' => 'ملف Sitemap المخصص يجب أن يحتوي على بنية XML صحيحة (<urlset>).',
            ]);
        }

        $seo = (array) data_get($this->settings->all(), 'seo', []);
        $seo['sitemap_enabled'] = $request->boolean('sitemap_enabled');
        $seo['custom_robots_txt'] = trim((string) ($data['custom_robots_txt'] ?? ''));
        $seo['custom_sitemap_xml'] = $customXml;

        $this->settings->put('seo', 'seo', $seo);
        $this->sitemap->flush();
        $this->audit->record('seo.technical_updated');

        return redirect()->route('admin.seo.index', ['tab' => 'technical'])
            ->with('success', 'تم تحديث إعدادات خريطة الموقع (Sitemap) وملف Robots.txt بنجاح.');
    }

    public function refreshSitemap(): RedirectResponse
    {
        $this->sitemap->flush();
        $this->sitemap->getXml();
        $this->audit->record('seo.sitemap_refreshed');

        return redirect()->route('admin.seo.index', ['tab' => 'technical'])
            ->with('success', 'تم مسح كاش خريطة الموقع وإعادة توليد Sitemap XML بنجاح.');
    }

    public function storeRedirect(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source_url' => ['required', 'string', 'max:500'],
            'destination_url' => ['nullable', 'string', 'max:500'],
            'redirect_type' => ['required', Rule::in(SeoRedirect::TYPES)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $normalized = SeoRedirect::normalizeUrl($data['source_url']);
        if ($normalized === '/' || str_starts_with($normalized, '/admin')) {
            return back()->withInput()->withErrors([
                'source_url' => 'لا يمكن إنشاء تحويل على الصفحة الرئيسية أو مسارات لوحة التحكم.',
            ]);
        }

        if (SeoRedirect::query()->where('source_url_normalized', $normalized)->exists()) {
            return back()->withInput()->withErrors([
                'source_url' => 'يوجد تحويل مسجل مسبقاً لنفس الرابط المصدر.',
            ]);
        }

        $isGone = in_array($data['redirect_type'], ['410', '451'], true);
        $destination = $isGone ? null : trim((string) ($data['destination_url'] ?? ''));

        if (! $isGone && ($destination === null || $destination === '')) {
            return back()->withInput()->withErrors([
                'destination_url' => 'يجب إدخال الرابط الوجهة لأنواع التحويل 301 / 302 / 307.',
            ]);
        }

        if (! SeoRedirect::isSafeDestination($destination)) {
            return back()->withInput()->withErrors([
                'destination_url' => 'الرابط الوجهة غير آمن — يجب أن يبدأ بـ / أو https:// فقط.',
            ]);
        }

        if (! $isGone && SeoRedirect::wouldCreateLoop($normalized, $destination)) {
            return back()->withInput()->withErrors([
                'destination_url' => 'تم رفض التحويل لأنه سيؤدي إلى حلقة تحويل لا نهائية (Redirect Loop).',
            ]);
        }

        $redirect = SeoRedirect::query()->create([
            'source_url' => $data['source_url'],
            'source_url_normalized' => $normalized,
            'destination_url' => $destination,
            'redirect_type' => $data['redirect_type'],
            'is_active' => true,
            'notes' => $data['notes'] ?? null,
        ]);

        $this->audit->record('seo.redirect_created', $redirect, null, [
            'source' => $normalized,
            'destination' => $destination,
            'type' => $data['redirect_type'],
        ]);

        return redirect()->route('admin.seo.index', ['tab' => 'redirects'])
            ->with('success', 'تم إضافة قاعدة التحويل بنجاح وتفعيلها فوراً.');
    }

    public function toggleRedirect(SeoRedirect $redirect): RedirectResponse
    {
        $redirect->update(['is_active' => ! $redirect->is_active]);
        $this->audit->record('seo.redirect_toggled', $redirect, null, ['is_active' => $redirect->is_active]);

        return redirect()->route('admin.seo.index', ['tab' => 'redirects'])
            ->with('success', $redirect->is_active ? 'تم تفعيل التحويل بنجاح.' : 'تم إيقاف التحويل مؤقتاً.');
    }

    public function destroyRedirect(SeoRedirect $redirect): RedirectResponse
    {
        $this->audit->record('seo.redirect_deleted', $redirect, ['source' => $redirect->source_url_normalized]);
        $redirect->delete();

        return redirect()->route('admin.seo.index', ['tab' => 'redirects'])
            ->with('success', 'تم حذف قاعدة التحويل بنجاح.');
    }
}
