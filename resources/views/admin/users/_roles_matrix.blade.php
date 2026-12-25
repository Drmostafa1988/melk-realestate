@php
    $rolesPayload = $roles->map(static function ($r) use ($roleLabels) {
        return [
            'id' => $r->id,
            'name' => $r->name,
            'label_ar' => $r->label_ar ?: ($roleLabels[$r->name] ?? $r->name),
            'description_ar' => $r->description_ar ?? '',
            'hierarchy_level' => (int) ($r->hierarchy_level ?? (\App\Services\RoleHierarchyGuard::ROLE_LEVELS[$r->name] ?? 40)),
            'is_system' => (bool) ($r->is_system ?? false) || array_key_exists($r->name, \App\Services\RbacCatalog::systemRoleDefaults()),
            'is_super_admin' => $r->name === 'super_admin',
            'users_count' => (int) ($r->users_count ?? 0),
            'permissions' => $r->permissions->pluck('name')->values()->all(),
            'update_url' => route('admin.roles.update', $r),
            'delete_url' => route('admin.roles.destroy', $r),
        ];
    })->values()->all();

    $defaultSelectedId = $selectedRoleId > 0
        ? $selectedRoleId
        : (collect($rolesPayload)->firstWhere('is_super_admin', false)['id'] ?? ($rolesPayload[0]['id'] ?? 0));
@endphp

<div
    x-data="{
        roles: {{ \Illuminate\Support\Js::from($rolesPayload) }},
        allPerms: {{ \Illuminate\Support\Js::from($grantablePermissions) }},
        selectedId: {{ (int) $defaultSelectedId }},
        createModalOpen: false,
        createForm: {
            label_ar: '',
            description_ar: '',
            hierarchy_level: 45,
            permissions: ['dashboard.view'],
        },
        editRole: {
            id: 0,
            name: '',
            label_ar: '',
            description_ar: '',
            hierarchy_level: 40,
            is_system: false,
            is_super_admin: false,
            users_count: 0,
            permissions: [],
            update_url: '',
            delete_url: '',
        },
        init() {
            this.selectRole(this.selectedId);
        },
        selectRole(id) {
            const found = this.roles.find((r) => r.id === Number(id)) || this.roles[0];
            if (!found) return;
            this.selectedId = found.id;
            this.editRole = {
                ...found,
                permissions: [...found.permissions],
            };
        },
        hasPerm(targetArray, perm) {
            return targetArray.includes(perm);
        },
        togglePerm(targetArray, perm) {
            const idx = targetArray.indexOf(perm);
            if (idx === -1) targetArray.push(perm);
            else targetArray.splice(idx, 1);
        },
        toggleGroup(targetArray, permsList) {
            const allowed = permsList.filter((p) => this.allPerms.includes(p));
            const allSelected = allowed.length > 0 && allowed.every((p) => targetArray.includes(p));
            if (allSelected) {
                allowed.forEach((p) => {
                    const idx = targetArray.indexOf(p);
                    if (idx !== -1) targetArray.splice(idx, 1);
                });
            } else {
                allowed.forEach((p) => {
                    if (!targetArray.includes(p)) targetArray.push(p);
                });
            }
        },
        groupSelectedCount(targetArray, permsList) {
            return permsList.filter((p) => targetArray.includes(p)).length;
        },
        selectAll(targetArray) {
            targetArray.splice(0, targetArray.length, ...this.allPerms);
        },
        clearAll(targetArray) {
            targetArray.splice(0, targetArray.length);
        },
        applyCreatePreset(preset) {
            if (preset === 'marketer') {
                this.createForm.label_ar = 'مسؤول تسويق و Pixels';
                this.createForm.description_ar = 'إدارة تحليلات الزوار، البيكسلز، Meta CAPI، ومركز SEO.';
                this.createForm.hierarchy_level = 55;
                this.createForm.permissions = ['dashboard.view', 'marketing.manage', 'seo.manage'].filter((p) => this.allPerms.includes(p));
            } else if (preset === 'portal_supervisor') {
                this.createForm.label_ar = 'مشرف بوابة الملاك والمالية';
                this.createForm.description_ar = 'إدارة اتحادات المشاريع، الحسابات البنكية، ومراحل البناء وحسابات الشركاء.';
                this.createForm.hierarchy_level = 65;
                this.createForm.permissions = ['dashboard.view', 'portal.manage', 'projects.manage'].filter((p) => this.allPerms.includes(p));
            } else if (preset === 'comms') {
                this.createForm.label_ar = 'مسؤول بريد ومحتوى';
                this.createForm.description_ar = 'إدارة قوالب وحملات البريد والمدونة ومحتوى الصفحات.';
                this.createForm.hierarchy_level = 45;
                this.createForm.permissions = ['dashboard.view', 'emails.manage', 'blog.manage', 'content.manage'].filter((p) => this.allPerms.includes(p));
            }
        },
        confirmDeleteRole(formEl, label) {
            if (window.MelkSwal) {
                window.MelkSwal.confirm(
                    'حذف الدور المخصص؟',
                    'سيتم حذف الدور (' + label + ') نهائياً من النظام.',
                    { confirmText: 'نعم، حذف الدور', cancelText: 'إلغاء' }
                ).then((res) => { if (res.isConfirmed) formEl.submit(); });
            } else if (confirm('حذف الدور المخصص؟')) {
                formEl.submit();
            }
        }
    }"
    @keydown.escape.window="createModalOpen = false"
    class="space-y-5"
