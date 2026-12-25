@if(session('portal_credentials_flash'))
    @php $cred = session('portal_credentials_flash'); @endphp
    <div
        x-data="{
            modalOpen: true,
            copiedMsg: false,
            copiedPass: false,
            copyValue(text, flagName) {
                const done = () => {
                    this[flagName] = true;
                    setTimeout(() => { this[flagName] = false; }, 2500);
                };
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(done).catch(() => this.fallbackCopy(text, done));
                } else {
                    this.fallbackCopy(text, done);
                }
            },
            fallbackCopy(text, done) {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); } catch (e) {}
                ta.remove();
                done();
            }
        }"
        @keydown.escape.window="modalOpen = false"
        data-copy-msg="{{ $cred['copy_text'] }}"
        data-copy-pass="{{ $cred['password'] }}"
    >
        {{-- Flagship Centered Credentials & WhatsApp Delivery Modal (Auto-Opens Immediately!) --}}
        <div
            x-show="modalOpen"
            x-transition.opacity
            class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs"
            @click.self="modalOpen = false"
        >
            <div class="w-full max-w-xl rounded-3xl bg-white border-2 border-melk-emerald/25 shadow-2xl overflow-hidden">
                {{-- Executive Emerald Header --}}
                <div class="px-6 py-5 bg-gradient-to-l from-melk-emerald via-[#0F3927] to-melk-emerald-dark text-white flex items-start justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald text-[11px] font-black">
                            <span class="w-1.5 h-1.5 rounded-full bg-melk-emerald"></span>
                            <span>تم إصدار بيانات الدخول بنجاح</span>
                        </span>
                        <h3 class="mt-2 text-lg font-black text-white">المالك: {{ $cred['member_name'] }}</h3>
                        <p class="text-xs text-white/80 mt-0.5">تظهر كلمة المرور المؤقتة مرة واحدة فقط للأمان — أرسلها للمالك الآن عبر واتساب أو انسخها.</p>
                    </div>
                    <button type="button" @click="modalOpen = false" class="w-9 h-9 rounded-xl bg-white/12 hover:bg-white/25 text-white flex items-center justify-center shrink-0 cursor-pointer transition" aria-label="إغلاق">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    {{-- Credentials Cards --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="rounded-2xl bg-melk-alabaster border border-melk-sand p-3.5">
                            <p class="text-melk-muted font-bold">بيانات الدخول (الإيميل / الموبايل)</p>
                            <p class="mt-1 text-sm font-black text-melk-ink tabular-nums truncate" dir="ltr">{{ $cred['login_id'] }}</p>
                        </div>
                        <div class="rounded-2xl bg-melk-sage/75 border border-melk-emerald/35 p-3.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-melk-emerald font-extrabold">كلمة المرور المؤقتة الجديدة</p>
                                <p class="mt-1 text-base font-black text-melk-emerald tracking-wider tabular-nums" dir="ltr">{{ $cred['password'] }}</p>
                            </div>
                            <button
                                type="button"
                                @click="copyValue($root.dataset.copyPass, 'copiedPass')"
                                class="px-3 py-1.5 rounded-xl bg-melk-emerald text-white text-[11px] font-black hover:bg-melk-emerald-dark transition cursor-pointer shrink-0"
                                x-text="copiedPass ? 'تم النسخ ✓' : 'نسخ'"
                            ></button>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-melk-alabaster border border-melk-sand px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <span class="text-melk-muted font-bold">رابط البوابة: </span>
                            <a href="{{ $cred['portal_url'] }}" target="_blank" class="font-black text-melk-emerald hover:underline" dir="ltr">{{ $cred['portal_url'] }}</a>
                        </div>
                        @if(($cred['email_status'] ?? '') === 'sent')
                            <span class="px-2.5 py-1 rounded-full bg-melk-pistachio text-melk-emerald text-[11px] font-black">تم الإرسال للإيميل بنجاح ✓</span>
                        @elseif(!empty($cred['email']))
                            <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-[11px] font-extrabold">الإيميل: {{ $cred['email_status'] === 'skipped' ? 'لم يُرسل (استخدم واتساب)' : 'مسجّل في سجل البريد' }}</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full bg-melk-cream text-melk-muted text-[11px] font-bold">بدون إيميل (استخدم واتساب)</span>
                        @endif
                    </div>

                    {{-- Primary Actions: 1-Click WhatsApp + Copy Full Message --}}
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 pt-1">
                        <a
                            href="{{ $cred['whatsapp_url'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="flex-1 inline-flex items-center justify-center gap-2 min-h-[46px] px-5 rounded-xl bg-melk-emerald hover:bg-melk-emerald-dark text-white font-black text-xs sm:text-sm transition shadow-sm"
                        >
                            <svg class="w-4 h-4 text-melk-pistachio shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.49 0 .14 5.35.14 11.92c0 2.1.55 4.15 1.59 5.95L0 24l6.31-1.65a11.9 11.9 0 0 0 5.75 1.47h.01c6.57 0 11.92-5.35 11.92-11.92 0-3.18-1.24-6.17-3.47-8.42Z"/></svg>
                            <span>إرسال البيانات عبر واتساب بضغطة زر</span>
                        </a>

                        <button
                            type="button"
                            @click="copyValue($root.dataset.copyMsg, 'copiedMsg')"
                            class="inline-flex items-center justify-center gap-2 min-h-[46px] px-5 rounded-xl bg-melk-pistachio hover:bg-melk-sage text-melk-emerald font-black text-xs sm:text-sm transition cursor-pointer"
                            x-text="copiedMsg ? 'تم نسخ الرسالة كاملة ✓' : 'نسخ رسالة الدخول كاملة'"
                        ></button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Persistent Top Summary Strip (Remains Visible If Modal Is Closed Before Refresh) --}}
        <div class="rounded-3xl bg-gradient-to-l from-melk-emerald via-[#0F3927] to-melk-emerald-dark text-white p-4 sm:p-5 shadow-md border border-melk-pistachio/50 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3 text-xs">
                <span class="px-2.5 py-1 rounded-full bg-melk-pistachio text-melk-emerald font-black">بيانات دخول {{ $cred['member_name'] }}</span>
                <span class="font-bold text-white/85" dir="ltr">{{ $cred['login_id'] }}</span>
                <span class="px-2.5 py-1 rounded-lg bg-white/15 font-black text-melk-pistachio tracking-wider tabular-nums" dir="ltr">{{ $cred['password'] }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ $cred['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 rounded-xl bg-melk-pistachio text-melk-emerald font-black text-xs hover:bg-white transition">
                    إرسال عبر واتساب
                </a>
                <button type="button" @click="copyValue($root.dataset.copyMsg, 'copiedMsg')" class="px-3.5 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white font-extrabold text-xs transition cursor-pointer" x-text="copiedMsg ? 'تم النسخ ✓' : 'نسخ الرسالة'"></button>
                <button type="button" @click="modalOpen = true" class="px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white/90 font-bold text-xs transition cursor-pointer">
                    عرض التفاصيل
                </button>
            </div>
        </div>
    </div>
@endif
