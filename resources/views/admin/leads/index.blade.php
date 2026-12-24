@extends('admin.layouts.admin')

@section('title', 'العملاء المحتملين')
@section('page_title', 'إدارة العملاء المحتملين والتسجيلات (Mini Leads CRM)')

@section('header_actions')
    @if(auth()->user()->isSuperAdmin() || auth()->user()->can('leads.export'))
        <a href="{{ route('admin.leads.export', request()->query()) }}" class="px-4 py-2.5 rounded-xl bg-melk-emerald text-white text-xs sm:text-sm font-extrabold hover:bg-melk-emerald-dark transition">
            تصدير CSV / Excel ({{ $leads->total() }})
        </a>
    @endif
@endsection

@section('content')
@php
    $advancedKeys = ['budget_tier', 'property_type', 'target_timeline', 'date_from', 'date_to', 'utm_source', 'has_calculator'];
    $activeAdvancedCount = collect($advancedKeys)->filter(fn ($k) => !empty($filters[$k]))->count();
    $activeTotalCount = collect($filters)->filter(fn ($v) => $v !== null && $v !== '')->count();
@endphp

<div x-data="{ advancedOpen: {{ $activeAdvancedCount > 0 ? 'true' : 'false' }} }" class="space-y-5">
    {{-- Segmented Status Switcher Pills --}}
    <div class="rounded-2xl bg-white p-3 border border-melk-sand/90 flex flex-wrap gap-2">
        <a href="{{ route('admin.leads.index', collect($filters)->except('status')->filter()->all()) }}" class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition {{ empty($filters['status']) ? 'bg-melk-emerald text-white shadow-xs' : 'bg-melk-alabaster text-melk-ink hover:bg-melk-sage' }}">
            الكل ({{ array_sum($statusCounts) }})
        </a>
        @foreach(\App\Enums\LeadStatus::cases() as $st)
            <a href="{{ route('admin.leads.index', array_merge($filters, ['status' => $st->value])) }}" class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition {{ ($filters['status'] ?? '') === $st->value ? 'bg-melk-emerald text-white shadow-xs' : 'bg-melk-alabaster text-melk-ink hover:bg-melk-sage' }}">
                {{ $st->label() }} ({{ $statusCounts[$st->value] ?? 0 }})
            </a>
        @endforeach
    </div>

    {{-- Smart Advanced Filter Panel --}}
    <form method="GET" action="{{ route('admin.leads.index') }}" class="rounded-2xl bg-white p-4 sm:p-5 border border-melk-sand/90 shadow-xs space-y-4">
        @if(!empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif

        {{-- Primary Smart Row --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            <div class="lg:col-span-3">
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="بحث بالاسم، الموبايل، المنطقة، أو الرسالة..." class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs sm:text-sm outline-none focus:border-melk-emerald focus:bg-white">
            </div>
            <div class="lg:col-span-2">
                <select name="source_page" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                    <option value="">كل الفورمات / المصادر</option>
                    @foreach($sourceLabels as $sKey => $sLabel)
                        <option value="{{ $sKey }}" @selected(($filters['source_page'] ?? '') === $sKey)>{{ $sLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <select name="project_id" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                    <option value="">كل المشاريع</option>
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}" @selected(($filters['project_id'] ?? '') == $p->id)>{{ $p->code ? "[{$p->code}] " : '' }}{{ $p->getTranslation('title', 'ar') }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <select name="priority" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                    <option value="">كل الأولويات</option>
                    @foreach(\App\Enums\LeadPriority::cases() as $pr)
                        <option value="{{ $pr->value }}" @selected(($filters['priority'] ?? '') === $pr->value)>{{ $pr->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-3 flex flex-wrap gap-2">
                <button
                    type="button"
                    @click="advancedOpen = !advancedOpen"
                    class="px-3.5 min-h-[42px] rounded-xl border text-xs font-extrabold transition cursor-pointer inline-flex items-center gap-1.5"
                    :class="advancedOpen ? 'bg-melk-sage border-melk-emerald/30 text-melk-emerald' : 'bg-melk-alabaster border-melk-sand text-melk-ink hover:bg-melk-sage'"
                >
                    <span>فلاتر متقدمة</span>
                    @if($activeAdvancedCount > 0)
                        <span class="px-1.5 py-0.5 rounded-full bg-melk-emerald text-white text-[10px] tabular-nums">{{ $activeAdvancedCount }}</span>
                    @endif
                </button>
                <button type="submit" class="flex-1 min-h-[42px] px-4 rounded-xl bg-melk-emerald text-white text-xs font-extrabold hover:bg-melk-emerald-dark transition cursor-pointer">تطبيق</button>
                @if($activeTotalCount > 0)
                    <a href="{{ route('admin.leads.index') }}" class="px-3 min-h-[42px] rounded-xl bg-melk-cream text-melk-ink text-xs font-bold hover:bg-melk-sand flex items-center">مسح</a>
                @endif
            </div>
        </div>

        {{-- Collapsible Advanced Filters Drawer --}}
        <div x-show="advancedOpen" x-cloak x-transition class="pt-4 border-t border-melk-cream grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block text-[11px] font-extrabold text-melk-muted mb-1">شريحة الميزانية</label>
                <select name="budget_tier" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                    <option value="">كل الميزانيات</option>
                    @foreach($budgetTiers as $bt)
                        <option value="{{ $bt }}" @selected(($filters['budget_tier'] ?? '') === $bt)>{{ $bt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-extrabold text-melk-muted mb-1">نوع السكن</label>
                <select name="property_type" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                    <option value="">كل الأنواع</option>
                    @foreach(\App\Enums\PropertyType::cases() as $pt)
                        <option value="{{ $pt->value }}" @selected(($filters['property_type'] ?? '') === $pt->value)>{{ $pt->label('ar') }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-extrabold text-melk-muted mb-1">توقيت التملك المستهدف</label>
                <select name="target_timeline" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                    <option value="">كل التوقيتات</option>
                    @foreach(\App\Enums\TargetTimeline::cases() as $tl)
                        <option value="{{ $tl->value }}" @selected(($filters['target_timeline'] ?? '') === $tl->value)>{{ $tl->label('ar') }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-extrabold text-melk-muted mb-1">مسؤول المبيعات</label>
                <select name="assigned_to" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                    <option value="">كل مسؤولي المبيعات</option>
                    @foreach($agents as $a)
                        <option value="{{ $a->id }}" @selected(($filters['assigned_to'] ?? '') == $a->id)>{{ $a->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-extrabold text-melk-muted mb-1">من تاريخ</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-extrabold text-melk-muted mb-1">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-extrabold text-melk-muted mb-1">مصدر / حملة UTM</label>
                <input type="text" name="utm_source" value="{{ $filters['utm_source'] ?? '' }}" placeholder="facebook / instagram / google..." class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
            </div>
            <div class="flex items-end pb-1">
                <label class="inline-flex items-center gap-2 text-xs font-extrabold text-melk-emerald cursor-pointer">
                    <input type="checkbox" name="has_calculator" value="1" @checked(!empty($filters['has_calculator']))>
                    <span>فقط المسجّلين عبر حاسبة التوفير</span>
                </label>
            </div>
        </div>
    </form>

    {{-- Leads Responsive Table --}}
    <div class="rounded-2xl bg-white border border-melk-sand/90 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-melk-alabaster text-xs font-extrabold text-melk-muted border-b border-melk-sand">
                    <tr>
                        <th class="py-3.5 px-4 text-start">العميل</th>
                        <th class="py-3.5 px-4 text-start">المنطقة والميزانية</th>
                        <th class="py-3.5 px-4 text-start">المشروع / الفورم المصدر</th>
                        <th class="py-3.5 px-4 text-start">الحالة والأولوية</th>
                        <th class="py-3.5 px-4 text-start">المسؤول</th>
                        <th class="py-3.5 px-4 text-end">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-melk-cream">
                    @forelse($leads as $lead)
                        <tr class="hover:bg-melk-alabaster/60">
                            <td class="py-3.5 px-4">
                                <a href="{{ route('admin.leads.show', $lead) }}" class="font-extrabold text-melk-ink hover:text-melk-emerald">{{ $lead->full_name }}</a>
                                <p class="text-xs text-melk-muted tabular-nums mt-0.5" dir="ltr">{{ $lead->phone }}</p>
                                @if($lead->email)
                                    <p class="text-[11px] text-melk-emerald font-semibold mt-0.5" dir="ltr">{{ $lead->email }}</p>
                                @endif
                                <p class="text-[11px] text-melk-muted tabular-nums">{{ $lead->created_at?->format('Y-m-d H:i') }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-xs space-y-1">
                                <p class="font-bold text-melk-ink">{{ $lead->preferred_city ?: 'غير محدد' }}</p>
                                <p class="text-melk-emerald font-extrabold">{{ $lead->budget_tier ?: '—' }} @if($lead->property_type) • {{ $lead->property_type->label('ar') }} @endif</p>
                                @if($lead->calculator_budget_egp)
                                    <p class="text-[11px] text-melk-terracotta font-bold tabular-nums">حاسبة: {{ number_format($lead->calculator_budget_egp) }} ج.م</p>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-xs space-y-1">
                                <p class="font-bold text-melk-ink">{{ $lead->project ? $lead->project->getTranslation('title', 'ar') : 'تسجيل عام' }}</p>
                                <span class="inline-block px-2 py-0.5 rounded-md bg-melk-sage/75 text-melk-emerald text-[11px] font-extrabold">
                                    {{ $sourceLabels[$lead->source_page] ?? $lead->source_page }}
                                </span>
                                @if($lead->utm_source || $lead->utm_campaign)
                                    <p class="text-[11px] text-melk-muted">{{ $lead->utm_source }} @if($lead->utm_campaign) • {{ $lead->utm_campaign }} @endif</p>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 space-y-1">
                                <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-extrabold border {{ $lead->status->badgeClasses() }}">{{ $lead->status->label() }}</span>
                                <p class="text-[11px] font-bold text-melk-muted">{{ $lead->priority->label() }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-xs font-bold text-melk-ink">
                                {{ $lead->assignee?->name ?: 'غير مسند' }}
                            </td>
                            <td class="py-3.5 px-4 text-end whitespace-nowrap space-x-2 space-x-reverse">
                                <a href="{{ $lead->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="inline-flex px-2.5 py-1.5 rounded-lg bg-melk-emerald text-melk-pistachio text-xs font-extrabold hover:bg-melk-emerald-dark transition">واتساب</a>
                                <a href="{{ route('admin.leads.show', $lead) }}" class="inline-flex px-2.5 py-1.5 rounded-lg bg-melk-sage text-melk-emerald text-xs font-extrabold hover:bg-melk-emerald hover:text-white transition">فتح</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12 text-center text-melk-muted font-bold">لا توجد تسجيلات مطابقة لمعايير التصفية الحالية.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-melk-cream">{{ $leads->links() }}</div>
    </div>
</div>
@endsection
