@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $dir = $isRtl ? 'rtl' : 'ltr';
    $customLogoPath = data_get($siteSettings ?? [], 'branding.logo_path');
    $customLogoLightUrl = $customLogoPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($customLogoPath) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <meta name="theme-color" content="#12412D">
    <title>{{ $isRtl ? 'بوابة الملاك للشفافية المباشرة | مِلك' : 'Co-Owners Transparency Portal | MELK' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if(!empty($turnstileEnabled))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
</head>
<body class="relative min-h-screen bg-melk-cream text-melk-ink antialiased flex items-center justify-center p-4 sm:p-6 overflow-x-clip selection:bg-melk-pistachio selection:text-melk-emerald">
    {{-- Silky Organic Ambient Canvas (Zero Grid Boxes, Strictly Melk Cream / Pistachio / Sage) --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="melk-ambient-a absolute -top-36 -end-28 w-[30rem] h-[30rem] rounded-full bg-melk-pistachio/35 blur-3xl"></div>
        <div class="melk-ambient-b absolute -bottom-40 -start-24 w-[32rem] h-[32rem] rounded-full bg-melk-sage/80 blur-3xl"></div>
        <div class="absolute top-1/2 start-1/2 -translate-x-1/2 -translate-y-1/2 w-[46rem] h-[22rem] rounded-full bg-white/50 blur-3xl"></div>
    </div>

    {{-- Flagship Split Architectural Card --}}
    <main
        x-data="{ showPassword: false, submitting: false }"
        class="relative z-10 w-full max-w-[60rem] melk-card-reveal"
    >
        <div class="rounded-[2rem] bg-white border border-melk-sand/90 shadow-[var(--shadow-melk-elevated)] overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            {{-- Right (RTL) / Left (LTR): Private-Banking Deep Forest Showcase Panel --}}
            <section class="relative lg:col-span-5 bg-gradient-to-br from-[#134630] via-melk-emerald to-[#0A291C] text-white p-7 sm:p-9 flex flex-col justify-between gap-7 overflow-hidden">
                {{-- Silky Radial Depth Glows (Zero Cluttered Grid Lines) --}}
                <div class="pointer-events-none absolute -top-24 -start-20 w-64 h-64 rounded-full bg-melk-pistachio/14 blur-3xl" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-28 -end-20 w-72 h-72 rounded-full bg-melk-emerald-mid/40 blur-3xl" aria-hidden="true"></div>
                <div class="pointer-events-none absolute inset-y-0 end-0 w-px bg-gradient-to-b from-transparent via-melk-pistachio/30 to-transparent" aria-hidden="true"></div>

                {{-- Whisper-Quiet Architectural Silhouette at Bottom Edge --}}
                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-44 opacity-30" aria-hidden="true">
                    <svg viewBox="0 0 420 200" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full object-cover">
                        <path d="M16 184 H404" stroke="#D7ECA7" stroke-opacity="0.35" stroke-width="1"/>
                        <path d="M56 184 V104 L112 78 V184" stroke="#D7ECA7" stroke-opacity="0.28" stroke-width="1.2"/>
                        <path d="M148 184 V98 L210 62 L272 98 V184" stroke="#D7ECA7" stroke-opacity="0.4" stroke-width="1.4"/>
                        <path d="M308 184 V96 L364 114 V184" stroke="#FFFFFF" stroke-opacity="0.22" stroke-width="1.2"/>
                    </svg>
                </div>

                {{-- Top Header: Brand Logo + Locale Switch --}}
                <div class="relative z-10 space-y-6">
                    <div class="flex items-center justify-between gap-3">
                        <div class="relative inline-flex items-center">
                            <span class="melk-emblem-halo pointer-events-none absolute -inset-2 rounded-2xl bg-melk-pistachio/18 blur-xl" aria-hidden="true"></span>
                            <x-brand.logo variant="light" :show-tagline="true" size="md" :custom-logo-url="$customLogoLightUrl" class="relative" />
                        </div>
                        <a
                            href="{{ route('portal.locale', $isRtl ? 'en' : 'ar') }}"
                            class="px-3 py-1.5 rounded-xl bg-white/10 hover:bg-melk-pistachio hover:text-melk-emerald border border-white/15 text-xs font-extrabold transition"
                        >
                            {{ $isRtl ? 'EN' : 'عربي' }}
                        </a>
                    </div>

                    {{-- Editorial Title --}}
                    <div class="space-y-3">
                        <span class="relative inline-flex items-center gap-2 overflow-hidden px-3.5 py-1.5 rounded-full bg-melk-pistachio text-melk-emerald text-[11px] font-black shadow-sm">
                            <span class="relative flex h-2 w-2 shrink-0" aria-hidden="true">
                                <span class="melk-status-ping absolute inline-flex h-full w-full rounded-full bg-melk-emerald opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-melk-emerald"></span>
                            </span>
                            <span>{{ $isRtl ? 'بوابة الشركاء واتحاد الملاك' : 'Co-Owners Transparency Portal' }}</span>
                        </span>

                        <h1 class="text-2xl sm:text-[1.75rem] font-black leading-[1.32] tracking-tight text-white">
                            {{ $isRtl ? 'مشروعك وحسابك البنكي أمام عينيك... لحظة بلحظة' : 'Your Building & Bank Escrow Live — At Your Fingertips' }}
                        </h1>
                    </div>

                    {{-- Clean Editorial Privileges List (Zero Heavy Boxes, Ultra-Legible!) --}}
                    <ul class="divide-y divide-white/10 pt-1">
                        @foreach([
                            ['ar' => 'الحساب البنكي المستقل والمستخلصات المعتمدة', 'en' => 'Independent Audited Bank Account & Certificates'],
                            ['ar' => 'كشف دفعاتك الشخصية وإيصالاتك الموثقة', 'en' => 'Personal Stage-Linked Payments & Receipts'],
                            ['ar' => 'مراحل البناء بالصور والفيديو من الموقع', 'en' => 'Live Construction Stages, Site Photos & Video'],
                            ['ar' => 'جروب اتحاد الملاك والمشاكل والحلول', 'en' => 'Owners Union Discussion & Shared Decisions'],
                        ] as $idx => $feat)
                            <li class="py-3 first:pt-1 last:pb-1 flex items-center gap-3 text-[13px] font-bold text-white/92">
                                <span class="w-6 h-6 rounded-full bg-melk-pistachio/18 border border-melk-pistachio/45 text-melk-pistachio flex items-center justify-center shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                </span>
                                <span class="leading-snug">{{ $isRtl ? $feat['ar'] : $feat['en'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Footer Bar --}}
                <div class="relative z-10 pt-4 border-t border-white/12 flex items-center justify-between gap-3 text-xs">
                    <a href="{{ url('/') }}" class="group inline-flex items-center gap-1.5 font-extrabold text-melk-pistachio hover:text-white transition">
                        <span>{{ $isRtl ? 'العودة إلى الموقع العام' : 'Back to Public Website' }}</span>
                        <svg class="w-4 h-4 rtl:group-hover:-translate-x-1 ltr:group-hover:translate-x-1 ltr:rotate-180 transition-transform" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                    </a>
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-white/65">
                        <svg class="w-3.5 h-3.5 text-melk-pistachio" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                        <span>{{ $isRtl ? 'وصول مشفّر' : 'Encrypted' }}</span>
                    </span>
                </div>
            </section>

            {{-- Left (RTL) / Right (LTR): Crisp Luxury Sign-In Form --}}
            <section class="relative lg:col-span-7 p-7 sm:p-10 lg:p-12 flex flex-col justify-center bg-white">
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-l from-melk-emerald via-melk-pistachio to-melk-sage" aria-hidden="true"></div>

                <div class="max-w-md w-full mx-auto space-y-6">
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-melk-sage/80 border border-melk-sage-border text-[11px] font-extrabold text-melk-emerald mb-3">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                            <span>{{ $isRtl ? 'دخول الشركاء والملاك المعتمدين' : 'Verified Co-Owner Access' }}</span>
                        </div>
                        <h2 class="text-2xl sm:text-[1.75rem] font-black text-melk-ink tracking-tight">
                            {{ $isRtl ? 'تسجيل دخول الملاك' : 'Co-Owner Sign In' }}
                        </h2>
                        <p class="mt-1.5 text-xs sm:text-sm text-melk-muted font-medium">
                            {{ $isRtl
                                ? 'أدخل البريد الإلكتروني أو رقم الموبايل وكلمة المرور المرسلة إليك من إدارة مِلك.'
                                : 'Enter your registered email or mobile number and password issued by MELK.' }}
                        </p>
                    </div>

                    <form method="POST" action="{{ route('portal.login.store') }}" @submit="submitting = true" class="space-y-5">
                        @csrf
                        <input type="text" name="company_website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

                        {{-- Identifier Field (Email or Phone) — Crisp Border + Perfect RTL/LTR Icon Spacing --}}
                        <div class="group">
                            <label for="portal-identifier" class="block text-xs font-extrabold text-melk-ink mb-2 transition-colors group-focus-within:text-melk-emerald">
                                {{ $isRtl ? 'البريد الإلكتروني أو رقم الموبايل' : 'Email Address or Mobile Number' }}
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center justify-center w-11 text-melk-muted/80 group-focus-within:text-melk-emerald transition-colors" aria-hidden="true">
                                    <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                                </span>
                                <input
                                    id="portal-identifier"
                                    type="text"
                                    name="identifier"
                                    dir="ltr"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    value="{{ old('identifier') }}"
                                    placeholder="owner@melkrealestate.eg  /  010xxxxxxxx"
                                    class="melk-login-input w-full min-h-[50px] px-11 rounded-xl border border-melk-sand bg-melk-alabaster outline-none text-sm font-semibold text-melk-ink text-left"
                                >
                            </div>
                        </div>

                        {{-- Password Field — Equal px-11 Gutters: Lock Icon on Start, Eye Toggle on End (Zero Overlap in RTL & LTR!) --}}
                        <div class="group">
                            <label for="portal-password" class="block text-xs font-extrabold text-melk-ink mb-2 transition-colors group-focus-within:text-melk-emerald">
                                {{ $isRtl ? 'كلمة المرور' : 'Password' }}
                            </label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center justify-center w-11 text-melk-muted/80 group-focus-within:text-melk-emerald transition-colors" aria-hidden="true">
                                    <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                                </span>
                                <input
                                    id="portal-password"
                                    :type="showPassword ? 'text' : 'password'"
                                    name="password"
                                    dir="ltr"
                                    required
                                    autocomplete="current-password"
                                    placeholder="••••••••••••"
                                    class="melk-login-input w-full min-h-[50px] px-11 rounded-xl border border-melk-sand bg-melk-alabaster outline-none text-sm font-semibold text-melk-ink text-left"
                                >
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 end-0 flex items-center justify-center w-11 text-melk-muted hover:text-melk-emerald focus:outline-none transition-colors cursor-pointer"
                                    :aria-label="showPassword ? '{{ $isRtl ? 'إخفاء كلمة المرور' : 'Hide password' }}' : '{{ $isRtl ? 'إظهار كلمة المرور' : 'Show password' }}'"
                                >
                                    <svg x-show="!showPassword" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                                    <svg x-show="showPassword" x-cloak class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-0.5">
                            <label class="inline-flex items-center gap-2.5 text-xs font-bold text-melk-muted hover:text-melk-ink cursor-pointer select-none">
                                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                                <span>{{ $isRtl ? 'تذكرني على هذا الجهاز' : 'Keep me signed in' }}</span>
                            </label>
                            <span class="text-[11px] font-semibold text-melk-muted/80">{{ $isRtl ? 'جلسة محمية للشركاء' : 'Protected session' }}</span>
                        </div>

                        @if(!empty($turnstileEnabled) && !empty($turnstileSiteKey))
                            <div class="pt-1 flex justify-center">
                                <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-theme="light"></div>
                            </div>
                        @endif

                        <button
                            type="submit"
                            :disabled="submitting"
                            class="melk-login-cta group w-full min-h-[52px] px-6 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark hover:-translate-y-0.5 shadow-md shadow-melk-emerald/20 flex items-center justify-center gap-2.5 cursor-pointer disabled:opacity-70"
                        >
                            <span x-show="!submitting">{{ $isRtl ? 'الدخول إلى بوابة الشفافية' : 'Enter Transparency Portal' }}</span>
                            <span x-show="submitting" x-cloak>{{ $isRtl ? 'جارٍ التحقق...' : 'Verifying...' }}</span>
                            <svg class="w-4 h-4 text-melk-pistachio rtl:group-hover:-translate-x-1 ltr:group-hover:translate-x-1 ltr:rotate-180 transition-transform" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                        </button>
                    </form>

                    <div class="rounded-2xl bg-melk-cream/85 border border-melk-sand/90 px-4 py-3.5 text-xs text-melk-muted leading-relaxed">
                        <strong class="text-melk-emerald font-black">{{ $isRtl ? 'كيف تحصل على حساب مالك؟' : 'How do I receive an account?' }}</strong>
                        <p class="mt-1">
                            {{ $isRtl
                                ? 'يُصدر حساب بوابة الملاك يدوياً من إدارة مِلك فور التعاقد والانضمام لاتحاد ملاك المشروع، وتصلك بياناتك عبر واتساب والبريد الإلكتروني.'
                                : 'Co-owner accounts are issued directly by MELK management upon signing your union agreement, delivered via WhatsApp and Email.' }}
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </main>

    @if($errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.MelkSwal) {
                    window.MelkSwal.error(@js($isRtl ? 'تعذّر تسجيل الدخول' : 'Sign-In Failed'), @js(implode("\n", $errors->all())));
                }
            });
        </script>
    @endif
</body>
</html>
