@extends('admin.layouts.admin')

@section('title', 'الفريق والأدوار والصلاحيات')
@section('page_title', 'إدارة الفريق والأدوار ومصفوفة الصلاحيات (RBAC)')

@section('header_actions')
    <a href="{{ route('admin.profile.edit') }}" class="px-4 py-2 rounded-xl bg-melk-emerald text-white hover:bg-melk-emerald-dark text-xs font-extrabold transition inline-flex items-center gap-1.5 shadow-xs">
        <svg class="w-4 h-4 text-melk-pistachio" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z"/></svg>
        <span>تعديل بيانات حسابي (الإيميل وكلمة المرور)</span>
    </a>
@endsection

@section('content')
<div
    x-data="{
        activeTab: @js($activeTab ?? 'users'),
        editModalOpen: false,
        showEditPassword: false,
        showExtraPerms: false,
        editAction: '',
        editForm: {
            id: null,
            name: '',
            email: '',
            phone: '',
            role: '',
            is_active: true,
            password: '',
            direct_permissions: [],
        },
        switchTab(tab) {
            this.activeTab = tab;
            try {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tab);
                window.history.replaceState({}, '', url.toString());
            } catch (e) {}
        },
        openEdit(user, url) {
            this.editAction = url;
            this.editForm = {
                id: user.id,
                name: user.name || '',
                email: user.email || '',
                phone: user.phone || '',
                role: user.role || '',
                is_active: Boolean(user.is_active),
                password: '',
                direct_permissions: Array.isArray(user.direct_permissions) ? [...user.direct_permissions] : [],
            };
            this.showEditPassword = false;
            this.showExtraPerms = this.editForm.direct_permissions.length > 0;
            this.editModalOpen = true;
        },
        toggleDirectPerm(perm) {
            const idx = this.editForm.direct_permissions.indexOf(perm);
            if (idx === -1) this.editForm.direct_permissions.push(perm);
            else this.editForm.direct_permissions.splice(idx, 1);
        },
        confirmDelete(formEl, name) {
            if (window.MelkSwal) {
                window.MelkSwal.confirm(
                    'حذف حساب عضو الفريق؟',
                    'سيتم حذف حساب (' + name + ') وإنهاء جميع جلساته فوراً.',
                    { confirmText: 'نعم، حذف الحساب', cancelText: 'إلغاء' }
                ).then((res) => { if (res.isConfirmed) formEl.submit(); });
            } else if (confirm('حذف هذا الحساب؟')) {
                formEl.submit();
            }
        }
    }"
    @keydown.escape.window="editModalOpen = false"
    class="space-y-6"