>
    {{-- Executive Deploy-Safe Notice + Create Custom Role CTA --}}
    <div class="rounded-3xl bg-white border border-melk-sand/90 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
        <div class="flex items-start gap-3">
            <div class="w-11 h-11 rounded-2xl bg-melk-emerald text-melk-pistachio flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
            </div>
            <div>
                <h2 class="text-base font-black text-melk-emerald">مصفوفة الأدوار والصلاحيات الذكية (Dynamic RBAC Matrix)</h2>
                <p class="text-xs text-melk-muted mt-0.5 leading-relaxed">
                    أنشئ أدواراً مخصصة أو خصّص صلاحيات أي دور على كل موديول بضغطة زر.
                    <strong class="text-melk-emerald">جميع تعديلاتك محفوظة في قاعدة البيانات ومحمية 100% عند تنفيذ أي تحديثات (deploy.sh).</strong>
                </p>
            </div>
        </div>

        <button
            type="button"
            @click="createModalOpen = true"
            class="min-h-[44px] px-5 rounded-xl bg-melk-emerald hover:bg-melk-emerald-dark text-white text-xs font-black transition cursor-pointer shrink-0 inline-flex items-center justify-center gap-2 shadow-xs"
        >
            <svg class="w-4 h-4 text-melk-pistachio" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            <span>إنشاء دور وظيفي جديد</span>
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Right Column (4 cols): Roles List --}}
        <div class="lg:col-span-4 space-y-2.5">
            <template x-for="r in roles" :key="r.id">
                <button
                    type="button"
                    @click="selectRole(r.id)"
                    class="w-full text-start rounded-2xl p-4 border transition cursor-pointer"
                    :class="selectedId === r.id
                        ? 'bg-melk-emerald text-white border-melk-emerald shadow-md'
                        : 'bg-white text-melk-ink border-melk-sand/90 hover:border-melk-emerald/45 hover:bg-melk-alabaster/70'"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-black truncate" x-text="r.label_ar"></p>
                            <p class="text-[11px] mt-0.5 truncate" :class="selectedId === r.id ? 'text-white/75' : 'text-melk-muted'" x-text="r.description_ar || r.name"></p>
                        </div>
                        <span
                            class="px-2 py-0.5 rounded-full text-[10px] font-black shrink-0"
                            :class="r.is_super_admin
                                ? 'bg-melk-pistachio text-melk-emerald'
                                : (selectedId === r.id ? 'bg-white/15 text-melk-pistachio' : (r.is_system ? 'bg-melk-sage text-melk-emerald' : 'bg-amber-50 text-amber-800'))"
                            x-text="r.is_super_admin ? 'محمي 100%' : (r.is_system ? 'أساسي' : 'مخصص')"
                        ></span>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px] font-bold">
                        <span class="px-2 py-0.5 rounded-lg tabular-nums" :class="selectedId === r.id ? 'bg-white/12 text-white' : 'bg-melk-alabaster text-melk-emerald'">
                            <span x-text="r.is_super_admin ? {{ count($allPermissionNames) }} : r.permissions.length"></span> / {{ count($allPermissionNames) }} صلاحية
                        </span>
                        <span class="px-2 py-0.5 rounded-lg tabular-nums" :class="selectedId === r.id ? 'bg-white/12 text-melk-pistachio' : 'bg-melk-cream text-melk-muted'">
                            مستوى <span x-text="r.hierarchy_level"></span>
                        </span>
                        <span class="px-2 py-0.5 rounded-lg tabular-nums" :class="selectedId === r.id ? 'bg-white/12 text-white/85' : 'bg-melk-cream text-melk-muted'">
                            <span x-text="r.users_count"></span> عضو
                        </span>
                    </div>
                </button>
            </template>
        </div>

        {{-- Left Column (8 cols): Interactive Permission Matrix Editor --}}
        <div class="lg:col-span-8">
            {{-- Case A: Super Admin Protected Showcase --}}
            <template x-if="editRole.is_super_admin">
                <div class="rounded-3xl bg-white border border-melk-emerald/30 overflow-hidden shadow-xs">
                    <div class="p-6 bg-gradient-to-l from-melk-emerald via-melk-emerald to-melk-emerald-dark text-white">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <span class="px-2.5 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald text-[11px] font-black">مستوى 100 • صلاحية شاملة محمية</span>
                                <h3 class="text-lg font-black mt-2" x-text="editRole.label_ar"></h3>
                                <p class="text-xs text-white/80 mt-1">يمتلك المدير العام تلقائياً جميع صلاحيات النظام ({{ count($allPermissionNames) }}/{{ count($allPermissionNames) }}) وأي موديولات جديدة مستقبلاً، ولا يمكن تقليصه لمنع إغلاق النظام عن طريق الخطأ.</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($permissionGroups as $group)
                            <div class="rounded-2xl bg-melk-alabaster border border-melk-sand/80 p-4 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-black text-melk-emerald">{{ $group['title'] }}</p>
                                    <span class="px-2 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald text-[10px] font-black">كامل الصلاحية</span>
                                </div>
                                <ul class="space-y-1 text-[11px] text-melk-ink/85 font-semibold">
                                    @foreach($group['permissions'] as $permKey => $permMeta)
                                        <li class="flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-melk-emerald shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                            <span>{{ $permMeta['label'] }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            </template>

            {{-- Case B: Editable System or Custom Role Matrix --}}
            <template x-if="!editRole.is_super_admin && editRole.id > 0">
                <div class="rounded-3xl bg-white border border-melk-sand/90 overflow-hidden shadow-xs">
                    <form method="POST" :action="editRole.update_url" class="divide-y divide-melk-cream">
                        @csrf
                        @method('PUT')

                        {{-- Role Metadata Header --}}
                        <div class="p-6 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black" :class="editRole.is_system ? 'bg-melk-sage text-melk-emerald' : 'bg-amber-100 text-amber-800'" x-text="editRole.is_system ? 'دور أساسي قابل للتخصيص بالكامل' : 'دور وظيفي مخصص'"></span>
                                    <h3 class="text-lg font-black text-melk-emerald mt-1.5" x-text="editRole.label_ar"></h3>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-3 py-1.5 rounded-xl bg-melk-sage text-melk-emerald text-xs font-black tabular-nums">
                                        مفعّل: <span x-text="editRole.permissions.length"></span> / {{ count($allPermissionNames) }}
                                    </span>
                                    <button type="button" @click="selectAll(editRole.permissions)" class="px-3 py-1.5 rounded-xl bg-melk-alabaster hover:bg-melk-emerald text-melk-emerald hover:text-white border border-melk-sand text-xs font-extrabold transition cursor-pointer">
                                        تحديد الكل
                                    </button>
                                    <button type="button" @click="clearAll(editRole.permissions)" class="px-3 py-1.5 rounded-xl bg-melk-cream hover:bg-rose-50 text-melk-ink hover:text-rose-700 text-xs font-extrabold transition cursor-pointer">
                                        إلغاء الكل
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3.5 pt-2">
                                <div class="sm:col-span-5">
                                    <label class="block text-xs font-extrabold mb-1">اسم الدور بالعربية *</label>
                                    <input type="text" name="label_ar" required x-model="editRole.label_ar" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm font-bold">
                                </div>
                                <div class="sm:col-span-4">
                                    <label class="block text-xs font-extrabold mb-1">وصف مختصر للدور</label>
                                    <input type="text" name="description_ar" x-model="editRole.description_ar" placeholder="مهام هذا الدور..." class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-xs font-extrabold mb-1">مستوى التدرج (10–{{ $actorMaxRoleLevel }}) *</label>
                                    <input type="number" name="hierarchy_level" min="10" max="{{ $actorMaxRoleLevel }}" required x-model.number="editRole.hierarchy_level" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm font-black tabular-nums">
                                </div>
                            </div>
                        </div>

                        {{-- 6-Module Interactive Permission Matrix --}}
                        <div class="p-6 space-y-4 bg-[#FAFAF6]">
                            @foreach($permissionGroups as $groupKey => $group)
                                @php $groupPermKeys = array_keys($group['permissions']); @endphp
                                <div class="rounded-2xl bg-white border border-melk-sand/90 p-4 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-melk-cream">
                                        <div>
                                            <h4 class="text-sm font-black text-melk-emerald">{{ $group['title'] }}</h4>
                                            <p class="text-[11px] text-melk-muted">{{ $group['description'] }}</p>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <span class="px-2.5 py-1 rounded-full bg-melk-alabaster text-melk-emerald text-[11px] font-black tabular-nums">
                                                <span x-text="groupSelectedCount(editRole.permissions, {{ \Illuminate\Support\Js::from($groupPermKeys) }})"></span> / {{ count($groupPermKeys) }}
                                            </span>
                                            <button
                                                type="button"
                                                @click="toggleGroup(editRole.permissions, {{ \Illuminate\Support\Js::from($groupPermKeys) }})"
                                                class="px-3 py-1 rounded-xl bg-melk-sage hover:bg-melk-emerald text-melk-emerald hover:text-white text-[11px] font-extrabold transition cursor-pointer"
                                            >
                                                تحديد / إلغاء القسم
                                            </button>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        @foreach($group['permissions'] as $permKey => $permMeta)
                                            @php $canGrant = in_array($permKey, $grantablePermissions, true); @endphp
                                            <label
                                                class="flex items-start gap-3 p-3 rounded-2xl border transition {{ $canGrant ? 'cursor-pointer' : 'opacity-50 cursor-not-allowed' }}"
                                                :class="hasPerm(editRole.permissions, '{{ $permKey }}')
                                                    ? 'bg-melk-sage/75 border-melk-emerald/55 shadow-2xs'
                                                    : 'bg-melk-alabaster/60 border-melk-sand/75 hover:border-melk-emerald/35'"
                                            >
                                                <input
                                                    type="checkbox"
                                                    name="permissions[]"
                                                    value="{{ $permKey }}"
                                                    @if(! $canGrant) disabled @endif
                                                    :checked="hasPerm(editRole.permissions, '{{ $permKey }}')"
                                                    @change="togglePerm(editRole.permissions, '{{ $permKey }}')"
                                                    class="mt-0.5 w-4 h-4 accent-melk-emerald shrink-0"
                                                >
                                                <div class="min-w-0">
                                                    <p class="text-xs font-black text-melk-ink leading-snug">{{ $permMeta['label'] }}</p>
                                                    <p class="text-[11px] text-melk-muted mt-0.5 leading-relaxed">{{ $permMeta['hint'] }}</p>
                                                    <span class="inline-block mt-1 px-1.5 py-0.5 rounded bg-white/80 border border-melk-sand/70 text-[10px] font-mono text-melk-emerald/80" dir="ltr">{{ $permKey }}</span>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- Footer Action Bar --}}
                        <div class="p-5 bg-white flex flex-wrap items-center justify-between gap-3">
                            <p class="text-[11px] font-bold text-melk-muted">
                                تُطبَّق التغييرات فوراً على جميع الموظفين المرتبطين بهذا الدور (<span class="text-melk-emerald font-black" x-text="editRole.users_count"></span> عضو).
                            </p>
                            <button type="submit" class="min-h-[44px] px-7 rounded-xl bg-melk-emerald hover:bg-melk-emerald-dark text-white text-xs font-black shadow-sm transition cursor-pointer">
                                حفظ مصفوفة الصلاحيات للدور
                            </button>
                        </div>
                    </form>

                    {{-- Separate Safe Delete Bar for Custom Roles Only --}}
                    <template x-if="!editRole.is_system">
                        <div class="px-6 py-3.5 bg-rose-50/50 border-t border-rose-200/70 flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs text-rose-800 font-bold">
                                <span x-show="editRole.users_count === 0">هذا دور مخصص غير مرتبط بمستخدمين ويمكن حذفه بأمان.</span>
                                <span x-show="editRole.users_count > 0">هذا الدور مرتبط بـ (<span x-text="editRole.users_count"></span>) عضو — انقلهم لدور آخر أولاً قبل الحذف.</span>
                            </p>
                            <form method="POST" :action="editRole.delete_url" @submit.prevent="confirmDeleteRole($el, editRole.label_ar)">
                                @csrf @method('DELETE')
                                <button
                                    type="submit"
                                    :disabled="editRole.users_count > 0"
                                    class="px-4 py-2 rounded-xl text-xs font-black transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed bg-rose-600 hover:bg-rose-700 text-white"
                                >
                                    حذف الدور المخصص
                                </button>
                            </form>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>

    {{-- ==================== CREATE CUSTOM ROLE MODAL ==================== --}}
    <div
        x-show="createModalOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/55 backdrop-blur-xs"
        @click.self="createModalOpen = false"
    >
        <div class="w-full max-w-3xl rounded-3xl bg-white border border-melk-sand shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
            <div class="px-6 py-4 bg-melk-emerald text-white flex items-center justify-between gap-3 shrink-0">
                <div>
                    <h3 class="text-base font-black">+ إنشاء دور وظيفي مخصص جديد</h3>
                    <p class="text-xs text-melk-pistachio/90 mt-0.5">اختر قالباً جاهزاً أو فصّل الصلاحيات يدوياً لكل موديول في الداشبورد.</p>
                </div>
                <button type="button" @click="createModalOpen = false" class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center cursor-pointer" aria-label="إغلاق">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.roles.store') }}" class="p-5 space-y-4 overflow-y-auto melk-clean-scroll">
                @csrf

                {{-- Smart Role Quick Templates --}}
                <div class="rounded-2xl bg-melk-sage/55 border border-melk-sage-border p-3.5 space-y-2">
                    <p class="text-xs font-black text-melk-emerald">قوالب أدوار جاهزة بضغطة زر (اختياري):</p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="applyCreatePreset('marketer')" class="px-3 py-1.5 rounded-xl bg-white hover:bg-melk-emerald text-melk-emerald hover:text-white border border-melk-emerald/20 text-xs font-extrabold transition cursor-pointer">
                            مسؤول تسويق و Pixels
                        </button>
                        <button type="button" @click="applyCreatePreset('portal_supervisor')" class="px-3 py-1.5 rounded-xl bg-white hover:bg-melk-emerald text-melk-emerald hover:text-white border border-melk-emerald/20 text-xs font-extrabold transition cursor-pointer">
                            مشرف بوابة الملاك والمالية
                        </button>
                        <button type="button" @click="applyCreatePreset('comms')" class="px-3 py-1.5 rounded-xl bg-white hover:bg-melk-emerald text-melk-emerald hover:text-white border border-melk-emerald/20 text-xs font-extrabold transition cursor-pointer">
                            مسؤول بريد ومحتوى
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3.5">
                    <div class="sm:col-span-5">
                        <label class="block text-xs font-extrabold mb-1">اسم الدور بالعربية *</label>
                        <input type="text" name="label_ar" required x-model="createForm.label_ar" placeholder="مثال: مسؤول تسويق و Pixels" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm font-bold">
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block text-xs font-extrabold mb-1">وصف الدور</label>
                        <input type="text" name="description_ar" x-model="createForm.description_ar" placeholder="وصف مختصر للمهام..." class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-extrabold mb-1">المستوى (10–{{ $actorMaxRoleLevel }}) *</label>
                        <input type="number" name="hierarchy_level" min="10" max="{{ $actorMaxRoleLevel }}" required x-model.number="createForm.hierarchy_level" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-black tabular-nums">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-black text-melk-emerald">الصلاحيات المختارة: <span x-text="createForm.permissions.length"></span> / {{ count($allPermissionNames) }}</span>
                    <div class="flex gap-2">
                        <button type="button" @click="selectAll(createForm.permissions)" class="px-3 py-1 rounded-lg bg-melk-sage text-melk-emerald text-[11px] font-extrabold cursor-pointer">تحديد الكل</button>
                        <button type="button" @click="clearAll(createForm.permissions)" class="px-3 py-1 rounded-lg bg-melk-cream text-melk-ink text-[11px] font-extrabold cursor-pointer">مسح الكل</button>
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach($permissionGroups as $group)
                        @php $groupPermKeys = array_keys($group['permissions']); @endphp
                        <div class="rounded-2xl bg-melk-alabaster/70 border border-melk-sand/85 p-3.5 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-black text-melk-emerald">{{ $group['title'] }}</span>
                                <button type="button" @click="toggleGroup(createForm.permissions, {{ \Illuminate\Support\Js::from($groupPermKeys) }})" class="text-[11px] font-extrabold text-melk-emerald hover:underline cursor-pointer">تحديد / إلغاء القسم</button>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach($group['permissions'] as $permKey => $permMeta)
                                    @php $canGrant = in_array($permKey, $grantablePermissions, true); @endphp
                                    <label
                                        class="flex items-start gap-2.5 p-2.5 rounded-xl border transition {{ $canGrant ? 'cursor-pointer' : 'opacity-50 cursor-not-allowed' }}"
                                        :class="hasPerm(createForm.permissions, '{{ $permKey }}') ? 'bg-melk-sage/85 border-melk-emerald/55' : 'bg-white border-melk-sand/75'"
                                    >
                                        <input
                                            type="checkbox"
                                            name="permissions[]"
                                            value="{{ $permKey }}"
                                            @if(! $canGrant) disabled @endif
                                            :checked="hasPerm(createForm.permissions, '{{ $permKey }}')"
                                            @change="togglePerm(createForm.permissions, '{{ $permKey }}')"
                                            class="mt-0.5 w-4 h-4 accent-melk-emerald shrink-0"
                                        >
                                        <span class="text-xs font-bold text-melk-ink leading-snug">{{ $permMeta['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-melk-cream">
                    <button type="button" @click="createModalOpen = false" class="min-h-[42px] px-5 rounded-xl bg-melk-cream text-melk-ink text-xs font-extrabold cursor-pointer">إلغاء</button>
                    <button type="submit" class="min-h-[42px] px-7 rounded-xl bg-melk-emerald hover:bg-melk-emerald-dark text-white text-xs font-black cursor-pointer">إنشاء الدور وتفعيل الصلاحيات</button>
                </div>
            </form>
        </div>
    </div>
</div>
