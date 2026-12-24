@extends('portal.layouts.portal')

@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $currency = $isRtl ? 'ج.م' : 'EGP';
    $activeUnionId = $activeUnion?->id;
    $paidEgp = $activeMembership?->totalPaidEgp() ?? 0;
    $shareEgp = $activeMembership?->total_share_egp ?? 0;
    $remainingShareEgp = $activeMembership?->remainingShareEgp() ?? 0;
    $paidPct = $activeMembership?->paidPercentage() ?? 0;

    $poolEgp = $activeUnion?->effectivePoolEgp() ?? 0;
    $disbursedEgp = $activeUnion?->totalDisbursedEgp() ?? 0;
    $bankRemEgp = $activeUnion?->remainingBalanceEgp() ?? 0;
    $spentPct = $activeUnion?->spentPercentage() ?? 0;
    $buildPct = $activeUnion?->overallCompletionPercent() ?? 0;
    $gaugeOffset = round(251.33 * (1 - ($buildPct / 100)), 2);

    $navTabs = [
        'overview' => ['ar' => 'كشف حسابي', 'en' => 'My Account'],
        'bank' => ['ar' => 'الحساب البنكي', 'en' => 'Bank Escrow'],
        'stages' => ['ar' => 'مراحل البناء', 'en' => 'Build Stages'],
        'issues' => ['ar' => 'المشاكل والحلول', 'en' => 'Union Board'],
        'union' => ['ar' => 'الشركاء والمستندات', 'en' => 'Roster & Docs'],
    ];
@endphp

@section('title', $activeUnion ? $activeUnion->localizedName($locale) : ($isRtl ? 'بوابة الملاك' : 'Co-Owners Portal'))

