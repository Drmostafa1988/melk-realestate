@extends('admin.layouts.admin')

@section('title', $union->union_name_ar)
@section('page_title', $union->union_name_ar)

@section('header_actions')
    <a href="{{ route('admin.portal.unions.index') }}" class="px-3.5 py-2 rounded-xl bg-melk-cream text-melk-ink text-xs font-extrabold hover:bg-melk-sand transition">كل الاتحادات</a>
    <a href="{{ route('admin.portal.members.index') }}" class="px-3.5 py-2 rounded-xl bg-melk-sage text-melk-emerald text-xs font-extrabold hover:bg-melk-emerald hover:text-white transition">حسابات الملاك</a>
@endsection

@section('content')
@php
    $pool = $union->effectivePoolEgp();
    $spent = $union->totalDisbursedEgp();
    $remaining = $union->remainingBalanceEgp();
    $spentPct = $union->spentPercentage();
    $buildPct = $union->overallCompletionPercent();
    $tabs = [
        'members' => '1. أعضاء الجروب والدفعات (' . $union->memberships->count() . ')',
        'ledger' => '2. دفتر الحساب البنكي (' . $union->ledgerEntries->count() . ')',
        'stages' => '3. مراحل التنفيذ والصور (' . $union->stages->count() . ')',
        'issues' => '4. المشاكل والحلول (' . $union->issues->count() . ')',
        'documents' => '5. مستندات الاتحاد (' . $union->documents->count() . ')',
        'overview' => '6. إعدادات الاتحاد والبنك',
    ];
@endphp

