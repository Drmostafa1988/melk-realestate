@props([
    'model',
    'urlPrefix' => '/blog/',
    'defaultTitleAr' => '',
    'defaultTitleEn' => '',
])

@php
    $metaTitleAr = old('meta_title_ar', $model->getTranslation('meta_title', 'ar', false));
    $metaTitleEn = old('meta_title_en', $model->getTranslation('meta_title', 'en', false));
    $metaDescAr = old('meta_description_ar', $model->getTranslation('meta_description', 'ar', false));
    $metaDescEn = old('meta_description_en', $model->getTranslation('meta_description', 'en', false));
    $metaKeywordsAr = old('meta_keywords_ar', $model->getTranslation('meta_keywords', 'ar', false));
    $metaKeywordsEn = old('meta_keywords_en', $model->getTranslation('meta_keywords', 'en', false));
    $ogTitleAr = old('og_title_ar', $model->getTranslation('og_title', 'ar', false));
    $ogTitleEn = old('og_title_en', $model->getTranslation('og_title', 'en', false));
    $ogDescAr = old('og_description_ar', $model->getTranslation('og_description', 'ar', false));
    $ogDescEn = old('og_description_en', $model->getTranslation('og_description', 'en', false));
    $robotsIndex = old('robots_index', $model->exists ? (bool) ($model->robots_index ?? true) : true);
    $robotsFollow = old('robots_follow', $model->exists ? (bool) ($model->robots_follow ?? true) : true);
    $canonicalUrl = old('canonical_url', $model->canonical_url ?? '');
    $customJsonLd = old('custom_json_ld', $model->custom_json_ld ?? '');
    $ogImageUrl = method_exists($model, 'ogImageUrl') ? $model->ogImageUrl() : null;
    $hostPreview = rtrim((string) config('app.url', 'https://melkrealestate.eg'), '/');
@endphp

<div
    x-data="{
        seoTab: 'ar',
        metaTitleAr: @js((string) $metaTitleAr),
        metaTitleEn: @js((string) $metaTitleEn),
        metaDescAr: @js((string) $metaDescAr),
        metaDescEn: @js((string) $metaDescEn),
    }"
    class="rounded-2xl bg-melk-alabaster/70 border border-melk-sage-border p-5 space-y-5"
