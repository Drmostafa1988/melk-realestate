<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <meta name="theme-color" content="#12412D">
    <title>تسجيل الدخول | إدارة مِلك</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen bg-melk-cream flex items-center justify-center p-4 sm:p-6 overflow-x-clip selection:bg-melk-pistachio selection:text-melk-emerald">
    {{-- Atmospheric Architectural Canvas (Strictly Melk Cream / Pistachio / Sage Palette) --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="absolute inset-0 melk-login-grid"></div>
        <div class="melk-ambient-a absolute -top-32 -end-24 w-[28rem] h-[28rem] rounded-full bg-melk-pistachio/40 blur-3xl"></div>
        <div class="melk-ambient-b absolute -bottom-36 -start-24 w-[30rem] h-[30rem] rounded-full bg-melk-sage/85 blur-3xl"></div>
        <div class="absolute top-1/2 start-1/2 -translate-x-1/2 -translate-y-1/2 w-[44rem] h-[24rem] rounded-full bg-melk-sand-soft/60 blur-3xl"></div>
    </div>

    {{-- Main Executive Split Card --}}
    <main class="relative z-10 w-full max-w-[58rem] melk-card-reveal">
        <div class="rounded-[2rem] overflow-hidden bg-white border border-melk-sand/90 shadow-[var(--shadow-melk-elevated)] grid grid-cols-1 md:grid-cols-12">
            {{-- Architectural Emerald Side Panel --}}
            <section
                id="melk-emerald-panel"
                class="melk-spotlight-panel relative md:col-span-5 bg-gradient-to-br from-melk-emerald via-melk-emerald to-melk-emerald-dark text-white p-8 sm:p-10 flex flex-col justify-between gap-8 overflow-hidden"
            >
                {{-- Subtle Ambient Pistachio Glow Orbs Inside Panel --}}
                <div class="pointer-events-none absolute -top-20 -start-16 w-56 h-56 rounded-full bg-melk-pistachio/12 blur-2xl" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-24 -end-16 w-64 h-64 rounded-full bg-melk-emerald-mid/45 blur-3xl" aria-hidden="true"></div>

                {{-- Self-Drawing Architectural Blueprint Wireframe SVG --}}
                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-56 opacity-85 melk-blueprint-wrap" aria-hidden="true">
                    <svg viewBox="0 0 420 230" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full object-cover">
                        {{-- Horizon & Ground Datum Line --}}
                        <path d="M18 202 H402" stroke="rgba(215, 236, 167, 0.26)" stroke-width="1.2" stroke-linecap="round" class="melk-blueprint-line"/>
                        {{-- Architectural Tower Outline 1 --}}
                        <path d="M44 202 V98 L104 68 V202" stroke="rgba(215, 236, 167, 0.22)" stroke-width="1.35" stroke-linejoin="round" class="melk-blueprint-line"/>
                        <path d="M62 126 H86 M62 146 H86 M62 166 H86" stroke="rgba(255, 255, 255, 0.14)" stroke-width="1.2" stroke-linecap="round" class="melk-blueprint-line-slow"/>
                        {{-- Central Cooperative Residence Arch --}}
                        <path d="M138 202 V112 L210 66 L282 112 V202" stroke="rgba(215, 236, 167, 0.30)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="melk-blueprint-line"/>
                        <path d="M182 202 V154 C182 138.536 194.536 126 210 126 C225.464 126 238 138.536 238 154 V202" stroke="rgba(255, 255, 255, 0.20)" stroke-width="1.4" stroke-linecap="round" class="melk-blueprint-line-slow"/>
                        <path d="M156 124 H172 M248 124 H264 M156 146 H172 M248 146 H264" stroke="rgba(215, 236, 167, 0.20)" stroke-width="1.2" stroke-linecap="round" class="melk-blueprint-line-slow"/>
                        {{-- Architectural Wing 2 --}}
                        <path d="M312 202 V88 L374 108 V202" stroke="rgba(255, 255, 255, 0.16)" stroke-width="1.3" stroke-linejoin="round" class="melk-blueprint-line"/>
                        <path d="M330 128 H356 M330 150 H356 M330 172 H356" stroke="rgba(215, 236, 167, 0.16)" stroke-width="1.2" stroke-linecap="round" class="melk-blueprint-line-slow"/>
                        {{-- Subtle Drafting Dimension Arc & Guides --}}
                        <path d="M210 38 V58 M194 48 H226" stroke="rgba(215, 236, 167, 0.34)" stroke-width="1.1" stroke-linecap="round" class="melk-blueprint-line-slow"/>
                        <circle cx="210" cy="48" r="3" fill="#D7ECA7" fill-opacity="0.55"/>
                    </svg>
                </div>

                {{-- Brand Logo with Soft Pistachio Halo --}}
                <div class="relative z-10 melk-stagger melk-delay-1">
                    <div class="relative inline-flex items-center">
                        <span class="melk-emblem-halo pointer-events-none absolute -inset-2 rounded-2xl bg-melk-pistachio/20 blur-xl" aria-hidden="true"></span>
                        <x-brand.logo variant="light" :show-tagline="true" size="lg" class="relative" />
                    </div>
                </div>

                {{-- Editorial Executive Messaging --}}
                <div class="relative z-10 space-y-4">
                    <div class="melk-stagger melk-delay-2">
                        <span class="relative inline-flex items-center gap-2 overflow-hidden px-3.5 py-1.5 rounded-full bg-melk-pistachio text-melk-emerald text-xs font-black shadow-sm">
                            <span class="relative flex h-2 w-2 shrink-0" aria-hidden="true">
                                <span class="melk-status-ping absolute inline-flex h-full w-full rounded-full bg-melk-emerald opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-melk-emerald"></span>
                            </span>
                            <span>لوحة الإدارة التنفيذية</span>
                            <span class="melk-sheen-bar pointer-events-none absolute inset-0 bg-[linear-gradient(105deg,transparent_32%,rgba(255,255,255,0.72)_50%,transparent_68%)]" aria-hidden="true"></span>
                        </span>
                    </div>

                    <h1 class="melk-stagger melk-delay-3 text-2xl sm:text-[1.85rem] font-black leading-[1.32] tracking-tight">
                        إدارة المشاريع، العملاء، وحاسبة التوفير من مكان واحد.
                    </h1>

                    <p class="melk-stagger melk-delay-4 text-xs sm:text-[13.5px] text-white/80 leading-relaxed">
                        بوابة محمية بصلاحيات دقيقة وسجل نشاط كامل لحماية بيانات العملاء والمشاريع.
                    </p>

                    {{-- Governance Micro-Badges --}}
                    <div class="melk-stagger melk-delay-5 pt-1 flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/10 border border-white/12 text-[11px] font-bold text-melk-pistachio-soft backdrop-blur-xs">
                            <svg class="w-3.5 h-3.5 text-melk-pistachio shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                            <span>صلاحيات دقيقة</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/10 border border-white/12 text-[11px] font-bold text-melk-pistachio-soft backdrop-blur-xs">
                            <svg class="w-3.5 h-3.5 text-melk-pistachio shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                            <span>سجل نشاط فوري</span>
                        </span>
                    </div>
                </div>

                {{-- Back to Public Website Link --}}
                <div class="relative z-10 melk-stagger melk-delay-6 pt-2 border-t border-white/12">
                    <a
                        href="{{ url('/') }}"
                        class="group inline-flex items-center gap-2 text-xs font-extrabold text-melk-pistachio hover:text-white transition-colors duration-200"
                    >
                        <span>العودة إلى الموقع العام</span>
                        <svg class="w-4 h-4 transition-transform duration-200 group-hover:-translate-x-1" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                    </a>
                </div>
            </section>

            {{-- Executive Login Form Panel --}}
            <section class="relative md:col-span-7 p-8 sm:p-10 lg:p-12 flex flex-col justify-center bg-white">
                {{-- Refined Top Brand Accent Strip --}}
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-l from-melk-emerald via-melk-pistachio to-melk-sage" aria-hidden="true"></div>

                <div class="melk-stagger melk-delay-2">
                    <div class="inline-flex items-center gap-2 text-[11px] font-extrabold text-melk-emerald bg-melk-sage/75 border border-melk-sage-border px-3 py-1 rounded-full mb-3">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                        <span>بوابة الدخول الآمن</span>
                    </div>
                    <h2 class="text-2xl sm:text-[1.7rem] font-black text-melk-ink tracking-tight">تسجيل الدخول</h2>
                    <p class="mt-1.5 text-sm text-melk-muted">أدخل بيانات حسابك الإداري للمتابعة.</p>
                </div>

                <form id="melk-login-form" method="POST" action="{{ route('admin.login.store') }}" class="mt-7 space-y-5">
                    @csrf

                    {{-- Email Field --}}
                    <div class="melk-stagger melk-delay-3 group">
                        <label for="login-email" class="block text-xs font-extrabold text-melk-ink mb-2 transition-colors duration-200 group-focus-within:text-melk-emerald">
                            البريد الإلكتروني
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3.5 text-melk-muted/75 transition-all duration-200 group-focus-within:text-melk-emerald group-focus-within:scale-110" aria-hidden="true">
                                <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/></svg>
                            </span>
                            <input
                                id="login-email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                autocomplete="username"
                                dir="ltr"
                                placeholder="admin@melkrealestate.eg"
                                class="melk-login-input w-full min-h-[50px] pl-4 pr-11 rounded-xl border outline-none text-sm font-semibold text-left"
                            >
                        </div>
                    </div>

                    {{-- Password Field with Interactive Brand Visibility Toggle --}}
                    <div class="melk-stagger melk-delay-4 group">
                        <label for="login-password" class="block text-xs font-extrabold text-melk-ink mb-2 transition-colors duration-200 group-focus-within:text-melk-emerald">
                            كلمة المرور
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3.5 text-melk-muted/75 transition-all duration-200 group-focus-within:text-melk-emerald group-focus-within:scale-110" aria-hidden="true">
                                <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                            </span>
                            <input
                                id="login-password"
                                type="password"
                                name="password"
                                required
                                autocomplete="current-password"
                                dir="ltr"
                                placeholder="••••••••••••"
                                class="melk-login-input w-full min-h-[50px] px-11 rounded-xl border outline-none text-sm font-semibold text-left"
                            >
                            <button
                                id="toggle-password-btn"
                                type="button"
                                aria-label="إظهار كلمة المرور"
                                aria-pressed="false"
                                class="absolute inset-y-0 end-0 flex items-center justify-center w-11 text-melk-muted hover:text-melk-emerald focus:outline-none focus-visible:text-melk-emerald transition-colors duration-200 cursor-pointer"
                            >
                                <svg id="eye-open-icon" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                                <svg id="eye-closed-icon" class="w-[18px] h-[18px] hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- Remember Me --}}
                    <div class="melk-stagger melk-delay-5 flex items-center justify-between gap-3 pt-0.5">
                        <label class="inline-flex items-center gap-2.5 text-xs font-bold text-melk-muted hover:text-melk-ink transition-colors cursor-pointer select-none">
                            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                            <span>تذكرني على هذا الجهاز</span>
                        </label>
                        <span class="text-[11px] font-semibold text-melk-muted/80">جلسة إدارية مشفّرة</span>
                    </div>

                    {{-- Signature Animated Submit Button --}}
                    <div class="melk-stagger melk-delay-6 pt-1">
                        <button
                            id="melk-login-submit"
                            type="submit"
                            class="melk-login-cta group w-full min-h-[52px] px-6 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark hover:-translate-y-0.5 hover:shadow-lg hover:shadow-melk-emerald/25 active:translate-y-0 shadow-md shadow-melk-emerald/15 flex items-center justify-center gap-2.5 cursor-pointer disabled:opacity-75 disabled:cursor-wait disabled:hover:translate-y-0"
                        >
                            <span id="melk-submit-label">دخول إلى لوحة التحكم</span>
                            <svg id="melk-submit-arrow" class="w-4 h-4 text-melk-pistachio transition-transform duration-200 group-hover:-translate-x-1" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg>
                            <svg id="melk-submit-spinner" class="hidden w-4 h-4 text-melk-pistachio animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z"></path>
                            </svg>
                        </button>
                    </div>
                </form>

                <p class="melk-stagger melk-delay-7 mt-7 pt-5 border-t border-melk-sand-soft text-[11px] font-semibold text-melk-muted/80 text-center">
                    © {{ date('Y') }} مِلك للتطوير والتملك العقاري التشاركي — جميع الحقوق محفوظة
                </p>
            </section>
        </div>
    </main>

    <script>
        (function () {
            const passwordInput = document.getElementById('login-password');
            const toggleBtn = document.getElementById('toggle-password-btn');
            const eyeOpen = document.getElementById('eye-open-icon');
            const eyeClosed = document.getElementById('eye-closed-icon');

            if (passwordInput && toggleBtn && eyeOpen && eyeClosed) {
                toggleBtn.addEventListener('click', function () {
                    const isHidden = passwordInput.type === 'password';
                    passwordInput.type = isHidden ? 'text' : 'password';
                    eyeOpen.classList.toggle('hidden', isHidden);
                    eyeClosed.classList.toggle('hidden', !isHidden);
                    toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                    toggleBtn.setAttribute('aria-label', isHidden ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
                });
            }

            const form = document.getElementById('melk-login-form');
            const submitBtn = document.getElementById('melk-login-submit');
            const submitLabel = document.getElementById('melk-submit-label');
            const submitArrow = document.getElementById('melk-submit-arrow');
            const submitSpinner = document.getElementById('melk-submit-spinner');

            if (form && submitBtn) {
                form.addEventListener('submit', function () {
                    submitBtn.disabled = true;
                    if (submitLabel) submitLabel.textContent = 'جاري التحقق والدخول...';
                    if (submitArrow) submitArrow.classList.add('hidden');
                    if (submitSpinner) submitSpinner.classList.remove('hidden');
                });
            }

            const panel = document.getElementById('melk-emerald-panel');
            const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const hasFinePointer = window.matchMedia && window.matchMedia('(pointer: fine)').matches;

            if (panel && !prefersReduced && hasFinePointer) {
                let rafId = null;
                panel.addEventListener('mousemove', function (e) {
                    const rect = panel.getBoundingClientRect();
                    const x = e.clientX - rect.left;
                    const y = e.clientY - rect.top;
                    if (rafId) cancelAnimationFrame(rafId);
                    rafId = requestAnimationFrame(function () {
                        panel.style.setProperty('--spot-x', x.toFixed(1) + 'px');
                        panel.style.setProperty('--spot-y', y.toFixed(1) + 'px');
                        panel.style.setProperty('--spot-opacity', '1');
                    });
                });

                panel.addEventListener('mouseleave', function () {
                    panel.style.setProperty('--spot-opacity', '0');
                });
            }
        })();
    </script>
    @if($errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.MelkSwal) {
                    window.MelkSwal.error('تعذّر تسجيل الدخول', @js(implode("\n", $errors->all())));
                }
            });
        </script>
    @endif
</body>
</html>
