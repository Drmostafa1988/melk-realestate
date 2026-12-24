@extends('admin.layouts.admin')

@section('title', 'المدونة والمقالات')
@section('page_title', 'إدارة المدونة والمقالات (SEO)')

@section('header_actions')
    <a href="{{ route('admin.blog.create') }}" class="px-4 py-2.5 rounded-xl bg-melk-emerald text-white text-xs sm:text-sm font-extrabold">+ مقال جديد</a>
@endsection

@section('content')
<div class="space-y-6">
    {{-- Categories Quick Bar --}}
    <div class="rounded-2xl bg-white p-5 border border-melk-sand/90 space-y-3">
        <h2 class="text-sm font-black text-melk-emerald">التصنيفات</h2>
        <div class="flex flex-wrap gap-2">
            @foreach($categories as $cat)
                <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-melk-alabaster border border-melk-sand text-xs font-bold">
                    <span>{{ $cat->getTranslation('name', 'ar') }} ({{ $cat->posts_count }})</span>
                    <form method="POST" action="{{ route('admin.blog.categories.destroy', $cat->id) }}" onsubmit="return confirm('حذف التصنيف؟')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-rose-600 font-black cursor-pointer">×</button>
                    </form>
                </span>
            @endforeach
        </div>
        <form method="POST" action="{{ route('admin.blog.categories.store') }}" class="flex flex-wrap gap-2 pt-2">
            @csrf
            <input type="text" name="name_ar" required placeholder="تصنيف جديد (عربي)" class="min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
            <input type="text" dir="ltr" name="name_en" placeholder="Category (EN)" class="min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
            <button type="submit" class="px-4 min-h-[38px] rounded-xl bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">+ إضافة</button>
        </form>
    </div>

    {{-- Smart Advanced Filter Bar for Blog Posts --}}
    <form method="GET" action="{{ route('admin.blog.index') }}" class="rounded-2xl bg-white p-4 border border-melk-sand/90 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="بحث بعنوان المقال أو الرابط (Slug)..." class="lg:col-span-3 min-h-[40px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
        <select name="category_id" class="lg:col-span-2 min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
            <option value="">كل التصنيفات</option>
            @foreach($categories as $c)
                <option value="{{ $c->id }}" @selected(($filters['category_id'] ?? '') == $c->id)>{{ $c->getTranslation('name', 'ar') }}</option>
            @endforeach
        </select>
        <select name="status" class="lg:col-span-2 min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
            <option value="">كل الحالات</option>
            @foreach(\App\Enums\BlogPostStatus::cases() as $s)
                <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
            @endforeach
        </select>
        <select name="robots_index" class="lg:col-span-2 min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
            <option value="">أرشفة جوجل: الكل</option>
            <option value="1" @selected(($filters['robots_index'] ?? '') === '1')>مؤرشف (index)</option>
            <option value="0" @selected(($filters['robots_index'] ?? '') === '0')>غير مؤرشف (noindex)</option>
        </select>
        <select name="sort" class="lg:col-span-1 min-h-[40px] px-2.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
            <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>الأحدث</option>
            <option value="views" @selected(($filters['sort'] ?? '') === 'views')>الأكثر قراءة</option>
        </select>
        <div class="lg:col-span-2 flex gap-2">
            <button type="submit" class="flex-1 min-h-[40px] rounded-xl bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">تصفية</button>
            @if(collect($filters ?? [])->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty())
                <a href="{{ route('admin.blog.index') }}" class="px-3 min-h-[40px] rounded-xl bg-melk-cream text-melk-ink text-xs font-bold flex items-center">مسح</a>
            @endif
        </div>
    </form>

    {{-- Posts Table --}}
    <div class="rounded-2xl bg-white border border-melk-sand/90 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-melk-alabaster text-xs font-extrabold text-melk-muted border-b border-melk-sand">
                    <tr>
                        <th class="py-3.5 px-4 text-start">المقال</th>
                        <th class="py-3.5 px-4 text-start">التصنيف</th>
                        <th class="py-3.5 px-4 text-start">الحالة</th>
                        <th class="py-3.5 px-4 text-start">المشاهدات</th>
                        <th class="py-3.5 px-4 text-end">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-melk-cream">
                    @foreach($posts as $post)
                        <tr class="hover:bg-melk-alabaster/60">
                            <td class="py-3.5 px-4">
                                <p class="font-extrabold text-melk-ink">{{ $post->getTranslation('title', 'ar') }}</p>
                                <p class="text-xs text-melk-muted">{{ $post->slug }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-xs font-bold">{{ $post->category?->getTranslation('name', 'ar') ?? '—' }}</td>
                            <td class="py-3.5 px-4 text-xs font-extrabold text-melk-emerald">{{ $post->status->label() }}</td>
                            <td class="py-3.5 px-4 text-xs tabular-nums">{{ number_format($post->views_count) }}</td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap space-x-2 space-x-reverse">
                                <a href="{{ route('admin.blog.edit', $post->id) }}" class="px-3 py-1.5 rounded-lg bg-melk-sage text-melk-emerald text-xs font-extrabold">تعديل</a>
                                <form method="POST" action="{{ route('admin.blog.destroy', $post->id) }}" class="inline" onsubmit="return confirm('حذف المقال؟')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-extrabold cursor-pointer">حذف</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-melk-cream">{{ $posts->links() }}</div>
    </div>
</div>
@endsection
