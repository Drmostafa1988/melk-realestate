@extends('admin.layouts.admin')

@section('title', 'مركز SEO والتحويلات')
@section('page_title', 'مركز SEO المتقدم، خريطة الموقع، والتحويلات (301/410)')

@section('header_actions')
    <a href="{{ route('seo.sitemap') }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-melk-sage text-melk-emerald text-xs font-extrabold hover:bg-melk-pistachio transition">عرض Sitemap.xml</a>
    <a href="{{ route('seo.robots') }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-white border border-melk-sand text-melk-ink text-xs font-extrabold hover:bg-melk-cream transition">عرض Robots.txt</a>
@endsection

@section('content')
<div x-data="{ tab: @js($activeTab) }" class="space-y-6">
    {{-- Modern Segmented Pill Navigation --}}
    <div class="rounded-2xl bg-white p-2 border border-melk-sand/90 flex flex-wrap gap-1.5">
        @foreach([
            'global' => 'الإعدادات العامة و OpenGraph والتحقق',
            'pages' => 'SEO الصفحات الرئيسية (4 صفحات)',
            'technical' => 'خريطة الموقع Sitemap و Robots.txt',
            'redirects' => 'التحويلات Redirects (' . $redirects->total() . ')',
        ] as $k => $lbl)
            <button
                type="button"
                @click="tab = '{{ $k }}'"
                class="px-4 py-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer"
                :class="tab === '{{ $k }}' ? 'bg-melk-emerald text-white shadow-xs' : 'text-melk-ink hover:bg-melk-cream'"
            >
                {{ $lbl }}
            </button>
        @endforeach
    </div>

    {{-- TAB 1: GLOBAL SEO & VERIFICATION --}}
    <form x-show="tab === 'global'" method="POST" action="{{ route('admin.seo.update-global') }}" enctype="multipart/form-data" class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-6">
        @csrf
        @method('PUT')

        <div>
            <h2 class="text-base font-black text-melk-emerald">بيانات SEO الافتراضية للموقع (Fallback Meta Tags)</h2>
            <p class="text-xs text-melk-muted mt-0.5">تُستخدم كقيمة افتراضية لأي صفحة لا تحتوي على إعدادات مخصصة، وتُظهر هوية مِلك في جوجل والسوشيال ميديا.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-extrabold mb-1.5">العنوان الافتراضي Meta Title (عربي) *</label>
                <input type="text" name="default_title_ar" required maxlength="180" value="{{ old('default_title_ar', data_get($seo, 'default_title.ar')) }}" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1.5">Default Meta Title (EN) *</label>
                <input type="text" dir="ltr" name="default_title_en" required maxlength="180" value="{{ old('default_title_en', data_get($seo, 'default_title.en')) }}" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1.5">الوصف الافتراضي Meta Description (عربي)</label>
                <textarea name="default_description_ar" rows="2" maxlength="350" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ old('default_description_ar', data_get($seo, 'default_description.ar')) }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1.5">Default Meta Description (EN)</label>
                <textarea dir="ltr" name="default_description_en" rows="2" maxlength="350" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ old('default_description_en', data_get($seo, 'default_description.en')) }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1.5">الكلمات المفتاحية Meta Keywords (عربي)</label>
                <input type="text" name="default_keywords_ar" maxlength="400" value="{{ old('default_keywords_ar', data_get($seo, 'default_keywords.ar')) }}" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1.5">Default Meta Keywords (EN)</label>
                <input type="text" dir="ltr" name="default_keywords_en" maxlength="400" value="{{ old('default_keywords_en', data_get($seo, 'default_keywords.en')) }}" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1.5">اسم المؤلف / الناشر Meta Author (عربي)</label>
                <input type="text" name="meta_author_ar" maxlength="150" value="{{ old('meta_author_ar', data_get($seo, 'meta_author.ar')) }}" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1.5">Meta Author (EN)</label>
                <input type="text" dir="ltr" name="meta_author_en" maxlength="150" value="{{ old('meta_author_en', data_get($seo, 'meta_author.en')) }}" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
            </div>
        </div>

        {{-- OpenGraph & Social --}}
        <div class="pt-5 border-t border-melk-cream space-y-4">
            <h3 class="text-sm font-black text-melk-emerald">المشاركة الاجتماعية (OpenGraph &amp; Twitter Card)</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="block text-xs font-extrabold mb-1.5">OG Title (عربي)</label><input type="text" name="og_title_ar" value="{{ old('og_title_ar', data_get($seo, 'og_title.ar')) }}" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1.5">OG Title (EN)</label><input type="text" dir="ltr" name="og_title_en" value="{{ old('og_title_en', data_get($seo, 'og_title.en')) }}" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1.5">OG Description (عربي)</label><textarea name="og_description_ar" rows="2" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ old('og_description_ar', data_get($seo, 'og_description.ar')) }}</textarea></div>
                <div><label class="block text-xs font-extrabold mb-1.5">OG Description (EN)</label><textarea dir="ltr" name="og_description_en" rows="2" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ old('og_description_en', data_get($seo, 'og_description.en')) }}</textarea></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-extrabold mb-1.5">نوع OG الافتراضي</label>
                    <select name="og_type" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-bold">
                        @foreach(['website', 'article', 'profile'] as $t)
                            <option value="{{ $t }}" @selected(old('og_type', data_get($seo, 'og_type', 'website')) === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-extrabold mb-1.5">حساب X / Twitter (اختياري)</label>
                    <input type="text" dir="ltr" name="twitter_handle" value="{{ old('twitter_handle', data_get($seo, 'twitter_handle')) }}" placeholder="@melkrealestate" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                </div>
                <div class="p-3.5 rounded-xl bg-melk-alabaster border border-melk-sand">
                    <label class="block text-xs font-extrabold mb-1.5">صورة المشاركة الافتراضية (1200×630 WebP)</label>
                    <input type="file" name="default_og_image_file" accept="image/jpeg,image/png,image/webp" class="text-xs">
                    @if(!empty($seo['default_og_image']))
                        <div class="mt-2 flex items-center gap-3">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($seo['default_og_image']) }}" alt="" class="h-12 rounded-lg border border-melk-sand object-cover">
                            <label class="text-[11px] font-bold text-rose-700 inline-flex items-center gap-1 cursor-pointer"><input type="checkbox" name="remove_default_og_image" value="1"> حذف</label>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Search Console Verification & Global Robots --}}
        <div class="pt-5 border-t border-melk-cream space-y-4">
            <h3 class="text-sm font-black text-melk-emerald">توثيق أدوات مشرفي المواقع والأرشفة العالمية</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-extrabold mb-1.5">Google Search Console Verification Code</label>
                    <input type="text" dir="ltr" name="google_site_verification" value="{{ old('google_site_verification', data_get($seo, 'google_site_verification')) }}" placeholder="قيمة content من وسم google-site-verification" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                </div>
                <div>
                    <label class="block text-xs font-extrabold mb-1.5">Bing Webmaster Verification Code (msvalidate.01)</label>
                    <input type="text" dir="ltr" name="bing_site_verification" value="{{ old('bing_site_verification', data_get($seo, 'bing_site_verification')) }}" placeholder="قيمة content من وسم msvalidate.01" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                </div>
            </div>
            <div class="flex flex-wrap gap-6 p-4 rounded-xl bg-melk-sage/50 border border-melk-sage-border">
                <label class="inline-flex items-center gap-2 text-xs font-extrabold text-melk-emerald cursor-pointer">
                    <input type="checkbox" name="robots_index" value="1" @checked(old('robots_index', data_get($seo, 'robots_index', true)))>
                    <span>تفعيل الأرشفة على مستوى الموقع بالكامل (<code>index</code>) — أبقِه مفعّلاً في الإنتاج</span>
                </label>
                <label class="inline-flex items-center gap-2 text-xs font-extrabold text-melk-emerald cursor-pointer">
                    <input type="checkbox" name="robots_follow" value="1" @checked(old('robots_follow', data_get($seo, 'robots_follow', true)))>
                    <span>السماح بتتبع الروابط (<code>follow</code>)</span>
                </label>
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1.5">Global Custom JSON-LD Schema (اختياري — يُضاف لكل الصفحات بعد التحقق من صحة JSON)</label>
                <textarea name="global_custom_json_ld" rows="4" dir="ltr" placeholder='{"@@context": "https://schema.org", "@@type": "Organization", "name": "MELK"}' class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster font-mono text-xs">{{ old('global_custom_json_ld', data_get($seo, 'global_custom_json_ld')) }}</textarea>
            </div>
        </div>

        <button type="submit" class="min-h-[46px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark cursor-pointer">حفظ الإعدادات العامة للـ SEO</button>
    </form>

    {{-- TAB 2: PER-PAGE SEO OVERRIDES --}}
    <form x-show="tab === 'pages'" x-cloak method="POST" action="{{ route('admin.seo.update-pages') }}" class="space-y-4">
        @csrf
        @method('PUT')

        @foreach($staticPagesCatalog as $pageKey => $meta)
            @php $p = (array) data_get($seo, "pages.{$pageKey}", []); @endphp
            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-melk-cream pb-3">
                    <div>
                        <h3 class="text-sm font-black text-melk-emerald">{{ $meta['label'] }}</h3>
                        <code class="text-[11px] text-melk-muted" dir="ltr">{{ $meta['path'] }} &nbsp;|&nbsp; /en{{ $meta['path'] === '/' ? '' : $meta['path'] }}</code>
                    </div>
                    <div class="flex items-center gap-4 text-xs font-bold">
                        <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="pages[{{ $pageKey }}][robots_index]" value="1" @checked(data_get($p, 'robots_index', true))> index</label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="pages[{{ $pageKey }}][robots_follow]" value="1" @checked(data_get($p, 'robots_follow', true))> follow</label>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div><label class="block text-xs font-extrabold mb-1">Meta Title (عربي)</label><input type="text" name="pages[{{ $pageKey }}][meta_title_ar]" maxlength="180" value="{{ data_get($p, 'meta_title.ar') }}" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                    <div><label class="block text-xs font-extrabold mb-1">Meta Title (EN)</label><input type="text" dir="ltr" name="pages[{{ $pageKey }}][meta_title_en]" maxlength="180" value="{{ data_get($p, 'meta_title.en') }}" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                    <div><label class="block text-xs font-extrabold mb-1">Meta Description (عربي)</label><textarea name="pages[{{ $pageKey }}][meta_description_ar]" rows="2" maxlength="350" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">{{ data_get($p, 'meta_description.ar') }}</textarea></div>
                    <div><label class="block text-xs font-extrabold mb-1">Meta Description (EN)</label><textarea dir="ltr" name="pages[{{ $pageKey }}][meta_description_en]" rows="2" maxlength="350" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">{{ data_get($p, 'meta_description.en') }}</textarea></div>
                    <div><label class="block text-xs font-extrabold mb-1">Meta Keywords (عربي)</label><input type="text" name="pages[{{ $pageKey }}][meta_keywords_ar]" value="{{ data_get($p, 'meta_keywords.ar') }}" class="w-full min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs"></div>
                    <div><label class="block text-xs font-extrabold mb-1">Meta Keywords (EN)</label><input type="text" dir="ltr" name="pages[{{ $pageKey }}][meta_keywords_en]" value="{{ data_get($p, 'meta_keywords.en') }}" class="w-full min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs"></div>
                </div>
            </div>
        @endforeach

        <button type="submit" class="min-h-[46px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark cursor-pointer">حفظ SEO الصفحات الرئيسية</button>
    </form>

    {{-- TAB 3: TECHNICAL SEO (SITEMAP & ROBOTS.TXT) --}}
    <div x-show="tab === 'technical'" x-cloak class="space-y-6">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-white p-5 border border-melk-sand/90">
                <p class="text-xs font-bold text-melk-muted">إجمالي الروابط المؤرشفة (عربي + إنجليزي)</p>
                <p class="mt-2 text-3xl font-black text-melk-emerald tabular-nums">{{ $sitemapStats['total_urls'] }}</p>
            </div>
            <div class="rounded-2xl bg-white p-5 border border-melk-sand/90">
                <p class="text-xs font-bold text-melk-muted">المشاريع المدرجة في Sitemap</p>
                <p class="mt-2 text-3xl font-black text-melk-ink tabular-nums">{{ $sitemapStats['projects_indexed'] }} <span class="text-xs font-bold text-melk-muted">(مستبعد: {{ $sitemapStats['projects_excluded'] }})</span></p>
            </div>
            <div class="rounded-2xl bg-white p-5 border border-melk-sand/90">
                <p class="text-xs font-bold text-melk-muted">المقالات المدرجة في Sitemap</p>
                <p class="mt-2 text-3xl font-black text-melk-ink tabular-nums">{{ $sitemapStats['posts_indexed'] }} <span class="text-xs font-bold text-melk-muted">(مستبعد: {{ $sitemapStats['posts_excluded'] }})</span></p>
            </div>
            <div class="rounded-2xl bg-melk-emerald text-white p-5 flex flex-col justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-melk-pistachio">حالة كاش خريطة الموقع (24 ساعة)</p>
                    <p class="mt-1 text-sm font-extrabold">{{ $sitemapStats['cached'] ? 'مخزّنة في الكاش (سريعة جداً)' : 'سيتم توليدها مع أول طلب' }}</p>
                </div>
                <form method="POST" action="{{ route('admin.seo.sitemap-refresh') }}">
                    @csrf
                    <button type="submit" class="w-full min-h-[38px] rounded-xl bg-melk-pistachio text-melk-emerald text-xs font-black hover:bg-white transition cursor-pointer">تحديث كاش Sitemap الآن</button>
                </form>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.seo.update-technical') }}" class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
            @csrf
            @method('PUT')

            <label class="inline-flex items-center gap-2.5 text-sm font-extrabold text-melk-emerald cursor-pointer">
                <input type="checkbox" name="sitemap_enabled" value="1" @checked(data_get($seo, 'sitemap_enabled', true))>
                <span>تفعيل ملف خريطة الموقع التلقائي (<code>/sitemap.xml</code>) مع دعم اللغتين والصور</span>
            </label>

            <div>
                <label class="block text-xs font-extrabold mb-1.5">تخصيص ملف <code>robots.txt</code> (اتركه فارغاً لاستخدام الإعدادات القياسية الآمنة تلقائياً)</label>
                <textarea name="custom_robots_txt" rows="6" dir="ltr" placeholder="User-agent: *&#10;Disallow: /admin&#10;Disallow: /admin/&#10;Sitemap: {{ url('/sitemap.xml') }}" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster font-mono text-xs">{{ old('custom_robots_txt', data_get($seo, 'custom_robots_txt')) }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-extrabold mb-1.5">Sitemap XML مخصص (اختياري — اتركه فارغاً للتوليد التلقائي الذكي)</label>
                <textarea name="custom_sitemap_xml" rows="4" dir="ltr" placeholder="اتركه فارغاً ليقوم النظام بتوليد Sitemap تلقائياً وتحديثه مع كل مشروع ومقال" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster font-mono text-xs">{{ old('custom_sitemap_xml', data_get($seo, 'custom_sitemap_xml')) }}</textarea>
            </div>

            <button type="submit" class="min-h-[46px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark cursor-pointer">حفظ الإعدادات التقنية</button>
        </form>
    </div>

    {{-- TAB 4: SEO REDIRECTS (301/302/307/410/451) --}}
    <div x-show="tab === 'redirects'" x-cloak class="space-y-6">
        <form method="POST" action="{{ route('admin.seo.redirects.store') }}" class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-4">
            @csrf
            <div>
                <h2 class="text-base font-black text-melk-emerald">إضافة قاعدة تحويل URL جديدة (مع منع الحلقات اللانهائية تلقائياً)</h2>
                <p class="text-xs text-melk-muted mt-0.5">يحافظ على قوة الأرشفة عند تغيير روابط المشاريع أو المقالات القديمة، مع عدّاد زيارات لكل تحويل وكاش سريع (0 استعلامات إضافية).</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                <div class="md:col-span-4">
                    <label class="block text-xs font-extrabold mb-1">الرابط القديم (المصدر) *</label>
                    <input type="text" dir="ltr" name="source_url" required value="{{ old('source_url') }}" placeholder="/old-project-slug" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                </div>
                <div class="md:col-span-4">
                    <label class="block text-xs font-extrabold mb-1">الرابط الجديد (الوجهة)</label>
                    <input type="text" dir="ltr" name="destination_url" value="{{ old('destination_url') }}" placeholder="/projects/melk-october-b2-31" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-extrabold mb-1">نوع التحويل *</label>
                    <select name="redirect_type" class="w-full min-h-[42px] px-2.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                        @foreach(\App\Models\SeoRedirect::TYPES as $type)
                            <option value="{{ $type }}" @selected(old('redirect_type', '301') === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2 flex items-end">
                    <button type="submit" class="w-full min-h-[42px] rounded-xl bg-melk-emerald text-white text-xs font-black hover:bg-melk-emerald-dark cursor-pointer">+ إضافة تحويل</button>
                </div>
            </div>
            <div>
                <input type="text" name="notes" value="{{ old('notes') }}" placeholder="ملاحظة اختيارية (مثال: تحويل رابط مقال قديم بعد تحديث العنوان)" class="w-full min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
            </div>
        </form>

        <form method="GET" action="{{ route('admin.seo.index') }}" class="rounded-2xl bg-white p-4 border border-melk-sand/90 grid grid-cols-1 sm:grid-cols-12 gap-2.5">
            <input type="hidden" name="tab" value="redirects">
            <input type="search" name="rq" value="{{ $redirectFilters['rq'] ?? '' }}" placeholder="بحث في الرابط المصدر أو الوجهة أو الملاحظة..." class="sm:col-span-5 min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
            <select name="rtype" class="sm:col-span-2 min-h-[40px] px-2.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                <option value="">كل الأنواع</option>
                @foreach(\App\Models\SeoRedirect::TYPES as $rt)
                    <option value="{{ $rt }}" @selected(($redirectFilters['rtype'] ?? '') === $rt)>{{ $rt }}</option>
                @endforeach
            </select>
            <select name="rstatus" class="sm:col-span-2 min-h-[40px] px-2.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                <option value="">كل الحالات</option>
                <option value="active" @selected(($redirectFilters['rstatus'] ?? '') === 'active')>مفعّل</option>
                <option value="inactive" @selected(($redirectFilters['rstatus'] ?? '') === 'inactive')>متوقف</option>
            </select>
            <div class="sm:col-span-3 flex gap-1.5">
                <button type="submit" class="flex-1 min-h-[40px] rounded-xl bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">تصفية التحويلات</button>
                @if(collect($redirectFilters ?? [])->filter()->isNotEmpty())
                    <a href="{{ route('admin.seo.index', ['tab' => 'redirects']) }}" class="px-3 min-h-[40px] rounded-xl bg-melk-cream text-melk-ink text-xs font-bold flex items-center">مسح</a>
                @endif
            </div>
        </form>

        <div class="rounded-2xl bg-white border border-melk-sand/90 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right text-xs">
                    <thead class="bg-melk-alabaster text-melk-muted font-extrabold border-b border-melk-sand/80">
                        <tr>
                            <th class="px-4 py-3">المصدر</th>
                            <th class="px-4 py-3">الوجهة</th>
                            <th class="px-4 py-3">النوع</th>
                            <th class="px-4 py-3">الزيارات</th>
                            <th class="px-4 py-3">الحالة</th>
                            <th class="px-4 py-3 text-left">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-melk-cream">
                        @forelse($redirects as $r)
                            <tr class="hover:bg-melk-cream/40">
                                <td class="px-4 py-3 font-mono font-bold text-melk-ink" dir="ltr">{{ $r->source_url_normalized }}</td>
                                <td class="px-4 py-3 font-mono text-melk-emerald" dir="ltr">{{ $r->destination_url ?: '—' }}</td>
                                <td class="px-4 py-3"><span class="px-2.5 py-1 rounded-full bg-melk-sage text-melk-emerald font-black">{{ $r->redirect_type }}</span></td>
                                <td class="px-4 py-3 font-black tabular-nums">{{ number_format($r->hits_count) }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-1 rounded-full font-extrabold {{ $r->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $r->is_active ? 'مفعّل' : 'متوقف' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-left whitespace-nowrap space-x-2 space-x-reverse">
                                    <form method="POST" action="{{ route('admin.seo.redirects.toggle', $r->id) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-melk-cream hover:bg-melk-sand text-melk-ink font-bold cursor-pointer">{{ $r->is_active ? 'إيقاف' : 'تفعيل' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.seo.redirects.destroy', $r->id) }}" class="inline" onsubmit="return confirm('حذف قاعدة التحويل؟');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold cursor-pointer">حذف</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-melk-muted font-bold">لا توجد قواعد تحويل مضافة حالياً. يتم تلقائياً توحيد روابط www وإزالة الـ Slash الزائد بـ 301.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($redirects->hasPages())
                <div class="p-4 border-t border-melk-cream">{{ $redirects->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
