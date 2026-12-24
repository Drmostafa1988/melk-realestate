@extends('admin.layouts.admin')

@section('title', 'حاسبة التوفير')
@section('page_title', 'إعدادات حاسبة التوفير التفاعلية (وضع مزدوج)')

@section('content')
<div
    x-data="{
        mode: '{{ $config['mode'] }}',
        min: {{ (int) $config['min_budget_egp'] }},
        max: {{ (int) $config['max_budget_egp'] }},
        step: {{ (int) $config['step_egp'] }},
        previewBudget: {{ (int) $config['default_budget_egp'] }},
        fixedPercent: {{ (float) $config['fixed_saving_percent'] }},
        brackets: @js($config['brackets']),
        addBracket() {
            this.brackets.push({ min_egp: this.min, max_egp: this.max, saving_percent: 50, label_ar: 'شريحة جديدة', label_en: 'New Tier' });
        },
        removeBracket(idx) {
            this.brackets.splice(idx, 1);
        },
        get activePct() {
            if (this.mode !== 'tiered_brackets' || !this.brackets.length) return Number(this.fixedPercent);
            const found = this.brackets.find(b => this.previewBudget >= Number(b.min_egp) && this.previewBudget <= Number(b.max_egp));
            return Number((found || this.brackets[this.brackets.length - 1]).saving_percent);
        },
        get previewSavings() { return Math.round(this.previewBudget * (this.activePct / 100)); },
        get previewMelk() { return Math.max(0, this.previewBudget - this.previewSavings); }
    }"
    class="grid grid-cols-1 xl:grid-cols-12 gap-6"