>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-melk-sand/80 pb-3.5">
        <div>
            <h3 class="text-sm sm:text-base font-black text-melk-emerald flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-melk-emerald"></span>
                <span>إعدادات محركات البحث (Enterprise SEO &amp; OpenGraph)</span>
            </h3>
            <p class="text-[11px] text-melk-muted mt-0.5">تحكم كامل في ظهور الصفحة على جوجل وفيسبوك وواتساب مع معاينة حية وعدادات مثالية للأحرف.</p>
        </div>
        <div class="inline-flex p-1 rounded-xl bg-white border border-melk-sand gap-1">
            <button type="button" @click="seoTab = 'ar'" class="px-3 py-1.5 rounded-lg text-xs font-extrabold cursor-pointer transition" :class="seoTab === 'ar' ? 'bg-melk-emerald text-white' : 'text-melk-ink'">SEO عربي</button>
            <button type="button" @click="seoTab = 'en'" class="px-3 py-1.5 rounded-lg text-xs font-extrabold cursor-pointer transition" :class="seoTab === 'en' ? 'bg-melk-emerald text-white' : 'text-melk-ink'">SEO English</button>
            <button type="button" @click="seoTab = 'advanced'" class="px-3 py-1.5 rounded-lg text-xs font-extrabold cursor-pointer transition" :class="seoTab === 'advanced' ? 'bg-melk-emerald text-white' : 'text-melk-ink'">أرشفة و Schema</button>
        </div>
    </div>

    {{-- Live Google SERP Preview --}}
    <div class="rounded-xl bg-white border border-melk-sand p-4 space-y-1.5" :dir="seoTab === 'en' ? 'ltr' : 'rtl'">
        <p class="text-[10px] font-extrabold uppercase tracking-wider text-melk-muted">معاينة النتيجة على جوجل (Live Google SERP Preview)</p>
        <p class="text-xs text-melk-emerald font-semibold truncate" dir="ltr">
            {{ $hostPreview }}<span x-text="(seoTab === 'en' ? '/en' : '') + @js($urlPrefix) + (typeof slug !== 'undefined' && slug ? slug : 'example-slug')"></span>
        </p>
        <p class="text-base sm:text-lg font-bold text-[#1a0dab] leading-snug line-clamp-1" x-text="seoTab === 'en' ? (metaTitleEn || (typeof titleEn !== 'undefined' && titleEn ? titleEn : @js($defaultTitleEn ?: 'Page Meta Title | MELK'))) : (metaTitleAr || (typeof titleAr !== 'undefined' && titleAr ? titleAr : @js($defaultTitleAr ?: 'عنوان الصفحة في محركات البحث | مِلك')))"></p>
        <p class="text-xs text-[#4d5156] leading-relaxed line-clamp-2" x-text="seoTab === 'en' ? (metaDescEn || 'Concise 140-160 character SEO description shown in Google search snippets.') : (metaDescAr || 'وصف مختصر وجذاب (140 إلى 160 حرفاً) يشجع الباحث على الضغط على النتيجة في جوجل.')"></p>
    </div>

    {{-- Arabic SEO Fields --}}
    <div x-show="seoTab === 'ar'" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-extrabold">عنوان Meta Title (عربي)</label>
                    <span class="text-[11px] font-black tabular-nums" :class="metaTitleAr.length > 65 ? 'text-melk-terracotta' : (metaTitleAr.length >= 35 ? 'text-melk-emerald' : 'text-melk-muted')" x-text="metaTitleAr.length + ' / 60 المثالي'"></span>
                </div>
                <input type="text" name="meta_title_ar" maxlength="180" x-model="metaTitleAr" placeholder="يُترك فارغاً لاستخدام العنوان الرئيسي تلقائياً" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-white text-sm">
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1.5">الكلمات المفتاحية Meta Keywords (عربي)</label>
                <input type="text" name="meta_keywords_ar" maxlength="400" value="{{ $metaKeywordsAr }}" placeholder="مثال: اتحاد ملاك، شقق بسعر التكلفة، أكتوبر" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-white text-sm">
            </div>
        </div>
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label class="text-xs font-extrabold">وصف Meta Description (عربي)</label>
                <span class="text-[11px] font-black tabular-nums" :class="metaDescAr.length > 165 ? 'text-melk-terracotta' : (metaDescAr.length >= 110 ? 'text-melk-emerald' : 'text-melk-muted')" x-text="metaDescAr.length + ' / 160 المثالي'"></span>
            </div>
            <textarea name="meta_description_ar" rows="2" maxlength="320" x-model="metaDescAr" placeholder="وصف تعريفي موجز يظهر أسفل العنوان في نتائج جوجل..." class="w-full p-3.5 rounded-xl border border-melk-sand bg-white text-sm"></textarea>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-melk-sand/60">
            <div>
                <label class="block text-xs font-extrabold mb-1.5">عنوان المشاركة الاجتماعية OG Title (عربي)</label>
                <input type="text" name="og_title_ar" maxlength="180" value="{{ $ogTitleAr }}" placeholder="اختياري — يُستخدم عند المشاركة على فيسبوك وواتساب" class="w-full min-h-[40px] px-3.5 rounded-xl border border-melk-sand bg-white text-xs">
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1.5">وصف المشاركة الاجتماعية OG Description (عربي)</label>
                <input type="text" name="og_description_ar" maxlength="320" value="{{ $ogDescAr }}" placeholder="اختياري — وصف مخصص لمشاركة السوشيال ميديا" class="w-full min-h-[40px] px-3.5 rounded-xl border border-melk-sand bg-white text-xs">
            </div>
        </div>
    </div>

    {{-- English SEO Fields --}}
    <div x-show="seoTab === 'en'" x-cloak dir="ltr" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-extrabold">Meta Title (EN)</label>
                    <span class="text-[11px] font-black tabular-nums" :class="metaTitleEn.length > 65 ? 'text-melk-terracotta' : (metaTitleEn.length >= 35 ? 'text-melk-emerald' : 'text-melk-muted')" x-text="metaTitleEn.length + ' / 60 optimal'"></span>
                </div>
                <input type="text" name="meta_title_en" maxlength="180" x-model="metaTitleEn" placeholder="Leave blank to inherit main English title" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-white text-sm">
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1.5">Meta Keywords (EN)</label>
                <input type="text" name="meta_keywords_en" maxlength="400" value="{{ $metaKeywordsEn }}" placeholder="e.g. cooperative real estate, cost price apartments Egypt" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-white text-sm">
            </div>
        </div>
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label class="text-xs font-extrabold">Meta Description (EN)</label>
                <span class="text-[11px] font-black tabular-nums" :class="metaDescEn.length > 165 ? 'text-melk-terracotta' : (metaDescEn.length >= 110 ? 'text-melk-emerald' : 'text-melk-muted')" x-text="metaDescEn.length + ' / 160 optimal'"></span>
            </div>
            <textarea name="meta_description_en" rows="2" maxlength="320" x-model="metaDescEn" placeholder="140-160 character SEO summary for Google..." class="w-full p-3.5 rounded-xl border border-melk-sand bg-white text-sm"></textarea>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-melk-sand/60">
            <div>
                <label class="block text-xs font-extrabold mb-1.5">OG Title (EN)</label>
                <input type="text" name="og_title_en" maxlength="180" value="{{ $ogTitleEn }}" class="w-full min-h-[40px] px-3.5 rounded-xl border border-melk-sand bg-white text-xs">
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1.5">OG Description (EN)</label>
                <input type="text" name="og_description_en" maxlength="320" value="{{ $ogDescEn }}" class="w-full min-h-[40px] px-3.5 rounded-xl border border-melk-sand bg-white text-xs">
            </div>
        </div>
    </div>

    {{-- Indexing, OG Image, Canonical & Custom JSON-LD --}}
    <div x-show="seoTab === 'advanced'" x-cloak class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="rounded-xl bg-white border border-melk-sand p-4 space-y-2.5">
                <p class="text-xs font-extrabold text-melk-emerald">تحكم محركات البحث (Robots Directives)</p>
                <input type="hidden" name="robots_index" value="0">
                <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer">
                    <input type="checkbox" name="robots_index" value="1" @checked($robotsIndex) class="rounded border-melk-sand text-melk-emerald">
                    <span>السماح لجوجل بأرشفة الصفحة (<code class="text-[11px]">index</code>) وإدراجها في Sitemap</span>
                </label>
                <input type="hidden" name="robots_follow" value="0">
                <label class="flex items-center gap-2.5 text-xs font-bold cursor-pointer">
                    <input type="checkbox" name="robots_follow" value="1" @checked($robotsFollow) class="rounded border-melk-sand text-melk-emerald">
                    <span>السماح لمحركات البحث بتتبع الروابط داخل الصفحة (<code class="text-[11px]">follow</code>)</span>
                </label>
            </div>

            <div class="rounded-xl bg-white border border-melk-sand p-4 space-y-2">
                <label class="block text-xs font-extrabold">صورة المشاركة الاجتماعية OG Image (المقاس المثالي: 1200×630 WebP)</label>
                <input type="file" name="og_image_file" accept="image/jpeg,image/png,image/webp" class="text-xs">
                @if($ogImageUrl)
                    <div class="flex items-center gap-3 pt-1">
                        <img src="{{ $ogImageUrl }}" alt="" class="h-14 rounded-lg border border-melk-sand object-cover">
                        <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-rose-700 cursor-pointer">
                            <input type="checkbox" name="remove_og_image" value="1"> حذف صورة OG المخصصة
                        </label>
                    </div>
                @endif
            </div>
        </div>

        <div>
            <label class="block text-xs font-extrabold mb-1.5">الرابط المرجعي Canonical URL (اختياري — يُترك فارغاً لاستخدام الرابط الحالي تلقائياً)</label>
            <input type="url" dir="ltr" name="canonical_url" value="{{ $canonicalUrl }}" placeholder="https://melkrealestate.eg/..." class="w-full min-h-[40px] px-3.5 rounded-xl border border-melk-sand bg-white text-xs text-start">
        </div>

        <div>
            <label class="block text-xs font-extrabold mb-1.5">بيانات منظّمة إضافية Custom JSON-LD Schema (اختياري — يُتحقق من صحة JSON تلقائياً لحماية الموقع)</label>
            <textarea name="custom_json_ld" rows="4" dir="ltr" placeholder='{"@@context": "https://schema.org", "@@type": "FAQPage", "mainEntity": []}' class="w-full p-3.5 rounded-xl border border-melk-sand bg-white font-mono text-xs">{{ $customJsonLd }}</textarea>
        </div>
    </div>
</div>
