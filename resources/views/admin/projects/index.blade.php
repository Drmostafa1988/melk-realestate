@extends('admin.layouts.admin')

@section('title', 'إدارة المشاريع')
@section('page_title', 'إدارة المشاريع (الحالية والسابقة)')

@section('header_actions')
    <a href="{{ route('admin.projects.create') }}" class="px-4 py-2.5 rounded-xl bg-melk-emerald text-white text-xs sm:text-sm font-extrabold hover:bg-melk-emerald-dark transition">
        + إضافة مشروع جديد
    </a>
@endsection

@section('content')
<div class="space-y-5">
    {{-- Segmented Pill Switcher + Smart Filter Bar --}}
    <div class="rounded-2xl bg-white p-4 border border-melk-sand/90 space-y-3">
        <div class="inline-flex p-1 rounded-xl bg-melk-alabaster border border-melk-sand/70 gap-1">
            <a href="{{ route('admin.projects.index', collect($filters ?? [])->except('type')->filter()->all()) }}" class="px-4 py-1.5 rounded-lg text-xs font-extrabold {{ !$activeType ? 'bg-melk-emerald text-white' : 'text-melk-ink hover:bg-melk-cream' }}">الكل</a>
            <a href="{{ route('admin.projects.index', array_merge($filters ?? [], ['type' => 'current'])) }}" class="px-4 py-1.5 rounded-lg text-xs font-extrabold {{ $activeType === 'current' ? 'bg-melk-emerald text-white' : 'text-melk-ink hover:bg-melk-cream' }}">المشاريع الحالية</a>
            <a href="{{ route('admin.projects.index', array_merge($filters ?? [], ['type' => 'completed'])) }}" class="px-4 py-1.5 rounded-lg text-xs font-extrabold {{ $activeType === 'completed' ? 'bg-melk-emerald text-white' : 'text-melk-ink hover:bg-melk-cream' }}">المشاريع السابقة</a>
        </div>
        <form method="GET" action="{{ route('admin.projects.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
            @if($activeType)<input type="hidden" name="type" value="{{ $activeType }}">@endif
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="بحث باسم المشروع، الكود، أو المدينة..." class="lg:col-span-4 min-h-[40px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
            <select name="status" class="lg:col-span-2 min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                <option value="">كل الحالات</option>
                @foreach(\App\Enums\ProjectStatus::cases() as $st)
                    <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <select name="is_featured" class="lg:col-span-2 min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                <option value="">الظهور بالرئيسية: الكل</option>
                <option value="1" @selected(($filters['is_featured'] ?? '') === '1')>مميز بالرئيسية</option>
                <option value="0" @selected(($filters['is_featured'] ?? '') === '0')>غير مميز</option>
            </select>
            <select name="sort" class="lg:col-span-2 min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                <option value="default" @selected(($filters['sort'] ?? 'default') === 'default')>الترتيب الافتراضي</option>
                <option value="progress" @selected(($filters['sort'] ?? '') === 'progress')>الأعلى إنجازاً</option>
                <option value="leads" @selected(($filters['sort'] ?? '') === 'leads')>الأكثر طلبات اهتمام</option>
                <option value="latest" @selected(($filters['sort'] ?? '') === 'latest')>الأحدث إضافة</option>
            </select>
            <div class="lg:col-span-2 flex gap-2">
                <button type="submit" class="flex-1 min-h-[40px] rounded-xl bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">تصفية</button>
                @if(collect($filters ?? [])->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty())
                    <a href="{{ route('admin.projects.index') }}" class="px-3 min-h-[40px] rounded-xl bg-melk-cream text-melk-ink text-xs font-bold flex items-center">مسح</a>
                @endif
            </div>
        </form>
    </div>

    <div class="rounded-2xl bg-white border border-melk-sand/90 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-melk-alabaster text-xs font-extrabold text-melk-muted border-b border-melk-sand">
                    <tr>
                        <th class="py-3.5 px-4 text-start">المشروع</th>
                        <th class="py-3.5 px-4 text-start">النوع / المدينة</th>
                        <th class="py-3.5 px-4 text-start">نسبة الإنجاز</th>
                        <th class="py-3.5 px-4 text-start">الحالة</th>
                        <th class="py-3.5 px-4 text-start">العملاء / البروشور</th>
                        <th class="py-3.5 px-4 text-end">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-melk-cream">
                    @forelse($projects as $p)
                        <tr class="hover:bg-melk-alabaster/60">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    @if($p->coverUrl())
                                        <img src="{{ $p->coverUrl() }}" alt="" class="w-12 h-10 rounded-lg object-cover shrink-0 border border-melk-sand">
                                    @else
                                        <div class="w-12 h-10 rounded-lg bg-melk-emerald text-melk-pistachio text-[10px] font-black flex items-center justify-center shrink-0">{{ $p->code ?: 'MELK' }}</div>
                                    @endif
                                    <div>
                                        <p class="font-extrabold text-melk-ink">{{ $p->getTranslation('title', 'ar') }}</p>
                                        <p class="text-xs text-melk-muted">{{ $p->code ?: $p->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-xs">
                                <p class="font-bold text-melk-emerald">{{ $p->type->label('ar') }}</p>
                                <p class="text-melk-muted">{{ $p->getTranslation('city', 'ar') ?: '—' }}</p>
                            </td>
                            <td class="py-3.5 px-4 w-44">
                                <div class="flex items-center gap-2">
                                    <div class="flex-1 h-2 rounded-full bg-melk-sage overflow-hidden">
                                        <div class="h-full bg-melk-emerald rounded-full" style="width: {{ $p->completion_percentage }}%"></div>
                                    </div>
                                    <span class="text-xs font-black text-melk-emerald tabular-nums">{{ $p->completion_percentage }}%</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold border {{ $p->status->badgeClasses() }}">{{ $p->status->label() }}</span>
                            </td>
                            <td class="py-3.5 px-4 text-xs tabular-nums">
                                <p><strong>{{ $p->leads_count }}</strong> طلب اهتمام</p>
                                <p class="text-melk-muted">{{ $p->brochure_downloads_count }} تحميل PDF</p>
                            </td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap space-x-2 space-x-reverse">
                                @if($p->status === \App\Enums\ProjectStatus::Published)
                                    <a href="{{ route('public.projects.show', $p) }}" target="_blank" class="inline-flex px-2.5 py-1.5 rounded-lg bg-melk-cream text-melk-ink text-xs font-bold hover:bg-melk-sand">معاينة</a>
                                @endif
                                <a href="{{ route('admin.projects.edit', $p->id) }}" class="inline-flex px-3 py-1.5 rounded-lg bg-melk-sage text-melk-emerald text-xs font-extrabold hover:bg-melk-emerald hover:text-white transition">تعديل</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12 text-center text-melk-muted font-bold">لا توجد مشاريع مضافة بعد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-melk-cream">{{ $projects->links() }}</div>
    </div>
</div>
@endsection
