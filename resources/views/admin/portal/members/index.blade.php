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
<div
    x-data="{
        createOpen: {{ $errors->any() && old('_form_mode') === 'create' ? 'true' : 'false' }},
        editModalOpen: false,
        blockModalOpen: false,
        showEditPassword: false,
        editAction: '',
        editForm: {
            id: null,
            name: '',
            phone: '',
            email: '',
            national_id_masked: '',
            preferred_locale: 'ar',
            is_active: true,
            deactivation_reason: '',
            password: '',
            must_change_password: false,
            send_credentials_email: true,
        },
        blockAction: '',
        blockTarget: { name: '', email: '', phone: '' },
        blockReason: '',
        openEdit(member, url) {
            this.editAction = url;
            this.editForm = {
                id: member.id,
                name: member.name || '',
                phone: member.phone || '',
                email: member.email || '',
                national_id_masked: member.national_id_masked || '',
                preferred_locale: member.preferred_locale || 'ar',
                is_active: Boolean(member.is_active),
                deactivation_reason: member.deactivation_reason || '',
                password: '',
                must_change_password: false,
                send_credentials_email: Boolean(member.email),
            };
            this.showEditPassword = false;
            this.editModalOpen = true;
        },
        openBlock(member, url) {
            this.blockAction = url;
            this.blockTarget = {
                name: member.name || '',
                email: member.email || '',
                phone: member.phone || '',
            };
            this.blockReason = member.deactivation_reason || '';
            this.blockModalOpen = true;
        },
        generatePassword() {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
            let part = '';
            for (let i = 0; i < 4; i++) part += chars.charAt(Math.floor(Math.random() * chars.length));
            const digits = Math.floor(100 + Math.random() * 900);
            this.editForm.password = 'Melk-' + part + digits;
            this.showEditPassword = true;
        },
        confirmArchive(formEl, name) {
            if (window.MelkSwal) {
                window.MelkSwal.confirm(
                    'أرشفة وإخفاء حساب المالك؟',
                    'سيتم إيقاف حساب (' + name + ') وإخفاؤه من قائمة الملاك النشطين (للعميل المنسحب نهائياً)، مع الاحتفاظ بسجلاته المالية في الأرشيف. أما لو أردت إيقافه مؤقتاً مع إبقائه ظاهراً فاستخدم زر «إيقاف / حظر».',
                    { confirmText: 'نعم، أرشفة الحساب', cancelText: 'إلغاء' }
                ).then((res) => { if (res.isConfirmed) formEl.submit(); });
            } else if (confirm('أرشفة وإيقاف حساب المالك؟')) {
                formEl.submit();
            }
        },
        confirmResetPassword(formEl, name) {
            if (window.MelkSwal) {
                window.MelkSwal.confirm(
                    'إصدار كلمة مرور جديدة للمالك؟',
                    'سيتم استبدال كلمة مرور (' + name + ') بكلمة مرور مؤقتة جديدة فوراً، وستظهر لك نافذة فيها الباسورد الجديد وزرار إرسال مباشر عبر واتساب.',
                    { confirmText: 'نعم، إصدار باسورد جديد', cancelText: 'إلغاء' }
                ).then((res) => { if (res.isConfirmed) formEl.submit(); });
            } else if (confirm('إصدار كلمة مرور جديدة للمالك؟')) {
                formEl.submit();
            }
        }
    }"
    @keydown.escape.window="editModalOpen = false; blockModalOpen = false"
    class="space-y-6"
