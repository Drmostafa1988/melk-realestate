@extends('admin.layouts.admin')

@section('title', 'بدائل السكن')
@section('page_title', 'إدارة كاردات بدائل السكن (Smart Grid / Slider)')

@section('content')
@php $activeCount = $totalActiveCount ?? $models->where('is_active', true)->count(); @endphp

<div x-data="{ editing: null }" class="space-y-5">
    <div class="rounded-2xl bg-melk-sage/60 border border-melk-sage-border px-5 py-3.5 text-xs sm:text-sm font-bold text-melk-emerald flex flex-wrap items-center justify-between gap-2">
        <span>نظام العرض الذكي: حالياً لديك <strong>{{ $activeCount }}</strong> كاردات مفعّلة — {{ $activeCount > 3 ? 'يُعرض تلقائياً كـ سلايدر تفاعلي بأسهم وسحب باللمس!' : 'يُعرض كـ Grid من 3 أعمدة (وسيتحوّل تلقائياً لسلايدر فور إضافة كارد رابع).' }}</span>
        <a href="{{ route('admin.content.edit', ['tab' => 'sections_trust']) }}" class="underline font-black">تعديل عنوان السكشن</a>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        {{-- Add New Housing Model --}}
        <form method="POST" action="{{ route('admin.housing-models.store') }}" enctype="multipart/form-data" class="xl:col-span-5 rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-4 self-start">
            @csrf
            <h2 class="text-base font-black text-melk-emerald">+ إضافة نموذج سكن جديد</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div><label class="block text-xs font-extrabold mb-1">العنوان (عربي — حد أقصى 50) *</label><input type="text" name="title_ar" required maxlength="50" placeholder="برج سكني" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1">Title (EN — max 55)</label><input type="text" dir="ltr" name="title_en" maxlength="55" placeholder="Residential Tower" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1">الشارة (عربي)</label><input type="text" name="badge_ar" maxlength="35" value="نموذج تشاركي" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1">Badge (EN)</label><input type="text" dir="ltr" name="badge_en" maxlength="40" value="Cooperative Model" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            </div>
            <div><label class="block text-xs font-extrabold mb-1">الوصف (عربي — حد أقصى 150 حرفاً) *</label><textarea name="description_ar" rows="2" required maxlength="150" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></textarea></div>
            <div><label class="block text-xs font-extrabold mb-1">Description (EN — max 170)</label><textarea dir="ltr" name="description_en" rows="2" maxlength="170" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></textarea></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-xs font-extrabold mb-1">الصورة المعبّرة *</label><input type="file" name="image_file" required accept="image/jpeg,image/png,image/webp" class="text-xs"></div>
                <div><label class="block text-xs font-extrabold mb-1">الترتيب</label><input type="number" name="sort_order" value="{{ $models->count() + 1 }}" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            </div>
            <button type="submit" class="w-full min-h-[44px] rounded-xl bg-melk-emerald text-white font-extrabold text-sm cursor-pointer">حفظ وإضافة الكارد</button>
        </form>

        {{-- Existing Housing Model Cards with Smart Filter --}}
        <div class="xl:col-span-7 space-y-3">
            <form method="GET" action="{{ route('admin.housing-models.index') }}" class="rounded-2xl bg-white p-3.5 border border-melk-sand/90 grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="بحث في كاردات بدائل السكن..." class="sm:col-span-6 min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                <select name="status" class="sm:col-span-3 min-h-[38px] px-2.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                    <option value="">كل الحالات</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>مفعّل</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>مخفي</option>
                </select>
                <div class="sm:col-span-3 flex gap-1.5">
                    <button type="submit" class="flex-1 min-h-[38px] rounded-xl bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">تصفية</button>
                    @if(collect($filters ?? [])->filter()->isNotEmpty())
                        <a href="{{ route('admin.housing-models.index') }}" class="px-2.5 min-h-[38px] rounded-xl bg-melk-cream text-melk-ink text-xs font-bold flex items-center">مسح</a>
                    @endif
                </div>
            </form>
            @forelse($models as $m)
                <div class="rounded-2xl bg-white p-4 border border-melk-sand/90 space-y-3">
                    <div class="flex items-center justify-between gap-4">
                        <div class="flex items-center gap-4 min-w-0">
                            @if($m->imageUrl())
                                <img src="{{ $m->imageUrl() }}" alt="" class="w-24 h-16 rounded-xl object-cover shrink-0 border border-melk-sand">
                            @endif
                            <div class="min-w-0">
                                <span class="text-[11px] font-extrabold text-melk-terracotta">{{ $m->getTranslation('badge', 'ar') }}</span>
                                <p class="font-black text-sm text-melk-ink truncate">{{ $m->getTranslation('title', 'ar') }}</p>
                                <p class="text-xs text-melk-muted line-clamp-1">{{ $m->getTranslation('description', 'ar') }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="editing = (editing === {{ $m->id }} ? null : {{ $m->id }})" class="px-3 py-1.5 rounded-lg bg-melk-sage text-melk-emerald text-xs font-extrabold cursor-pointer">تعديل</button>
                            <form method="POST" action="{{ route('admin.housing-models.destroy', $m) }}" onsubmit="return confirm('حذف هذا الكارد؟')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-extrabold cursor-pointer">حذف</button>
                            </form>
                        </div>
                    </div>

                    <form x-show="editing === {{ $m->id }}" x-cloak method="POST" action="{{ route('admin.housing-models.update', $m) }}" enctype="multipart/form-data" class="pt-3 border-t border-melk-cream space-y-2.5">
                        @csrf @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <input type="text" name="title_ar" required maxlength="50" value="{{ $m->getTranslation('title', 'ar', false) }}" class="min-h-[38px] px-3 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">
                            <input type="text" dir="ltr" name="title_en" maxlength="55" value="{{ $m->getTranslation('title', 'en', false) }}" class="min-h-[38px] px-3 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">
                            <input type="text" name="badge_ar" maxlength="35" value="{{ $m->getTranslation('badge', 'ar', false) }}" class="min-h-[38px] px-3 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">
                            <input type="text" dir="ltr" name="badge_en" maxlength="40" value="{{ $m->getTranslation('badge', 'en', false) }}" class="min-h-[38px] px-3 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">
                        </div>
                        <textarea name="description_ar" rows="2" required maxlength="150" class="w-full p-2.5 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">{{ $m->getTranslation('description', 'ar', false) }}</textarea>
                        <textarea dir="ltr" name="description_en" rows="2" maxlength="170" class="w-full p-2.5 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">{{ $m->getTranslation('description', 'en', false) }}</textarea>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="text-xs">
                            <div class="flex items-center gap-3">
                                <input type="number" name="sort_order" value="{{ $m->sort_order }}" class="w-16 min-h-[34px] px-2 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">
                                <input type="hidden" name="is_active" value="0">
                                <label class="inline-flex items-center gap-1.5 text-xs font-bold cursor-pointer"><input type="checkbox" name="is_active" value="1" @checked($m->is_active)> مفعل</label>
                                <button type="submit" class="px-4 py-1.5 rounded-lg bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">حفظ</button>
                            </div>
                        </div>
                    </form>
                </div>
            @empty
                <div class="rounded-2xl bg-white p-10 text-center text-melk-muted font-bold">لا توجد نماذج سكن مضافة بعد.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
