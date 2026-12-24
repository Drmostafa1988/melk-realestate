@extends('admin.layouts.admin')

@section('title', 'آراء العملاء (فيديو)')
@section('page_title', 'إدارة آراء العملاء — كروت الفيديو (3D Coverflow)')

@section('content')
<div x-data="{ editing: null }" class="grid grid-cols-1 xl:grid-cols-12 gap-6">
    {{-- Add New Video Testimonial --}}
    <form method="POST" action="{{ route('admin.testimonials.store') }}" enctype="multipart/form-data" class="xl:col-span-5 rounded-2xl bg-white p-6 border border-melk-sand/90 shadow-xs space-y-4 self-start">
        @csrf
        <h2 class="text-base font-black text-melk-emerald">+ إضافة شهادة فيديو جديدة</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div><label class="block text-xs font-extrabold mb-1">اسم العميل (عربي) *</label><input type="text" name="client_name_ar" required class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1">Client Name (EN)</label><input type="text" dir="ltr" name="client_name_en" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div><label class="block text-xs font-extrabold mb-1">الصفة / المشروع (عربي)</label><input type="text" name="client_subtitle_ar" placeholder="مشارك في مشروع B2-31" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1">Subtitle (EN)</label><input type="text" dir="ltr" name="client_subtitle_en" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
        </div>
        <div><label class="block text-xs font-extrabold mb-1">اقتباس مختصر (عربي)</label><textarea name="quote_ar" rows="2" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></textarea></div>
        <div class="grid grid-cols-3 gap-3">
            <select name="video_provider" class="min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                <option value="youtube">YouTube / Shorts</option>
                <option value="vimeo">Vimeo</option>
            </select>
            <input type="url" dir="ltr" name="video_url" required placeholder="https://youtube.com/shorts/..." class="col-span-2 min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs text-start">
        </div>
        <div>
            <label class="block text-xs font-extrabold mb-1">صورة غلاف رأسية 9:16 (اختياري)</label>
            <input type="file" name="thumbnail_file" accept="image/jpeg,image/png,image/webp" class="text-xs">
        </div>
        <button type="submit" class="w-full min-h-[44px] rounded-xl bg-melk-emerald text-white font-extrabold text-sm cursor-pointer">إضافة للـ Coverflow</button>
    </form>

    {{-- Existing Cards with Smart Filter & Inline Edit --}}
    <div class="xl:col-span-7 space-y-3">
        <form method="GET" action="{{ route('admin.testimonials.index') }}" class="rounded-2xl bg-white p-3.5 border border-melk-sand/90 grid grid-cols-1 sm:grid-cols-12 gap-2.5">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="بحث باسم العميل أو الصفة..." class="sm:col-span-5 min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
            <select name="provider" class="sm:col-span-2 min-h-[38px] px-2.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                <option value="">كل المنصات</option>
                <option value="youtube" @selected(($filters['provider'] ?? '') === 'youtube')>YouTube</option>
                <option value="vimeo" @selected(($filters['provider'] ?? '') === 'vimeo')>Vimeo</option>
            </select>
            <select name="status" class="sm:col-span-2 min-h-[38px] px-2.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                <option value="">الكل</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>مفعّل</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>موقوف</option>
            </select>
            <div class="sm:col-span-3 flex gap-1.5">
                <button type="submit" class="flex-1 min-h-[38px] rounded-xl bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">تصفية</button>
                @if(collect($filters ?? [])->filter()->isNotEmpty())
                    <a href="{{ route('admin.testimonials.index') }}" class="px-2.5 min-h-[38px] rounded-xl bg-melk-cream text-melk-ink text-xs font-bold flex items-center">مسح</a>
                @endif
            </div>
        </form>
        @forelse($testimonials as $item)
            <div class="rounded-2xl bg-white p-4 border border-melk-sand/90 space-y-3">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-center gap-4 min-w-0">
                        @if($item->thumbnailUrl())
                            <img src="{{ $item->thumbnailUrl() }}" alt="" class="w-12 h-16 rounded-xl object-cover shrink-0 border border-melk-sand">
                        @else
                            <div class="w-12 h-16 rounded-xl bg-melk-emerald text-melk-pistachio font-black flex items-center justify-center shrink-0">▶</div>
                        @endif
                        <div class="min-w-0">
                            <p class="font-extrabold text-sm text-melk-ink truncate">{{ $item->getTranslation('client_name', 'ar') }}</p>
                            <p class="text-xs text-melk-emerald font-bold truncate">{{ $item->getTranslation('client_subtitle', 'ar') }}</p>
                            <p class="text-xs text-melk-muted truncate mt-0.5" dir="ltr">{{ $item->video_url }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="editing = (editing === {{ $item->id }} ? null : {{ $item->id }})" class="px-3 py-1.5 rounded-lg bg-melk-sage text-melk-emerald text-xs font-extrabold cursor-pointer">تعديل</button>
                        <form method="POST" action="{{ route('admin.testimonials.destroy', $item) }}" onsubmit="return confirm('حذف هذه الشهادة؟')">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-extrabold cursor-pointer">حذف</button>
                        </form>
                    </div>
                </div>

                <form x-show="editing === {{ $item->id }}" x-cloak method="POST" action="{{ route('admin.testimonials.update', $item) }}" enctype="multipart/form-data" class="pt-3 border-t border-melk-cream space-y-3">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <input type="text" name="client_name_ar" required value="{{ $item->getTranslation('client_name', 'ar', false) }}" class="min-h-[38px] px-3 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">
                        <input type="text" dir="ltr" name="client_name_en" value="{{ $item->getTranslation('client_name', 'en', false) }}" class="min-h-[38px] px-3 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">
                        <input type="text" name="client_subtitle_ar" value="{{ $item->getTranslation('client_subtitle', 'ar', false) }}" class="min-h-[38px] px-3 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">
                        <input type="text" dir="ltr" name="client_subtitle_en" value="{{ $item->getTranslation('client_subtitle', 'en', false) }}" class="min-h-[38px] px-3 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">
                    </div>
                    <textarea name="quote_ar" rows="2" class="w-full p-2.5 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">{{ $item->getTranslation('quote', 'ar', false) }}</textarea>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <select name="video_provider" class="min-h-[38px] px-2.5 rounded-lg border border-melk-sand bg-melk-alabaster text-xs font-bold">
                            <option value="youtube" @selected($item->video_provider === 'youtube')>YouTube</option>
                            <option value="vimeo" @selected($item->video_provider === 'vimeo')>Vimeo</option>
                        </select>
                        <input type="url" dir="ltr" name="video_url" required value="{{ $item->video_url }}" class="sm:col-span-2 min-h-[38px] px-3 rounded-lg border border-melk-sand bg-melk-alabaster text-xs">
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <input type="file" name="thumbnail_file" accept="image/jpeg,image/png,image/webp" class="text-xs">
                        <div class="flex items-center gap-3">
                            <input type="hidden" name="is_active" value="0">
                            <label class="inline-flex items-center gap-1.5 text-xs font-bold cursor-pointer"><input type="checkbox" name="is_active" value="1" @checked($item->is_active)> مفعل</label>
                            <button type="submit" class="px-4 py-1.5 rounded-lg bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">حفظ</button>
                        </div>
                    </div>
                </form>
            </div>
        @empty
            <div class="rounded-2xl bg-white p-10 text-center text-melk-muted font-bold">لا توجد شهادات فيديو مضافة بعد.</div>
        @endforelse
    </div>
</div>
@endsection
