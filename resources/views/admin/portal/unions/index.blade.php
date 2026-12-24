@extends('admin.layouts.admin')

@section('title', 'اتحادات المشاريع وبوابة الملاك')
@section('page_title', 'إدارة اتحادات الملاك والحسابات البنكية للمشاريع')

@section('header_actions')
    <a href="{{ route('admin.portal.members.index') }}" class="px-4 py-2 rounded-xl bg-melk-sage text-melk-emerald text-xs font-extrabold hover:bg-melk-emerald hover:text-white transition">
        إدارة حسابات الملاك ({{ $stats['members_count'] }})
    </a>
    <a href="{{ route('portal.login') }}" target="_blank" class="px-4 py-2 rounded-xl bg-melk-emerald text-white text-xs font-extrabold hover:bg-melk-emerald-dark transition">
        معاينة بوابة الملاك
    </a>
@endsection

@section('content')
<div class="space-y-6">
    @include('admin.portal._credentials_banner')

    {{-- Executive KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white p-5 border border-melk-sand/90">
            <p class="text-xs font-bold text-melk-muted">اتحادات المشاريع المفعّلة</p>
            <p class="mt-2 text-3xl font-black text-melk-emerald tabular-nums">{{ $stats['unions_count'] }}</p>
            <p class="mt-1 text-[11px] font-bold text-melk-muted">جروب مستقل لكل مشروع</p>
        </div>
        <div class="rounded-2xl bg-white p-5 border border-melk-sand/90">
            <p class="text-xs font-bold text-melk-muted">حسابات الملاك النشطة</p>
            <p class="mt-2 text-3xl font-black text-melk-ink tabular-nums">{{ $stats['members_count'] }}</p>
            <p class="mt-1 text-[11px] font-bold text-melk-emerald">دخول معزول تماماً لكل مالك</p>
        </div>
        <div class="rounded-2xl bg-white p-5 border border-melk-sand/90">
            <p class="text-xs font-bold text-melk-muted">إجمالي أرصدة الحسابات البنكية</p>
            <p class="mt-2 text-2xl font-black text-melk-emerald tabular-nums">{{ number_format($stats['total_pool_egp']) }} <span class="text-xs font-bold">ج.م</span></p>
            <p class="mt-1 text-[11px] font-bold text-melk-terracotta">المنصرف: {{ number_format($stats['total_disbursed_egp']) }} ج.م</p>
        </div>
        <div class="rounded-2xl bg-white p-5 border border-melk-sand/90">
            <p class="text-xs font-bold text-melk-muted">موضوعات قيد التشاور مع الشركاء</p>
            <p class="mt-2 text-3xl font-black text-melk-terracotta tabular-nums">{{ $stats['open_issues_count'] }}</p>
            <p class="mt-1 text-[11px] font-bold text-melk-muted">لوحة المشاكل والحلول</p>
        </div>
    </div>

    {{-- Project Unions Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        @forelse($unions as $union)
            @php
                $pool = $union->effectivePoolEgp();
                $spent = $union->totalDisbursedEgp();
                $remaining = $union->remainingBalanceEgp();
                $spentPct = $union->spentPercentage();
                $buildPct = $union->overallCompletionPercent();
            @endphp
            <div class="rounded-3xl bg-white border border-melk-sand/90 p-5 sm:p-6 space-y-4 hover:border-melk-emerald/40 transition shadow-xs">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-melk-sage text-melk-emerald text-[11px] font-black">
                            {{ $union->project?->code }}
                        </span>
                        <h3 class="mt-1.5 text-lg font-black text-melk-emerald">{{ $union->union_name_ar }}</h3>
                        <p class="text-xs text-melk-muted font-semibold mt-0.5">
                            {{ $union->bank_name ?: 'حساب بنكي مستقل' }}
                            @if($union->bank_account_masked) • <span dir="ltr">{{ $union->bank_account_masked }}</span> @endif
                            @if($union->auditor_name) • مراقب الحسابات: {{ $union->auditor_name }} @endif
                        </p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-[11px] font-black {{ $union->is_active ? 'bg-melk-pistachio text-melk-emerald' : 'bg-rose-50 text-rose-700' }}">
                        {{ $union->is_active ? 'فعّال' : 'موقوف' }}
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-2.5 text-xs">
                    <div class="rounded-2xl bg-melk-alabaster border border-melk-sand/70 p-3">
                        <p class="text-[11px] text-melk-muted font-bold">إجمالي الحساب</p>
                        <p class="mt-1 font-black text-melk-ink tabular-nums">{{ number_format($pool) }}</p>
                    </div>
                    <div class="rounded-2xl bg-melk-alabaster border border-melk-sand/70 p-3">
                        <p class="text-[11px] text-melk-muted font-bold">المنصرف ({{ $spentPct }}%)</p>
                        <p class="mt-1 font-black text-melk-terracotta tabular-nums">{{ number_format($spent) }}</p>
                    </div>
                    <div class="rounded-2xl bg-melk-sage/60 border border-melk-sage-border p-3">
                        <p class="text-[11px] text-melk-emerald font-bold">المتبقي بالبنك</p>
                        <p class="mt-1 font-black text-melk-emerald tabular-nums">{{ number_format($remaining) }}</p>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-[11px] font-extrabold">
                        <span class="text-melk-muted">تقدم مراحل البناء: {{ $buildPct }}%</span>
                        <span class="text-melk-emerald">الشركاء: {{ $union->active_memberships_count }} / {{ $union->target_members_count }}</span>
                    </div>
                    <div class="h-2 rounded-full bg-melk-cream overflow-hidden">
                        <div class="h-full rounded-full bg-melk-emerald" style="width: {{ $buildPct }}%"></div>
                    </div>
                </div>

                <div class="pt-2 border-t border-melk-cream flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap gap-1.5 text-[11px] font-extrabold">
                        <a href="{{ route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'members']) }}" class="px-3 py-1.5 rounded-xl bg-melk-cream hover:bg-melk-sage text-melk-ink transition">الأعضاء والدفعات</a>
                        <a href="{{ route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'ledger']) }}" class="px-3 py-1.5 rounded-xl bg-melk-cream hover:bg-melk-sage text-melk-ink transition">الحساب البنكي</a>
                        <a href="{{ route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'stages']) }}" class="px-3 py-1.5 rounded-xl bg-melk-cream hover:bg-melk-sage text-melk-ink transition">المراحل والصور</a>
                        <a href="{{ route('admin.portal.unions.show', ['union' => $union->id, 'tab' => 'issues']) }}" class="px-3 py-1.5 rounded-xl bg-melk-cream hover:bg-melk-sage text-melk-ink transition">
                            المشاكل والحلول
                            @if($union->open_issues_count > 0)
                                <span class="ms-1 px-1.5 py-0.5 rounded-full bg-melk-terracotta text-white text-[10px]">{{ $union->open_issues_count }}</span>
                            @endif
                        </a>
                    </div>
                    <a href="{{ route('admin.portal.unions.show', $union) }}" class="px-4 py-2 rounded-xl bg-melk-emerald text-white text-xs font-black hover:bg-melk-emerald-dark transition">
                        إدارة الجروب ←
                    </a>
                </div>
            </div>
        @empty
            <div class="lg:col-span-2 rounded-3xl bg-white border border-dashed border-melk-sand p-10 text-center space-y-2">
                <p class="text-base font-black text-melk-emerald">لا توجد اتحادات مشاريع مفعّلة بعد</p>
                <p class="text-xs text-melk-muted">قم بتأسيس أول جروب اتحاد ملاك لأحد مشاريعك من النموذج بالأسفل خلال ثوانٍ.</p>
            </div>
        @endforelse
    </div>

    {{-- Establish New Union Group --}}
    @if($availableProjects->isNotEmpty())
        <div class="rounded-3xl bg-white border border-melk-sand/90 p-6 space-y-5">
            <div class="border-b border-melk-cream pb-3">
                <h2 class="text-base font-black text-melk-emerald">تأسيس جروب اتحاد ملاك وحساب بنكي مستقل لمشروع جديد</h2>
                <p class="text-xs text-melk-muted mt-0.5">يُنشئ الجروب ويجهز المراحل الخمس الأساسية تلقائياً لبدء إضافة الشركاء والدفعات والمستخلصات.</p>
            </div>

            <form method="POST" action="{{ route('admin.portal.unions.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">المشروع المرتبط *</label>
                        <select name="project_id" required class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                            <option value="">اختر مشروعاً...</option>
                            @foreach($availableProjects as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->getTranslation('title', 'ar') }} ({{ $proj->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">اسم اتحاد الملاك (عربي) *</label>
                        <input type="text" name="union_name_ar" required placeholder="مثال: اتحاد ملاك برج وادي النيل" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">Union Name (EN)</label>
                        <input type="text" dir="ltr" name="union_name_en" placeholder="Wadi El-Nile Tower Owners Union" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">اسم البنك</label>
                        <input type="text" name="bank_name" placeholder="البنك الأهلي المصري / CIB" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">رقم الحساب البنكي (مقنّع)</label>
                        <input type="text" dir="ltr" name="bank_account_masked" placeholder="EG•• •••• •••• 4821" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">مراقب الحسابات المعتمد</label>
                        <input type="text" name="auditor_name" placeholder="مكتب ... للمحاسبة والمراجعة" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">إجمالي رصيد الحساب البنكي (ج.م) *</label>
                        <input type="number" name="total_pool_egp" required min="0" value="10000000" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">عدد الشركاء المستهدف *</label>
                        <input type="number" name="target_members_count" required min="2" max="500" value="10" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">نسبة الإشراف (%)</label>
                        <input type="number" step="0.5" name="supervision_fee_percent" value="10" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">الشرط الجزائي للانسحاب (%)</label>
                        <input type="number" step="0.5" name="withdrawal_penalty_percent" value="20" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">رابط جروب واتساب (اختياري)</label>
                        <input type="url" dir="ltr" name="whatsapp_group_url" placeholder="https://chat.whatsapp.com/..." class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">لوكيشن الأرض (Google Maps)</label>
                        <input type="url" dir="ltr" name="site_location_url" placeholder="https://maps.google.com/..." class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                    <label class="inline-flex items-center gap-2 text-xs font-extrabold text-melk-emerald cursor-pointer">
                        <input type="checkbox" name="seed_default_stages" value="1" checked>
                        <span>إنشاء المراحل الخمس الأساسية تلقائياً (الأرض ← التراخيص ← الحفر ← الهيكل ← التسليم)</span>
                    </label>
                    <button type="submit" class="min-h-[46px] px-7 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark cursor-pointer">
                        تأسيس جروب اتحاد الملاك
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