>
    {{-- Top Flagship Segmented View Switcher: Team Members vs. Roles & Permissions Matrix --}}
    <div class="rounded-3xl bg-white p-2.5 border border-melk-sand/90 inline-flex flex-wrap items-center gap-1.5 shadow-xs">
        <button
            type="button"
            @click="switchTab('users')"
            class="px-5 py-2.5 rounded-2xl text-xs sm:text-sm font-black transition cursor-pointer inline-flex items-center gap-2"
            :class="activeTab === 'users' ? 'bg-melk-emerald text-white shadow-sm' : 'text-melk-ink/80 hover:bg-melk-alabaster hover:text-melk-emerald'"
        >
            <span>أعضاء الفريق</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-black tabular-nums" :class="activeTab === 'users' ? 'bg-white/20 text-white' : 'bg-melk-sage text-melk-emerald'">{{ $counts['all'] ?? $users->count() }}</span>
        </button>
        <button
            type="button"
            @click="switchTab('roles')"
            class="px-5 py-2.5 rounded-2xl text-xs sm:text-sm font-black transition cursor-pointer inline-flex items-center gap-2"
            :class="activeTab === 'roles' ? 'bg-melk-emerald text-white shadow-sm' : 'text-melk-ink/80 hover:bg-melk-alabaster hover:text-melk-emerald'"
        >
            <span>الأدوار ومصفوفة الصلاحيات</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-black tabular-nums" :class="activeTab === 'roles' ? 'bg-melk-pistachio text-melk-emerald' : 'bg-melk-sage text-melk-emerald'">{{ $roles->count() }}</span>
        </button>
    </div>

    {{-- ==================== TAB 1: TEAM MEMBERS ==================== --}}
    <div x-show="activeTab === 'users'" x-cloak class="grid grid-cols-1 xl:grid-cols-12 gap-6">
        {{-- Create New Team Member Form --}}
        <form method="POST" action="{{ route('admin.users.store') }}" class="xl:col-span-4 rounded-3xl bg-white p-6 border border-melk-sand/90 space-y-4 self-start shadow-xs">
            @csrf
            <div class="pb-3 border-b border-melk-cream">
                <h2 class="text-base font-black text-melk-emerald">+ إضافة عضو فريق جديد</h2>
                <p class="text-[11px] text-melk-muted mt-0.5">اختر أي دور أساسي أو مخصص من مصفوفة الصلاحيات مع إرسال بريد الترحيب اختيارياً.</p>
            </div>
            <div><label class="block text-xs font-extrabold mb-1">الاسم *</label><input type="text" name="name" required value="{{ old('name') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
            <div><label class="block text-xs font-extrabold mb-1">البريد الإلكتروني (اسم المستخدم) *</label><input type="email" dir="ltr" name="email" required value="{{ old('email') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm text-left"></div>
            <div><label class="block text-xs font-extrabold mb-1">رقم الموبايل</label><input type="text" dir="ltr" name="phone" value="{{ old('phone') }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm text-left"></div>
            <div><label class="block text-xs font-extrabold mb-1">كلمة المرور (8 أحرف وأرقام على الأقل) *</label><input type="password" dir="ltr" name="password" required class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm text-left"></div>
            <div>
                <label class="block text-xs font-extrabold mb-1">الدور الوظيفي *</label>
                <select name="role" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-bold">
                    @foreach($assignableRoles as $r)
                        <option value="{{ $r }}">{{ $roleLabels[$r] ?? $r }}</option>
                    @endforeach
                </select>
            </div>
            <div class="p-3 rounded-xl bg-melk-sage/55 border border-melk-sage-border space-y-1">
                <label class="inline-flex items-center gap-2 text-xs font-extrabold text-melk-emerald cursor-pointer">
                    <input type="checkbox" name="send_welcome_email" value="1" checked>
                    <span>إرسال بيانات الدخول والترحيب عبر البريد تلقائياً</span>
                </label>
                <p class="text-[11px] text-melk-muted leading-relaxed">يُستخدم قالب الترحيب من «مركز البريد»، ولا يتم تخزين كلمة المرور أبداً في سجلات الإرسال.</p>
            </div>
            <button type="submit" class="w-full min-h-[44px] rounded-xl bg-melk-emerald hover:bg-melk-emerald-dark text-white font-extrabold text-sm transition cursor-pointer">إنشاء الحساب</button>
        </form>

        {{-- Team Directory & Controls --}}
        <div class="xl:col-span-8 space-y-4">
            {{-- Segmented Status Switcher + Filters --}}
            <div class="rounded-3xl bg-white p-4 border border-melk-sand/90 space-y-3 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="inline-flex items-center p-1 rounded-2xl bg-[#F1F3EC] border border-melk-sand/70">
                        @php $activeStatus = $filters['status'] ?? ''; @endphp
                        <a href="{{ route('admin.users.index', array_filter(['q' => $filters['q'] ?? null, 'role' => $filters['role'] ?? null])) }}" class="px-3 py-1.5 rounded-xl text-xs font-extrabold transition inline-flex items-center gap-1.5 {{ $activeStatus === '' ? 'bg-melk-emerald text-white shadow-xs' : 'text-melk-ink/80 hover:text-melk-emerald' }}">
                            <span>الكل</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black tabular-nums {{ $activeStatus === '' ? 'bg-white/20 text-white' : 'bg-white text-melk-emerald' }}">{{ $counts['all'] ?? $users->count() }}</span>
                        </a>
                        <a href="{{ route('admin.users.index', array_filter(['q' => $filters['q'] ?? null, 'role' => $filters['role'] ?? null, 'status' => 'active'])) }}" class="px-3 py-1.5 rounded-xl text-xs font-extrabold transition inline-flex items-center gap-1.5 {{ $activeStatus === 'active' ? 'bg-melk-emerald text-white shadow-xs' : 'text-melk-ink/80 hover:text-melk-emerald' }}">
                            <span>مفعّل</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black tabular-nums {{ $activeStatus === 'active' ? 'bg-white/20 text-white' : 'bg-melk-pistachio text-melk-emerald' }}">{{ $counts['active'] ?? 0 }}</span>
                        </a>
                        <a href="{{ route('admin.users.index', array_filter(['q' => $filters['q'] ?? null, 'role' => $filters['role'] ?? null, 'status' => 'inactive'])) }}" class="px-3 py-1.5 rounded-xl text-xs font-extrabold transition inline-flex items-center gap-1.5 {{ $activeStatus === 'inactive' ? 'bg-melk-emerald text-white shadow-xs' : 'text-melk-ink/80 hover:text-melk-emerald' }}">
                            <span>موقوف</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black tabular-nums {{ $activeStatus === 'inactive' ? 'bg-white/20 text-white' : 'bg-rose-100 text-rose-700' }}">{{ $counts['inactive'] ?? 0 }}</span>
                        </a>
                    </div>
                </div>

                <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                    @if($activeStatus !== '')
                        <input type="hidden" name="status" value="{{ $activeStatus }}">
                    @endif
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="بحث بالاسم، البريد، أو الموبايل..." class="sm:col-span-5 min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                    <select name="role" class="sm:col-span-4 min-h-[40px] px-2.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                        <option value="">كل الأدوار الوظيفية</option>
                        @foreach($roleLabels as $rk => $rl)
                            <option value="{{ $rk }}" @selected(($filters['role'] ?? '') === $rk)>{{ $rl }}</option>
                        @endforeach
                    </select>
                    <div class="sm:col-span-3 flex gap-1.5">
                        <button type="submit" class="flex-1 min-h-[40px] rounded-xl bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">تصفية</button>
                        @if(collect($filters ?? [])->filter()->isNotEmpty())
                            <a href="{{ route('admin.users.index') }}" class="px-3 min-h-[40px] rounded-xl bg-melk-cream text-melk-ink text-xs font-bold flex items-center">مسح</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="rounded-3xl bg-white border border-melk-sand/90 overflow-hidden shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-start">
                        <thead class="bg-melk-alabaster text-xs font-extrabold text-melk-muted border-b border-melk-sand">
                            <tr>
                                <th class="py-3.5 px-4 text-start">العضو وبيانات الدخول</th>
                                <th class="py-3.5 px-4 text-start">الدور والصلاحيات</th>
                                <th class="py-3.5 px-4 text-start">الحالة</th>
                                <th class="py-3.5 px-4 text-end">إدارة كاملة</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-melk-cream">
                            @foreach($users as $u)
                                @php
                                    $uRole = $u->getRoleNames()->first() ?? '';
                                    $directPerms = $u->permissions->pluck('name')->values()->all();
                                    $isCurrentUser = auth()->id() === $u->id;
                                    $userJson = [
                                        'id' => $u->id,
                                        'name' => $u->name,
                                        'email' => $u->email,
                                        'phone' => $u->phone,
                                        'role' => $uRole,
                                        'is_active' => (bool) $u->is_active,
                                        'direct_permissions' => $directPerms,
                                    ];
                                @endphp
                                <tr class="hover:bg-melk-alabaster/60 transition {{ ! $u->is_active ? 'bg-rose-50/25' : '' }}">
                                    <td class="py-3.5 px-4">
                                        <p class="font-extrabold text-melk-ink">
                                            {{ $u->name }}
                                            @if($isCurrentUser)
                                                <span class="ms-1 px-2 py-0.5 rounded-full bg-melk-sage text-melk-emerald text-[10px] font-black">أنت</span>
                                            @endif
                                        </p>
                                        <p class="text-xs text-melk-muted font-semibold" dir="ltr">{{ $u->email }}</p>
                                        @if($u->phone)
                                            <p class="text-[11px] text-melk-muted/80 tabular-nums" dir="ltr">{{ $u->phone }}</p>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-xs font-bold text-melk-emerald">
                                        <span>{{ $roleLabels[$uRole] ?? $uRole }}</span>
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            @if($u->is_super_admin)
                                                <span class="px-2 py-0.5 rounded-full bg-melk-pistachio text-[10px] font-black">أساسي محمي</span>
                                            @endif
                                            @if(count($directPerms) > 0)
                                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black">+{{ count($directPerms) }} صلاحية مخصصة</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-black {{ $u->is_active ? 'bg-melk-pistachio text-melk-emerald' : 'bg-rose-100 text-rose-700' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $u->is_active ? 'bg-melk-emerald' : 'bg-rose-600' }}"></span>
                                            {{ $u->is_active ? 'مفعّل' : 'موقوف' }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-end">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            @if($isCurrentUser)
                                                <a href="{{ route('admin.profile.edit') }}" class="px-3 py-1.5 rounded-xl bg-melk-emerald text-white hover:bg-melk-emerald-dark text-[11px] font-extrabold transition">
                                                    تعديل حسابي والأمان
                                                </a>
                                            @else
                                                @can('update', $u)
                                                    <button
                                                        type="button"
                                                        @click="openEdit({{ \Illuminate\Support\Js::from($userJson) }}, {{ \Illuminate\Support\Js::from(route('admin.users.update', $u)) }})"
                                                        class="px-3 py-1.5 rounded-xl bg-melk-emerald text-white hover:bg-melk-emerald-dark text-[11px] font-extrabold transition cursor-pointer"
                                                    >
                                                        تعديل / باسورد
                                                    </button>

                                                    <form method="POST" action="{{ route('admin.users.toggle-status', $u) }}" class="inline">
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="is_active" value="{{ $u->is_active ? '0' : '1' }}">
                                                        <button type="submit" class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold transition cursor-pointer {{ $u->is_active ? 'bg-amber-50 text-amber-800 hover:bg-amber-600 hover:text-white border border-amber-200/80' : 'bg-melk-pistachio text-melk-emerald hover:bg-melk-emerald hover:text-white' }}">
                                                            {{ $u->is_active ? 'إيقاف' : 'تفعيل' }}
                                                        </button>
                                                    </form>
                                                @endcan

                                                @can('delete', $u)
                                                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}" @submit.prevent="confirmDelete($el, @js($u->name))" class="inline">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-[11px] font-extrabold transition cursor-pointer">
                                                            حذف
                                                        </button>
                                                    </form>
                                                @elseif(! auth()->user()?->can('update', $u))
                                                    <span class="text-xs text-melk-muted font-bold">محمي</span>
                                                @endcan
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ==================== TAB 2: DYNAMIC ROLES & PERMISSIONS MATRIX ==================== --}}
    <div x-show="activeTab === 'roles'" x-cloak>
        @include('admin.users._roles_matrix')
    </div>

    {{-- ==================== EDIT TEAM USER MODAL (Name, Email/Username, Phone, Role, Password, Extra Perms, Status) ==================== --}}
    <div
        x-show="editModalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/55 backdrop-blur-xs"
        @click.self="editModalOpen = false"
    >
        <div class="w-full max-w-2xl rounded-3xl bg-white border border-melk-sand shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
            <div class="px-6 py-4 bg-melk-emerald text-white flex items-center justify-between gap-3 shrink-0">
                <div>
                    <h3 class="text-base font-black">تعديل حساب عضو الفريق وبيانات الدخول</h3>
                    <p class="text-xs text-melk-pistachio/90 mt-0.5" x-text="editForm.name"></p>
                </div>
                <button type="button" @click="editModalOpen = false" class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center cursor-pointer" aria-label="إغلاق">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form method="POST" :action="editAction" class="p-4 sm:p-5 space-y-3 overflow-y-auto melk-clean-scroll">
                @csrf
                @method('PUT')
                <input type="hidden" name="sync_direct_permissions" value="1">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">الاسم بالكامل *</label>
                        <input type="text" name="name" required x-model="editForm.name" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">البريد الإلكتروني (اسم المستخدم) *</label>
                        <input type="email" dir="ltr" name="email" required x-model="editForm.email" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm font-semibold text-left">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">رقم الموبايل</label>
                        <input type="text" dir="ltr" name="phone" x-model="editForm.phone" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm text-left">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">الدور الوظيفي *</label>
                        <select name="role" x-model="editForm.role" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-bold">
                            @foreach($assignableRoles as $r)
                                <option value="{{ $r }}">{{ $roleLabels[$r] ?? $r }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="rounded-2xl bg-melk-sage/55 border border-melk-sage-border p-4 space-y-2.5">
                    <label class="block text-xs font-black text-melk-emerald">تغيير كلمة المرور (اختياري — اتركه فارغاً بدون تغيير)</label>
                    <div class="relative">
                        <input
                            :type="showEditPassword ? 'text' : 'password'"
                            dir="ltr"
                            name="password"
                            x-model="editForm.password"
                            autocomplete="new-password"
                            placeholder="8 أحرف وأرقام على الأقل"
                            class="w-full min-h-[42px] px-3.5 pe-11 rounded-xl border border-melk-sand bg-white text-sm text-left outline-none focus:border-melk-emerald"
                        >
                        <button type="button" @click="showEditPassword = !showEditPassword" class="absolute inset-y-0 end-0 px-3 text-melk-muted hover:text-melk-emerald cursor-pointer" aria-label="إظهار">
                            <svg x-show="!showEditPassword" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            <svg x-show="showEditPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                    <p class="text-[11px] text-melk-muted">عند تغيير البريد أو كلمة المرور أو إيقاف الحساب يتم إنهاء جلسات هذا العضو النشطة فوراً.</p>
                </div>

                {{-- Collapsible Per-User Extra Permission Grants --}}
                <div class="rounded-2xl border border-melk-sand bg-melk-alabaster/70 overflow-hidden">
                    <button type="button" @click="showExtraPerms = !showExtraPerms" class="w-full px-4 py-3 flex items-center justify-between gap-2 text-start cursor-pointer hover:bg-melk-sage/40 transition">
                        <div>
                            <p class="text-xs font-black text-melk-emerald">صلاحيات إضافية استثنائية لهذا العضو (اختياري)</p>
                            <p class="text-[11px] text-melk-muted">تُضاف فوق صلاحيات دوره الأساسي بدون تعديل الدور لباقي الفريق.</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-white text-melk-emerald text-[11px] font-black shrink-0" x-text="editForm.direct_permissions.length + ' مفعّلة'"></span>
                    </button>
                    <div x-show="showExtraPerms" x-cloak class="p-4 pt-2 border-t border-melk-sand/70 grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-56 overflow-y-auto bg-white">
                        @foreach($permissionGroups as $group)
                            @foreach($group['permissions'] as $permKey => $permMeta)
                                @if(in_array($permKey, $grantablePermissions, true))
                                    <label class="flex items-start gap-2 p-2 rounded-xl border text-xs cursor-pointer transition" :class="editForm.direct_permissions.includes('{{ $permKey }}') ? 'bg-melk-sage/75 border-melk-emerald/50 font-bold text-melk-emerald' : 'bg-melk-alabaster/50 border-melk-sand/70 text-melk-ink'">
                                        <input
                                            type="checkbox"
                                            name="direct_permissions[]"
                                            value="{{ $permKey }}"
                                            :checked="editForm.direct_permissions.includes('{{ $permKey }}')"
                                            @change="toggleDirectPerm('{{ $permKey }}')"
                                            class="mt-0.5 w-3.5 h-3.5 accent-melk-emerald shrink-0"
                                        >
                                        <span class="leading-snug">{{ $permMeta['label'] }}</span>
                                    </label>
                                @endif
                            @endforeach
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 rounded-2xl bg-melk-alabaster border border-melk-sand p-3.5">
                    <span class="text-xs font-extrabold text-melk-ink">حالة الحساب</span>
                    <label class="inline-flex items-center gap-2 text-xs font-black cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" x-model="editForm.is_active" class="w-4 h-4 accent-melk-emerald">
                        <span x-text="editForm.is_active ? 'حساب مفعّل' : 'حساب موقوف'"></span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-melk-cream">
                    <button type="button" @click="editModalOpen = false" class="min-h-[42px] px-5 rounded-xl bg-melk-cream text-melk-ink text-xs font-extrabold cursor-pointer">إلغاء</button>
                    <button type="submit" class="min-h-[42px] px-7 rounded-xl bg-melk-emerald hover:bg-melk-emerald-dark text-white text-xs font-black cursor-pointer">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
