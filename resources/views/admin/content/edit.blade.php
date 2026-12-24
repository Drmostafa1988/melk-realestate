@extends('admin.layouts.admin')

@section('title', 'محتوى الصفحات (CMS)')
@section('page_title', 'إدارة محتوى جميع الصفحات والسكاشن (Dynamic CMS)')

@section('header_actions')
    <a href="{{ route('admin.housing-models.index') }}" class="px-4 py-2 rounded-xl bg-melk-sage text-melk-emerald text-xs font-extrabold hover:bg-melk-emerald hover:text-white transition">
        إدارة كاردات بدائل السكن
    </a>
@endsection

@section('content')
@php
    $tabs = [
        'hero_video' => '1. الهيرو والفيديو',
        'story_comparison' => '2. المشكلة والمسار والمقارنة',
        'calc_how' => '3. الحاسبة والـ 8 خطوات',
        'sections_trust' => '4. المشاريع وأول 100 والضمانات',
        'engagement_footer' => '5. الآراء والأسئلة والفورم والفوتر',
        'inner_pages' => '6. المشاريع والمدونة وتواصل معنا',
        'transparency' => '7. الشفافية وبوابة الملاك والـ Popup',
    ];
    $g = static fn (string $k) => (string) data_get($content, $k, '');
@endphp