>
    @include('admin.portal._credentials_banner')

    {{-- Collapsible Executive Manual Owner Creation Card --}}
    <div class="rounded-3xl bg-white border border-melk-sand/90 overflow-hidden shadow-xs">
        <button
            type="button"
            @click="createOpen = !createOpen"
            class="w-full px-6 py-4 flex items-center justify-between gap-4 hover:bg-melk-alabaster/70 transition cursor-pointer text-start"
        >
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-2xl bg-melk-emerald text-melk-pistachio flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z"/></svg>
                </div>
                <div class="min-w-0">
                    <h2 class="text-base font-black text-melk-emerald">إنشاء حساب مالك جديد يدوياً (بعد التعاقد الرسمي)</h2>
                    <p class="text-xs text-melk-muted mt-0.5">يُصدر كلمة مرور آمنة ويجهز زرار الإرسال عبر واتساب والبريد الإلكتروني فوراً بضغطة زر.</p>
                </div>
            </div>
            <span class="px-3.5 py-2 rounded-xl bg-melk-sage text-melk-emerald text-xs font-black shrink-0 inline-flex items-center gap-1.5">
                <span x-text="createOpen ? 'إغلاق النموذج' : '+ إضافة مالك جديد'"></span>
            </span>
        </button>

        <div x-show="createOpen" x-cloak x-transition class="px-6 pb-6 pt-4 border-t border-melk-cream">
            <form method="POST" action="{{ route('admin.portal.members.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_form_mode" value="create">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">اسم المالك بالكامل *</label>
                        <input type="text" name="name" required value="{{ old('name') }}" placeholder="د. مصطفى ..." class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">رقم الموبايل / واتساب *</label>
                        <input type="text" dir="ltr" name="phone" required value="{{ old('phone') }}" placeholder="010xxxxxxxx" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm text-left">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">البريد الإلكتروني (اسم المستخدم)</label>
                        <input type="email" dir="ltr" name="email" value="{{ old('email') }}" placeholder="owner@example.com" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm text-left">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">كلمة المرور (فارغة = توليد تلقائي)</label>
                        <input type="text" dir="ltr" name="password" placeholder="توليد تلقائي آمن" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm text-left">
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
                    <button type="submit" class="min-h-[44px] px-7 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark cursor-pointer">
                        إنشاء الحساب وإصدار بيانات الدخول
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modern Segmented Pill Filter + Search Bar --}}
    <div class="rounded-3xl bg-white p-4 border border-melk-sand/90 flex flex-col lg:flex-row lg:items-center justify-between gap-3 shadow-xs">
        <div class="inline-flex items-center p-1 rounded-2xl bg-[#F1F3EC] border border-melk-sand/70 self-start">
            <a
                href="{{ route('admin.portal.members.index', array_filter(['q' => $filters['q']])) }}"
                class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition inline-flex items-center gap-1.5 {{ $filters['status'] === '' ? 'bg-melk-emerald text-white shadow-xs' : 'text-melk-ink/80 hover:text-melk-emerald' }}"
            >
                <span>الكل</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black tabular-nums {{ $filters['status'] === '' ? 'bg-white/20 text-white' : 'bg-white text-melk-emerald' }}">{{ $counts['all'] ?? $members->total() }}</span>
            </a>
            <a
                href="{{ route('admin.portal.members.index', array_filter(['q' => $filters['q'], 'status' => 'active'])) }}"
                class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition inline-flex items-center gap-1.5 {{ $filters['status'] === 'active' ? 'bg-melk-emerald text-white shadow-xs' : 'text-melk-ink/80 hover:text-melk-emerald' }}"
            >
                <span>حسابات نشطة</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black tabular-nums {{ $filters['status'] === 'active' ? 'bg-white/20 text-white' : 'bg-melk-pistachio text-melk-emerald' }}">{{ $counts['active'] ?? 0 }}</span>
            </a>
            <a
                href="{{ route('admin.portal.members.index', array_filter(['q' => $filters['q'], 'status' => 'inactive'])) }}"
                class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition inline-flex items-center gap-1.5 {{ $filters['status'] === 'inactive' ? 'bg-melk-emerald text-white shadow-xs' : 'text-melk-ink/80 hover:text-melk-emerald' }}"
            >
                <span>موقوف / محظور</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black tabular-nums {{ $filters['status'] === 'inactive' ? 'bg-white/20 text-white' : 'bg-rose-100 text-rose-700' }}">{{ $counts['inactive'] ?? 0 }}</span>
            </a>
        </div>

        <form method="GET" action="{{ route('admin.portal.members.index') }}" class="flex flex-1 lg:max-w-md items-center gap-2">
            @if($filters['status'] !== '')
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
            @endif
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="ابحث بالاسم، الإيميل، الموبايل، أو سبب الإيقاف..." class="flex-1 min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm">
            <button type="submit" class="min-h-[42px] px-5 rounded-xl bg-melk-emerald text-white font-extrabold text-xs cursor-pointer shrink-0">بحث</button>
            @if($filters['q'] !== '')
                <a href="{{ route('admin.portal.members.index', array_filter(['status' => $filters['status']])) }}" class="min-h-[42px] px-3 rounded-xl bg-melk-cream text-melk-ink text-xs font-bold inline-flex items-center shrink-0">مسح</a>
            @endif
        </form>
    </div>

    {{-- Flagship Members Directory --}}
    <div class="rounded-3xl bg-white border border-melk-sand/90 overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm">
                <thead class="bg-melk-alabaster border-b border-melk-sand text-xs font-black text-melk-muted">
                    <tr>
                        <th class="px-5 py-3.5">المالك</th>
                        <th class="px-4 py-3.5">بيانات الدخول والتواصل</th>
                        <th class="px-4 py-3.5">المشاريع والوحدات</th>
                        <th class="px-4 py-3.5">الحالة / سبب الحظر</th>
                        <th class="px-5 py-3.5 text-left">التحكم الكامل</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-melk-cream">
                    @forelse($members as $member)
                        @php
                            $memberJson = [
                                'id' => $member->id,
                                'name' => $member->name,
                                'phone' => $member->phone,
                                'email' => $member->email,
                                'national_id_masked' => $member->national_id_masked,
                                'preferred_locale' => $member->preferred_locale ?: 'ar',
                                'is_active' => (bool) $member->is_active,
                                'deactivation_reason' => $member->deactivation_reason,
                            ];
                        @endphp
                        <tr class="hover:bg-melk-alabaster/60 transition {{ ! $member->is_active ? 'bg-rose-50/25' : '' }}">
                            <td class="px-5 py-4 align-top">
                                <div class="flex items-start gap-2.5">
                                    <div class="w-9 h-9 rounded-xl flex items-center justify-center font-black text-xs shrink-0 {{ $member->is_active ? 'bg-melk-sage text-melk-emerald' : 'bg-rose-100 text-rose-700' }}">
                                        {{ $member->initials() }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-black text-melk-ink">{{ $member->name }}</p>
                                        <div class="mt-0.5 flex flex-wrap items-center gap-2 text-[11px] text-melk-muted">
                                            <span>{{ $member->last_login_at ? 'آخر دخول: '.$member->last_login_at->diffForHumans() : 'لم يدخل بعد' }}</span>
                                            @if($member->lead)
                                                <span>•</span>
                                                <a href="{{ route('admin.leads.show', $member->lead_id) }}" class="font-bold text-melk-emerald hover:underline">ملف CRM #{{ $member->lead_id }}</a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-xs align-top space-y-0.5">
                                <p class="font-bold text-melk-ink tabular-nums" dir="ltr">{{ $member->phone }}</p>
                                <p class="text-melk-muted font-semibold" dir="ltr">{{ $member->email ?: 'بدون بريد إلكتروني' }}</p>
                                @if($member->national_id_masked)
                                    <p class="text-[11px] text-melk-muted/80" dir="ltr">ID: {{ $member->national_id_masked }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-4 align-top">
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
                            <td class="px-4 py-4 align-top max-w-[260px]">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-black {{ $member->is_active ? 'bg-melk-pistachio text-melk-emerald' : 'bg-rose-100 text-rose-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $member->is_active ? 'bg-melk-emerald' : 'bg-rose-600' }}"></span>
                                    {{ $member->is_active ? 'نشط' : 'موقوف / محظور' }}
                                </span>
                                @if(! $member->is_active)
                                    <div class="mt-2 rounded-xl bg-rose-50/90 border border-rose-200/80 px-2.5 py-2 text-[11px] leading-relaxed">
                                        <p class="font-extrabold text-rose-800">
                                            {{ $member->deactivation_reason ?: 'تم الإيقاف بواسطة الإدارة بدون تعليق إضافي.' }}
                                        </p>
                                        @if($member->deactivated_at || $member->deactivator)
                                            <p class="mt-1 text-[10px] text-rose-600/90 font-semibold">
                                                @if($member->deactivator) بواسطة: {{ $member->deactivator->name }} @endif
                                                @if($member->deactivated_at) • {{ $member->deactivated_at->format('Y-m-d H:i') }} @endif
                                            </p>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-4 align-top">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    {{-- Full Edit (Name, Email/Username, Phone, Direct Password, Status & Comment) --}}
                                    <button
                                        type="button"
                                        @click="openEdit({{ \Illuminate\Support\Js::from($memberJson) }}, {{ \Illuminate\Support\Js::from(route('admin.portal.members.update', $member)) }})"
                                        class="px-3 py-1.5 rounded-xl bg-melk-emerald text-white hover:bg-melk-emerald-dark text-[11px] font-extrabold transition cursor-pointer"
                                    >
                                        تعديل / باسورد
                                    </button>

                                    {{-- Block with Comment OR Reactivate --}}
                                    @if($member->is_active)
                                        <button
                                            type="button"
                                            @click="openBlock({{ \Illuminate\Support\Js::from($memberJson) }}, {{ \Illuminate\Support\Js::from(route('admin.portal.members.toggle-status', $member)) }})"
                                            class="px-3 py-1.5 rounded-xl bg-rose-50 text-rose-700 hover:bg-rose-600 hover:text-white border border-rose-200/80 text-[11px] font-extrabold transition cursor-pointer"
                                        >
                                            إيقاف / حظر
                                        </button>
                                    @else
                                        <form method="POST" action="{{ route('admin.portal.members.toggle-status', $member) }}" class="inline">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="is_active" value="1">
                                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-melk-pistachio text-melk-emerald hover:bg-melk-emerald hover:text-white text-[11px] font-black transition cursor-pointer">
                                                تفعيل الحساب
                                            </button>
                                        </form>
                                    @endif

                                    {{-- 1-Click Auto Password Reset + WhatsApp/Email --}}
                                    <form method="POST" action="{{ route('admin.portal.members.reset-password', $member) }}" @submit.prevent="confirmResetPassword($el, @js($member->name))" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-melk-sage text-melk-emerald hover:bg-melk-emerald hover:text-white text-[11px] font-extrabold transition cursor-pointer" title="توليد كلمة مرور جديدة وفتح نافذة تسليمها عبر واتساب">
                                            باسورد + واتساب
                                        </button>
                                    </form>

                                    {{-- Soft Archive --}}
                                    <form method="POST" action="{{ route('admin.portal.members.destroy', $member) }}" @submit.prevent="confirmArchive($el, @js($member->name))" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-melk-cream hover:bg-rose-100 text-melk-muted hover:text-rose-700 text-[11px] font-bold transition cursor-pointer" title="أرشفة الحساب">
                                            أرشفة
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-melk-muted font-bold">
                                لا توجد حسابات ملاك مطابقة للبحث حالياً.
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

    {{-- ==================== MODAL 1: FULL OWNER EDIT & CREDENTIALS MODAL (Compact, Zero Ugly Scrollbar) ==================== --}}
    <div
        x-show="editModalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-black/55 backdrop-blur-xs"
        @click.self="editModalOpen = false"
    >
        <div class="w-full max-w-3xl rounded-3xl bg-white border border-melk-sand shadow-2xl overflow-hidden max-h-[94vh] flex flex-col">
            <div class="px-5 py-3.5 bg-melk-emerald text-white flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <h3 class="text-sm sm:text-base font-black shrink-0">تعديل حساب المالك وبيانات الدخول</h3>
                    <span class="text-xs text-melk-pistachio/90 truncate hidden sm:inline" x-text="'— ' + editForm.name"></span>
                </div>
                <button type="button" @click="editModalOpen = false" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center cursor-pointer shrink-0" aria-label="إغلاق">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form method="POST" :action="editAction" class="p-4 sm:p-5 space-y-3 overflow-y-auto melk-clean-scroll">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-extrabold mb-1">اسم المالك بالكامل *</label>
                        <input type="text" name="name" required x-model="editForm.name" class="w-full min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm font-semibold">
                    </div>
                    <div>
                        <label class="block text-[11px] font-extrabold mb-1">رقم الموبايل (دخول + واتساب) *</label>
                        <input type="text" dir="ltr" name="phone" required x-model="editForm.phone" class="w-full min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm font-semibold text-left">
                    </div>
                    <div>
                        <label class="block text-[11px] font-extrabold mb-1">البريد الإلكتروني (اسم المستخدم)</label>
                        <input type="email" dir="ltr" name="email" x-model="editForm.email" placeholder="owner@example.com" class="w-full min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm font-semibold text-left">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-extrabold mb-1">لغة البوابة المفضلة</label>
                        <select name="preferred_locale" x-model="editForm.preferred_locale" class="w-full min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-bold">
                            <option value="ar">العربية</option>
                            <option value="en">English</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-extrabold mb-1">الرقم القومي (اختياري / مقنّع)</label>
                        <input type="text" dir="ltr" name="national_id_masked" x-model="editForm.national_id_masked" placeholder="298•••••••••••" class="w-full min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm text-left">
                    </div>
                </div>

                {{-- Direct Password Override Box --}}
                <div class="rounded-2xl bg-melk-sage/55 border border-melk-sage-border p-3.5 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="text-xs font-black text-melk-emerald">تعيين كلمة مرور جديدة مباشرة (اختياري)</label>
                        <button type="button" @click="generatePassword()" class="px-3 py-1 rounded-lg bg-melk-emerald text-white text-[11px] font-extrabold hover:bg-melk-emerald-dark transition cursor-pointer">
                            توليد كلمة مرور قوية
                        </button>
                    </div>
                    <div class="relative">
                        <input
                            :type="showEditPassword ? 'text' : 'password'"
                            dir="ltr"
                            name="password"
                            x-model="editForm.password"
                            autocomplete="new-password"
                            placeholder="اتركه فارغاً للإبقاء على كلمة المرور الحالية"
                            class="w-full min-h-[38px] px-3 pe-10 rounded-xl border border-melk-sand bg-white text-sm text-left outline-none focus:border-melk-emerald"
                        >
                        <button type="button" @click="showEditPassword = !showEditPassword" class="absolute inset-y-0 end-0 px-3 text-melk-muted hover:text-melk-emerald cursor-pointer" aria-label="إظهار">
                            <svg x-show="!showEditPassword" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            <svg x-show="showEditPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                    <div x-show="editForm.password.length > 0" x-cloak class="flex flex-wrap gap-4 pt-1">
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-melk-ink cursor-pointer">
                            <input type="checkbox" name="must_change_password" value="1" x-model="editForm.must_change_password">
                            <span>إلزام المالك بتغيير كلمة المرور عند الدخول القادم</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-melk-emerald cursor-pointer">
                            <input type="checkbox" name="send_credentials_email" value="1" x-model="editForm.send_credentials_email">
                            <span>إرسال البيانات الجديدة بالإيميل (إن وُجد)</span>
                        </label>
                    </div>
                </div>

                {{-- Account Activation + Block Reason Box --}}
                <div class="rounded-2xl border p-3.5 space-y-2.5" :class="editForm.is_active ? 'bg-melk-alabaster border-melk-sand' : 'bg-rose-50/70 border-rose-200'">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-black" :class="editForm.is_active ? 'text-melk-emerald' : 'text-rose-700'">حالة الحساب في بوابة الملاك</p>
                            <p class="text-[11px] text-melk-muted">عند إيقاف الحساب يُمنع المالك فوراً من الدخول أو عرض بيانات المشروع.</p>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs font-black cursor-pointer shrink-0">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="editForm.is_active" class="w-4 h-4 accent-melk-emerald">
                            <span x-text="editForm.is_active ? 'حساب نشط' : 'حساب موقوف / محظور'"></span>
                        </label>
                    </div>

                    <div x-show="!editForm.is_active" x-cloak x-transition>
                        <label class="block text-[11px] font-extrabold text-rose-800 mb-1">تعليق / سبب الإيقاف (داخلي للإدارة فقط)</label>
                        <textarea name="deactivation_reason" rows="2" x-model="editForm.deactivation_reason" placeholder="اكتب سبب إيقاف أو حظر حساب المالك..." class="w-full px-3 py-2 rounded-xl border border-rose-200 bg-white text-sm outline-none focus:border-rose-400"></textarea>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-melk-cream">
                    <button type="button" @click="editModalOpen = false" class="min-h-[40px] px-5 rounded-xl bg-melk-cream text-melk-ink text-xs font-extrabold cursor-pointer">إلغاء</button>
                    <button type="submit" class="min-h-[40px] px-7 rounded-xl bg-melk-emerald hover:bg-melk-emerald-dark text-white text-xs font-black cursor-pointer">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ==================== MODAL 2: BLOCK / DEACTIVATE OWNER WITH COMMENT ==================== --}}
    <div
        x-show="blockModalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/55 backdrop-blur-xs"
        @click.self="blockModalOpen = false"
    >
        <div class="w-full max-w-lg rounded-3xl bg-white border border-rose-200 shadow-2xl overflow-hidden">
            <div class="px-6 py-4 bg-gradient-to-l from-rose-700 to-rose-800 text-white flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                    </div>
                    <div>
                        <h3 class="text-base font-black">إيقاف وحظر حساب المالك</h3>
                        <p class="text-xs text-rose-100 mt-0.5" x-text="blockTarget.name"></p>
                    </div>
                </div>
                <button type="button" @click="blockModalOpen = false" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center cursor-pointer" aria-label="إغلاق">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form method="POST" :action="blockAction" class="p-6 space-y-4">
                @csrf
                @method('PATCH')
                <input type="hidden" name="is_active" value="0">

                <div class="rounded-2xl bg-rose-50 border border-rose-200/80 p-3.5 text-xs text-rose-900 leading-relaxed">
                    سيتم <strong>منع المالك فوراً</strong> من تسجيل الدخول أو تصفح بوابة الملاك، مع الاحتفاظ بجميع دفعاته وسجلاته. يمكنك إعادة تفعيل الحساب في أي وقت بضغطة زر.
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-melk-ink mb-2">اختر سبباً سريعاً أو اكتب تعليقك:</label>
                    <div class="flex flex-wrap gap-1.5 mb-2.5">
                        @foreach(['تأخر في سداد الأقساط المستحقة', 'طلب انسحاب من اتحاد الملاك', 'مراجعة إدارية / قانونية مؤقتة', 'تحديث بيانات التعاقد'] as $preset)
                            <button
                                type="button"
                                @click="blockReason = @js($preset)"
                                class="px-2.5 py-1 rounded-full bg-melk-cream hover:bg-melk-sage text-melk-ink hover:text-melk-emerald text-[11px] font-bold transition cursor-pointer"
                            >
                                + {{ $preset }}
                            </button>
                        @endforeach
                    </div>
                    <textarea
                        name="deactivation_reason"
                        rows="3"
                        x-model="blockReason"
                        placeholder="اكتب تعليق / سبب الإيقاف (يظهر للإدارة فقط ويوثق في سجل النشاط)..."
                        class="w-full px-3.5 py-2.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-rose-400 outline-none text-sm"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-melk-cream">
                    <button type="button" @click="blockModalOpen = false" class="min-h-[42px] px-5 rounded-xl bg-melk-cream text-melk-ink text-xs font-extrabold cursor-pointer">إلغاء</button>
                    <button type="submit" class="min-h-[42px] px-6 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black cursor-pointer">تأكيد إيقاف وحظر الحساب</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
