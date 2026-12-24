@extends('admin.layouts.admin')

@section('title', 'حسابات الملاك (بوابة الشفافية)')
@section('page_title', 'إدارة حسابات الملاك والشركاء في بوابة الشفافية')

@section('header_actions')
    <a href="{{ route('admin.portal.unions.index') }}" class="px-4 py-2 rounded-xl bg-melk-sage text-melk-emerald text-xs font-extrabold hover:bg-melk-emerald hover:text-white transition">
        اتحادات المشاريع
    </a>
    <a href="{{ route('portal.login') }}" target="_blank" class="px-4 py-2 rounded-xl bg-melk-emerald text-white text-xs font-extrabold hover:bg-melk-emerald-dark transition">
        فتح بوابة الملاك
    </a>
@endsection

@section('content')
<div class="space-y-6">
    @include('admin.portal._credentials_banner')

    {{-- Manual Owner Creation Card (Issued Manually After Contract Signing) --}}
    <div class="rounded-3xl bg-white border border-melk-sand/90 p-6 space-y-4">
        <div class="border-b border-melk-cream pb-3">
            <h2 class="text-base font-black text-melk-emerald">إنشاء حساب مالك جديد يدوياً (بعد التعاقد الرسمي)</h2>
            <p class="text-xs text-melk-muted mt-0.5">يُصدر كلمة مرور مؤقتة آمنة، ويجهز لك زرار الإرسال عبر واتساب والإيميل فوراً بضغطة زر.</p>
        </div>

        <form method="POST" action="{{ route('admin.portal.members.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-extrabold mb-1.5">اسم المالك بالكامل *</label>
                    <input type="text" name="name" required value="{{ old('name') }}" placeholder="د. مصطفى ..." class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                </div>
                <div>
                    <label class="block text-xs font-extrabold mb-1.5">رقم الموبايل / واتساب *</label>
                    <input type="text" dir="ltr" name="phone" required value="{{ old('phone') }}" placeholder="010xxxxxxxx" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                </div>
                <div>
                    <label class="block text-xs font-extrabold mb-1.5">البريد الإلكتروني (لإرسال البيانات تلقائياً)</label>
                    <input type="email" dir="ltr" name="email" value="{{ old('email') }}" placeholder="owner@example.com" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                </div>
                <div>
                    <label class="block text-xs font-extrabold mb-1.5">كلمة مرور (اتركها فارغة للتوليد التلقائي)</label>
                    <input type="text" dir="ltr" name="password" placeholder="توليد تلقائي آمن" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 pt-2 border-t border-melk-cream">
                <div class="lg:col-span-2">
                    <label class="block text-xs font-extrabold mb-1.5">ربط بجروب اتحاد مشروع (اختياري الآن)</label>
                    <select name="project_union_id" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        <option value="">بدون ربط الآن</option>
                        @foreach($unions as $u)
                            <option value="{{ $u->id }}">{{ $u->union_name_ar }} ({{ $u->project?->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-extrabold mb-1.5">الوحدة المخصصة</label>
                    <input type="text" name="unit_label" placeholder="شقة 201 — الدور الثاني" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                </div>
                <div>
                    <label class="block text-xs font-extrabold mb-1.5">إجمالي حصة المالك (ج.م)</label>
                    <input type="number" name="total_share_egp" min="0" placeholder="1350000" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                </div>
                <div>
                    <label class="block text-xs font-extrabold mb-1.5">لغة البوابة المفضلة</label>
                    <select name="preferred_locale" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        <option value="ar">العربية</option>
                        <option value="en">English</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <label class="inline-flex items-center gap-2 text-xs font-extrabold text-melk-emerald cursor-pointer">
                    <input type="checkbox" name="send_welcome_email" value="1" checked>
                    <span>إرسال بيانات الدخول تلقائياً إلى البريد الإلكتروني للمالك (إن وُجد)</span>
                </label>
                <button type="submit" class="min-h-[46px] px-7 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark cursor-pointer">
                    إنشاء الحساب وإصدار بيانات الدخول
                </button>
            </div>
        </form>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" class="rounded-2xl bg-white p-4 border border-melk-sand/90 flex flex-wrap items-center gap-3">
        <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="ابحث بالاسم، الإيميل، أو رقم الموبايل..." class="flex-1 min-w-[220px] min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
        <select name="status" class="min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm min-w-[160px]">
            <option value="">كل الحالات</option>
            <option value="active" @selected($filters['status'] === 'active')>حسابات نشطة</option>
            <option value="inactive" @selected($filters['status'] === 'inactive')>حسابات موقوفة</option>
        </select>
        <button type="submit" class="min-h-[42px] px-5 rounded-xl bg-melk-emerald text-white font-extrabold text-xs cursor-pointer">بحث</button>
    </form>

    {{-- Members Directory --}}
    <div class="rounded-3xl bg-white border border-melk-sand/90 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm">
                <thead class="bg-melk-alabaster border-b border-melk-sand text-xs font-black text-melk-muted">
                    <tr>
                        <th class="px-5 py-3.5">المالك</th>
                        <th class="px-4 py-3.5">التواصل</th>
                        <th class="px-4 py-3.5">المشاريع والوحدات</th>
                        <th class="px-4 py-3.5">آخر دخول</th>
                        <th class="px-4 py-3.5">الحالة</th>
                        <th class="px-5 py-3.5 text-left">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-melk-cream">
                    @forelse($members as $member)
                        <tr class="hover:bg-melk-alabaster/60 transition">
                            <td class="px-5 py-4">
                                <p class="font-black text-melk-ink">{{ $member->name }}</p>
                                @if($member->lead)
                                    <a href="{{ route('admin.leads.show', $member->lead_id) }}" class="text-[11px] font-bold text-melk-emerald hover:underline">ملف CRM الأصلي #{{ $member->lead_id }}</a>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-xs">
                                <p class="font-bold text-melk-ink tabular-nums" dir="ltr">{{ $member->phone }}</p>
                                <p class="text-melk-muted" dir="ltr">{{ $member->email ?: '—' }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse($member->memberships as $ms)
                                        <a href="{{ route('admin.portal.unions.show', ['union' => $ms->project_union_id, 'tab' => 'members']) }}" class="px-2.5 py-1 rounded-lg bg-melk-sage text-melk-emerald text-[11px] font-extrabold hover:bg-melk-emerald hover:text-white transition">
                                            {{ $ms->union?->union_name_ar }} — {{ $ms->unit_label }}
                                        </a>
                                    @empty
                                        <span class="text-xs text-melk-muted">غير مربوط بمشروع بعد</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-4 text-xs text-melk-muted tabular-nums">
                                {{ $member->last_login_at ? $member->last_login_at->diffForHumans() : 'لم يدخل بعد' }}
                            </td>
                            <td class="px-4 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-black {{ $member->is_active ? 'bg-melk-pistachio text-melk-emerald' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $member->is_active ? 'نشط' : 'موقوف' }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <form method="POST" action="{{ route('admin.portal.members.reset-password', $member) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-melk-sage text-melk-emerald hover:bg-melk-emerald hover:text-white text-[11px] font-extrabold transition cursor-pointer">
                                            إصدار باسورد وإرسال
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.portal.members.update', $member) }}">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="name" value="{{ $member->name }}">
                                        <input type="hidden" name="phone" value="{{ $member->phone }}">
                                        <input type="hidden" name="email" value="{{ $member->email }}">
                                        <input type="hidden" name="preferred_locale" value="{{ $member->preferred_locale }}">
                                        <input type="hidden" name="is_active" value="{{ $member->is_active ? '0' : '1' }}">
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-melk-cream hover:bg-melk-sand text-melk-ink text-[11px] font-bold transition cursor-pointer">
                                            {{ $member->is_active ? 'إيقاف' : 'تفعيل' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-melk-muted font-bold">
                                لا توجد حسابات ملاك مسجلة حالياً.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($members->hasPages())
            <div class="p-4 border-t border-melk-cream">{{ $members->links() }}</div>
        @endif
    </div>
</div>
@endsection
