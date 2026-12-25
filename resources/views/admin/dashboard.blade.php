@extends('admin.layouts.admin')

@section('title', 'لوحة المتابعة')
@section('page_title', 'لوحة المتابعة التنفيذية')

@section('header_actions')
    @if(auth()->user()->isSuperAdmin() || auth()->user()->can('projects.manage'))
        <a href="{{ route('admin.projects.create') }}" class="melk-btn-primary inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-melk-emerald text-white text-xs sm:text-sm font-extrabold hover:bg-melk-emerald-dark shadow-sm">
            <svg class="w-4 h-4 text-melk-pistachio" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            <span>مشروع جديد</span>
        </a>
    @endif
@endsection

@section('content')
@php
    $user = auth()->user();
    $todayArabic = now()->locale('ar')->translatedFormat('l، j F Y');
@endphp

<div class="space-y-6">
    {{-- Executive Architectural Welcome Command Hero --}}
    <section class="melk-card-reveal relative rounded-[1.75rem] overflow-hidden bg-gradient-to-br from-melk-emerald via-melk-emerald to-melk-emerald-dark text-white p-6 sm:p-8 shadow-[var(--shadow-melk-elevated)] border border-melk-pistachio/20">
        {{-- Subtle Architectural Blueprint Grid + Pistachio Ambient Aura --}}
        <div class="pointer-events-none absolute inset-0 opacity-20" style="background-image: linear-gradient(to right, rgba(215,236,167,0.16) 1px, transparent 1px), linear-gradient(to bottom, rgba(215,236,167,0.16) 1px, transparent 1px); background-size: 40px 40px;" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -top-24 -end-20 w-72 h-72 rounded-full bg-melk-pistachio/16 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 -start-16 w-72 h-72 rounded-full bg-melk-emerald-mid/45 blur-3xl" aria-hidden="true"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2.5">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-melk-pistachio text-melk-emerald text-[11px] font-black shadow-xs">
                        <span class="relative flex h-2 w-2">
                            <span class="melk-status-ping absolute inline-flex h-full w-full rounded-full bg-melk-emerald opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-melk-emerald"></span>
                        </span>
                        <span>المنصة تعمل بكفاءة</span>
                    </span>
                    <span class="text-xs font-bold text-white/75">{{ $todayArabic }}</span>
                </div>

                <h2 class="text-2xl sm:text-3xl font-black tracking-tight leading-snug">
                    أهلاً بك، {{ $user?->name }}
                </h2>
                <p class="text-xs sm:text-sm text-white/80 max-w-2xl leading-relaxed">
                    نظرة تنفيذية شاملة على أداء منصة <strong class="text-melk-pistachio">مِلك</strong> — تسجيلات العملاء، تقدم المشاريع، تحميلات البروشور، ومصادر الحملات الإعلانية في مكان واحد.
                </p>
            </div>

            {{-- One-Click Executive Quick Shortcuts --}}
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @if($user->isSuperAdmin() || $user->can('leads.view') || $user->can('leads.view_own'))
                    <a href="{{ route('admin.leads.index') }}" class="melk-btn-pistachio inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-melk-pistachio text-melk-emerald text-xs font-black hover:bg-white">
                        <span>فتح CRM العملاء</span>
                        @if($kpis['new_leads'] > 0)
                            <span class="px-2 py-0.5 rounded-full bg-melk-emerald text-melk-pistachio text-[10px] font-black tabular-nums">{{ $kpis['new_leads'] }} جديد</span>
                        @endif
                    </a>
                @endif
                @if($user->isSuperAdmin() || $user->can('emails.manage') || $user->can('settings.manage'))
                    <a href="{{ route('admin.emails.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/12 hover:bg-white/20 border border-white/20 text-white text-xs font-extrabold transition">
                        <span>مركز البريد والقوالب</span>
                    </a>
                @endif
                @if($user->isSuperAdmin() || $user->can('content.manage') || $user->can('settings.manage'))
                    <a href="{{ route('admin.content.edit') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/12 hover:bg-white/20 border border-white/20 text-white text-xs font-extrabold transition">
                        <span>تحرير محتوى الموقع</span>
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- Elevated Architectural KPI Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5">
        {{-- KPI 1: Total Leads --}}
        <div class="melk-stagger melk-delay-1 melk-card-lift group rounded-2xl bg-white p-5 sm:p-6 border border-melk-sand/90 hover:border-melk-emerald/40 shadow-[var(--shadow-melk-card)]">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-extrabold text-melk-muted">إجمالي العملاء المحتملين</p>
                    <p class="mt-2 text-3xl sm:text-[2.15rem] font-black text-melk-ink tabular-nums leading-none">{{ number_format($kpis['total_leads']) }}</p>
                </div>
                <span class="w-11 h-11 rounded-2xl bg-melk-sage text-melk-emerald flex items-center justify-center shrink-0 transition-transform duration-300 group-hover:scale-110 group-hover:bg-melk-emerald group-hover:text-melk-pistachio">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z"/></svg>
                </span>
            </div>
            <div class="mt-4 pt-3 border-t border-melk-cream flex items-center justify-between gap-2 text-xs">
                <span class="text-melk-muted">هذا الشهر: <strong class="text-melk-emerald tabular-nums">{{ $kpis['this_month_leads'] }}</strong></span>
                <span class="px-2.5 py-0.5 rounded-full bg-melk-terracotta-soft text-melk-terracotta font-extrabold tabular-nums">{{ $kpis['new_leads'] }} بانتظار التواصل</span>
            </div>
        </div>

        {{-- KPI 2: Qualified & Joined --}}
        <div class="melk-stagger melk-delay-2 melk-card-lift group rounded-2xl bg-white p-5 sm:p-6 border border-melk-sand/90 hover:border-melk-emerald/40 shadow-[var(--shadow-melk-card)]">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-extrabold text-melk-muted">العملاء المؤهلون والمنضمون</p>
                    <p class="mt-2 text-3xl sm:text-[2.15rem] font-black text-melk-emerald tabular-nums leading-none">{{ number_format($kpis['qualified_leads']) }}</p>
                </div>
                <span class="w-11 h-11 rounded-2xl bg-melk-pistachio text-melk-emerald flex items-center justify-center shrink-0 transition-transform duration-300 group-hover:scale-110">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z"/></svg>
                </span>
            </div>
            <div class="mt-4 pt-3 border-t border-melk-cream space-y-1.5">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-melk-muted font-semibold">نسبة التأهيل</span>
                    <span class="px-2 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald font-black tabular-nums">{{ $kpis['conversion_rate'] }}%</span>
                </div>
                <div class="w-full h-1.5 rounded-full bg-melk-sage overflow-hidden">
                    <div class="h-full rounded-full bg-melk-emerald transition-all duration-700" style="width: {{ min(100, max(4, (float) $kpis['conversion_rate'])) }}%"></div>
                </div>
            </div>
        </div>

        {{-- KPI 3: Active Projects --}}
        <div class="melk-stagger melk-delay-3 melk-card-lift group rounded-2xl bg-white p-5 sm:p-6 border border-melk-sand/90 hover:border-melk-emerald/40 shadow-[var(--shadow-melk-card)]">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-extrabold text-melk-muted">المشاريع الحالية المفتوحة</p>
                    <p class="mt-2 text-3xl sm:text-[2.15rem] font-black text-melk-ink tabular-nums leading-none">{{ $kpis['active_projects_count'] }}</p>
                </div>
                <span class="w-11 h-11 rounded-2xl bg-melk-sage text-melk-emerald flex items-center justify-center shrink-0 transition-transform duration-300 group-hover:scale-110 group-hover:bg-melk-emerald group-hover:text-melk-pistachio">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21"/></svg>
                </span>
            </div>
            <div class="mt-4 pt-3 border-t border-melk-cream space-y-1.5">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-melk-muted font-semibold">متوسط الإنجاز الهندسي</span>
                    <span class="font-black text-melk-emerald tabular-nums">{{ $kpis['avg_progress'] }}%</span>
                </div>
                <div class="w-full h-1.5 rounded-full bg-melk-sage overflow-hidden">
                    <div class="h-full rounded-full bg-gradient-to-l from-melk-emerald to-melk-emerald-mid transition-all duration-700" style="width: {{ min(100, max(0, $kpis['avg_progress'])) }}%"></div>
                </div>
            </div>
        </div>

        {{-- KPI 4: Brochures & Blog (Signature Emerald Card) --}}
        <div class="melk-stagger melk-delay-4 melk-card-lift group relative overflow-hidden rounded-2xl bg-gradient-to-br from-melk-emerald to-melk-emerald-dark text-white p-5 sm:p-6 shadow-lg border border-melk-pistachio/25">
            <div class="pointer-events-none absolute -bottom-8 -start-8 w-28 h-28 rounded-full bg-melk-pistachio/15 blur-2xl" aria-hidden="true"></div>
            <div class="relative z-10 flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-extrabold text-melk-pistachio">تحميلات البروشور PDF</p>
                    <p class="mt-2 text-3xl sm:text-[2.15rem] font-black tabular-nums leading-none">{{ number_format($kpis['brochure_downloads']) }}</p>
                </div>
                <span class="w-11 h-11 rounded-2xl bg-melk-pistachio/18 border border-melk-pistachio/30 text-melk-pistachio flex items-center justify-center shrink-0 transition-transform duration-300 group-hover:scale-110">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                </span>
            </div>
            <div class="relative z-10 mt-4 pt-3 border-t border-white/15 flex items-center justify-between text-xs">
                <span class="text-white/75">المقالات المنشورة</span>
                <span class="px-2.5 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald font-black tabular-nums">{{ $kpis['published_posts'] }} مقال</span>
            </div>
        </div>
    </div>

    {{-- Executive Branded Analytics Charts --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 rounded-2xl bg-white p-6 border border-melk-sand/90 shadow-[var(--shadow-melk-card)]">
            <div class="flex items-center justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-base font-black text-melk-ink">توزيع العملاء حسب شريحة الميزانية</h2>
                    <p class="text-xs text-melk-muted mt-0.5">تحليل القوة الشرائية للعملاء المسجّلين عبر الموقع وحاسبة التوفير</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-melk-sage/75 text-melk-emerald text-[11px] font-extrabold">تحليل حي</span>
            </div>
            <div class="h-68"><canvas id="budgetChart"></canvas></div>
        </div>

        <div class="lg:col-span-5 rounded-2xl bg-white p-6 border border-melk-sand/90 shadow-[var(--shadow-melk-card)]">
            <div class="flex items-center justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-base font-black text-melk-ink">مصادر العملاء والحملات (UTM)</h2>
                    <p class="text-xs text-melk-muted mt-0.5">أعلى القنوات والفورمات تحقيقاً للتسجيلات</p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-melk-pistachio/70 text-melk-emerald text-[11px] font-extrabold">UTM & Forms</span>
            </div>
            <div class="h-68"><canvas id="sourceChart"></canvas></div>
        </div>
    </div>

    {{-- Active Projects Engineering Progress & Recent Leads Live Queue --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        <div class="xl:col-span-5 rounded-2xl bg-white p-6 border border-melk-sand/90 shadow-[var(--shadow-melk-card)] space-y-4">
            <div class="flex items-center justify-between gap-2 pb-2 border-b border-melk-cream">
                <div>
                    <h2 class="text-base font-black text-melk-ink">تقدم المشاريع الحالية</h2>
                    <p class="text-xs text-melk-muted mt-0.5">نسب التنفيذ الهندسي المنشورة للجمهور</p>
                </div>
                @if($user->isSuperAdmin() || $user->can('projects.manage'))
                    <a href="{{ route('admin.projects.index') }}" class="px-3 py-1.5 rounded-lg bg-melk-sage text-melk-emerald text-xs font-extrabold hover:bg-melk-emerald hover:text-white transition">إدارة الكل</a>
                @endif
            </div>
            <div class="space-y-3.5">
                @forelse($activeProjects as $proj)
                    <a href="{{ ($user->isSuperAdmin() || $user->can('projects.manage')) ? route('admin.projects.edit', $proj->id) : '#' }}" class="melk-card-lift block p-4 rounded-2xl bg-melk-alabaster border border-melk-sand/80 hover:border-melk-emerald/45 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                @if($proj->code)
                                    <span class="px-2 py-0.5 rounded-md bg-melk-emerald text-melk-pistachio text-[10px] font-black shrink-0">{{ $proj->code }}</span>
                                @endif
                                <span class="font-extrabold text-sm text-melk-ink truncate">{{ $proj->getTranslation('title', 'ar') }}</span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald text-xs font-black tabular-nums shrink-0">{{ $proj->completion_percentage }}%</span>
                        </div>
                        <div class="w-full h-2.5 rounded-full bg-melk-sage overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-l from-melk-emerald via-melk-emerald-mid to-melk-emerald transition-all duration-700" style="width: {{ min(100, max(0, $proj->completion_percentage)) }}%"></div>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-melk-muted font-semibold">
                            <span>{{ $proj->getTranslation('city', 'ar') ?: '—' }}</span>
                            <span class="tabular-nums">تحميلات البروشور: <strong class="text-melk-emerald">{{ $proj->brochure_downloads_count }}</strong></span>
                        </div>
                    </a>
                @empty
                    <p class="py-6 text-center text-sm text-melk-muted">لا توجد مشاريع حالية منشورة بعد.</p>
                @endforelse
            </div>
        </div>

        <div class="xl:col-span-7 rounded-2xl bg-white p-6 border border-melk-sand/90 shadow-[var(--shadow-melk-card)]">
            <div class="flex items-center justify-between gap-2 mb-4 pb-2 border-b border-melk-cream">
                <div>
                    <h2 class="text-base font-black text-melk-ink">أحدث طلبات تسجيل الاهتمام</h2>
                    <p class="text-xs text-melk-muted mt-0.5">آخر العملاء المسجّلين عبر الموقع للتواصل السريع</p>
                </div>
                <a href="{{ route('admin.leads.index') }}" class="px-3 py-1.5 rounded-lg bg-melk-emerald text-white text-xs font-extrabold hover:bg-melk-emerald-dark transition">فتح CRM الكامل</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="text-xs text-melk-muted border-b border-melk-sand bg-melk-alabaster/70">
                        <tr>
                            <th class="py-2.5 px-3 text-start">العميل</th>
                            <th class="py-2.5 px-3 text-start">الميزانية / المنطقة</th>
                            <th class="py-2.5 px-3 text-start">الحالة</th>
                            <th class="py-2.5 px-3 text-end">إجراء سريع</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-melk-cream">
                        @forelse($recentLeads as $lead)
                            <tr class="hover:bg-melk-alabaster/80 transition">
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-9 h-9 rounded-xl bg-melk-sage text-melk-emerald font-black text-xs flex items-center justify-center shrink-0">
                                            {{ mb_substr(trim($lead->full_name), 0, 1) }}
                                        </span>
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.leads.show', $lead) }}" class="font-extrabold text-melk-ink hover:text-melk-emerald block truncate">{{ $lead->full_name }}</a>
                                            <p class="text-[11px] text-melk-muted tabular-nums" dir="ltr">{{ $lead->phone }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-xs">
                                    <p class="font-extrabold text-melk-emerald">{{ $lead->budget_tier ?: '—' }}</p>
                                    <p class="text-melk-muted">{{ $lead->preferred_city ?: '—' }}</p>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-extrabold border {{ $lead->status->badgeClasses() }}">
                                        {{ $lead->status->label() }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-end whitespace-nowrap space-x-1.5 space-x-reverse">
                                    <a href="{{ $lead->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="inline-flex px-2.5 py-1.5 rounded-lg bg-melk-emerald text-melk-pistachio text-[11px] font-extrabold hover:bg-melk-emerald-dark transition">واتساب</a>
                                    <a href="{{ route('admin.leads.show', $lead) }}" class="inline-flex px-2.5 py-1.5 rounded-lg bg-melk-sage text-melk-emerald text-[11px] font-extrabold hover:bg-melk-emerald hover:text-white transition">التفاصيل</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-10 text-center text-melk-muted font-bold">لا توجد طلبات مسجلة بعد.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (!window.Chart) return;
        window.Chart.defaults.font.family = "'Cairo', sans-serif";
        window.Chart.defaults.color = '#526258';

        const budgetData = @js($budgetChart);
        const sourceData = @js($sourceChart);

        const tooltipTheme = {
            backgroundColor: '#0D3122',
            titleColor: '#D7ECA7',
            bodyColor: '#FFFFFF',
            borderColor: 'rgba(215, 236, 167, 0.35)',
            borderWidth: 1,
            padding: 12,
            cornerRadius: 12,
            rtl: true,
        };

        if (document.getElementById('budgetChart')) {
            const ctx = document.getElementById('budgetChart').getContext('2d');
            const grad = ctx.createLinearGradient(0, 0, 0, 260);
            grad.addColorStop(0, '#12412D');
            grad.addColorStop(1, '#2B6E4F');

            new window.Chart(ctx, {
                type: 'bar',
                data: {
                    labels: budgetData.labels.length ? budgetData.labels : ['لا توجد بيانات'],
                    datasets: [{
                        label: 'عدد العملاء',
                        data: budgetData.data.length ? budgetData.data : [0],
                        backgroundColor: grad,
                        hoverBackgroundColor: '#0D3122',
                        borderRadius: 12,
                        maxBarThickness: 46,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: tooltipTheme,
                    },
                    scales: {
                        x: { grid: { display: false }, border: { display: false } },
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            grid: { color: '#EDEFE4' },
                            border: { display: false },
                        },
                    },
                },
            });
        }

        if (document.getElementById('sourceChart')) {
            new window.Chart(document.getElementById('sourceChart'), {
                type: 'doughnut',
                data: {
                    labels: sourceData.labels.length ? sourceData.labels : ['لا توجد بيانات'],
                    datasets: [{
                        data: sourceData.data.length ? sourceData.data : [1],
                        backgroundColor: ['#12412D', '#B86B4B', '#3E7B5B', '#D7ECA7', '#6FA37D', '#9BB89D'],
                        borderColor: '#FFFFFF',
                        borderWidth: 3,
                        hoverOffset: 8,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        tooltip: tooltipTheme,
                        legend: {
                            position: 'bottom',
                            rtl: true,
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'circle',
                                padding: 14,
                                font: { size: 12, weight: '700' },
                            },
                        },
                    },
                },
            });
        }
    });
</script>
@endpush