@section('content')
<div
    x-data="{
        tab: @js($activeTab),
        switchTab(next, scrollToId = null) {
            this.tab = next;
            window.dispatchEvent(new CustomEvent('portal-tab-synced', { detail: { tab: next } }));
            try {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', next);
                window.history.replaceState({}, '', url.toString());
            } catch (_) {}
            if (scrollToId) {
                this.$nextTick(() => {
                    const el = document.getElementById(scrollToId);
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            }
        }
    }"
    @portal-switch-tab.window="switchTab($event.detail.tab, $event.detail.scrollToId || null)"
    class="space-y-6"
>
    {{-- Temporary Password Soft Security Reminder --}}
    @if($member->must_change_password)
        <div class="rounded-2xl bg-amber-50/95 border border-amber-200 px-4 py-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center font-black shrink-0">!</span>
                <p class="font-bold text-amber-900">
                    {{ $isRtl
                        ? 'أنت تستخدم كلمة المرور المؤقتة حالياً — ننصح بتعيين كلمة مرور خاصة بك لحماية حسابك المالي.'
                        : 'You are currently using a temporary password — we recommend setting your personal password now.' }}
                </p>
            </div>
            <button type="button" @click="switchTab('union', 'security')" class="px-3.5 py-2 rounded-xl bg-melk-emerald text-white font-black hover:bg-melk-emerald-dark transition cursor-pointer">
                {{ $isRtl ? 'تغيير كلمة المرور الآن' : 'Update Password' }}
            </button>
        </div>
    @endif

    @if(! $activeMembership || ! $activeUnion)
        <div class="rounded-3xl bg-white border border-melk-sand p-10 text-center space-y-3 shadow-xs">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-melk-sage text-melk-emerald flex items-center justify-center text-2xl font-black">مِلك</div>
            <h2 class="text-xl font-black text-melk-emerald">{{ $isRtl ? 'مرحباً بك في بوابة ملاك مِلك، ' . $member->name : 'Welcome to MELK Portal, ' . $member->name }}</h2>
            <p class="text-sm text-melk-muted max-w-lg mx-auto leading-relaxed">
                {{ $isRtl
                    ? 'حسابك مفعّل وجاهز، وجارٍ حالياً ربط وحدتك السكنية بجروب اتحاد الملاك الخاص بمشروعك. بمجرد اكتمال الربط ستظهر جميع تفاصيل الحساب البنكي ومراحل البناء هنا فوراً.'
                    : 'Your account is active and MELK management is linking your unit to your Project Owners Union. Full escrow, stage media, and payments will appear here immediately.' }}
            </p>
        </div>
    @else
        {{-- Multi-Project Union Switcher (Shown when Co-Owner owns units in 2+ unions) --}}
        @if($memberships->count() > 1)
            <div class="rounded-2xl bg-white p-2 border border-melk-sand/90 flex flex-wrap items-center gap-2 shadow-xs">
                <span class="px-3 text-xs font-black text-melk-muted">{{ $isRtl ? 'مشاريعي:' : 'My Projects:' }}</span>
                @foreach($memberships as $ms)
                    <a
                        href="{{ route('portal.dashboard', ['union' => $ms->project_union_id, 'tab' => $activeTab]) }}"
                        class="px-4 py-2 rounded-xl text-xs font-extrabold transition {{ $ms->project_union_id === $activeUnion->id ? 'bg-melk-emerald text-white shadow-xs' : 'bg-melk-cream text-melk-ink hover:bg-melk-sage' }}"
                    >
                        {{ $ms->union?->localizedName($locale) }} — {{ $ms->unit_label }}
                    </a>
                @endforeach
            </div>
        @endif

        {{-- ==================== FLAGSHIP ARCHITECTURAL HERO COMMAND CARD ==================== --}}
        <section class="relative rounded-[2rem] bg-gradient-to-br from-[#134630] via-melk-emerald to-[#0A291C] text-white p-6 sm:p-8 shadow-[0_28px_70px_-24px_rgba(18,65,45,0.52)] border border-melk-pistachio/25 overflow-hidden">
            {{-- Silky Organic Ambient Lighting (Zero Cluttered Grid Boxes) --}}
            <div class="pointer-events-none absolute -top-24 -end-24 w-80 h-80 rounded-full bg-melk-pistachio/14 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-28 -start-20 w-72 h-72 rounded-full bg-melk-emerald-mid/35 blur-3xl"></div>

            <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-3 max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-melk-pistachio text-melk-emerald text-[11px] font-black">
                            <span class="w-1.5 h-1.5 rounded-full bg-melk-emerald"></span>
                            <span>{{ $activeMembership->statusLabel($locale) }}</span>
                        </span>
                        <span class="px-3 py-1 rounded-full bg-white/12 border border-white/15 text-xs font-extrabold text-white/95">
                            {{ $activeMembership->unit_label }}
                            @if($activeMembership->area_sqm) • {{ $activeMembership->area_sqm }} {{ $isRtl ? 'م²' : 'sqm' }} @endif
                        </span>
                        @if($activeUnion->project?->code)
                            <span class="px-2.5 py-1 rounded-full bg-white/8 text-[11px] font-bold text-melk-pistachio" dir="ltr">{{ $activeUnion->project->code }}</span>
                        @endif
                    </div>

                    <div>
                        <p class="text-xs sm:text-sm font-bold text-melk-pistachio/90">
                            {{ $isRtl ? 'أهلاً بك يا شريكنا العزيز، ' . $member->name : 'Welcome back, Co-Owner ' . $member->name }}
                        </p>
                        <h1 class="mt-1 text-2xl sm:text-3xl lg:text-[2.15rem] font-black leading-tight text-white">
                            {{ $activeUnion->localizedName($locale) }}
                        </h1>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-white/80 font-semibold">
                        @if($activeUnion->bank_name)
                            <span>🏦 {{ $activeUnion->bank_name }} @if($activeUnion->bank_account_masked) (<span dir="ltr">{{ $activeUnion->bank_account_masked }}</span>) @endif</span>
                        @endif
                        @if($activeUnion->auditor_name)
                            <span>🛡️ {{ $isRtl ? 'مراقب الحسابات:' : 'Auditor:' }} {{ $activeUnion->auditor_name }}</span>
                        @endif
                    </div>

                    <div class="pt-1 flex flex-wrap items-center gap-2.5">
                        @php $mapLink = $activeUnion->site_location_url ?: $activeUnion->project?->map_link_url; @endphp
                        @if($mapLink)
                            <a href="{{ $mapLink }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white/12 hover:bg-melk-pistachio hover:text-melk-emerald border border-white/20 text-xs font-extrabold transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
                                <span>{{ $isRtl ? 'لوكيشن الأرض على الخريطة' : 'Open Site on Maps' }}</span>
                            </a>
                        @endif
                        @if($activeUnion->whatsapp_group_url)
                            <a href="{{ $activeUnion->whatsapp_group_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-melk-pistachio text-melk-emerald hover:bg-white text-xs font-black transition shadow-xs">
                                <span>{{ $isRtl ? 'جروب واتساب الشركاء' : 'Co-Owners WhatsApp Group' }}</span>
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Circular Live Construction Completion Gauge --}}
                <div class="flex items-center gap-4 bg-white/[0.08] border border-white/15 rounded-3xl px-5 py-4 backdrop-blur-xs self-start lg:self-center shrink-0">
                    <div class="relative w-24 h-24 shrink-0">
                        <svg class="w-full h-full -rotate-90" viewBox="0 0 96 96">
                            <circle cx="48" cy="48" r="40" fill="none" stroke="rgba(255,255,255,0.14)" stroke-width="7"></circle>
                            <circle cx="48" cy="48" r="40" fill="none" stroke="#D7ECA7" stroke-width="7" stroke-linecap="round" stroke-dasharray="251.33" stroke-dashoffset="{{ $gaugeOffset }}"></circle>
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-xl font-black text-white tabular-nums">{{ $buildPct }}%</span>
                        </div>
                    </div>
                    <div class="space-y-1">
                        <p class="text-xs font-black text-melk-pistachio">{{ $isRtl ? 'الإنجاز الكلي للمشروع' : 'Overall Build Progress' }}</p>
                        <p class="text-xs text-white/80 font-semibold">
                            {{ $activeUnion->stages->where('status', 'completed')->count() }} / {{ $activeUnion->stages->count() }}
                            {{ $isRtl ? 'مراحل مكتملة' : 'stages done' }}
                        </p>
                        <p class="text-[11px] text-white/65 font-semibold">
                            {{ $unionRoster->count() }} / {{ $activeUnion->target_members_count }} {{ $isRtl ? 'شركاء بالاتحاد' : 'union co-owners' }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- ==================== 4 SIGNATURE EXECUTIVE KPI CARDS ==================== --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- KPI 1: Personal Total Share --}}
            <div class="melk-card-lift rounded-3xl bg-white p-5 border border-melk-sand/90 shadow-[var(--shadow-melk-card)]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold text-melk-muted">{{ $isRtl ? 'إجمالي نصيبك في الوحدة' : 'Your Total Unit Share' }}</span>
                    <span class="w-8 h-8 rounded-xl bg-melk-cream text-melk-emerald flex items-center justify-center font-black text-xs">🏠</span>
                </div>
                <p class="mt-3 text-2xl font-black text-melk-ink tabular-nums">
                    {{ number_format($shareEgp) }} <span class="text-xs font-bold text-melk-muted">{{ $currency }}</span>
                </p>
                <p class="mt-1.5 text-[11px] font-bold text-melk-muted">
                    {{ $isRtl ? 'تملك بسعر التكلفة الحقيقي' : 'True build-at-cost share' }}
                </p>
            </div>

            {{-- KPI 2: Personal Paid Total --}}
            <div class="melk-card-lift rounded-3xl bg-white p-5 border border-melk-sage-border shadow-[var(--shadow-melk-card)]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold text-melk-emerald">{{ $isRtl ? 'ما تم سداده من طرفك' : 'Your Paid Total' }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald text-[11px] font-black tabular-nums">{{ $paidPct }}%</span>
                </div>
                <p class="mt-3 text-2xl font-black text-melk-emerald tabular-nums">
                    {{ number_format($paidEgp) }} <span class="text-xs font-bold text-melk-emerald/75">{{ $currency }}</span>
                </p>
                <div class="mt-2.5 h-2 rounded-full bg-melk-cream overflow-hidden">
                    <div class="h-full rounded-full bg-melk-emerald" style="width: {{ $paidPct }}%"></div>
                </div>
            </div>

            {{-- KPI 3: Personal Remaining --}}
            <div class="melk-card-lift rounded-3xl bg-white p-5 border border-melk-sand/90 shadow-[var(--shadow-melk-card)]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold text-melk-muted">{{ $isRtl ? 'المتبقي من نصيبك' : 'Remaining Balance' }}</span>
                    <span class="w-8 h-8 rounded-xl bg-melk-terracotta-soft text-melk-terracotta flex items-center justify-center font-black text-xs">📅</span>
                </div>
                <p class="mt-3 text-2xl font-black text-melk-terracotta tabular-nums">
                    {{ number_format($remainingShareEgp) }} <span class="text-xs font-bold text-melk-muted">{{ $currency }}</span>
                </p>
                <p class="mt-1.5 text-[11px] font-bold text-melk-muted">
                    @if($activeMembership->next_payment_due_date)
                        {{ $isRtl ? 'الدفعة القادمة:' : 'Next due:' }}
                        <strong class="text-melk-ink tabular-nums">{{ $activeMembership->next_payment_due_date->format('Y-m-d') }}</strong>
                        @if($activeMembership->next_payment_amount_egp)
                            ({{ number_format($activeMembership->next_payment_amount_egp) }})
                        @endif
                    @else
                        {{ $isRtl ? 'حسب جدول مراحل التنفيذ' : 'Linked to construction stages' }}
                    @endif
                </p>
            </div>

            {{-- KPI 4: Union Shared Bank Remaining --}}
            <div class="melk-card-lift rounded-3xl bg-melk-sage/65 p-5 border border-melk-sage-border shadow-[var(--shadow-melk-card)]">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold text-melk-emerald">{{ $isRtl ? 'المتبقي في بنك المشروع' : 'Live Union Bank Cash' }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-melk-emerald text-melk-pistachio text-[10px] font-black">{{ $isRtl ? 'مباشر' : 'LIVE' }}</span>
                </div>
                <p class="mt-3 text-2xl font-black text-melk-emerald tabular-nums">
                    {{ number_format($bankRemEgp) }} <span class="text-xs font-bold text-melk-emerald/75">{{ $currency }}</span>
                </p>
                <p class="mt-1.5 text-[11px] font-bold text-melk-emerald/80 tabular-nums">
                    {{ $isRtl ? 'من أصل ' . number_format($poolEgp) . ' (صُرف ' . $spentPct . '%)' : 'of ' . number_format($poolEgp) . ' pool (' . $spentPct . '% spent)' }}
                </p>
            </div>
        </section>

        {{-- ==================== DESKTOP SEGMENTED WORKSPACE NAVIGATION (INSTANT ZERO-REFRESH SWITCHING!) ==================== --}}
        <nav class="hidden md:flex items-center gap-1.5 p-2 rounded-2xl bg-white border border-melk-sand/90 shadow-xs" role="tablist">
            @foreach($navTabs as $tKey => $tLbl)
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === '{{ $tKey }}'"
                    @click="switchTab('{{ $tKey }}')"
                    class="flex-1 py-2.5 px-4 rounded-xl text-center text-xs sm:text-sm font-black transition cursor-pointer"
                    :class="tab === '{{ $tKey }}' ? 'bg-melk-emerald text-white shadow-sm' : 'text-melk-ink/80 hover:bg-melk-cream'"
                >
                    {{ $isRtl ? $tLbl['ar'] : $tLbl['en'] }}
                </button>
            @endforeach
        </nav>

        {{-- ==================== TAB 1: PERSONAL OVERVIEW & PAYMENTS ==================== --}}
        <div x-show="tab === 'overview'" {{ $activeTab !== 'overview' ? 'x-cloak' : '' }}>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-8 rounded-3xl bg-white border border-melk-sand/90 p-5 sm:p-6 shadow-[var(--shadow-melk-card)] space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-melk-cream">
                        <div>
                            <h2 class="text-base sm:text-lg font-black text-melk-emerald">
                                {{ $isRtl ? 'كشف دفعاتك الشخصية المرتبطة بمراحل المشروع' : 'Your Personal Stage-Linked Payment Statement' }}
                            </h2>
                            <p class="text-xs text-melk-muted mt-0.5">
                                {{ $isRtl ? 'هذه البيانات خاصة بك وحدك ولا يطّلع عليها أي شريك آخر.' : 'Strictly private to your account — never shared with other members.' }}
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-melk-sage text-melk-emerald text-xs font-black tabular-nums">
                            {{ $activeMembership->payments->count() }} {{ $isRtl ? 'دفعات مسجلة' : 'payments' }}
                        </span>
                    </div>

                    @forelse($activeMembership->payments as $pay)
                        <div class="rounded-2xl bg-melk-alabaster/90 hover:bg-melk-cream/80 border border-melk-sand/80 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full {{ $pay->status === 'confirmed' ? 'bg-melk-emerald' : 'bg-amber-500' }}"></span>
                                    <h3 class="text-sm font-black text-melk-ink">{{ $pay->localizedTitle($locale) }}</h3>
                                    @if($pay->stage)
                                        <span class="px-2.5 py-0.5 rounded-full bg-melk-sage text-melk-emerald text-[10px] font-black">
                                            {{ $pay->stage->localizedTitle($locale) }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-melk-muted font-semibold">
                                    <span class="tabular-nums">{{ $pay->paid_at?->format('Y-m-d') }}</span>
                                    • {{ $pay->methodLabel($locale) }}
                                    @if($pay->reference_no) • {{ $isRtl ? 'مرجع:' : 'Ref:' }} <span dir="ltr">{{ $pay->reference_no }}</span> @endif
                                </p>
                            </div>
                            <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                <div class="text-end">
                                    <p class="text-base font-black text-melk-emerald tabular-nums">{{ number_format($pay->amount_egp) }} {{ $currency }}</p>
                                    <span class="text-[10px] font-extrabold text-melk-muted">{{ $pay->statusLabel($locale) }}</span>
                                </div>
                                @if($pay->receipt_path)
                                    <a
                                        href="{{ route('portal.payments.receipt', $pay) }}"
                                        class="px-3.5 py-2 rounded-xl bg-melk-emerald text-white hover:bg-melk-emerald-dark text-xs font-extrabold transition"
                                    >
                                        {{ $isRtl ? 'الإيصال' : 'Receipt' }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="rounded-2xl bg-melk-cream/60 border border-dashed border-melk-sand p-8 text-center text-xs font-bold text-melk-muted">
                            {{ $isRtl ? 'لم تُسجّل دفعات بعد — ستظهر هنا فور إيداعك واعتمادها من المحاسب.' : 'No payments recorded yet — they will appear here once confirmed.' }}
                        </div>
                    @endforelse
                </div>

                {{-- Right Column: Quick Snapshot of Bank + Latest Stage + Open Issues --}}
                <div class="lg:col-span-4 space-y-4">
                    <div class="rounded-3xl bg-white border border-melk-sand/90 p-5 shadow-[var(--shadow-melk-card)] space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-black text-melk-emerald">{{ $isRtl ? 'ملخص الحساب البنكي للمشروع' : 'Union Bank Snapshot' }}</h3>
                            <button type="button" @click="switchTab('bank')" class="text-xs font-extrabold text-melk-emerald hover:underline cursor-pointer">{{ $isRtl ? 'التفاصيل ←' : 'Details →' }}</button>
                        </div>
                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between py-1.5 border-b border-melk-cream"><span class="text-melk-muted font-bold">{{ $isRtl ? 'إجمالي الرصيد' : 'Total Pool' }}</span><strong class="tabular-nums">{{ number_format($poolEgp) }} {{ $currency }}</strong></div>
                            <div class="flex justify-between py-1.5 border-b border-melk-cream"><span class="text-melk-muted font-bold">{{ $isRtl ? 'إجمالي المنصرف' : 'Total Spent' }}</span><strong class="text-melk-terracotta tabular-nums">{{ number_format($disbursedEgp) }} {{ $currency }}</strong></div>
                            <div class="flex justify-between py-1.5"><span class="text-melk-emerald font-extrabold">{{ $isRtl ? 'الرصيد المتبقي' : 'Cash Remaining' }}</span><strong class="text-melk-emerald tabular-nums">{{ number_format($bankRemEgp) }} {{ $currency }}</strong></div>
                        </div>
                        <div class="h-2.5 rounded-full bg-melk-cream overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-r from-melk-emerald to-melk-emerald-mid" style="width: {{ $spentPct }}%"></div>
                        </div>
                    </div>

                    <div class="rounded-3xl bg-white border border-melk-sand/90 p-5 shadow-[var(--shadow-melk-card)] space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-black text-melk-emerald">{{ $isRtl ? 'آخر موضوعات جروب الملاك' : 'Latest Union Discussions' }}</h3>
                            <button type="button" @click="switchTab('issues')" class="text-xs font-extrabold text-melk-emerald hover:underline cursor-pointer">{{ $isRtl ? 'المشاركة ←' : 'Join →' }}</button>
                        </div>
                        @forelse($activeUnion->issues->take(3) as $iss)
                            <button type="button" @click="switchTab('issues')" class="w-full text-start block p-3 rounded-2xl bg-melk-alabaster hover:bg-melk-sage/50 border border-melk-sand/70 transition cursor-pointer">
                                <span class="text-[10px] font-black text-melk-emerald">{{ $iss->statusLabel($locale) }}</span>
                                <p class="mt-0.5 text-xs font-black text-melk-ink line-clamp-2">{{ $iss->localizedTitle($locale) }}</p>
                            </button>
                        @empty
                            <p class="text-xs text-melk-muted font-semibold">{{ $isRtl ? 'لا توجد موضوعات مفتوحة حالياً.' : 'No active union discussions yet.' }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- ==================== TAB 2: LIVE UNION BANK ACCOUNT & LEDGER ==================== --}}
        <div x-show="tab === 'bank'" {{ $activeTab !== 'bank' ? 'x-cloak' : '' }}>
            <div class="space-y-6">
                <div class="rounded-3xl bg-white border border-melk-sand/90 p-6 shadow-[var(--shadow-melk-card)] space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <span class="px-3 py-1 rounded-full bg-melk-sage text-melk-emerald text-[11px] font-black">
                                {{ $isRtl ? 'حساب بنكي مستقل لا يُصرف منه إلا بمستخلص معتمد' : 'Independent Audited Escrow — Zero Commingling' }}
                            </span>
                            <h2 class="mt-2 text-xl font-black text-melk-emerald">{{ $activeUnion->bank_name ?: ($isRtl ? 'الحساب البنكي الموحد للمشروع' : 'Unified Project Bank Account') }}</h2>
                            <p class="text-xs text-melk-muted font-bold mt-1">
                                @if($activeUnion->bank_account_masked) {{ $isRtl ? 'رقم الحساب المرجعي:' : 'Account Ref:' }} <span dir="ltr">{{ $activeUnion->bank_account_masked }}</span> • @endif
                                @if($activeUnion->auditor_name) {{ $isRtl ? 'مراقب الحسابات:' : 'Auditor:' }} {{ $activeUnion->auditor_name }} • @endif
                                {{ $isRtl ? 'أتعاب الإشراف:' : 'Supervision Fee:' }} {{ $activeUnion->supervision_fee_percent }}%
                            </p>
                        </div>
                        <div class="text-end">
                            <p class="text-xs font-bold text-melk-muted">{{ $isRtl ? 'نسبة الصرف حتى الآن' : 'Disbursement Ratio' }}</p>
                            <p class="text-2xl font-black text-melk-emerald tabular-nums">{{ $spentPct }}%</p>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="h-4 rounded-full bg-melk-cream overflow-hidden p-0.5 border border-melk-sand">
                            <div class="h-full rounded-full bg-gradient-to-r from-melk-emerald via-melk-emerald-mid to-melk-terracotta transition-all duration-500" style="width: {{ $spentPct }}%"></div>
                        </div>
                        <div class="flex flex-wrap justify-between text-xs font-extrabold">
                            <span class="text-melk-terracotta tabular-nums">{{ $isRtl ? 'المنصرف:' : 'Spent:' }} {{ number_format($disbursedEgp) }} {{ $currency }}</span>
                            <span class="text-melk-emerald tabular-nums">{{ $isRtl ? 'المتبقي في البنك:' : 'Remaining Cash:' }} {{ number_format($bankRemEgp) }} {{ $currency }}</span>
                            <span class="text-melk-ink tabular-nums">{{ $isRtl ? 'إجمالي الحساب:' : 'Total Pool:' }} {{ number_format($poolEgp) }} {{ $currency }}</span>
                        </div>
                    </div>

                    {{-- Union Financial Governance & Protection Rules --}}
                    <div class="pt-3 border-t border-melk-cream flex flex-wrap items-center gap-2 text-xs">
                        <span class="px-3 py-1.5 rounded-xl bg-melk-alabaster border border-melk-sand font-extrabold text-melk-ink">
                            {{ $isRtl ? 'نسبة إشراف وإدارة مِلك:' : 'MELK Supervision Fee:' }} <strong class="text-melk-emerald">{{ $activeUnion->supervision_fee_percent }}%</strong>
                        </span>
                        <span class="px-3 py-1.5 rounded-xl bg-melk-alabaster border border-melk-sand font-extrabold text-melk-ink">
                            {{ $isRtl ? 'الشرط الجزائي لحماية الشركاء عند الانسحاب:' : 'Partner Protection Exit Clause:' }} <strong class="text-melk-terracotta">{{ $activeUnion->withdrawal_penalty_percent }}%</strong>
                        </span>
                        @if($activeUnion->localizedNotes($locale))
                            <p class="w-full text-xs text-melk-muted leading-relaxed pt-1">{{ $activeUnion->localizedNotes($locale) }}</p>
                        @endif
                    </div>
                </div>

                <div class="rounded-3xl bg-white border border-melk-sand/90 overflow-hidden shadow-[var(--shadow-melk-card)]">
                    <div class="px-6 py-4 border-b border-melk-cream flex items-center justify-between">
                        <h3 class="text-base font-black text-melk-emerald">{{ $isRtl ? 'سجل الحركات والمستخلصات البنكية (بنداً ببند)' : 'Itemized Bank Disbursements & Certificates' }}</h3>
                        <span class="text-xs font-bold text-melk-muted tabular-nums">{{ $activeUnion->ledgerEntries->count() }} {{ $isRtl ? 'حركة' : 'entries' }}</span>
                    </div>
                    <div class="divide-y divide-melk-cream">
                        @forelse($activeUnion->ledgerEntries as $entry)
                            <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-melk-alabaster/70 transition">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black {{ $entry->entry_type === 'deposit' ? 'bg-melk-pistachio text-melk-emerald' : 'bg-melk-cream text-melk-ink' }}">
                                            {{ $entry->typeLabel($locale) }}
                                        </span>
                                        @if($entry->approved_by_auditor)
                                            <span class="px-2 py-0.5 rounded-full bg-melk-sage text-melk-emerald text-[10px] font-black">✓ {{ $isRtl ? 'معتمد من مراقب الحسابات' : 'Auditor Verified' }}</span>
                                        @endif
                                        @if($entry->stage)
                                            <span class="text-[11px] font-bold text-melk-muted">{{ $entry->stage->localizedTitle($locale) }}</span>
                                        @endif
                                    </div>
                                    <h4 class="text-sm sm:text-base font-black text-melk-ink">{{ $entry->localizedTitle($locale) }}</h4>
                                    <p class="text-xs text-melk-muted">
                                        <span class="tabular-nums">{{ $entry->entry_date?->format('Y-m-d') }}</span>
                                        @if($entry->vendor_or_party) • {{ $entry->vendor_or_party }} @endif
                                        @if($entry->reference_no) • {{ $isRtl ? 'مرجع:' : 'Ref:' }} {{ $entry->reference_no }} @endif
                                    </p>
                                </div>

                                <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                    <span class="text-base sm:text-lg font-black tabular-nums {{ $entry->entry_type === 'deposit' ? 'text-melk-emerald' : 'text-melk-terracotta' }}">
                                        {{ $entry->entry_type === 'deposit' ? '+' : '-' }}{{ number_format($entry->amount_egp) }} {{ $currency }}
                                    </span>
                                    @if($entry->attachment_path)
                                        <a href="{{ route('portal.unions.ledger.attachment', [$activeUnion, $entry]) }}" class="px-3.5 py-2 rounded-xl bg-melk-emerald text-white hover:bg-melk-emerald-dark text-xs font-extrabold transition">
                                            {{ $isRtl ? 'تحميل المستخلص' : 'Certificate' }}
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-10 text-center text-xs font-bold text-melk-muted">{{ $isRtl ? 'لم تُسجّل حركات بنكية حتى الآن.' : 'No bank ledger entries recorded yet.' }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- ==================== TAB 3: LIVE CONSTRUCTION STAGES + SITE PHOTOS & VIDEOS ==================== --}}
        <div x-show="tab === 'stages'" {{ $activeTab !== 'stages' ? 'x-cloak' : '' }}>
            <div class="space-y-5">
                @forelse($activeUnion->stages as $idx => $stage)
                    @php $embedUrl = $stage->embedVideoUrl(); @endphp
                    <div class="rounded-3xl bg-white border border-melk-sand/90 p-5 sm:p-6 shadow-[var(--shadow-melk-card)] space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex items-start gap-3.5">
                                <div class="w-11 h-11 rounded-2xl flex items-center justify-center font-black text-sm shrink-0 {{ $stage->status === 'completed' ? 'bg-melk-emerald text-melk-pistachio' : ($stage->status === 'in_progress' ? 'bg-melk-pistachio text-melk-emerald ring-4 ring-melk-pistachio/40' : 'bg-melk-cream text-melk-muted') }}">
                                    {{ $stage->status === 'completed' ? '✓' : ($idx + 1) }}
                                </div>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-base sm:text-lg font-black text-melk-emerald">{{ $stage->localizedTitle($locale) }}</h3>
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black {{ $stage->status === 'completed' ? 'bg-melk-pistachio text-melk-emerald' : ($stage->status === 'in_progress' ? 'bg-melk-emerald text-white' : 'bg-melk-cream text-melk-muted') }}">
                                            {{ $stage->statusLabel($locale) }} • {{ $stage->completion_percent }}%
                                        </span>
                                    </div>
                                    @if($stage->localizedDescription($locale))
                                        <p class="mt-1.5 text-xs sm:text-sm text-melk-muted leading-relaxed">{{ $stage->localizedDescription($locale) }}</p>
                                    @endif
                                </div>
                            </div>

                            @if($embedUrl)
                                <button
                                    type="button"
                                    @click="openVideo(@js($embedUrl), @js($stage->localizedTitle($locale)))"
                                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-melk-emerald text-white hover:bg-melk-emerald-dark text-xs font-black shadow-sm cursor-pointer transition"
                                >
                                    <svg class="w-4 h-4 text-melk-pistachio" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5.14v14l11-7-11-7z"/></svg>
                                    <span>{{ $isRtl ? 'شاهد فيديو من الموقع' : 'Watch Site Video' }}</span>
                                </button>
                            @endif
                        </div>

                        <div class="h-2.5 rounded-full bg-melk-cream overflow-hidden">
                            <div class="h-full rounded-full bg-melk-emerald transition-all duration-500" style="width: {{ $stage->completion_percent }}%"></div>
                        </div>

                        @if($stage->media->isNotEmpty())
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 pt-1">
                                @foreach($stage->media as $photo)
                                    <button
                                        type="button"
                                        @click="openImage(@js($photo->imageUrl()), @js($photo->localizedCaption($locale) ?: $stage->localizedTitle($locale)))"
                                        class="group relative aspect-[4/3] rounded-2xl overflow-hidden border border-melk-sand bg-melk-cream cursor-pointer"
                                    >
                                        <img src="{{ $photo->imageUrl() }}" alt="" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                        <span class="absolute inset-0 bg-melk-emerald-dark/0 group-hover:bg-melk-emerald-dark/25 transition"></span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="rounded-3xl bg-white p-10 text-center text-sm text-melk-muted font-bold border border-melk-sand">
                        {{ $isRtl ? 'سيتم إضافة مراحل التنفيذ قريباً.' : 'Construction stages will appear here soon.' }}
                    </div>
                @endforelse
            </div>
        </div>

        {{-- ==================== TAB 4: COLLABORATIVE UNION ISSUES & SOLUTIONS BOARD ==================== --}}
        <div x-show="tab === 'issues'" {{ $activeTab !== 'issues' ? 'x-cloak' : '' }}>
            <div x-data="{ newTopicOpen: false }" class="space-y-5">
                <div class="rounded-3xl bg-white border border-melk-sand/90 p-5 sm:p-6 shadow-[var(--shadow-melk-card)] flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base sm:text-lg font-black text-melk-emerald">
                            {{ $isRtl ? 'جروب المشاكل والحلول والتشاور بين شركاء المشروع' : 'Co-Owners Collaborative Issues & Decisions Board' }}
                        </h2>
                        <p class="text-xs text-melk-muted mt-0.5">
                            {{ $isRtl ? 'كل التحديات والقرارات الهندسية والمالية تُطرح هنا لنفكر ونقرر معاً بشفافية كاملة.' : 'All site challenges and supplier decisions are discussed openly with every co-owner.' }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="newTopicOpen = !newTopicOpen"
                        class="melk-btn-primary px-5 py-2.5 rounded-xl bg-melk-emerald text-white text-xs font-black cursor-pointer"
                    >
                        {{ $isRtl ? '+ اطرح موضوعاً أو مقترحاً للجروب' : '+ Raise Topic or Suggestion' }}
                    </button>
                </div>

                {{-- New Member Issue/Suggestion Form --}}
                <form x-show="newTopicOpen" x-cloak method="POST" action="{{ route('portal.unions.issues.store', $activeUnion) }}" class="rounded-3xl bg-white border-2 border-melk-emerald/25 p-6 shadow-md space-y-4">
                    @csrf
                    <h3 class="text-sm font-black text-melk-emerald">{{ $isRtl ? 'موضوع جديد لجروب اتحاد الملاك' : 'New Topic for Your Owners Union' }}</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-extrabold mb-1">{{ $isRtl ? 'عنوان الموضوع *' : 'Topic Title *' }}</label>
                            <input type="text" name="title_ar" required placeholder="{{ $isRtl ? 'مثال: مقترح بخصوص تشطيب المدخل أو المصعد' : 'e.g., Proposal regarding lobby finish or elevator' }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1">{{ $isRtl ? 'التصنيف' : 'Category' }}</label>
                            <select name="category" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                                <option value="engineering">{{ $isRtl ? 'هندسي وتنفيذي' : 'Engineering' }}</option>
                                <option value="procurement">{{ $isRtl ? 'موردين ومشتريات' : 'Suppliers' }}</option>
                                <option value="financial">{{ $isRtl ? 'مالي ومحاسبي' : 'Financial' }}</option>
                                <option value="legal">{{ $isRtl ? 'قانوني وتراخيص' : 'Legal' }}</option>
                                <option value="general">{{ $isRtl ? 'شؤون الاتحاد' : 'General' }}</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1">{{ $isRtl ? 'التفاصيل *' : 'Details *' }}</label>
                        <textarea name="description_ar" rows="3" required class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1">{{ $isRtl ? 'الحل أو المقترح الذي تراه مناسباً (اختياري)' : 'Your Suggested Solution (Optional)' }}</label>
                        <textarea name="proposed_solution_ar" rows="2" class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></textarea>
                    </div>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-melk-emerald text-white font-black text-xs cursor-pointer">
                        {{ $isRtl ? 'نشر في جروب الشركاء' : 'Post to Union Board' }}
                    </button>
                </form>

                @forelse($activeUnion->issues as $issue)
                    <div class="rounded-3xl bg-white border border-melk-sand/90 p-5 sm:p-6 shadow-[var(--shadow-melk-card)] space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2 text-[11px] font-black">
                                <span class="px-2.5 py-0.5 rounded-full bg-melk-sage text-melk-emerald">{{ $issue->categoryLabel($locale) }}</span>
                                <span class="px-2.5 py-0.5 rounded-full {{ $issue->status === 'resolved' || $issue->status === 'agreed' ? 'bg-melk-pistachio text-melk-emerald' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $issue->statusLabel($locale) }}
                                </span>
                                <span class="text-melk-muted">
                                    {{ $issue->authorMember?->name ?? ($isRtl ? 'إدارة مِلك الهندسية' : 'MELK Management') }}
                                </span>
                            </div>
                            <span class="text-[11px] font-bold text-melk-muted">{{ $issue->created_at?->diffForHumans() }}</span>
                        </div>

                        <div>
                            <h3 class="text-base sm:text-lg font-black text-melk-emerald">{{ $issue->localizedTitle($locale) }}</h3>
                            <p class="mt-1.5 text-xs sm:text-sm text-melk-ink/85 leading-relaxed">{{ $issue->localizedDescription($locale) }}</p>
                        </div>

                        @if($issue->localizedSolution($locale))
                            <div class="rounded-2xl bg-melk-sage/60 border border-melk-sage-border p-4 text-xs sm:text-sm text-melk-emerald">
                                <strong class="font-black block mb-1">{{ $isRtl ? 'الحل المقترح / التوصية:' : 'Proposed Solution:' }}</strong>
                                <p class="leading-relaxed">{{ $issue->localizedSolution($locale) }}</p>
                            </div>
                        @endif

                        {{-- Discussion Thread --}}
                        @if($issue->comments->isNotEmpty())
                            <div class="space-y-2.5 pt-3 border-t border-melk-cream">
                                @foreach($issue->comments as $comment)
                                    <div class="rounded-2xl p-3.5 text-xs sm:text-sm {{ $comment->is_official_decision ? 'bg-melk-emerald text-white' : ($comment->user_id ? 'bg-melk-sage/45 border border-melk-sage-border' : 'bg-melk-alabaster border border-melk-sand/70') }}">
                                        <div class="flex items-center justify-between gap-2 mb-1">
                                            <span class="font-black text-xs">
                                                {{ $comment->member?->name ?? ($isRtl ? 'إدارة مِلك' : 'MELK Management') }}
                                                @if($comment->is_official_decision)
                                                    <span class="ms-1.5 px-2 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald text-[10px]">{{ $isRtl ? 'قرار رسمي معتمد' : 'Official Decision' }}</span>
                                                @endif
                                            </span>
                                            <span class="text-[10px] opacity-70">{{ $comment->created_at?->diffForHumans() }}</span>
                                        </div>
                                        <p class="leading-relaxed">{{ $comment->body }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Member Reply Form --}}
                        <form method="POST" action="{{ route('portal.unions.issues.comments.store', [$activeUnion, $issue]) }}" class="flex flex-col sm:flex-row gap-2 pt-1">
                            @csrf
                            <input type="text" name="body" required placeholder="{{ $isRtl ? 'شارك برأيك أو مقترحك مع باقي الشركاء...' : 'Share your thoughts or suggestion with co-owners...' }}" class="flex-1 min-h-[44px] px-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-xs sm:text-sm">
                            <button type="submit" class="min-h-[44px] px-5 rounded-xl bg-melk-emerald text-white font-black text-xs hover:bg-melk-emerald-dark cursor-pointer">
                                {{ $isRtl ? 'إرسال المشاركة' : 'Post Reply' }}
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="rounded-3xl bg-white p-10 text-center text-sm text-melk-muted font-bold border border-melk-sand">
                        {{ $isRtl ? 'لا توجد مشكلات أو موضوعات مفتوحة حالياً — كل الأمور تسير بسلاسة!' : 'No open issues right now — everything is running smoothly!' }}
                    </div>
                @endforelse
            </div>
        </div>

        {{-- ==================== TAB 5: UNION ROSTER, DOCUMENTS & ACCOUNT SECURITY ==================== --}}
        <div x-show="tab === 'union'" {{ $activeTab !== 'union' ? 'x-cloak' : '' }}>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                {{-- Privacy-Safe Co-Owners Roster --}}
                <div class="lg:col-span-6 rounded-3xl bg-white border border-melk-sand/90 p-6 shadow-[var(--shadow-melk-card)] space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-melk-cream">
                        <h3 class="text-base font-black text-melk-emerald">{{ $isRtl ? 'شركاء اتحاد ملاك المشروع' : 'Official Union Co-Owners' }}</h3>
                        <span class="px-2.5 py-1 rounded-full bg-melk-sage text-melk-emerald text-xs font-black tabular-nums">{{ $unionRoster->count() }} / {{ $activeUnion->target_members_count }}</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($unionRoster as $co)
                            <div class="rounded-2xl bg-melk-alabaster border border-melk-sand/80 p-3.5 flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-melk-emerald text-melk-pistachio font-black text-xs flex items-center justify-center shrink-0">
                                    {{ mb_substr((string) ($co->member?->name ?? 'م'), 0, 1) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-black text-melk-ink truncate">
                                        {{ $co->member?->name }}
                                        @if($co->portal_member_id === $member->id)
                                            <span class="text-melk-emerald">({{ $isRtl ? 'أنت' : 'You' }})</span>
                                        @endif
                                    </p>
                                    <p class="text-[11px] font-bold text-melk-muted truncate">{{ $co->unit_label }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Shared Protected Union Documents Vault --}}
                <div class="lg:col-span-6 rounded-3xl bg-white border border-melk-sand/90 p-6 shadow-[var(--shadow-melk-card)] space-y-4">
                    <h3 class="text-base font-black text-melk-emerald pb-3 border-b border-melk-cream">{{ $isRtl ? 'خزينة مستندات وعقود الاتحاد' : 'Union Legal & Engineering Vault' }}</h3>
                    <div class="space-y-3">
                        @forelse($activeUnion->documents as $doc)
                            <div class="rounded-2xl bg-melk-alabaster border border-melk-sand/80 p-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <span class="text-[10px] font-black text-melk-emerald">{{ $doc->categoryLabel($locale) }}</span>
                                    <p class="text-xs sm:text-sm font-black text-melk-ink truncate">{{ $doc->localizedTitle($locale) }}</p>
                                </div>
                                <a href="{{ route('portal.unions.documents.download', [$activeUnion, $doc]) }}" class="px-3.5 py-2 rounded-xl bg-melk-emerald text-white text-xs font-extrabold shrink-0 hover:bg-melk-emerald-dark transition">
                                    {{ $isRtl ? 'تحميل' : 'Download' }}
                                </a>
                            </div>
                        @empty
                            <p class="text-xs text-melk-muted font-bold py-4 text-center">{{ $isRtl ? 'سيتم رفع العقود والتراخيص وتقارير مراقب الحسابات هنا.' : 'Contracts, permits, and auditor reports will appear here.' }}</p>
                        @endforelse
                    </div>
                </div>

                {{-- Account Security & Password Update --}}
                <div id="security" class="lg:col-span-12 rounded-3xl bg-white border border-melk-sand/90 p-6 shadow-[var(--shadow-melk-card)] space-y-4">
                    <h3 class="text-base font-black text-melk-emerald">{{ $isRtl ? 'أمان حسابك وتغيير كلمة المرور' : 'Account Security & Password' }}</h3>
                    <form method="POST" action="{{ route('portal.password.update') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                        @csrf @method('PATCH')
                        <div>
                            <label class="block text-xs font-extrabold mb-1">{{ $isRtl ? 'كلمة المرور الحالية *' : 'Current Password *' }}</label>
                            <input type="password" name="current_password" required class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1">{{ $isRtl ? 'كلمة المرور الجديدة *' : 'New Password *' }}</label>
                            <input type="password" name="password" required minlength="8" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1">{{ $isRtl ? 'تأكيد كلمة المرور *' : 'Confirm Password *' }}</label>
                            <input type="password" name="password_confirmation" required minlength="8" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        </div>
                        <div>
                            <button type="submit" class="w-full min-h-[44px] rounded-xl bg-melk-emerald text-white font-black text-xs hover:bg-melk-emerald-dark cursor-pointer">
                                {{ $isRtl ? 'تحديث كلمة المرور' : 'Save New Password' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('portal_bottom_nav')
    @if($activeUnion)
        {{-- Native-Feel Mobile App Bottom Dock (Instant Zero-Refresh Switching!) --}}
        <nav
            x-data="{ activeTab: @js($activeTab) }"
            @portal-tab-synced.window="activeTab = $event.detail.tab"
            class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/96 backdrop-blur-md border-t border-melk-sand px-2 py-2 shadow-[0_-8px_24px_-12px_rgba(18,65,45,0.22)]"
        >
            <div class="grid grid-cols-5 gap-1">
                @foreach($navTabs as $tKey => $tLbl)
                    <button
                        type="button"
                        @click="activeTab = '{{ $tKey }}'; $dispatch('portal-switch-tab', { tab: '{{ $tKey }}' })"
                        class="flex flex-col items-center justify-center py-1.5 px-1 rounded-xl text-[10px] font-black transition cursor-pointer"
                        :class="activeTab === '{{ $tKey }}' ? 'bg-melk-emerald text-melk-pistachio' : 'text-melk-muted hover:text-melk-emerald'"
                    >
                        <span class="truncate max-w-full">{{ $isRtl ? $tLbl['ar'] : $tLbl['en'] }}</span>
                    </button>
                @endforeach
            </div>
        </nav>
    @endif
@endpush
