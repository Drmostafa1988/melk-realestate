@extends('admin.layouts.admin')

@section('title', 'إعدادات حسابي والأمان')
@section('page_title', 'إعدادات حسابي والأمان (تعديل البريد وكلمة المرور)')

@section('header_actions')
    @if(auth()->user()?->isSuperAdmin() || auth()->user()?->can('users.manage'))
        <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded-xl bg-melk-sage text-melk-emerald text-xs font-extrabold hover:bg-melk-emerald hover:text-white transition">
            إدارة الفريق والصلاحيات
        </a>
    @endif
@endsection

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    {{-- Executive Account Identity Summary Banner --}}
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-l from-melk-emerald via-melk-emerald to-melk-emerald-dark text-white p-6 sm:p-7 shadow-lg border border-melk-emerald">
        <div class="pointer-events-none absolute -top-20 -start-16 w-60 h-60 rounded-full bg-melk-pistachio/15 blur-3xl" aria-hidden="true"></div>
        <div class="relative flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0">
                <div class="w-14 h-14 rounded-2xl bg-melk-pistachio text-melk-emerald flex items-center justify-center font-black text-xl shrink-0 shadow-md">
                    {{ mb_substr($user->name, 0, 1) }}
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg sm:text-xl font-black text-white truncate">{{ $user->name }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald text-[11px] font-black">
                            {{ $roleLabel }}
                        </span>
                        @if($user->is_super_admin)
                            <span class="px-2.5 py-0.5 rounded-full bg-white/15 border border-melk-pistachio/40 text-melk-pistachio text-[11px] font-extrabold">
                                حساب أساسي محمي
                            </span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs sm:text-sm text-white/80 font-semibold truncate" dir="ltr">{{ $user->email }}</p>
                </div>
            </div>

            <div class="rounded-2xl bg-white/10 border border-white/15 px-4 py-3 text-xs space-y-1 shrink-0">
                <p class="text-white/70 font-bold">آخر تسجيل دخول</p>
                <p class="font-black text-melk-pistachio tabular-nums">
                    {{ $user->last_login_at ? $user->last_login_at->format('Y-m-d H:i') : 'الجلسة الحالية' }}
                </p>
                @if($user->last_login_ip)
                    <p class="text-[11px] text-white/65 tabular-nums" dir="ltr">IP: {{ $user->last_login_ip }}</p>
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Card 1: Profile & Login Email (Username) --}}
        <div
            x-data="{
                originalEmail: @js(mb_strtolower((string) $user->email)),
                email: @js(old('email', $user->email)),
                showEmailPass: false,
                get emailChanged() {
                    return (this.email || '').trim().toLowerCase() !== this.originalEmail;
                }
            }"
            class="lg:col-span-6 rounded-3xl bg-white border border-melk-sand/90 p-6 shadow-xs space-y-5"
        >
            <div class="flex items-start gap-3 pb-4 border-b border-melk-cream">
                <div class="w-10 h-10 rounded-2xl bg-melk-sage text-melk-emerald flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                </div>
                <div>
                    <h3 class="text-base font-black text-melk-emerald">بيانات الحساب والبريد الإلكتروني</h3>
                    <p class="text-xs text-melk-muted mt-0.5">يمكنك تحديث الاسم، رقم الموبايل، أو البريد الإلكتروني المستخدم لتسجيل الدخول (Username).</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.profile.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-extrabold text-melk-ink mb-1.5">الاسم بالكامل *</label>
                    <input
                        type="text"
                        name="name"
                        required
                        value="{{ old('name', $user->name) }}"
                        class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm font-semibold"
                    >
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-melk-ink mb-1.5">البريد الإلكتروني (اسم المستخدم للدخول) *</label>
                    <input
                        type="email"
                        dir="ltr"
                        name="email"
                        required
                        x-model="email"
                        class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm font-semibold text-left"
                    >
                    <p class="mt-1 text-[11px] text-melk-muted">يُستخدم هذا البريد مباشرة لتسجيل الدخول إلى لوحة التحكم.</p>
                </div>

                {{-- Security Verification Gate When Changing Login Email --}}
                <div
                    x-show="emailChanged"
                    x-cloak
                    x-transition
                    class="rounded-2xl bg-melk-sage/70 border border-melk-emerald/30 p-4 space-y-2.5"
                >
                    <div class="flex items-center gap-2 text-xs font-black text-melk-emerald">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                        <span>تأكيد أمني لتغيير البريد الإلكتروني</span>
                    </div>
                    <p class="text-[11px] text-melk-ink/80 leading-relaxed">لحماية حسابك، يرجى إدخال كلمة المرور الحالية لتأكيد تغيير البريد الإلكتروني.</p>
                    <div class="relative">
                        <input
                            :type="showEmailPass ? 'text' : 'password'"
                            dir="ltr"
                            name="current_password_for_email"
                            :required="emailChanged"
                            autocomplete="current-password"
                            placeholder="أدخل كلمة المرور الحالية"
                            class="w-full min-h-[42px] px-3.5 pe-11 rounded-xl border border-melk-emerald/35 bg-white text-sm text-left outline-none focus:border-melk-emerald"
                        >
                        <button
                            type="button"
                            @click="showEmailPass = !showEmailPass"
                            class="absolute inset-y-0 end-0 px-3 text-melk-muted hover:text-melk-emerald cursor-pointer"
                            aria-label="إظهار كلمة المرور"
                        >
                            <svg x-show="!showEmailPass" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            <svg x-show="showEmailPass" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-melk-ink mb-1.5">رقم الموبايل</label>
                    <input
                        type="text"
                        dir="ltr"
                        name="phone"
                        value="{{ old('phone', $user->phone) }}"
                        placeholder="010xxxxxxxx"
                        class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm font-semibold text-left"
                    >
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full min-h-[46px] rounded-xl bg-melk-emerald hover:bg-melk-emerald-dark text-white font-black text-sm shadow-sm transition cursor-pointer">
                        حفظ تعديلات بيانات الحساب
                    </button>
                </div>
            </form>
        </div>

        {{-- Card 2: Password & Session Hardening --}}
        <div
            x-data="{ showCurrent: false, showNew: false, showConfirm: false, newPass: '' }"
            class="lg:col-span-6 rounded-3xl bg-white border border-melk-sand/90 p-6 shadow-xs space-y-5"
        >
            <div class="flex items-start gap-3 pb-4 border-b border-melk-cream">
                <div class="w-10 h-10 rounded-2xl bg-melk-pistachio text-melk-emerald flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                </div>
                <div>
                    <h3 class="text-base font-black text-melk-emerald">تغيير كلمة المرور وتأمين الجلسات</h3>
                    <p class="text-xs text-melk-muted mt-0.5">يتم تشفير كلمة المرور بمعيار Bcrypt وإنهاء جلسات الأجهزة الأخرى تلقائياً.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.profile.password') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-extrabold text-melk-ink mb-1.5">كلمة المرور الحالية *</label>
                    <div class="relative">
                        <input
                            :type="showCurrent ? 'text' : 'password'"
                            dir="ltr"
                            name="current_password"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="w-full min-h-[44px] px-3.5 pe-11 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm text-left"
                        >
                        <button type="button" @click="showCurrent = !showCurrent" class="absolute inset-y-0 end-0 px-3 text-melk-muted hover:text-melk-emerald cursor-pointer" aria-label="إظهار">
                            <svg x-show="!showCurrent" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            <svg x-show="showCurrent" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-melk-ink mb-1.5">كلمة المرور الجديدة *</label>
                    <div class="relative">
                        <input
                            :type="showNew ? 'text' : 'password'"
                            dir="ltr"
                            name="password"
                            required
                            x-model="newPass"
                            autocomplete="new-password"
                            placeholder="8 أحرف وأرقام على الأقل"
                            class="w-full min-h-[44px] px-3.5 pe-11 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm text-left"
                        >
                        <button type="button" @click="showNew = !showNew" class="absolute inset-y-0 end-0 px-3 text-melk-muted hover:text-melk-emerald cursor-pointer" aria-label="إظهار">
                            <svg x-show="!showNew" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            <svg x-show="showNew" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                    {{-- Live Strength Checklist --}}
                    <div class="mt-2 flex flex-wrap gap-2 text-[11px] font-bold">
                        <span class="px-2 py-0.5 rounded-full transition" :class="newPass.length >= 8 ? 'bg-melk-pistachio text-melk-emerald' : 'bg-melk-cream text-melk-muted'">8 أحرف على الأقل</span>
                        <span class="px-2 py-0.5 rounded-full transition" :class="/[a-zA-Z]/.test(newPass) ? 'bg-melk-pistachio text-melk-emerald' : 'bg-melk-cream text-melk-muted'">حروف إنجليزية</span>
                        <span class="px-2 py-0.5 rounded-full transition" :class="/[0-9]/.test(newPass) ? 'bg-melk-pistachio text-melk-emerald' : 'bg-melk-cream text-melk-muted'">أرقام</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-melk-ink mb-1.5">تأكيد كلمة المرور الجديدة *</label>
                    <div class="relative">
                        <input
                            :type="showConfirm ? 'text' : 'password'"
                            dir="ltr"
                            name="password_confirmation"
                            required
                            autocomplete="new-password"
                            placeholder="أعد كتابة كلمة المرور الجديدة"
                            class="w-full min-h-[44px] px-3.5 pe-11 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm text-left"
                        >
                        <button type="button" @click="showConfirm = !showConfirm" class="absolute inset-y-0 end-0 px-3 text-melk-muted hover:text-melk-emerald cursor-pointer" aria-label="إظهار">
                            <svg x-show="!showConfirm" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            <svg x-show="showConfirm" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                        </button>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full min-h-[46px] rounded-xl bg-melk-pistachio hover:bg-melk-emerald text-melk-emerald hover:text-white font-black text-sm shadow-sm transition cursor-pointer">
                        تحديث كلمة المرور الآن
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