<div class="space-y-5">
    {{-- Info Guard Notice --}}
    <div class="rounded-2xl bg-melk-sage/60 border border-melk-sage-border px-5 py-3.5 text-xs sm:text-sm font-bold text-melk-emerald">
        جميع عناوين ونصوص وأزرار الموقع بالكامل (عربي + إنجليزي) ديناميك 100% من هنا، وكل حقل محمي بحد أقصى ذكي لعدد الحروف لضمان الحفاظ على جودة التصميم والـ Responsive بدون أي تشوّه.
    </div>

    {{-- Clean Organized Tab Switcher --}}
    <div class="rounded-2xl bg-white p-2 border border-melk-sand/90 flex flex-wrap gap-1.5">
        @foreach($tabs as $key => $label)
            <a
                href="{{ route('admin.content.edit', ['tab' => $key]) }}"
                class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition {{ $activeTab === $key ? 'bg-melk-emerald text-white shadow-xs' : 'text-melk-ink hover:bg-melk-cream' }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- TAB 1: Hero & Video Band --}}
    @if($activeTab === 'hero_video')
        <form method="POST" action="{{ route('admin.content.update', 'hero_video') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf @method('PUT')
            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">القسم 01: الهيرو الرئيسي (Above the Fold)</h2>
                <x-admin.cms-field label="السطر التمهيدي (Eyebrow)" name-ar="hero_eyebrow_ar" name-en="hero_eyebrow_en" :value-ar="$g('hero.eyebrow.ar')" :value-en="$g('hero.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="العنوان الرئيسي" name-ar="hero_title_ar" name-en="hero_title_en" :value-ar="$g('hero.title.ar')" :value-en="$g('hero.title.en')" :max-ar="$limits['hero_title']['ar']" :max-en="$limits['hero_title']['en']" />
                <x-admin.cms-field label="الوصف التعريفي" type="textarea" name-ar="hero_description_ar" name-en="hero_description_en" :value-ar="$g('hero.description.ar')" :value-en="$g('hero.description.en')" :max-ar="$limits['description']['ar']" :max-en="$limits['description']['en']" />
                <x-admin.cms-field label="الزر الأساسي" name-ar="hero_cta_primary_ar" name-en="hero_cta_primary_en" :value-ar="$g('hero.cta_primary.ar')" :value-en="$g('hero.cta_primary.en')" :max-ar="$limits['button']['ar']" :max-en="$limits['button']['en']" />
                <x-admin.cms-field label="الزر الثانوي" name-ar="hero_cta_secondary_ar" name-en="hero_cta_secondary_en" :value-ar="$g('hero.cta_secondary.ar')" :value-en="$g('hero.cta_secondary.en')" :max-ar="$limits['button']['ar']" :max-en="$limits['button']['en']" />
                <x-admin.cms-field label="شارة كارت الهيرو" name-ar="hero_card_badge_ar" name-en="hero_card_badge_en" :value-ar="$g('hero.card_badge.ar')" :value-en="$g('hero.card_badge.en')" :max-ar="$limits['badge']['ar']" :max-en="$limits['badge']['en']" />
                <x-admin.cms-field label="عنوان السعر التقليدي بالكارت" name-ar="hero_card_trad_label_ar" name-en="hero_card_trad_label_en" :value-ar="$g('hero.card_trad_label.ar')" :value-en="$g('hero.card_trad_label.en')" :max-ar="40" :max-en="45" />
                <x-admin.cms-field label="وصف السعر التقليدي بالكارت" name-ar="hero_card_trad_sub_ar" name-en="hero_card_trad_sub_en" :value-ar="$g('hero.card_trad_sub.ar')" :value-en="$g('hero.card_trad_sub.en')" :max-ar="45" :max-en="50" />
                <x-admin.cms-field label="وصف سعر مِلك بالكارت" name-ar="hero_card_melk_sub_ar" name-en="hero_card_melk_sub_en" :value-ar="$g('hero.card_melk_sub.ar')" :value-en="$g('hero.card_melk_sub.en')" :max-ar="45" :max-en="50" />
                <x-admin.cms-field label="عنوان فورم التسجيل السريع" name-ar="hero_quick_title_ar" name-en="hero_quick_title_en" :value-ar="$g('hero.quick_form_title.ar')" :value-en="$g('hero.quick_form_title.en')" :max-ar="70" :max-en="80" />
                <x-admin.cms-field label="شارة فورم التسجيل السريع" name-ar="hero_quick_badge_ar" name-en="hero_quick_badge_en" :value-ar="$g('hero.quick_form_badge.ar')" :value-en="$g('hero.quick_form_badge.en')" :max-ar="25" :max-en="25" />
                <x-admin.cms-field label="زر فورم التسجيل السريع" name-ar="hero_quick_button_ar" name-en="hero_quick_button_en" :value-ar="$g('hero.quick_form_button.ar')" :value-en="$g('hero.quick_form_button.en')" :max-ar="32" :max-en="36" />

                <div class="p-4 rounded-xl bg-melk-alabaster border border-melk-sand flex flex-col sm:flex-row items-start sm:items-center gap-4">
                    @if($g('hero.image_path'))
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($g('hero.image_path')) }}" alt="" class="w-28 h-20 rounded-xl object-cover border border-melk-sand shrink-0">
                    @endif
                    <div class="space-y-1.5">
                        <label class="block text-xs font-extrabold">صورة كارت الهيرو الرئيسية (JPG/PNG/WebP — تحوّل تلقائياً لـ WebP)</label>
                        <input type="file" name="hero_image_file" accept="image/jpeg,image/png,image/webp" class="text-xs">
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">شريط الفيديو التعريفي (رابط الفيديو يُعدّل من الإعدادات)</h2>
                <x-admin.cms-field label="العنوان الصغير" name-ar="video_eyebrow_ar" name-en="video_eyebrow_en" :value-ar="$g('video.eyebrow.ar')" :value-en="$g('video.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="عنوان الفيديو" name-ar="video_title_ar" name-en="video_title_en" :value-ar="$g('video.title.ar')" :value-en="$g('video.title.en')" :max-ar="$limits['title']['ar']" :max-en="$limits['title']['en']" />
                <x-admin.cms-field label="الوصف" type="textarea" name-ar="video_subtitle_ar" name-en="video_subtitle_en" :value-ar="$g('video.subtitle.ar')" :value-en="$g('video.subtitle.en')" :max-ar="$limits['subtitle']['ar']" :max-en="$limits['subtitle']['en']" />
                <x-admin.cms-field label="نص زر التشغيل" name-ar="video_button_ar" name-en="video_button_en" :value-ar="$g('video.button_label.ar')" :value-en="$g('video.button_label.en')" :max-ar="$limits['button']['ar']" :max-en="$limits['button']['en']" />
            </div>

            <button type="submit" class="min-h-[48px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark cursor-pointer">حفظ نصوص الهيرو والفيديو</button>
        </form>
    @endif

    {{-- TAB 2: Problem, Cooperative Flow & Comparison --}}
    @if($activeTab === 'story_comparison')
        <form method="POST" action="{{ route('admin.content.update', 'story_comparison') }}" class="space-y-6">
            @csrf @method('PUT')
            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">القسم 02: المشكلة مش في البيت... المشكلة في السعر</h2>
                <x-admin.cms-field label="السطر التمهيدي" name-ar="problem_eyebrow_ar" name-en="problem_eyebrow_en" :value-ar="$g('problem.eyebrow.ar')" :value-en="$g('problem.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="العنوان" name-ar="problem_title_ar" name-en="problem_title_en" :value-ar="$g('problem.title.ar')" :value-en="$g('problem.title.en')" :max-ar="$limits['title']['ar']" :max-en="$limits['title']['en']" />
                <x-admin.cms-field label="الوصف" type="textarea" name-ar="problem_description_ar" name-en="problem_description_en" :value-ar="$g('problem.description.ar')" :value-en="$g('problem.description.en')" :max-ar="$limits['description']['ar']" :max-en="$limits['description']['en']" />
                <x-admin.cms-field label="السعر الافتراضي المعروض" name-ar="problem_price_ar" name-en="problem_price_en" :value-ar="$g('problem.price_display.ar')" :value-en="$g('problem.price_display.en')" :max-ar="40" :max-en="40" />
                <x-admin.cms-field label="ملاحظة السعر" name-ar="problem_price_note_ar" name-en="problem_price_note_en" :value-ar="$g('problem.price_note.ar')" :value-en="$g('problem.price_note.en')" :max-ar="70" :max-en="80" />
                <x-admin.cms-field label="جملة الختام" name-ar="problem_closing_ar" name-en="problem_closing_en" :value-ar="$g('problem.closing.ar')" :value-en="$g('problem.closing.en')" :max-ar="$limits['closing']['ar']" :max-en="$limits['closing']['en']" />
                <x-admin.cms-field label="عنوان شبكة الـ 9 مكوّنات" name-ar="problem_grid_caption_ar" name-en="problem_grid_caption_en" :value-ar="$g('problem.grid_caption.ar')" :value-en="$g('problem.grid_caption.en')" :max-ar="70" :max-en="80" />
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-2">
                    @foreach(data_get($content, 'problem.tiles', []) as $i => $tile)
                        <div class="p-3 rounded-xl bg-melk-alabaster border border-melk-sand space-y-2">
                            <span class="text-[11px] font-black text-melk-terracotta">مكوّن #{{ $i + 1 }}</span>
                            <input type="text" name="problem_tiles[{{ $i }}][ar]" required maxlength="35" value="{{ $tile['ar'] ?? '' }}" class="w-full min-h-[36px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs">
                            <input type="text" dir="ltr" name="problem_tiles[{{ $i }}][en]" required maxlength="40" value="{{ $tile['en'] ?? '' }}" class="w-full min-h-[36px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs">
                        </div>
                    @endforeach
                </div>
            </div>

            <div
                x-data="{
                    steps: @js(array_values(data_get($content, 'flow.steps', []))),
                    addStep() {
                        if (this.steps.length >= 12) return;
                        this.steps.push({ ar: '', en: '' });
                    },
                    removeStep(idx) {
                        if (this.steps.length <= 2) return;
                        this.steps.splice(idx, 1);
                    },
                    moveStep(idx, dir) {
                        const target = idx + dir;
                        if (target < 0 || target >= this.steps.length) return;
                        const item = this.steps.splice(idx, 1)[0];
                        this.steps.splice(target, 0, item);
                    }
                }"
                class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5"
            >
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-melk-cream pb-3">
                    <div>
                        <h2 class="text-base font-black text-melk-emerald">القسم 03: ماذا لو غيّرنا طريقة امتلاك العقار؟ (مراحل مرنة بالأسهم)</h2>
                        <p class="text-[11px] text-melk-muted mt-0.5">يمكنك إضافة، حذف، أو إعادة ترتيب الكاردات بحرية (من 2 إلى 12 مرحلة) وتتوزّع الأسهم تلقائياً في العربي والإنجليزي.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg bg-melk-sage text-melk-emerald text-xs font-black tabular-nums" x-text="steps.length + ' / 12 مرحلة'"></span>
                        <button type="button" @click="addStep()" :disabled="steps.length >= 12" class="px-3.5 py-2 rounded-xl bg-melk-emerald text-white text-xs font-extrabold hover:bg-melk-emerald-dark disabled:opacity-50 cursor-pointer">+ إضافة مرحلة</button>
                    </div>
                </div>
                <x-admin.cms-field label="السطر التمهيدي" name-ar="flow_eyebrow_ar" name-en="flow_eyebrow_en" :value-ar="$g('flow.eyebrow.ar')" :value-en="$g('flow.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="العنوان" name-ar="flow_title_ar" name-en="flow_title_en" :value-ar="$g('flow.title.ar')" :value-en="$g('flow.title.en')" :max-ar="$limits['title']['ar']" :max-en="$limits['title']['en']" />
                <x-admin.cms-field label="الوصف" type="textarea" name-ar="flow_description_ar" name-en="flow_description_en" :value-ar="$g('flow.description.ar')" :value-en="$g('flow.description.en')" :max-ar="$limits['description']['ar']" :max-en="$limits['description']['en']" />
                <x-admin.cms-field label="جملة الختام" name-ar="flow_closing_ar" name-en="flow_closing_en" :value-ar="$g('flow.closing.ar')" :value-en="$g('flow.closing.en')" :max-ar="$limits['closing']['ar']" :max-en="$limits['closing']['en']" />
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <template x-for="(st, i) in steps" :key="i">
                        <div class="p-3 rounded-xl bg-melk-alabaster border border-melk-sand space-y-2">
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-[11px] font-black text-melk-emerald tabular-nums" x-text="'مرحلة ' + String(i + 1).padStart(2, '0')"></span>
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="moveStep(i, -1)" :disabled="i === 0" class="w-6 h-6 rounded-md bg-white border border-melk-sand text-[10px] font-black text-melk-ink hover:bg-melk-sage disabled:opacity-35 cursor-pointer" title="تقديم">→</button>
                                    <button type="button" @click="moveStep(i, 1)" :disabled="i === steps.length - 1" class="w-6 h-6 rounded-md bg-white border border-melk-sand text-[10px] font-black text-melk-ink hover:bg-melk-sage disabled:opacity-35 cursor-pointer" title="تأخير">←</button>
                                    <button type="button" @click="removeStep(i)" :disabled="steps.length <= 2" class="px-1.5 h-6 rounded-md bg-rose-50 text-rose-700 text-[10px] font-extrabold hover:bg-rose-100 disabled:opacity-35 cursor-pointer">حذف</button>
                                </div>
                            </div>
                            <input type="text" :name="'flow_steps[' + i + '][ar]'" x-model="st.ar" required maxlength="25" placeholder="الاسم بالعربي (مثال: أسر)" class="w-full min-h-[36px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs font-bold">
                            <input type="text" dir="ltr" :name="'flow_steps[' + i + '][en]'" x-model="st.en" required maxlength="30" placeholder="Label (EN)" class="w-full min-h-[36px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs">
                        </div>
                    </template>
                </div>
            </div>

            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">القسم 04: جدول المقارنة (مِلك مقابل التقليدي)</h2>
                <x-admin.cms-field label="السطر التمهيدي" name-ar="comp_eyebrow_ar" name-en="comp_eyebrow_en" :value-ar="$g('comparison.eyebrow.ar')" :value-en="$g('comparison.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="العنوان" name-ar="comp_title_ar" name-en="comp_title_en" :value-ar="$g('comparison.title.ar')" :value-en="$g('comparison.title.en')" :max-ar="$limits['title']['ar']" :max-en="$limits['title']['en']" />
                <x-admin.cms-field label="الوصف" type="textarea" name-ar="comp_subtitle_ar" name-en="comp_subtitle_en" :value-ar="$g('comparison.subtitle.ar')" :value-en="$g('comparison.subtitle.en')" :max-ar="$limits['subtitle']['ar']" :max-en="$limits['subtitle']['en']" />
                <x-admin.cms-field label="شارة كارت مِلك" name-ar="comp_melk_badge_ar" name-en="comp_melk_badge_en" :value-ar="$g('comparison.melk_badge.ar')" :value-en="$g('comparison.melk_badge.en')" :max-ar="35" :max-en="40" />
                <x-admin.cms-field label="عنوان الكارت التقليدي" name-ar="comp_trad_title_ar" name-en="comp_trad_title_en" :value-ar="$g('comparison.trad_title.ar')" :value-en="$g('comparison.trad_title.en')" :max-ar="45" :max-en="50" />
                <x-admin.cms-field label="شارة الكارت التقليدي" name-ar="comp_trad_badge_ar" name-en="comp_trad_badge_en" :value-ar="$g('comparison.trad_badge.ar')" :value-en="$g('comparison.trad_badge.en')" :max-ar="35" :max-en="40" />
                <div class="space-y-2.5 pt-2">
                    @foreach(data_get($content, 'comparison.rows', []) as $i => $row)
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-2 p-3 rounded-xl bg-melk-alabaster border border-melk-sand">
                            <input type="text" name="comp_rows[{{ $i }}][melk_ar]" required maxlength="65" value="{{ $row['melk_ar'] ?? '' }}" placeholder="ميزة مِلك (عربي)" class="min-h-[36px] px-2.5 rounded-lg border border-melk-sage-border bg-white text-xs">
                            <input type="text" dir="ltr" name="comp_rows[{{ $i }}][melk_en]" required maxlength="75" value="{{ $row['melk_en'] ?? '' }}" placeholder="MELK (EN)" class="min-h-[36px] px-2.5 rounded-lg border border-melk-sage-border bg-white text-xs">
                            <input type="text" name="comp_rows[{{ $i }}][trad_ar]" required maxlength="65" value="{{ $row['trad_ar'] ?? '' }}" placeholder="التقليدي (عربي)" class="min-h-[36px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs">
                            <input type="text" dir="ltr" name="comp_rows[{{ $i }}][trad_en]" required maxlength="75" value="{{ $row['trad_en'] ?? '' }}" placeholder="Traditional (EN)" class="min-h-[36px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs">
                        </div>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="min-h-[48px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm cursor-pointer">حفظ نصوص المشكلة والمسار والمقارنة</button>
        </form>
    @endif

    {{-- TAB 3: Calculator Copy, 8 Value Pillars & 8 How-It-Works Steps --}}
    @if($activeTab === 'calc_how')
        <form method="POST" action="{{ route('admin.content.update', 'calc_how') }}" class="space-y-6">
            @csrf @method('PUT')
            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">القسم 05: نصوص حاسبة التوفير</h2>
                <x-admin.cms-field label="السطر التمهيدي" name-ar="calc_eyebrow_ar" name-en="calc_eyebrow_en" :value-ar="$g('calculator_copy.eyebrow.ar')" :value-en="$g('calculator_copy.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="العنوان" name-ar="calc_title_ar" name-en="calc_title_en" :value-ar="$g('calculator_copy.title.ar')" :value-en="$g('calculator_copy.title.en')" :max-ar="$limits['title']['ar']" :max-en="$limits['title']['en']" />
                <x-admin.cms-field label="الوصف" type="textarea" name-ar="calc_subtitle_ar" name-en="calc_subtitle_en" :value-ar="$g('calculator_copy.subtitle.ar')" :value-en="$g('calculator_copy.subtitle.en')" :max-ar="$limits['subtitle']['ar']" :max-en="$limits['subtitle']['en']" />
                <x-admin.cms-field label="عنوان السلايدر" name-ar="calc_slider_title_ar" name-en="calc_slider_title_en" :value-ar="$g('calculator_copy.slider_title.ar')" :value-en="$g('calculator_copy.slider_title.en')" :max-ar="65" :max-en="75" />
                <x-admin.cms-field label="وصف السلايدر" name-ar="calc_slider_sub_ar" name-en="calc_slider_sub_en" :value-ar="$g('calculator_copy.slider_subtitle.ar')" :value-en="$g('calculator_copy.slider_subtitle.en')" :max-ar="130" :max-en="150" />
                <x-admin.cms-field label="نص الزر" name-ar="calc_cta_ar" name-en="calc_cta_en" :value-ar="$g('calculator_copy.cta_button.ar')" :value-en="$g('calculator_copy.cta_button.en')" :max-ar="$limits['button']['ar']" :max-en="$limits['button']['en']" />
            </div>

            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">القسم 06: 8 مسارات لخفض التكلفة</h2>
                <x-admin.cms-field label="السطر التمهيدي" name-ar="pillars_eyebrow_ar" name-en="pillars_eyebrow_en" :value-ar="$g('pillars.eyebrow.ar')" :value-en="$g('pillars.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="العنوان" name-ar="pillars_title_ar" name-en="pillars_title_en" :value-ar="$g('pillars.title.ar')" :value-en="$g('pillars.title.en')" :max-ar="$limits['title']['ar']" :max-en="$limits['title']['en']" />
                <x-admin.cms-field label="الوصف" type="textarea" name-ar="pillars_subtitle_ar" name-en="pillars_subtitle_en" :value-ar="$g('pillars.subtitle.ar')" :value-en="$g('pillars.subtitle.en')" :max-ar="$limits['subtitle']['ar']" :max-en="$limits['subtitle']['en']" />
                <x-admin.cms-field label="جملة الختام" name-ar="pillars_closing_ar" name-en="pillars_closing_en" :value-ar="$g('pillars.closing.ar')" :value-en="$g('pillars.closing.en')" :max-ar="$limits['closing']['ar']" :max-en="$limits['closing']['en']" />
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach(data_get($content, 'pillars.items', []) as $i => $it)
                        <div class="grid grid-cols-2 gap-2 p-3 rounded-xl bg-melk-alabaster border border-melk-sand">
                            <input type="text" name="pillars_items[{{ $i }}][ar]" required maxlength="50" value="{{ $it['ar'] ?? '' }}" class="min-h-[36px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs">
                            <input type="text" dir="ltr" name="pillars_items[{{ $i }}][en]" required maxlength="55" value="{{ $it['en'] ?? '' }}" class="min-h-[36px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs">
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">القسم 07: مِلك بيشتغل إزاي؟ (8 خطوات)</h2>
                <x-admin.cms-field label="السطر التمهيدي" name-ar="how_eyebrow_ar" name-en="how_eyebrow_en" :value-ar="$g('how.eyebrow.ar')" :value-en="$g('how.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="العنوان" name-ar="how_title_ar" name-en="how_title_en" :value-ar="$g('how.title.ar')" :value-en="$g('how.title.en')" :max-ar="$limits['title']['ar']" :max-en="$limits['title']['en']" />
                <x-admin.cms-field label="الوصف" type="textarea" name-ar="how_subtitle_ar" name-en="how_subtitle_en" :value-ar="$g('how.subtitle.ar')" :value-en="$g('how.subtitle.en')" :max-ar="$limits['subtitle']['ar']" :max-en="$limits['subtitle']['en']" />
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    @foreach(data_get($content, 'how.steps', []) as $i => $st)
                        <div class="p-3.5 rounded-xl bg-melk-alabaster border border-melk-sand space-y-2">
                            <span class="text-xs font-black text-melk-terracotta">خطوة 0{{ $i + 1 }}</span>
                            <input type="text" name="how_steps[{{ $i }}][ar_t]" required maxlength="65" value="{{ $st['ar_t'] ?? '' }}" placeholder="العنوان عربي" class="w-full min-h-[36px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs font-bold">
                            <input type="text" name="how_steps[{{ $i }}][ar_d]" required maxlength="140" value="{{ $st['ar_d'] ?? '' }}" placeholder="الوصف عربي" class="w-full min-h-[36px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs">
                            <input type="text" dir="ltr" name="how_steps[{{ $i }}][en_t]" required maxlength="75" value="{{ $st['en_t'] ?? '' }}" placeholder="Title EN" class="w-full min-h-[36px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs font-bold">
                            <input type="text" dir="ltr" name="how_steps[{{ $i }}][en_d]" required maxlength="160" value="{{ $st['en_d'] ?? '' }}" placeholder="Description EN" class="w-full min-h-[36px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs">
                        </div>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="min-h-[48px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm cursor-pointer">حفظ نصوص الحاسبة والخطوات</button>
        </form>
    @endif

    {{-- TAB 4: Projects Preview, Models Heading, First 100 & Governance/Timeline --}}
    @if($activeTab === 'sections_trust')
        <form method="POST" action="{{ route('admin.content.update', 'sections_trust') }}" class="space-y-6">
            @csrf @method('PUT')
            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">عناوين سكشن المشاريع الحالية وسكشن بدائل السكن</h2>
                <x-admin.cms-field label="تمهيدي المشاريع" name-ar="proj_eyebrow_ar" name-en="proj_eyebrow_en" :value-ar="$g('projects_section.eyebrow.ar')" :value-en="$g('projects_section.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="عنوان المشاريع" name-ar="proj_title_ar" name-en="proj_title_en" :value-ar="$g('projects_section.title.ar')" :value-en="$g('projects_section.title.en')" :max-ar="$limits['title']['ar']" :max-en="$limits['title']['en']" />
                <x-admin.cms-field label="وصف المشاريع" type="textarea" name-ar="proj_subtitle_ar" name-en="proj_subtitle_en" :value-ar="$g('projects_section.subtitle.ar')" :value-en="$g('projects_section.subtitle.en')" :max-ar="$limits['subtitle']['ar']" :max-en="$limits['subtitle']['en']" />
                <x-admin.cms-field label="زر كل المشاريع" name-ar="proj_cta_ar" name-en="proj_cta_en" :value-ar="$g('projects_section.cta_all.ar')" :value-en="$g('projects_section.cta_all.en')" :max-ar="$limits['button']['ar']" :max-en="$limits['button']['en']" />
                <hr class="border-melk-cream">
                <x-admin.cms-field label="تمهيدي بدائل السكن" name-ar="models_eyebrow_ar" name-en="models_eyebrow_en" :value-ar="$g('models_section.eyebrow.ar')" :value-en="$g('models_section.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="عنوان بدائل السكن" name-ar="models_title_ar" name-en="models_title_en" :value-ar="$g('models_section.title.ar')" :value-en="$g('models_section.title.en')" :max-ar="$limits['title']['ar']" :max-en="$limits['title']['en']" />
                <x-admin.cms-field label="وصف بدائل السكن" type="textarea" name-ar="models_subtitle_ar" name-en="models_subtitle_en" :value-ar="$g('models_section.subtitle.ar')" :value-en="$g('models_section.subtitle.en')" :max-ar="$limits['subtitle']['ar']" :max-en="$limits['subtitle']['en']" />
            </div>

            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">القسم 09: أول 100 أسرة</h2>
                <x-admin.cms-field label="السطر التمهيدي" name-ar="f100_eyebrow_ar" name-en="f100_eyebrow_en" :value-ar="$g('first100.eyebrow.ar')" :value-en="$g('first100.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="العنوان الكبير" name-ar="f100_title_ar" name-en="f100_title_en" :value-ar="$g('first100.title.ar')" :value-en="$g('first100.title.en')" :max-ar="50" :max-en="55" />
                <x-admin.cms-field label="العنوان الفرعي" name-ar="f100_subtitle_ar" name-en="f100_subtitle_en" :value-ar="$g('first100.subtitle.ar')" :value-en="$g('first100.subtitle.en')" :max-ar="70" :max-en="80" />
                <x-admin.cms-field label="الوصف" type="textarea" name-ar="f100_desc_ar" name-en="f100_desc_en" :value-ar="$g('first100.description.ar')" :value-en="$g('first100.description.en')" :max-ar="$limits['description']['ar']" :max-en="$limits['description']['en']" />
                <x-admin.cms-field label="ملاحظة توضيحية" name-ar="f100_disclaimer_ar" name-en="f100_disclaimer_en" :value-ar="$g('first100.disclaimer.ar')" :value-en="$g('first100.disclaimer.en')" :max-ar="170" :max-en="190" />
                <div class="space-y-3">
                    <p class="text-xs font-extrabold text-melk-emerald">عناصر الأكورديون التفاعلي (عنوان الميزة + الوصف التفصيلي المخفي عند الضغط على +)</p>
                    @foreach(data_get($content, 'first100.perks', []) as $i => $pk)
                        <div class="p-3.5 rounded-xl bg-melk-alabaster border border-melk-sand space-y-2">
                            <span class="text-[11px] font-black text-melk-terracotta">ميزة 0{{ $i + 1 }}</span>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                <input type="text" name="f100_perks[{{ $i }}][ar]" required maxlength="80" value="{{ $pk['ar'] ?? '' }}" placeholder="العنوان عربي" class="min-h-[38px] px-3 rounded-lg border border-melk-sand bg-white text-xs font-bold">
                                <input type="text" dir="ltr" name="f100_perks[{{ $i }}][en]" required maxlength="90" value="{{ $pk['en'] ?? '' }}" placeholder="Title (EN)" class="min-h-[38px] px-3 rounded-lg border border-melk-sand bg-white text-xs font-bold">
                                <textarea name="f100_perks[{{ $i }}][desc_ar]" rows="2" maxlength="220" placeholder="الوصف التفصيلي الذي يظهر عند الضغط على + (عربي)" class="p-2.5 rounded-lg border border-melk-sand bg-white text-xs">{{ $pk['desc_ar'] ?? '' }}</textarea>
                                <textarea dir="ltr" name="f100_perks[{{ $i }}][desc_en]" rows="2" maxlength="240" placeholder="Expandable accordion description (EN)" class="p-2.5 rounded-lg border border-melk-sand bg-white text-xs">{{ $pk['desc_en'] ?? '' }}</textarea>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">الأقسام 11–13: الضمانات المالية والتايم لاين</h2>
                <x-admin.cms-field label="التمهيدي" name-ar="gov_eyebrow_ar" name-en="gov_eyebrow_en" :value-ar="$g('governance.eyebrow.ar')" :value-en="$g('governance.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="العنوان" name-ar="gov_title_ar" name-en="gov_title_en" :value-ar="$g('governance.title.ar')" :value-en="$g('governance.title.en')" :max-ar="$limits['title']['ar']" :max-en="$limits['title']['en']" />
                <x-admin.cms-field label="الوصف" type="textarea" name-ar="gov_desc_ar" name-en="gov_desc_en" :value-ar="$g('governance.description.ar')" :value-en="$g('governance.description.en')" :max-ar="$limits['description']['ar']" :max-en="$limits['description']['en']" />
                <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                    @foreach(data_get($content, 'governance.guarantees', []) as $i => $gu)
                        <div class="p-2.5 rounded-xl bg-melk-alabaster border border-melk-sand space-y-1.5">
                            <input type="text" name="gov_guarantees[{{ $i }}][ar]" required maxlength="35" value="{{ $gu['ar'] ?? '' }}" class="w-full min-h-[34px] px-2 rounded-lg border border-melk-sand bg-white text-xs">
                            <input type="text" dir="ltr" name="gov_guarantees[{{ $i }}][en]" required maxlength="40" value="{{ $gu['en'] ?? '' }}" class="w-full min-h-[34px] px-2 rounded-lg border border-melk-sand bg-white text-xs">
                        </div>
                    @endforeach
                </div>
                <div class="space-y-2">
                    @foreach(data_get($content, 'governance.nodes', []) as $i => $nd)
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                            <input type="text" name="gov_nodes[{{ $i }}][ar]" required maxlength="65" value="{{ $nd['ar'] ?? '' }}" class="min-h-[36px] px-3 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">
                            <input type="text" dir="ltr" name="gov_nodes[{{ $i }}][en]" required maxlength="75" value="{{ $nd['en'] ?? '' }}" class="min-h-[36px] px-3 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">
                        </div>
                    @endforeach
                </div>
                <hr class="border-melk-cream">
                <x-admin.cms-field label="تمهيدي التايم لاين" name-ar="timeline_eyebrow_ar" name-en="timeline_eyebrow_en" :value-ar="$g('governance.timeline_eyebrow.ar')" :value-en="$g('governance.timeline_eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="عنوان التايم لاين" name-ar="timeline_title_ar" name-en="timeline_title_en" :value-ar="$g('governance.timeline_title.ar')" :value-en="$g('governance.timeline_title.en')" :max-ar="$limits['title']['ar']" :max-en="$limits['title']['en']" />
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2">
                    @foreach(data_get($content, 'governance.timeline', []) as $i => $tm)
                        <div class="p-2 rounded-xl bg-melk-alabaster border border-melk-sand space-y-1.5">
                            <input type="text" name="gov_timeline[{{ $i }}][ar]" required maxlength="25" value="{{ $tm['ar'] ?? '' }}" class="w-full min-h-[34px] px-2 rounded-lg border border-melk-sand bg-white text-xs">
                            <input type="text" dir="ltr" name="gov_timeline[{{ $i }}][en]" required maxlength="30" value="{{ $tm['en'] ?? '' }}" class="w-full min-h-[34px] px-2 rounded-lg border border-melk-sand bg-white text-xs">
                        </div>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="min-h-[48px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm cursor-pointer">حفظ نصوص المشاريع والضمانات</button>
        </form>
    @endif

    {{-- TAB 5: Testimonials, FAQ, Lead Form & Footer --}}
    @if($activeTab === 'engagement_footer')
        <form method="POST" action="{{ route('admin.content.update', 'engagement_footer') }}" class="space-y-6">
            @csrf @method('PUT')
            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">عناوين آراء العملاء والأسئلة الشائعة</h2>
                <x-admin.cms-field label="تمهيدي آراء العملاء" name-ar="test_eyebrow_ar" name-en="test_eyebrow_en" :value-ar="$g('testimonials_section.eyebrow.ar')" :value-en="$g('testimonials_section.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="عنوان آراء العملاء" name-ar="test_title_ar" name-en="test_title_en" :value-ar="$g('testimonials_section.title.ar')" :value-en="$g('testimonials_section.title.en')" :max-ar="65" :max-en="75" />
                <x-admin.cms-field label="وصف آراء العملاء" type="textarea" name-ar="test_subtitle_ar" name-en="test_subtitle_en" :value-ar="$g('testimonials_section.subtitle.ar')" :value-en="$g('testimonials_section.subtitle.en')" :max-ar="$limits['subtitle']['ar']" :max-en="$limits['subtitle']['en']" />
                <hr class="border-melk-cream">
                <x-admin.cms-field label="تمهيدي الأسئلة الشائعة" name-ar="faq_eyebrow_ar" name-en="faq_eyebrow_en" :value-ar="$g('faq_section.eyebrow.ar')" :value-en="$g('faq_section.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="عنوان الأسئلة الشائعة" name-ar="faq_title_ar" name-en="faq_title_en" :value-ar="$g('faq_section.title.ar')" :value-en="$g('faq_section.title.en')" :max-ar="$limits['title']['ar']" :max-en="$limits['title']['en']" />
                <x-admin.cms-field label="وصف الأسئلة الشائعة" type="textarea" name-ar="faq_subtitle_ar" name-en="faq_subtitle_en" :value-ar="$g('faq_section.subtitle.ar')" :value-en="$g('faq_section.subtitle.en')" :max-ar="$limits['subtitle']['ar']" :max-en="$limits['subtitle']['en']" />
            </div>

            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">القسم 17: فورم «خلينا نعرفك» والختام والفوتر</h2>
                <x-admin.cms-field label="التمهيدي" name-ar="lead_eyebrow_ar" name-en="lead_eyebrow_en" :value-ar="$g('lead_form.eyebrow.ar')" :value-en="$g('lead_form.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="العنوان" name-ar="lead_title_ar" name-en="lead_title_en" :value-ar="$g('lead_form.title.ar')" :value-en="$g('lead_form.title.en')" :max-ar="65" :max-en="75" />
                <x-admin.cms-field label="الوصف" type="textarea" name-ar="lead_desc_ar" name-en="lead_desc_en" :value-ar="$g('lead_form.description.ar')" :value-en="$g('lead_form.description.en')" :max-ar="$limits['description']['ar']" :max-en="$limits['description']['en']" />
                <x-admin.cms-field label="عنوان كارت «وبعدها؟»" name-ar="lead_next_title_ar" name-en="lead_next_title_en" :value-ar="$g('lead_form.next_title.ar')" :value-en="$g('lead_form.next_title.en')" :max-ar="45" :max-en="50" />
                <x-admin.cms-field label="نص كارت «وبعدها؟»" type="textarea" name-ar="lead_next_body_ar" name-en="lead_next_body_en" :value-ar="$g('lead_form.next_body.ar')" :value-en="$g('lead_form.next_body.en')" :max-ar="$limits['description']['ar']" :max-en="$limits['description']['en']" />
                <x-admin.cms-field label="نص زر الإرسال" name-ar="lead_submit_ar" name-en="lead_submit_en" :value-ar="$g('lead_form.submit_label.ar')" :value-en="$g('lead_form.submit_label.en')" :max-ar="$limits['button']['ar']" :max-en="$limits['button']['en']" />
                <x-admin.cms-field label="ملاحظة أسفل الفورم" name-ar="lead_disclaimer_ar" name-en="lead_disclaimer_en" :value-ar="$g('lead_form.disclaimer.ar')" :value-en="$g('lead_form.disclaimer.en')" :max-ar="160" :max-en="180" />
                <hr class="border-melk-cream">
                <x-admin.cms-field label="تمهيدي المدونة بالرئيسية" name-ar="closing_blog_eyebrow_ar" name-en="closing_blog_eyebrow_en" :value-ar="$g('closing.blog_eyebrow.ar')" :value-en="$g('closing.blog_eyebrow.en')" :max-ar="40" :max-en="45" />
                <x-admin.cms-field label="عنوان المدونة بالرئيسية" name-ar="closing_blog_title_ar" name-en="closing_blog_title_en" :value-ar="$g('closing.blog_title.ar')" :value-en="$g('closing.blog_title.en')" :max-ar="70" :max-en="80" />
                <x-admin.cms-field label="جملة الختام" name-ar="closing_statement_ar" name-en="closing_statement_en" :value-ar="$g('closing.statement.ar')" :value-en="$g('closing.statement.en')" :max-ar="140" :max-en="160" />
                <x-admin.cms-field label="وصف الفوتر التعريفي" type="textarea" name-ar="footer_desc_ar" name-en="footer_desc_en" :value-ar="$g('closing.footer_description.ar')" :value-en="$g('closing.footer_description.en')" :max-ar="$limits['description']['ar']" :max-en="$limits['description']['en']" />
            </div>

            <button type="submit" class="min-h-[48px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm cursor-pointer">حفظ نصوص التفاعل والفوتر</button>
        </form>
    @endif

    {{-- TAB 6: Inner Pages (Projects, Blog, Contact) --}}
    @if($activeTab === 'inner_pages')
        <form method="POST" action="{{ route('admin.content.update', 'inner_pages') }}" class="space-y-6">
            @csrf @method('PUT')
            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">صفحة المشاريع (/projects)</h2>
                <x-admin.cms-field label="التمهيدي" name-ar="p_proj_eyebrow_ar" name-en="p_proj_eyebrow_en" :value-ar="$g('page_projects.eyebrow.ar')" :value-en="$g('page_projects.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="العنوان" name-ar="p_proj_title_ar" name-en="p_proj_title_en" :value-ar="$g('page_projects.title.ar')" :value-en="$g('page_projects.title.en')" :max-ar="70" :max-en="80" />
                <x-admin.cms-field label="الوصف" type="textarea" name-ar="p_proj_subtitle_ar" name-en="p_proj_subtitle_en" :value-ar="$g('page_projects.subtitle.ar')" :value-en="$g('page_projects.subtitle.en')" :max-ar="$limits['subtitle']['ar']" :max-en="$limits['subtitle']['en']" />
                <x-admin.cms-field label="عنوان تبويب الحالية" name-ar="p_proj_tab_current_ar" name-en="p_proj_tab_current_en" :value-ar="$g('page_projects.tab_current.ar')" :value-en="$g('page_projects.tab_current.en')" :max-ar="35" :max-en="40" />
                <x-admin.cms-field label="عنوان تبويب السابقة" name-ar="p_proj_tab_completed_ar" name-en="p_proj_tab_completed_en" :value-ar="$g('page_projects.tab_completed.ar')" :value-en="$g('page_projects.tab_completed.en')" :max-ar="35" :max-en="40" />
                <x-admin.cms-field label="عنوان «مشاريع أخرى» بصفحة التفاصيل" name-ar="p_proj_related_ar" name-en="p_proj_related_en" :value-ar="$g('page_projects.related_title.ar')" :value-en="$g('page_projects.related_title.en')" :max-ar="60" :max-en="70" />
            </div>

            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">صفحة المدونة (/blog)</h2>
                <x-admin.cms-field label="التمهيدي" name-ar="p_blog_eyebrow_ar" name-en="p_blog_eyebrow_en" :value-ar="$g('page_blog.eyebrow.ar')" :value-en="$g('page_blog.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="العنوان" name-ar="p_blog_title_ar" name-en="p_blog_title_en" :value-ar="$g('page_blog.title.ar')" :value-en="$g('page_blog.title.en')" :max-ar="70" :max-en="80" />
                <x-admin.cms-field label="الوصف" type="textarea" name-ar="p_blog_subtitle_ar" name-en="p_blog_subtitle_en" :value-ar="$g('page_blog.subtitle.ar')" :value-en="$g('page_blog.subtitle.en')" :max-ar="$limits['subtitle']['ar']" :max-en="$limits['subtitle']['en']" />
                <x-admin.cms-field label="عنوان صندوق التسجيل داخل المقال" name-ar="p_blog_cta_title_ar" name-en="p_blog_cta_title_en" :value-ar="$g('page_blog.cta_title.ar')" :value-en="$g('page_blog.cta_title.en')" :max-ar="75" :max-en="85" />
                <x-admin.cms-field label="وصف صندوق التسجيل داخل المقال" name-ar="p_blog_cta_sub_ar" name-en="p_blog_cta_sub_en" :value-ar="$g('page_blog.cta_subtitle.ar')" :value-en="$g('page_blog.cta_subtitle.en')" :max-ar="160" :max-en="180" />
            </div>

            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">صفحة تواصل معنا (/contact)</h2>
                <x-admin.cms-field label="التمهيدي" name-ar="p_contact_eyebrow_ar" name-en="p_contact_eyebrow_en" :value-ar="$g('page_contact.eyebrow.ar')" :value-en="$g('page_contact.eyebrow.en')" :max-ar="$limits['eyebrow']['ar']" :max-en="$limits['eyebrow']['en']" />
                <x-admin.cms-field label="العنوان" name-ar="p_contact_title_ar" name-en="p_contact_title_en" :value-ar="$g('page_contact.title.ar')" :value-en="$g('page_contact.title.en')" :max-ar="70" :max-en="80" />
                <x-admin.cms-field label="الوصف" type="textarea" name-ar="p_contact_subtitle_ar" name-en="p_contact_subtitle_en" :value-ar="$g('page_contact.subtitle.ar')" :value-en="$g('page_contact.subtitle.en')" :max-ar="$limits['subtitle']['ar']" :max-en="$limits['subtitle']['en']" />
                <x-admin.cms-field label="نص زر إرسال الفورم" name-ar="p_contact_btn_ar" name-en="p_contact_btn_en" :value-ar="$g('page_contact.form_button.ar')" :value-en="$g('page_contact.form_button.en')" :max-ar="$limits['button']['ar']" :max-en="$limits['button']['en']" />
            </div>

            <button type="submit" class="min-h-[48px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm cursor-pointer">حفظ نصوص الصفحات الداخلية</button>
        </form>
    @endif

    {{-- TAB 7: Full Transparency Showcase & First-Visit Spotlight Popup --}}
    @if($activeTab === 'transparency')
        <form method="POST" action="{{ route('admin.content.update', 'transparency') }}" class="space-y-6">
            @csrf @method('PUT')
            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-melk-cream pb-3">
                    <div>
                        <h2 class="text-base font-black text-melk-emerald">قسم «الشفافية الكاملة — بوابة الملاك» بالصفحة الرئيسية</h2>
                        <p class="text-xs text-melk-muted mt-0.5">يُبرز ميزة الحساب البنكي المستقل ومتابعة مراحل البناء وجروب اتحاد الملاك لتحفيز الزائر على التسجيل.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-4">
                        <label class="inline-flex items-center gap-2 text-xs font-extrabold text-melk-emerald cursor-pointer">
                            <input type="checkbox" name="tr_show_section" value="1" @checked((bool) data_get($content, 'transparency.show_section', true))>
                            <span>إظهار سكشن الشفافية</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-extrabold text-melk-emerald cursor-pointer">
                            <input type="checkbox" name="tr_popup_enabled" value="1" @checked((bool) data_get($content, 'transparency.popup_enabled', true))>
                            <span>تفعيل Popup الشفافية عند أول دخول</span>
                        </label>
                    </div>
                </div>

                <x-admin.cms-field label="السطر التمهيدي (Eyebrow)" name-ar="tr_eyebrow_ar" name-en="tr_eyebrow_en" :value-ar="$g('transparency.eyebrow.ar')" :value-en="$g('transparency.eyebrow.en')" :max-ar="70" :max-en="80" />
                <x-admin.cms-field label="العنوان الرئيسي" name-ar="tr_title_ar" name-en="tr_title_en" :value-ar="$g('transparency.title.ar')" :value-en="$g('transparency.title.en')" :max-ar="100" :max-en="110" />
                <x-admin.cms-field label="الشارة العلوية" name-ar="tr_badge_ar" name-en="tr_badge_en" :value-ar="$g('transparency.badge.ar')" :value-en="$g('transparency.badge.en')" :max-ar="50" :max-en="55" />
                <x-admin.cms-field label="زر التسجيل الأساسي" name-ar="tr_cta_primary_ar" name-en="tr_cta_primary_en" :value-ar="$g('transparency.cta_primary.ar')" :value-en="$g('transparency.cta_primary.en')" :max-ar="45" :max-en="50" />
                <x-admin.cms-field label="زر دخول بوابة الملاك" name-ar="tr_cta_portal_ar" name-en="tr_cta_portal_en" :value-ar="$g('transparency.cta_portal.ar')" :value-en="$g('transparency.cta_portal.en')" :max-ar="45" :max-en="50" />

                <div class="pt-3 border-t border-melk-cream space-y-4">
                    <h3 class="text-sm font-black text-melk-ink">ركائز الشفافية الأربع (4 بطاقات)</h3>
                    @foreach(data_get($content, 'transparency.pillars', []) as $i => $pillar)
                        <div class="p-4 rounded-xl bg-melk-alabaster border border-melk-sand/80 space-y-3">
                            <p class="text-xs font-black text-melk-emerald">ركيزة #{{ $i + 1 }}</p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold mb-1">العنوان (عربي)</label>
                                    <input type="text" required maxlength="70" name="tr_pillars[{{ $i }}][ar_t]" value="{{ $pillar['ar_t'] ?? '' }}" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-white text-xs font-bold">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold mb-1">Title (EN)</label>
                                    <input type="text" required dir="ltr" maxlength="80" name="tr_pillars[{{ $i }}][en_t]" value="{{ $pillar['en_t'] ?? '' }}" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-white text-xs font-bold">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold mb-1">الشرح (عربي)</label>
                                    <textarea required maxlength="190" rows="2" name="tr_pillars[{{ $i }}][ar_d]" class="w-full p-2.5 rounded-xl border border-melk-sand bg-white text-xs">{{ $pillar['ar_d'] ?? '' }}</textarea>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold mb-1">Description (EN)</label>
                                    <textarea required dir="ltr" maxlength="210" rows="2" name="tr_pillars[{{ $i }}][en_d]" class="w-full p-2.5 rounded-xl border border-melk-sand bg-white text-xs">{{ $pillar['en_d'] ?? '' }}</textarea>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">الـ Popup الترحيبية للشفافية (تظهر مرة واحدة في الجلسة عند دخول الموقع)</h2>
                <x-admin.cms-field label="شارة الـ Popup" name-ar="tr_popup_badge_ar" name-en="tr_popup_badge_en" :value-ar="$g('transparency.popup_badge.ar')" :value-en="$g('transparency.popup_badge.en')" :max-ar="45" :max-en="50" />
                <x-admin.cms-field label="عنوان الـ Popup" name-ar="tr_popup_title_ar" name-en="tr_popup_title_en" :value-ar="$g('transparency.popup_title.ar')" :value-en="$g('transparency.popup_title.en')" :max-ar="95" :max-en="105" />
                <x-admin.cms-field label="نص الـ Popup" type="textarea" name-ar="tr_popup_body_ar" name-en="tr_popup_body_en" :value-ar="$g('transparency.popup_body.ar')" :value-en="$g('transparency.popup_body.en')" :max-ar="320" :max-en="340" />
                <x-admin.cms-field label="الزر الأول (استكشاف الشفافية)" name-ar="tr_popup_cta_primary_ar" name-en="tr_popup_cta_primary_en" :value-ar="$g('transparency.popup_cta_primary.ar')" :value-en="$g('transparency.popup_cta_primary.en')" :max-ar="45" :max-en="50" />
                <x-admin.cms-field label="الزر الثاني (تسجيل الاهتمام)" name-ar="tr_popup_cta_secondary_ar" name-en="tr_popup_cta_secondary_en" :value-ar="$g('transparency.popup_cta_secondary.ar')" :value-en="$g('transparency.popup_cta_secondary.en')" :max-ar="45" :max-en="50" />
            </div>

            <button type="submit" class="min-h-[48px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark cursor-pointer">حفظ نصوص الشفافية والـ Popup</button>
        </form>
    @endif
</div>
@endsection
