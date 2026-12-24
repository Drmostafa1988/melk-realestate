@extends('admin.layouts.admin')

@section('title', 'الأسئلة الشائعة')
@section('page_title', 'إدارة الأسئلة الشائعة (FAQ)')

@section('content')
<div x-data="{ editing: null }" class="grid grid-cols-1 xl:grid-cols-12 gap-6">
    <form method="POST" action="{{ route('admin.faqs.store') }}" class="xl:col-span-5 rounded-2xl bg-white p-6 border border-melk-sand/90 shadow-xs space-y-4 self-start">
        @csrf
        <h2 class="text-base font-black text-melk-emerald">+ إضافة سؤال جديد</h2>
        <div><label class="block text-xs font-extrabold mb-1">السؤال (عربي) *</label><input type="text" name="question_ar" required class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
        <div><label class="block text-xs font-extrabold mb-1">الإجابة (عربي) *</label><textarea name="answer_ar" rows="3" required class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></textarea></div>
        <div><label class="block text-xs font-extrabold mb-1">Question (EN)</label><input type="text" dir="ltr" name="question_en" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
        <div><label class="block text-xs font-extrabold mb-1">Answer (EN)</label><textarea dir="ltr" name="answer_en" rows="3" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></textarea></div>
        <button type="submit" class="w-full min-h-[44px] rounded-xl bg-melk-emerald text-white font-extrabold text-sm cursor-pointer">حفظ السؤال</button>
    </form>

    <div class="xl:col-span-7 space-y-3">
        <form method="GET" action="{{ route('admin.faqs.index') }}" class="rounded-2xl bg-white p-3.5 border border-melk-sand/90 grid grid-cols-1 sm:grid-cols-12 gap-2.5">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="بحث في الأسئلة أو الإجابات..." class="sm:col-span-6 min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
            <select name="status" class="sm:col-span-3 min-h-[38px] px-2.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                <option value="">كل الحالات</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>مفعّل</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>مخفي</option>
            </select>
            <div class="sm:col-span-3 flex gap-1.5">
                <button type="submit" class="flex-1 min-h-[38px] rounded-xl bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">تصفية</button>
                @if(collect($filters ?? [])->filter()->isNotEmpty())
                    <a href="{{ route('admin.faqs.index') }}" class="px-2.5 min-h-[38px] rounded-xl bg-melk-cream text-melk-ink text-xs font-bold flex items-center">مسح</a>
                @endif
            </div>
        </form>
        @foreach($faqs as $faq)
            <div class="rounded-2xl bg-white p-5 border border-melk-sand/90 space-y-3">
                <div class="flex items-start justify-between gap-4">
                    <div class="space-y-1">
                        <p class="font-extrabold text-sm text-melk-ink">{{ $faq->getTranslation('question', 'ar') }}</p>
                        <p class="text-xs text-melk-muted leading-relaxed">{{ $faq->getTranslation('answer', 'ar') }}</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="editing = (editing === {{ $faq->id }} ? null : {{ $faq->id }})" class="px-3 py-1.5 rounded-lg bg-melk-sage text-melk-emerald text-xs font-extrabold cursor-pointer">تعديل</button>
                        <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}" onsubmit="return confirm('حذف هذا السؤال؟')">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-extrabold cursor-pointer">حذف</button>
                        </form>
                    </div>
                </div>

                <form x-show="editing === {{ $faq->id }}" x-cloak method="POST" action="{{ route('admin.faqs.update', $faq) }}" class="pt-3 border-t border-melk-cream space-y-2.5">
                    @csrf @method('PUT')
                    <input type="text" name="question_ar" required value="{{ $faq->getTranslation('question', 'ar', false) }}" class="w-full min-h-[38px] px-3 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">
                    <textarea name="answer_ar" rows="2" required class="w-full p-2.5 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">{{ $faq->getTranslation('answer', 'ar', false) }}</textarea>
                    <input type="text" dir="ltr" name="question_en" value="{{ $faq->getTranslation('question', 'en', false) }}" class="w-full min-h-[38px] px-3 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">
                    <textarea dir="ltr" name="answer_en" rows="2" class="w-full p-2.5 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">{{ $faq->getTranslation('answer', 'en', false) }}</textarea>
                    <div class="flex items-center justify-between">
                        <input type="hidden" name="is_active" value="0">
                        <label class="inline-flex items-center gap-1.5 text-xs font-bold cursor-pointer"><input type="checkbox" name="is_active" value="1" @checked($faq->is_active)> مفعّل</label>
                        <button type="submit" class="px-4 py-1.5 rounded-lg bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">حفظ التعديلات</button>
                    </div>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endsection