>
    {{-- Control Form --}}
    <form method="POST" action="{{ route('admin.calculator.update') }}" class="xl:col-span-7 rounded-2xl bg-white p-6 border border-melk-sand/90 shadow-xs space-y-6">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-sm font-black text-melk-emerald mb-3">اختر نظام الحساب النشط على الموقع</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="p-4 rounded-2xl border-2 cursor-pointer transition" :class="mode === 'fixed_percentage' ? 'border-melk-emerald bg-melk-sage/50' : 'border-melk-sand bg-melk-alabaster'">
                    <input type="radio" name="mode" value="fixed_percentage" x-model="mode" class="hidden">
                    <p class="font-black text-sm text-melk-ink">1. نسبة توفير ثابتة</p>
                    <p class="text-xs text-melk-muted mt-1">تطبيق نسبة توفير واحدة على كامل مدى السلايدر (مثال: 55%).</p>
                </label>
                <label class="p-4 rounded-2xl border-2 cursor-pointer transition" :class="mode === 'tiered_brackets' ? 'border-melk-emerald bg-melk-sage/50' : 'border-melk-sand bg-melk-alabaster'">
                    <input type="radio" name="mode" value="tiered_brackets" x-model="mode" class="hidden">
                    <p class="font-black text-sm text-melk-ink">2. شرائح حسب الميزانية</p>
                    <p class="text-xs text-melk-muted mt-1">تخصيص نسبة توفير مختلفة لكل شريحة سعرية يختارها الزائر.</p>
                </label>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div><label class="block text-xs font-extrabold mb-1.5">الحد الأدنى (ج.م)</label><input type="number" name="min_budget_egp" x-model.number="min" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm tabular-nums"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">الحد الأقصى (ج.م)</label><input type="number" name="max_budget_egp" x-model.number="max" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm tabular-nums"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">خطوة الحركة (Step)</label><input type="number" name="step_egp" x-model.number="step" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm tabular-nums"></div>
            <div><label class="block text-xs font-extrabold mb-1.5">القيمة الافتراضية</label><input type="number" name="default_budget_egp" x-model.number="previewBudget" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm tabular-nums"></div>
        </div>

        {{-- Fixed Percentage Input --}}
        <div class="p-4 rounded-2xl bg-melk-alabaster border border-melk-sand">
            <label class="block text-xs font-extrabold text-melk-emerald mb-1.5">نسبة التوفير الثابتة (%) — (تُستخدم في الوضع الأول وكاحتياطي)</label>
            <input type="number" step="0.1" min="5" max="85" name="fixed_saving_percent" x-model.number="fixedPercent" class="w-40 min-h-[42px] px-3 rounded-xl border border-melk-sand bg-white text-sm font-black tabular-nums">
        </div>

        {{-- Tiered Brackets Builder --}}
        <div x-show="mode === 'tiered_brackets'" class="space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-black text-melk-emerald">شرائح التوفير حسب الميزانية</h3>
                <button type="button" @click="addBracket()" class="px-3 py-1.5 rounded-xl bg-melk-sage text-melk-emerald text-xs font-extrabold cursor-pointer">+ إضافة شريحة</button>
            </div>
            <template x-for="(b, idx) in brackets" :key="idx">
                <div class="p-4 rounded-2xl bg-melk-alabaster border border-melk-sand space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div><label class="block text-[11px] font-bold mb-1">من (ج.م)</label><input type="number" :name="`brackets[${idx}][min_egp]`" x-model.number="b.min_egp" class="w-full min-h-[38px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs tabular-nums"></div>
                        <div><label class="block text-[11px] font-bold mb-1">إلى (ج.م)</label><input type="number" :name="`brackets[${idx}][max_egp]`" x-model.number="b.max_egp" class="w-full min-h-[38px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs tabular-nums"></div>
                        <div><label class="block text-[11px] font-bold mb-1">نسبة التوفير (%)</label><input type="number" step="0.1" min="5" max="85" :name="`brackets[${idx}][saving_percent]`" x-model.number="b.saving_percent" class="w-full min-h-[38px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs font-black tabular-nums"></div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
                        <input type="text" :name="`brackets[${idx}][label_ar]`" x-model="b.label_ar" placeholder="اسم الشريحة بالعربي" class="sm:col-span-5 min-h-[38px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs">
                        <input type="text" dir="ltr" :name="`brackets[${idx}][label_en]`" x-model="b.label_en" placeholder="Tier Label (EN)" class="sm:col-span-5 min-h-[38px] px-2.5 rounded-lg border border-melk-sand bg-white text-xs">
                        <button type="button" @click="removeBracket(idx)" class="sm:col-span-2 min-h-[38px] rounded-lg bg-rose-50 text-rose-700 text-xs font-extrabold cursor-pointer">حذف</button>
                    </div>
                </div>
            </template>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div><label class="block text-xs font-extrabold mb-1.5">ملاحظة إخلاء المسؤولية (عربي)</label><textarea name="disclaimer_ar" rows="2" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">{{ $config['disclaimer']['ar'] ?? '' }}</textarea></div>
            <div><label class="block text-xs font-extrabold mb-1.5">Disclaimer (English)</label><textarea dir="ltr" name="disclaimer_en" rows="2" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">{{ $config['disclaimer']['en'] ?? '' }}</textarea></div>
        </div>

        <button type="submit" class="min-h-[46px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark cursor-pointer">حفظ وتحديث الحاسبة فوراً</button>
    </form>

    {{-- Live Interactive Preview Box --}}
    <div class="xl:col-span-5">
        <div class="sticky top-24 rounded-3xl bg-melk-pistachio p-6 space-y-5 shadow-md">
            <span class="inline-block px-3 py-1 rounded-full bg-melk-emerald text-melk-pistachio text-xs font-black">معاينة حيّة للحاسبة</span>
            <div class="grid grid-cols-2 gap-3 text-center">
                <div class="rounded-2xl bg-white/80 p-4">
                    <p class="text-[11px] font-bold text-melk-muted">سعر السوق</p>
                    <p class="text-xl font-black text-melk-ink tabular-nums mt-1" x-text="Number(previewBudget).toLocaleString('en-US')"></p>
                </div>
                <div class="rounded-2xl bg-white p-4 border border-melk-emerald">
                    <p class="text-[11px] font-extrabold text-melk-emerald">سعر مِلك التقديري</p>
                    <p class="text-xl font-black text-melk-emerald tabular-nums mt-1" x-text="Number(previewMelk).toLocaleString('en-US')"></p>
                </div>
            </div>
            <div class="rounded-2xl bg-melk-emerald text-white p-4 text-center">
                <p class="text-xs text-melk-pistachio font-bold">التوفير المتوقع (<span x-text="activePct"></span>%)</p>
                <p class="text-2xl font-black tabular-nums mt-1"><span x-text="Number(previewSavings).toLocaleString('en-US')"></span> ج.م</p>
            </div>
            <input type="range" :min="min" :max="max" :step="step" x-model.number="previewBudget" class="w-full melk-range">
        </div>
    </div>
</div>
@endsection