<div class="space-y-6">
    @include('admin.portal._credentials_banner')

    {{-- Union Financial & Build Hero Strip --}}
    <div class="rounded-3xl bg-gradient-to-br from-melk-emerald via-[#0F3927] to-melk-emerald-dark text-white p-5 sm:p-6 shadow-md">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-white/12">
            <div>
                <p class="text-xs font-bold text-melk-pistachio">{{ $union->project?->getTranslation('title', 'ar') }} • {{ $union->project?->code }}</p>
                <h2 class="text-xl sm:text-2xl font-black mt-0.5">{{ $union->union_name_ar }}</h2>
                <p class="text-xs text-white/75 mt-1">
                    {{ $union->bank_name ?: 'حساب بنكي مستقل' }}
                    @if($union->bank_account_masked) • <span dir="ltr">{{ $union->bank_account_masked }}</span> @endif
                    @if($union->auditor_name) • مراقب الحسابات: {{ $union->auditor_name }} @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs font-black">
                <span class="px-3 py-1.5 rounded-xl bg-white/10 border border-white/15">إشراف: {{ $union->supervision_fee_percent }}%</span>
                <span class="px-3 py-1.5 rounded-xl bg-white/10 border border-white/15">شرط جزائي: {{ $union->withdrawal_penalty_percent }}%</span>
                <span class="px-3 py-1.5 rounded-xl bg-melk-pistachio text-melk-emerald">إنجاز البناء: {{ $buildPct }}%</span>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div class="rounded-2xl bg-white/8 border border-white/12 p-3.5">
                <p class="text-white/70 font-bold">إجمالي رصيد المشروع</p>
                <p class="mt-1 text-lg sm:text-xl font-black tabular-nums">{{ number_format($pool) }} <span class="text-xs font-bold text-melk-pistachio">ج.م</span></p>
            </div>
            <div class="rounded-2xl bg-white/8 border border-white/12 p-3.5">
                <p class="text-white/70 font-bold">المنصرف الفعلي ({{ $spentPct }}%)</p>
                <p class="mt-1 text-lg sm:text-xl font-black tabular-nums text-amber-200">{{ number_format($spent) }} <span class="text-xs font-bold">ج.م</span></p>
            </div>
            <div class="rounded-2xl bg-melk-pistachio/18 border border-melk-pistachio/40 p-3.5">
                <p class="text-melk-pistachio font-bold">الرصيد المتبقي بالبنك</p>
                <p class="mt-1 text-lg sm:text-xl font-black tabular-nums text-white">{{ number_format($remaining) }} <span class="text-xs font-bold text-melk-pistachio">ج.م</span></p>
            </div>
            <div class="rounded-2xl bg-white/8 border border-white/12 p-3.5">
                <p class="text-white/70 font-bold">الشركاء المسجلون</p>
                <p class="mt-1 text-lg sm:text-xl font-black tabular-nums">{{ $union->activeMemberships()->count() }} / {{ $union->target_members_count }}</p>
            </div>
        </div>
    </div>

    {{-- Segmented Pill Tab Switcher --}}
    <div class="rounded-2xl bg-white p-2 border border-melk-sand/90 flex flex-wrap gap-1.5">
        @foreach($tabs as $key => $label)
            <a
                href="{{ route('admin.portal.unions.show', ['union' => $union->id, 'tab' => $key]) }}"
                class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition {{ $activeTab === $key ? 'bg-melk-emerald text-white shadow-xs' : 'text-melk-ink hover:bg-melk-cream' }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- ==================== TAB 1: MEMBERS & PERSONAL PAYMENTS ==================== --}}
    @if($activeTab === 'members')
        <div class="space-y-6">
            {{-- Add Existing Member to This Union --}}
            <div class="rounded-3xl bg-white p-6 border border-melk-sand/90 space-y-4">
                <h3 class="text-sm font-black text-melk-emerald">إضافة مالك إلى جروب «{{ $union->union_name_ar }}»</h3>
                <form method="POST" action="{{ route('admin.portal.unions.memberships.store', $union) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                    @csrf
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-extrabold mb-1">اختر حساب المالك *</label>
                        <select name="portal_member_id" required class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                            <option value="">اختر مالكاً...</option>
                            @foreach($allMembers as $m)
                                <option value="{{ $m->id }}">{{ $m->name }} — {{ $m->phone }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1">الوحدة *</label>
                        <input type="text" name="unit_label" required placeholder="شقة 201" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1">المساحة (م²)</label>
                        <input type="number" name="area_sqm" min="30" placeholder="155" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1">إجمالي نصيبه (ج.م) *</label>
                        <input type="number" name="total_share_egp" required min="0" placeholder="1350000" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <button type="submit" class="w-full min-h-[42px] rounded-xl bg-melk-emerald text-white font-black text-xs hover:bg-melk-emerald-dark cursor-pointer">إضافة للجروب</button>
                    </div>
                </form>
            </div>

            {{-- Each Co-Owner Card + Personal Payment Recording --}}
            @forelse($union->memberships as $ms)
                @php
                    $paid = $ms->totalPaidEgp();
                    $rem = $ms->remainingShareEgp();
                    $pct = $ms->paidPercentage();
                @endphp
                <div x-data="{ openPay: false }" class="rounded-3xl bg-white border border-melk-sand/90 p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-melk-cream">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="text-base font-black text-melk-emerald">{{ $ms->member?->name }}</h4>
                                <span class="px-2.5 py-0.5 rounded-full bg-melk-sage text-melk-emerald text-[11px] font-black">{{ $ms->unit_label }}</span>
                                @if($ms->area_sqm)
                                    <span class="text-xs font-bold text-melk-muted">{{ $ms->area_sqm }} م²</span>
                                @endif
                            </div>
                            <p class="text-xs text-melk-muted mt-1" dir="ltr">
                                {{ $ms->member?->phone }} @if($ms->member?->email) • {{ $ms->member?->email }} @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="openPay = !openPay" class="px-4 py-2 rounded-xl bg-melk-emerald text-white text-xs font-black hover:bg-melk-emerald-dark cursor-pointer">
                                + تسجيل دفعة شخصية للمالك
                            </button>
                            <form method="POST" action="{{ route('admin.portal.unions.memberships.destroy', [$union, $ms]) }}" onsubmit="return confirm('إزالة هذه العضوية من الجروب؟')">
                                @csrf @method('DELETE')
                                <button type="submit" class="px-3 py-2 rounded-xl bg-rose-50 text-rose-700 hover:bg-rose-600 hover:text-white text-xs font-extrabold cursor-pointer">حذف</button>
                            </form>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3 text-xs">
                        <div class="rounded-2xl bg-melk-alabaster p-3 border border-melk-sand/70">
                            <p class="text-melk-muted font-bold">إجمالي الحصة</p>
                            <p class="mt-0.5 text-sm font-black text-melk-ink tabular-nums">{{ number_format($ms->total_share_egp) }} ج.م</p>
                        </div>
                        <div class="rounded-2xl bg-melk-sage/60 p-3 border border-melk-sage-border">
                            <p class="text-melk-emerald font-bold">المدفوع ({{ $pct }}%)</p>
                            <p class="mt-0.5 text-sm font-black text-melk-emerald tabular-nums">{{ number_format($paid) }} ج.م</p>
                        </div>
                        <div class="rounded-2xl bg-melk-alabaster p-3 border border-melk-sand/70">
                            <p class="text-melk-muted font-bold">المتبقي</p>
                            <p class="mt-0.5 text-sm font-black text-melk-terracotta tabular-nums">{{ number_format($rem) }} ج.م</p>
                        </div>
                    </div>

                    {{-- Add Personal Payment Drawer --}}
                    <form x-show="openPay" x-cloak method="POST" action="{{ route('admin.portal.unions.memberships.payments.store', [$union, $ms]) }}" enctype="multipart/form-data" class="p-4 rounded-2xl bg-melk-cream/80 border border-melk-sage-border space-y-3">
                        @csrf
                        <p class="text-xs font-black text-melk-emerald">تسجيل دفعة جديدة لـ {{ $ms->member?->name }} (تظهر له فوراً في بوابة الملاك)</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div>
                                <label class="block text-[11px] font-extrabold mb-1">بيان الدفعة *</label>
                                <input type="text" name="title_ar" required placeholder="مثال: دفعة شراء الأرض" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-white text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold mb-1">المرحلة المرتبطة</label>
                                <select name="project_stage_id" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-white text-xs">
                                    <option value="">عام / بدون مرحلة</option>
                                    @foreach($union->stages as $st)
                                        <option value="{{ $st->id }}">{{ $st->title_ar }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold mb-1">المبلغ (ج.م) *</label>
                                <input type="number" name="amount_egp" required min="1" placeholder="100000" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-white text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold mb-1">تاريخ السداد *</label>
                                <input type="date" name="paid_at" required value="{{ now()->toDateString() }}" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-white text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold mb-1">طريقة الدفع</label>
                                <select name="payment_method" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-white text-xs">
                                    <option value="bank_transfer">تحويل بنكي</option>
                                    <option value="cheque">شيك بنكي</option>
                                    <option value="cash">إيداع بنكي نقدي</option>
                                    <option value="instapay">InstaPay</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold mb-1">رقم المرجع / الإيصال</label>
                                <input type="text" name="reference_no" placeholder="TRX-2026-001" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-white text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold mb-1">حالة الدفعة</label>
                                <select name="status" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-white text-xs">
                                    <option value="confirmed">مؤكد ومعتمد</option>
                                    <option value="pending">قيد المراجعة</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-extrabold mb-1">صورة/PDF الإيصال (محمي خاص)</label>
                                <input type="file" name="receipt" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full text-[11px]">
                            </div>
                        </div>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-melk-emerald text-white text-xs font-black cursor-pointer">حفظ الدفعة</button>
                    </form>

                    {{-- Payments List --}}
                    @if($ms->payments->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="w-full text-right text-xs">
                                <thead class="text-melk-muted border-b border-melk-cream">
                                    <tr>
                                        <th class="py-2">الدفعة والمرحلة</th>
                                        <th class="py-2">التاريخ</th>
                                        <th class="py-2">المبلغ</th>
                                        <th class="py-2">الطريقة / المرجع</th>
                                        <th class="py-2">الحالة</th>
                                        <th class="py-2 text-left">إيصال / حذف</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-melk-cream/70">
                                    @foreach($ms->payments as $pay)
                                        <tr>
                                            <td class="py-2.5 font-bold text-melk-ink">
                                                {{ $pay->title_ar }}
                                                @if($pay->stage)
                                                    <span class="block text-[10px] text-melk-emerald">{{ $pay->stage->title_ar }}</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 tabular-nums text-melk-muted">{{ $pay->paid_at?->format('Y-m-d') }}</td>
                                            <td class="py-2.5 font-black text-melk-emerald tabular-nums">{{ number_format($pay->amount_egp) }} ج.م</td>
                                            <td class="py-2.5 text-melk-muted">{{ $pay->methodLabel('ar') }} @if($pay->reference_no) • {{ $pay->reference_no }} @endif</td>
                                            <td class="py-2.5"><span class="px-2 py-0.5 rounded-full bg-melk-sage text-melk-emerald font-extrabold">{{ $pay->statusLabel('ar') }}</span></td>
                                            <td class="py-2.5 text-left">
                                                <div class="inline-flex items-center gap-2">
                                                    @if($pay->receipt_path)
                                                        <a href="{{ route('admin.portal.unions.payments.receipt', [$union, $pay]) }}" class="text-melk-emerald font-extrabold hover:underline">تحميل الإيصال</a>
                                                    @endif
                                                    <form method="POST" action="{{ route('admin.portal.unions.payments.destroy', [$union, $pay]) }}" onsubmit="return confirm('حذف هذه الدفعة؟')">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="text-rose-600 font-bold hover:underline cursor-pointer">حذف</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @empty
                <div class="rounded-3xl bg-white p-10 text-center border border-dashed border-melk-sand text-sm text-melk-muted font-bold">
                    لم يتم إضافة أي مالك لهذا الاتحاد بعد.
                </div>
            @endforelse
        </div>
    @endif

    {{-- ==================== TAB 2: BANK LEDGER ==================== --}}
    @if($activeTab === 'ledger')
        <div class="space-y-6">
            <div class="rounded-3xl bg-white p-6 border border-melk-sand/90 space-y-4">
                <h3 class="text-sm font-black text-melk-emerald">تسجيل صرف مستخلص / حركة في الحساب البنكي للمشروع (يظهر لجميع الشركاء فوراً)</h3>
                <form method="POST" action="{{ route('admin.portal.unions.ledger.store', $union) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-extrabold mb-1">نوع الحركة *</label>
                            <select name="entry_type" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                                <option value="disbursement">صرف مستخلص معتمد (خصم من الرصيد)</option>
                                <option value="fee">أتعاب إشراف وإدارة (خصم من الرصيد)</option>
                                <option value="deposit">إيداع إضافي في الحساب (زيادة الرصيد)</option>
                            </select>
                        </div>
                        <div class="lg:col-span-2">
                            <label class="block text-xs font-extrabold mb-1">بيان الصرف / المستخلص (عربي) *</label>
                            <input type="text" name="title_ar" required placeholder="مثال: مستخلص #1 — سداد أعمال الحفر والأساسات" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1">المبلغ (ج.م) *</label>
                            <input type="number" name="amount_egp" required min="1" placeholder="1000000" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1">المرحلة المرتبطة</label>
                            <select name="project_stage_id" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                                <option value="">عام</option>
                                @foreach($union->stages as $st)
                                    <option value="{{ $st->id }}">{{ $st->title_ar }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1">الجهة / المقاول / المورد</label>
                            <input type="text" name="vendor_or_party" placeholder="شركة ... للمقاولات" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1">تاريخ الحركة *</label>
                            <input type="date" name="entry_date" required value="{{ now()->toDateString() }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1">مرفق المستخلص (PDF/صورة محمية)</label>
                            <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full text-xs">
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <label class="inline-flex items-center gap-2 text-xs font-extrabold text-melk-emerald cursor-pointer">
                            <input type="checkbox" name="approved_by_auditor" value="1" checked>
                            <span>مُعتمد ومراجع من مراقب الحسابات</span>
                        </label>
                        <button type="submit" class="min-h-[44px] px-6 rounded-xl bg-melk-emerald text-white font-black text-xs cursor-pointer">تسجيل في دفتر الحساب البنكي</button>
                    </div>
                </form>
            </div>

            <div class="rounded-3xl bg-white border border-melk-sand/90 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-right text-sm">
                        <thead class="bg-melk-alabaster border-b border-melk-sand text-xs font-black text-melk-muted">
                            <tr>
                                <th class="px-5 py-3">البند والجهة</th>
                                <th class="px-4 py-3">المرحلة</th>
                                <th class="px-4 py-3">النوع</th>
                                <th class="px-4 py-3">المبلغ</th>
                                <th class="px-4 py-3">التاريخ</th>
                                <th class="px-5 py-3 text-left">مرفق / حذف</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-melk-cream">
                            @forelse($union->ledgerEntries as $entry)
                                <tr>
                                    <td class="px-5 py-3.5">
                                        <p class="font-black text-melk-ink">{{ $entry->title_ar }}</p>
                                        <p class="text-[11px] text-melk-muted">{{ $entry->vendor_or_party ?: '—' }} @if($entry->approved_by_auditor) • <span class="text-melk-emerald font-bold">مُعتمد من مراقب الحسابات</span> @endif</p>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs text-melk-muted">{{ $entry->stage?->title_ar ?? 'عام' }}</td>
                                    <td class="px-4 py-3.5 text-xs font-extrabold">{{ $entry->typeLabel('ar') }}</td>
                                    <td class="px-4 py-3.5 font-black tabular-nums {{ $entry->entry_type === 'deposit' ? 'text-melk-emerald' : 'text-melk-terracotta' }}">
                                        {{ $entry->entry_type === 'deposit' ? '+' : '-' }}{{ number_format($entry->amount_egp) }} ج.م
                                    </td>
                                    <td class="px-4 py-3.5 text-xs text-melk-muted tabular-nums">{{ $entry->entry_date?->format('Y-m-d') }}</td>
                                    <td class="px-5 py-3.5 text-left text-xs">
                                        <div class="inline-flex items-center gap-2.5">
                                            @if($entry->attachment_path)
                                                <a href="{{ route('admin.portal.unions.ledger.attachment', [$union, $entry]) }}" class="text-melk-emerald font-extrabold hover:underline">المستخلص</a>
                                            @endif
                                            <form method="POST" action="{{ route('admin.portal.unions.ledger.destroy', [$union, $entry]) }}" onsubmit="return confirm('حذف الحركة المالية؟')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-rose-600 font-bold hover:underline cursor-pointer">حذف</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-6 py-8 text-center text-xs text-melk-muted font-bold">لا توجد حركات مسجلة في دفتر الحساب البنكي بعد.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ==================== TAB 3: CONSTRUCTION STAGES & SITE MEDIA ==================== --}}
    @if($activeTab === 'stages')
        <div class="space-y-6">
            <div class="rounded-3xl bg-white p-6 border border-melk-sand/90 space-y-4">
                <h3 class="text-sm font-black text-melk-emerald">إضافة مرحلة بناء جديدة</h3>
                <form method="POST" action="{{ route('admin.portal.unions.stages.store', $union) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-extrabold mb-1">اسم المرحلة (عربي) *</label>
                        <input type="text" name="title_ar" required placeholder="صب سقف الدور الأول" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1">Stage Title (EN)</label>
                        <input type="text" dir="ltr" name="title_en" placeholder="First Floor Concrete Slab" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1">الحالة *</label>
                        <select name="status" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                            <option value="upcoming">قادمة</option>
                            <option value="in_progress">جاري التنفيذ</option>
                            <option value="completed">مكتملة</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1">نسبة الإنجاز (%) *</label>
                        <input type="number" name="completion_percent" min="0" max="100" value="0" required class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-extrabold mb-1">التفاصيل الهندسية للمرحلة</label>
                        <input type="text" name="description_ar" placeholder="توضيح الأعمال الجارية بالموقع..." class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1">فيديو من الموقع (YouTube / Vimeo)</label>
                        <input type="url" dir="ltr" name="video_url" placeholder="https://youtube.com/watch?v=..." class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full min-h-[42px] rounded-xl bg-melk-emerald text-white font-black text-xs cursor-pointer">+ إضافة المرحلة</button>
                    </div>
                </form>
            </div>

            @foreach($union->stages as $stage)
                <div class="rounded-3xl bg-white border border-melk-sand/90 p-5 sm:p-6 space-y-4">
                    <form method="POST" action="{{ route('admin.portal.unions.stages.update', [$union, $stage]) }}" class="space-y-3">
                        @csrf @method('PUT')
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-melk-cream">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-lg bg-melk-emerald text-melk-pistachio text-xs font-black flex items-center justify-center">{{ $stage->sort_order }}</span>
                                <h4 class="font-black text-melk-emerald">{{ $stage->title_ar }}</h4>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-black {{ $stage->status === 'completed' ? 'bg-melk-pistachio text-melk-emerald' : ($stage->status === 'in_progress' ? 'bg-melk-emerald text-white' : 'bg-melk-cream text-melk-muted') }}">
                                {{ $stage->statusLabel('ar') }} • {{ $stage->completion_percent }}%
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                            <div class="lg:col-span-2">
                                <label class="block text-[11px] font-bold mb-1">اسم المرحلة (عربي)</label>
                                <input type="text" name="title_ar" required value="{{ $stage->title_ar }}" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold mb-1">الحالة</label>
                                <select name="status" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                                    <option value="upcoming" @selected($stage->status === 'upcoming')>قادمة</option>
                                    <option value="in_progress" @selected($stage->status === 'in_progress')>جاري التنفيذ</option>
                                    <option value="completed" @selected($stage->status === 'completed')>مكتملة</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold mb-1">الإنجاز (%)</label>
                                <input type="number" name="completion_percent" min="0" max="100" value="{{ $stage->completion_percent }}" class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold mb-1">فيديو YouTube/Vimeo</label>
                                <input type="url" dir="ltr" name="video_url" value="{{ $stage->video_url }}" placeholder="https://..." class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div class="md:col-span-2">
                                <input type="text" name="description_ar" value="{{ $stage->description_ar }}" placeholder="وصف هندسي مختصر للمرحلة..." class="w-full min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                            </div>
                            <div class="flex items-center justify-end gap-2">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-melk-emerald text-white text-xs font-black cursor-pointer">حفظ التحديث</button>
                            </div>
                        </div>
                    </form>

                    {{-- Upload Site Photos for This Stage --}}
                    <div class="pt-3 border-t border-melk-cream space-y-3">
                        <form method="POST" action="{{ route('admin.portal.unions.stages.media.store', [$union, $stage]) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                            @csrf
                            <input type="file" name="photos[]" multiple required accept="image/jpeg,image/png,image/webp" class="text-xs">
                            <input type="text" name="caption_ar" placeholder="وصف الصورة (اختياري)" class="min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                            <button type="submit" class="px-4 py-2 rounded-xl bg-melk-sage text-melk-emerald text-xs font-extrabold hover:bg-melk-emerald hover:text-white cursor-pointer">رفع صور الموقع</button>
                        </form>

                        @if($stage->media->isNotEmpty())
                            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-2.5">
                                @foreach($stage->media as $img)
                                    <div class="relative group rounded-xl overflow-hidden border border-melk-sand aspect-square bg-melk-cream">
                                        <img src="{{ $img->imageUrl() }}" alt="" class="w-full h-full object-cover">
                                        <form method="POST" action="{{ route('admin.portal.unions.stages.media.destroy', [$union, $stage, $img]) }}" class="absolute top-1.5 end-1.5">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="w-6 h-6 rounded-full bg-rose-600 text-white text-xs font-black flex items-center justify-center cursor-pointer" title="حذف">×</button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- ==================== TAB 4: ISSUES & COLLABORATIVE SOLUTIONS ==================== --}}
    @if($activeTab === 'issues')
        <div class="space-y-6">
            <div class="rounded-3xl bg-white p-6 border border-melk-sand/90 space-y-4">
                <h3 class="text-sm font-black text-melk-emerald">طرح مشكلة / تحدٍ / قرار للتشاور مع ملاك المشروع</h3>
                <form method="POST" action="{{ route('admin.portal.unions.issues.store', $union) }}" class="space-y-3">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-extrabold mb-1">عنوان الموضوع *</label>
                            <input type="text" name="title_ar" required placeholder="مثال: اختيار عروض توريد المصعد الكهربائي" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1">التصنيف</label>
                            <select name="category" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                                <option value="engineering">هندسي وتنفيذي</option>
                                <option value="procurement">موردين ومشتريات</option>
                                <option value="financial">مالي ومحاسبي</option>
                                <option value="legal">قانوني وتراخيص</option>
                                <option value="general">شؤون الاتحاد</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1">الأولوية والحالة</label>
                            <div class="grid grid-cols-2 gap-2">
                                <select name="priority" class="min-h-[42px] px-2 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                                    <option value="normal">عادي</option>
                                    <option value="important">مهم</option>
                                    <option value="urgent">عاجل</option>
                                </select>
                                <select name="status" class="min-h-[42px] px-2 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                                    <option value="discussing">قيد التشاور</option>
                                    <option value="open">مفتوح</option>
                                    <option value="agreed">تم الاتفاق</option>
                                    <option value="resolved">تم الحل</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-extrabold mb-1">وصف التحدي أو الموقف *</label>
                            <textarea name="description_ar" rows="2" required class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1">الحل المقترح من إدارة مِلك (اختياري)</label>
                            <textarea name="proposed_solution_ar" rows="2" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></textarea>
                        </div>
                    </div>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-melk-emerald text-white font-black text-xs cursor-pointer">نشر في جروب الملاك</button>
                </form>
            </div>

            @forelse($union->issues as $issue)
                <div class="rounded-3xl bg-white border border-melk-sand/90 p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 text-[11px] font-black">
                                <span class="px-2.5 py-0.5 rounded-full bg-melk-sage text-melk-emerald">{{ $issue->categoryLabel('ar') }}</span>
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800">{{ $issue->statusLabel('ar') }}</span>
                                <span class="text-melk-muted">بواسطة: {{ $issue->authorMember?->name ?? ($issue->authorUser?->name ?? 'إدارة مِلك') }}</span>
                            </div>
                            <h4 class="mt-2 text-base font-black text-melk-emerald">{{ $issue->title_ar }}</h4>
                            <p class="mt-1 text-xs text-melk-ink/85 leading-relaxed">{{ $issue->description_ar }}</p>
                            @if($issue->proposed_solution_ar)
                                <div class="mt-2.5 p-3 rounded-xl bg-melk-sage/55 border border-melk-sage-border text-xs text-melk-emerald font-bold">
                                    الحل المقترح: {{ $issue->proposed_solution_ar }}
                                </div>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('admin.portal.unions.issues.update', [$union, $issue]) }}" class="flex items-center gap-2">
                            @csrf @method('PUT')
                            <input type="hidden" name="priority" value="{{ $issue->priority }}">
                            <select name="status" class="min-h-[38px] px-2.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                                <option value="open" @selected($issue->status === 'open')>مفتوح</option>
                                <option value="discussing" @selected($issue->status === 'discussing')>قيد التشاور</option>
                                <option value="agreed" @selected($issue->status === 'agreed')>تم الاتفاق</option>
                                <option value="resolved" @selected($issue->status === 'resolved')>تم الحل</option>
                            </select>
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">تحديث</button>
                        </form>
                    </div>

                    @if($issue->comments->isNotEmpty())
                        <div class="space-y-2 pt-3 border-t border-melk-cream">
                            @foreach($issue->comments as $c)
                                <div class="p-3 rounded-xl {{ $c->is_official_decision ? 'bg-melk-emerald text-white' : 'bg-melk-alabaster border border-melk-sand/70 text-melk-ink' }} text-xs">
                                    <div class="flex items-center justify-between font-black mb-1">
                                        <span>{{ $c->member?->name ?? ($c->user?->name . ' (إدارة مِلك)') }}</span>
                                        <span class="opacity-70 text-[10px]">{{ $c->created_at?->diffForHumans() }}</span>
                                    </div>
                                    <p class="leading-relaxed">{{ $c->body }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.portal.unions.issues.comments.store', [$union, $issue]) }}" class="flex flex-wrap items-center gap-2 pt-2">
                        @csrf
                        <input type="text" name="body" required placeholder="اكتب رد الإدارة أو القرار المتفق عليه..." class="flex-1 min-w-[220px] min-h-[40px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                        <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-melk-emerald">
                            <input type="checkbox" name="is_official_decision" value="1">
                            <span>قرار رسمي</span>
                        </label>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-melk-emerald text-white text-xs font-black cursor-pointer">إرسال الرد</button>
                    </form>
                </div>
            @empty
                <div class="rounded-3xl bg-white p-10 text-center border border-dashed border-melk-sand text-xs text-melk-muted font-bold">لا توجد موضوعات مفتوحة حالياً.</div>
            @endforelse
        </div>
    @endif

    {{-- ==================== TAB 5: UNION DOCUMENTS ==================== --}}
    @if($activeTab === 'documents')
        <div class="space-y-6">
            <div class="rounded-3xl bg-white p-6 border border-melk-sand/90 space-y-4">
                <h3 class="text-sm font-black text-melk-emerald">رفع مستند قانوني أو هندسي لأعضاء الاتحاد (ملفات محمية خاصّة)</h3>
                <form method="POST" action="{{ route('admin.portal.unions.documents.store', $union) }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
                    @csrf
                    <div>
                        <label class="block text-xs font-extrabold mb-1">اسم المستند *</label>
                        <input type="text" name="title_ar" required placeholder="عقد ملكية الأرض المسجل" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1">التصنيف *</label>
                        <select name="category" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                            <option value="contract">عقود وملكية الأرض</option>
                            <option value="permit">تراخيص البناء</option>
                            <option value="financial_report">تقرير مراقب الحسابات</option>
                            <option value="engineering">مستندات هندسية</option>
                            <option value="bylaws">لائحة اتحاد الملاك</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1">الملف (PDF / صورة) *</label>
                        <input type="file" name="document_file" required accept=".pdf,.jpg,.jpeg,.png,.webp" class="w-full text-xs">
                    </div>
                    <div>
                        <button type="submit" class="w-full min-h-[42px] rounded-xl bg-melk-emerald text-white font-black text-xs cursor-pointer">رفع المستند</button>
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse($union->documents as $doc)
                    <div class="rounded-2xl bg-white border border-melk-sand/90 p-4 flex items-start justify-between gap-3">
                        <div>
                            <span class="px-2.5 py-0.5 rounded-full bg-melk-sage text-melk-emerald text-[10px] font-black">{{ $doc->categoryLabel('ar') }}</span>
                            <p class="mt-2 text-sm font-black text-melk-ink">{{ $doc->title_ar }}</p>
                            <p class="text-[11px] text-melk-muted mt-0.5">{{ $doc->file_size_kb }} KB • {{ $doc->created_at?->format('Y-m-d') }}</p>
                        </div>
                        <div class="flex flex-col gap-1.5 text-xs">
                            <a href="{{ route('admin.portal.unions.documents.download', [$union, $doc]) }}" class="px-3 py-1.5 rounded-lg bg-melk-emerald text-white font-bold text-center">تحميل</a>
                            <form method="POST" action="{{ route('admin.portal.unions.documents.destroy', [$union, $doc]) }}" onsubmit="return confirm('حذف المستند؟')">
                                @csrf @method('DELETE')
                                <button type="submit" class="w-full px-3 py-1 rounded-lg bg-rose-50 text-rose-700 font-bold cursor-pointer">حذف</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="sm:col-span-2 lg:col-span-3 rounded-3xl bg-white p-10 text-center border border-dashed border-melk-sand text-xs text-melk-muted font-bold">لا توجد مستندات مرفوعة لهذا الاتحاد بعد.</div>
                @endforelse
            </div>
        </div>
    @endif

    {{-- ==================== TAB 6: UNION & BANK SETTINGS ==================== --}}
    @if($activeTab === 'overview')
        <form method="POST" action="{{ route('admin.portal.unions.update', $union) }}" class="rounded-3xl bg-white p-6 border border-melk-sand/90 space-y-4">
            @csrf @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="block text-xs font-extrabold mb-1">اسم الاتحاد (عربي) *</label><input type="text" name="union_name_ar" required value="{{ $union->union_name_ar }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1">Union Name (EN)</label><input type="text" dir="ltr" name="union_name_en" value="{{ $union->union_name_en }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1">اسم البنك</label><input type="text" name="bank_name" value="{{ $union->bank_name }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1">رقم الحساب (مقنّع)</label><input type="text" dir="ltr" name="bank_account_masked" value="{{ $union->bank_account_masked }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1">مراقب الحسابات</label><input type="text" name="auditor_name" value="{{ $union->auditor_name }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1">إجمالي رصيد المشروع (ج.م) *</label><input type="number" name="total_pool_egp" required value="{{ $union->total_pool_egp }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div><label class="block text-xs font-extrabold mb-1">عدد الشركاء المستهدف *</label><input type="number" name="target_members_count" required value="{{ $union->target_members_count }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-xs font-extrabold mb-1">نسبة الإشراف (%)</label><input type="number" step="0.5" name="supervision_fee_percent" value="{{ $union->supervision_fee_percent }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                    <div><label class="block text-xs font-extrabold mb-1">الشرط الجزائي (%)</label><input type="number" step="0.5" name="withdrawal_penalty_percent" value="{{ $union->withdrawal_penalty_percent }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
                </div>
                <div><label class="block text-xs font-extrabold mb-1">رابط جروب واتساب</label><input type="url" dir="ltr" name="whatsapp_group_url" value="{{ $union->whatsapp_group_url }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs"></div>
                <div><label class="block text-xs font-extrabold mb-1">لوكيشن الموقع (Google Maps)</label><input type="url" dir="ltr" name="site_location_url" value="{{ $union->site_location_url }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs"></div>
            </div>
            <div>
                <label class="block text-xs font-extrabold mb-1">ملاحظات الحوكمة والتعاقد (تظهر للشركاء)</label>
                <textarea name="governance_notes_ar" rows="3" class="w-full p-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">{{ $union->governance_notes_ar }}</textarea>
            </div>
            <div class="flex items-center justify-between pt-2">
                <label class="inline-flex items-center gap-2 text-xs font-extrabold text-melk-emerald cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" @checked($union->is_active)>
                    <span>تفعيل اتحاد الملاك في البوابة</span>
                </label>
                <button type="submit" class="min-h-[46px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm cursor-pointer">حفظ الإعدادات</button>
            </div>
        </form>
    @endif
</div>
@endsection
