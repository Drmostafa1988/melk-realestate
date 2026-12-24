@if(session('portal_credentials_flash'))
    @php $cred = session('portal_credentials_flash'); @endphp
    <div
        x-data="{ copied: false }"
        class="rounded-3xl bg-gradient-to-br from-melk-emerald via-[#0F3927] to-melk-emerald-dark text-white p-5 sm:p-6 shadow-xl border-2 border-melk-pistachio/60 space-y-4"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-melk-pistachio text-melk-emerald text-[11px] font-black">
                    <span>بيانات دخول المالك جاهزة للتسليم</span>
                </span>
                <h3 class="mt-2 text-lg font-black text-white">حساب المالك: {{ $cred['member_name'] }}</h3>
                <p class="text-xs text-white/75 mt-0.5">تظهر كلمة المرور المؤقتة مرة واحدة فقط هنا لأغراض الأمان — أرسلها للمالك الآن عبر واتساب أو الإيميل.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if(($cred['email_status'] ?? '') === 'sent')
                    <span class="px-3 py-1.5 rounded-xl bg-melk-pistachio/20 border border-melk-pistachio/40 text-melk-pistachio text-xs font-extrabold">تم الإرسال للإيميل بنجاح</span>
                @elseif(!empty($cred['email']))
                    <span class="px-3 py-1.5 rounded-xl bg-amber-400/20 border border-amber-300/40 text-amber-100 text-xs font-extrabold">الإيميل: {{ $cred['email_status'] === 'skipped' ? 'لم يُفعّل الإرسال' : 'في السجل' }}</span>
                @else
                    <span class="px-3 py-1.5 rounded-xl bg-white/10 text-white/80 text-xs font-bold">بدون إيميل (استخدم واتساب)</span>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <div class="rounded-2xl bg-white/10 border border-white/15 p-3.5">
                <p class="text-white/65 font-bold">رابط بوابة الملاك</p>
                <p class="mt-1 font-black text-melk-pistachio truncate" dir="ltr">{{ $cred['portal_url'] }}</p>
            </div>
            <div class="rounded-2xl bg-white/10 border border-white/15 p-3.5">
                <p class="text-white/65 font-bold">الإيميل / رقم الموبايل</p>
                <p class="mt-1 font-black text-white tabular-nums" dir="ltr">{{ $cred['login_id'] }}</p>
            </div>
            <div class="rounded-2xl bg-white/10 border border-melk-pistachio/40 p-3.5">
                <p class="text-melk-pistachio font-bold">كلمة المرور المؤقتة</p>
                <p class="mt-1 text-base font-black text-white tracking-wider tabular-nums" dir="ltr">{{ $cred['password'] }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 pt-1">
            <a
                href="{{ $cred['whatsapp_url'] }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-2 min-h-[44px] px-5 rounded-xl bg-melk-pistachio text-melk-emerald font-black text-xs hover:bg-white transition shadow-sm"
            >
                <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.49 0 .14 5.35.14 11.92c0 2.1.55 4.15 1.59 5.95L0 24l6.31-1.65a11.9 11.9 0 0 0 5.75 1.47h.01c6.57 0 11.92-5.35 11.92-11.92 0-3.18-1.24-6.17-3.47-8.42Z"/></svg>
                <span>إرسال البيانات للمالك عبر واتساب بضغطة زر</span>
            </a>

            <button
                type="button"
                @click="
                    const txt = @js($cred['copy_text']);
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(txt);
                    } else {
                        const ta = document.createElement('textarea');
                        ta.value = txt;
                        document.body.appendChild(ta);
                        ta.select();
                        document.execCommand('copy');
                        ta.remove();
                    }
                    copied = true;
                    setTimeout(() => copied = false, 2500);
                "
                class="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white font-extrabold text-xs transition cursor-pointer"
            >
                <span x-text="copied ? 'تم نسخ رسالة البيانات!' : 'نسخ رسالة الدخول كاملة'"></span>
            </button>
        </div>
    </div>
@endif
