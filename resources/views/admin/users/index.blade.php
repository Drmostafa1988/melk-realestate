@extends('admin.layouts.admin')

@section('title', 'الفريق والصلاحيات')
@section('page_title', 'إدارة الفريق والصلاحيات (RBAC)')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
    <form method="POST" action="{{ route('admin.users.store') }}" class="xl:col-span-4 rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-4 self-start">
        @csrf
        <h2 class="text-base font-black text-melk-emerald">+ إضافة عضو فريق جديد</h2>
        <div><label class="block text-xs font-extrabold mb-1">الاسم *</label><input type="text" name="name" required class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
        <div><label class="block text-xs font-extrabold mb-1">البريد الإلكتروني *</label><input type="email" dir="ltr" name="email" required class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
        <div><label class="block text-xs font-extrabold mb-1">رقم الموبايل</label><input type="text" dir="ltr" name="phone" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
        <div><label class="block text-xs font-extrabold mb-1">كلمة المرور (8 أحرف وأرقام على الأقل) *</label><input type="password" dir="ltr" name="password" required class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm"></div>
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
        <button type="submit" class="w-full min-h-[44px] rounded-xl bg-melk-emerald text-white font-extrabold text-sm cursor-pointer">إنشاء الحساب</button>
    </form>

    <div class="xl:col-span-8 space-y-4">
        <form method="GET" action="{{ route('admin.users.index') }}" class="rounded-2xl bg-white p-3.5 border border-melk-sand/90 grid grid-cols-1 sm:grid-cols-12 gap-2.5">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="بحث بالاسم، البريد، أو الموبايل..." class="sm:col-span-4 min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
            <select name="role" class="sm:col-span-3 min-h-[38px] px-2.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                <option value="">كل الأدوار</option>
                @foreach($roleLabels as $rk => $rl)
                    <option value="{{ $rk }}" @selected(($filters['role'] ?? '') === $rk)>{{ $rl }}</option>
                @endforeach
            </select>
            <select name="status" class="sm:col-span-2 min-h-[38px] px-2.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                <option value="">كل الحالات</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>مفعّل</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>موقوف</option>
            </select>
            <div class="sm:col-span-3 flex gap-1.5">
                <button type="submit" class="flex-1 min-h-[38px] rounded-xl bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">تصفية</button>
                @if(collect($filters ?? [])->filter()->isNotEmpty())
                    <a href="{{ route('admin.users.index') }}" class="px-2.5 min-h-[38px] rounded-xl bg-melk-cream text-melk-ink text-xs font-bold flex items-center">مسح</a>
                @endif
            </div>
        </form>

        <div class="rounded-2xl bg-white border border-melk-sand/90 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-melk-alabaster text-xs font-extrabold text-melk-muted border-b border-melk-sand">
                    <tr>
                        <th class="py-3.5 px-4 text-start">العضو</th>
                        <th class="py-3.5 px-4 text-start">الدور</th>
                        <th class="py-3.5 px-4 text-start">الحالة</th>
                        <th class="py-3.5 px-4 text-end">إدارة</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-melk-cream">
                    @foreach($users as $u)
                        @php $uRole = $u->getRoleNames()->first() ?? ''; @endphp
                        <tr>
                            <td class="py-3.5 px-4">
                                <p class="font-extrabold text-melk-ink">{{ $u->name }}</p>
                                <p class="text-xs text-melk-muted" dir="ltr">{{ $u->email }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-xs font-bold text-melk-emerald">
                                {{ $roleLabels[$uRole] ?? $uRole }}
                                @if($u->is_super_admin)<span class="ms-1 px-2 py-0.5 rounded-full bg-melk-pistachio text-[10px] font-black">أساسي محمي</span>@endif
                            </td>
                            <td class="py-3.5 px-4 text-xs font-extrabold {{ $u->is_active ? 'text-emerald-700' : 'text-rose-600' }}">
                                {{ $u->is_active ? 'مفعّل' : 'موقوف' }}
                            </td>
                            <td class="py-3.5 px-4 text-end">
                                @can('delete', $u)
                                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('حذف هذا الحساب؟')" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 text-xs font-extrabold cursor-pointer">حذف</button>
                                    </form>
                                @else
                                    <span class="text-xs text-melk-muted">محمي</span>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        </div>
    </div>
</div>
@endsection
