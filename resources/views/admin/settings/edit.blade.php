@extends('admin.layouts.admin')

@section('title', 'الإعدادات والتتبع')
@section('page_title', 'إعدادات الهوية، اللوجو، التواصل، والتتبع التسويقي')

@section('content')
<form x-data="{ tab: 'brand' }" method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @method('PUT')

    {{-- Clean Segmented Tab Switcher --}}
    <div class="rounded-2xl bg-white p-2 border border-melk-sand/90 flex flex-wrap gap-1.5">
        @foreach(['brand' => 'الهوية واللوجو', 'contact' => 'التواصل والخريطة والسوشيال', 'landing' => 'محتوى الصفحة الرئيسية', 'tracking' => 'التتبع والحماية (Pixels & Turnstile)', 'seo' => 'إعدادات SEO'] as $k => $lbl)
            <button type="button" @click="tab = '{{ $k }}'" class="px-4 py-2 rounded-xl text-xs font-extrabold transition cursor-pointer" :class="tab === '{{ $k }}' ? 'bg-melk-emerald text-white' : 'text-melk-ink hover:bg-melk-cream'">{{ $lbl }}</button>
        @endforeach
    </div>

    {{-- Brand & Logo --}}
    <div x-show="tab === 'brand'" class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div><label class="block text-xs font-extrabold mb-1.5">اسم الموقع (عربي) *</label><input type="text" name="site_name_ar" required value="{{ data_get($settings, 'branding.site_name.ar') }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">Site Name (EN) *</label><input type="text" dir="ltr" name="site_name_en" required value="{{ data_get($settings, 'branding.site_name.en') }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">الشعار النصي (عربي)</label><input type="text" name="tagline_ar" value="{{ data_get($settings, 'branding.tagline.ar') }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">Tagline (EN)</label><input type="text" dir="ltr" name="tagline_en" value="{{ data_get($settings, 'branding.tagline.en') }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
        </div>
        <div class="p-4 rounded-xl bg-melk-alabaster border border-melk-sand space-y-2">
            <label class="block text-xs font-extrabold">رفع اللوجو الرسمي الجديد (PNG/WebP — يستبدل اللوجو الافتراضي فوراً)</label>
            <input type="file" name="logo_file" accept="image/png,image/webp,image/jpeg" class="text-xs">
            @if(data_get($settings, 'branding.logo_path'))
                <label class="flex items-center gap-2 text-xs text-rose-700 font-bold pt-2"><input type="checkbox" name="reset_logo" value="1"> استعادة اللوجو الافتراضي</label>
            @endif
        </div>
    </div>

    {{-- Contact & Social --}}
    <div x-show="tab === 'contact'" x-cloak class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div><label class="block text-xs font-extrabold mb-1.5">رقم الهاتف الأساسي</label><input type="text" dir="ltr" name="phone_primary" value="{{ data_get($settings, 'contact.phone_primary') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">رقم الواتساب (بالكود الدولي 201...)</label><input type="text" dir="ltr" name="whatsapp_number" value="{{ data_get($settings, 'contact.whatsapp_number') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">البريد الإلكتروني</label><input type="email" dir="ltr" name="email" value="{{ data_get($settings, 'contact.email') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">رابط خريطة جوجل</label><input type="url" dir="ltr" name="map_link_url" value="{{ data_get($settings, 'contact.map_link_url') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div><label class="block text-xs font-extrabold mb-1.5">العنوان (عربي)</label><input type="text" name="address_ar" value="{{ data_get($settings, 'contact.address.ar') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">Address (EN)</label><input type="text" dir="ltr" name="address_en" value="{{ data_get($settings, 'contact.address.en') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
        </div>
        <div><label class="block text-xs font-extrabold mb-1.5">رابط تضمين خريطة المكتب (Google Maps Embed HTTPS)</label><input type="text" dir="ltr" name="map_embed_url" value="{{ data_get($settings, 'contact.map_embed_url') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs"></div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-melk-cream">
            @foreach(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'linkedin' => 'LinkedIn'] as $sk => $sl)
                <div><label class="block text-xs font-bold mb-1">{{ $sl }}</label><input type="url" dir="ltr" name="{{ $sk }}" value="{{ data_get($settings, "social.{$sk}") }}" placeholder="https://..." class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs"></div>
            @endforeach
        </div>
    </div>

    {{-- Landing Hero & Video (With Strict Above-the-Fold Character Counters) --}}
    <div
        x-show="tab === 'landing'"
        x-cloak
        x-data="{
            titleAr: @js((string) data_get($settings, 'landing.hero_title.ar', '')),
            titleEn: @js((string) data_get($settings, 'landing.hero_title.en', '')),
            descAr: @js((string) data_get($settings, 'landing.hero_description.ar', '')),
            descEn: @js((string) data_get($settings, 'landing.hero_description.en', '')),
        }"
        class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-4"
    >
        <div class="rounded-xl bg-melk-sage/60 border border-melk-sage-border px-4 py-3 text-xs font-bold text-melk-emerald">
            تنبيه التصميم: تم تقييد طول العنوان الرئيسي (70 حرفاً عربي / 80 حرفاً إنجليزي) والوصف (220 حرفاً) لضمان بقاء فورم التسجيل السريع ظاهرة بالكامل في أول شاشة (Above the Fold) على جميع الشاشات.
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-extrabold">العنوان الرئيسي Hero (عربي) *</label>
                    <span class="text-[11px] font-black tabular-nums" :class="titleAr.length > 65 ? 'text-melk-terracotta' : 'text-melk-emerald'" x-text="titleAr.length + ' / 70'"></span>
                </div>
                <input type="text" name="hero_title_ar" required maxlength="70" x-model="titleAr" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
            </div>
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-extrabold">Hero Title (EN) *</label>
                    <span class="text-[11px] font-black tabular-nums" :class="titleEn.length > 74 ? 'text-melk-terracotta' : 'text-melk-emerald'" x-text="titleEn.length + ' / 80'"></span>
                </div>
                <input type="text" dir="ltr" name="hero_title_en" required maxlength="80" x-model="titleEn" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
            </div>
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-extrabold">وصف Hero (عربي)</label>
                    <span class="text-[11px] font-black tabular-nums" :class="descAr.length > 200 ? 'text-melk-terracotta' : 'text-melk-emerald'" x-text="descAr.length + ' / 220'"></span>
                </div>
                <textarea name="hero_description_ar" rows="2" maxlength="220" x-model="descAr" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></textarea>
            </div>
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-extrabold">Hero Description (EN)</label>
                    <span class="text-[11px] font-black tabular-nums" :class="descEn.length > 220 ? 'text-melk-terracotta' : 'text-melk-emerald'" x-text="descEn.length + ' / 240'"></span>
                </div>
                <textarea dir="ltr" name="hero_description_en" rows="2" maxlength="240" x-model="descEn" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></textarea>
            </div>
        </div>
        <div><label class="block text-xs font-extrabold mb-1.5">رابط الفيديو التعريفي بالصفحة الرئيسية (YouTube / Vimeo)</label><input type="url" dir="ltr" name="concept_video_url" value="{{ data_get($settings, 'landing.concept_video_url') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs"></div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div><label class="block text-xs font-extrabold mb-1.5">عنوان شريط الفيديو (عربي)</label><input type="text" name="concept_video_title_ar" value="{{ data_get($settings, 'landing.concept_video_title.ar') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">Video Band Title (EN)</label><input type="text" dir="ltr" name="concept_video_title_en" value="{{ data_get($settings, 'landing.concept_video_title.en') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
        </div>
        <div class="flex flex-wrap gap-5 pt-2">
            <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" name="show_housing_models" value="1" @checked(data_get($settings, 'landing.show_housing_models', true))> إظهار بدائل السكن</label>
            <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" name="show_first_100" value="1" @checked(data_get($settings, 'landing.show_first_100', true))> إظهار أول 100 أسرة</label>
            <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" name="show_testimonials" value="1" @checked(data_get($settings, 'landing.show_testimonials', true))> إظهار آراء العملاء (3D)</label>
            <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" name="show_blog_preview" value="1" @checked(data_get($settings, 'landing.show_blog_preview', true))> إظهار أحدث مقالات المدونة</label>
        </div>
    </div>

    {{-- Tracking & Turnstile --}}
    <div x-show="tab === 'tracking'" x-cloak class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div><label class="block text-xs font-extrabold mb-1.5">Google Analytics 4 (G-XXXX)</label><input type="text" dir="ltr" name="ga4_measurement_id" value="{{ data_get($settings, 'tracking.ga4_measurement_id') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">Meta Pixel ID</label><input type="text" dir="ltr" name="meta_pixel_id" value="{{ data_get($settings, 'tracking.meta_pixel_id') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">GTM Container ID</label><input type="text" dir="ltr" name="gtm_container_id" value="{{ data_get($settings, 'tracking.gtm_container_id') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-melk-cream">
            <div><label class="block text-xs font-extrabold mb-1.5">Cloudflare Turnstile Site Key</label><input type="text" dir="ltr" name="turnstile_site_key" value="{{ data_get($settings, 'tracking.turnstile_site_key') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">Cloudflare Turnstile Secret Key (اتركه فارغاً للإبقاء على الحالي)</label><input type="password" dir="ltr" name="turnstile_secret_key" placeholder="••••••••" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs"></div>
        </div>
        <label class="inline-flex items-center gap-2 text-xs font-bold"><input type="checkbox" name="cookie_consent_enabled" value="1" @checked(data_get($settings, 'tracking.cookie_consent_enabled', true))> تفعيل بانر موافقة الكوكيز قبل تحميل الـ Pixels</label>
    </div>

    {{-- SEO --}}
    <div x-show="tab === 'seo'" x-cloak class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-4">
        <div class="rounded-xl bg-melk-sage/60 border border-melk-sage-border p-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-black text-melk-emerald">مركز SEO المتقدم متاح الآن!</p>
                <p class="text-[11px] text-melk-ink/80 mt-0.5">للتحكم في SEO لكل صفحة رئيسية، التحويلات (301/410)، خريطة الموقع Sitemap، وملف Robots.txt وأكواد توثيق جوجل.</p>
            </div>
            <a href="{{ route('admin.seo.index') }}" class="px-4 py-2 rounded-xl bg-melk-emerald text-white text-xs font-extrabold hover:bg-melk-emerald-dark transition">فتح مركز SEO الكامل</a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div><label class="block text-xs font-extrabold mb-1.5">Meta Title الافتراضي (عربي)</label><input type="text" name="seo_title_ar" value="{{ data_get($settings, 'seo.default_title.ar') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">Default Meta Title (EN)</label><input type="text" dir="ltr" name="seo_title_en" value="{{ data_get($settings, 'seo.default_title.en') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">Meta Description (عربي)</label><textarea name="seo_description_ar" rows="2" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ data_get($settings, 'seo.default_description.ar') }}</textarea></div>
            <div><label class="block text-xs font-extrabold mb-1.5">Meta Description (EN)</label><textarea dir="ltr" name="seo_description_en" rows="2" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ data_get($settings, 'seo.default_description.en') }}</textarea></div>
        </div>
    </div>

    <div>
        <button type="submit" class="min-h-[48px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark cursor-pointer">حفظ كافة الإعدادات</button>
    </div>
</form>
@endsection
