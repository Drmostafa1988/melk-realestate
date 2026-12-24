@extends('admin.layouts.admin')

@section('title', 'مركز البريد والقوالب')
@section('page_title', 'مركز البريد الإلكتروني الديناميكي والقوالب الذكية')

@section('header_actions')
    <span class="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-extrabold border {{ !empty($mailConfig['master_enabled']) ? 'bg-melk-sage/80 text-melk-emerald border-melk-sage-border' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
        <span class="w-2 h-2 rounded-full {{ !empty($mailConfig['master_enabled']) ? 'bg-melk-emerald' : 'bg-amber-500' }}"></span>
        <span>{{ !empty($mailConfig['master_enabled']) ? 'البريد مفعّل (' . strtoupper((string) ($mailConfig['driver'] ?? 'log')) . ')' : 'الإرسال البريدي موقوف مؤقتاً' }}</span>
    </span>
@endsection

@section('content')
<div class="space-y-6">
    {{-- Executive KPI Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3.5">
        <div class="rounded-2xl bg-white p-4 border border-melk-sand/90 shadow-xs">
            <p class="text-[11px] font-bold text-melk-muted">إجمالي الرسائل المرسلة</p>
            <p class="mt-1.5 text-2xl font-black text-melk-emerald tabular-nums">{{ number_format($stats['sent_total']) }}</p>
            <p class="mt-1 text-[11px] text-melk-muted">اليوم: <strong class="text-melk-ink tabular-nums">{{ $stats['sent_today'] }}</strong></p>
        </div>
        <div class="rounded-2xl bg-white p-4 border border-melk-sand/90 shadow-xs">
            <p class="text-[11px] font-bold text-melk-muted">القوالب المفعّلة</p>
            <p class="mt-1.5 text-2xl font-black text-melk-ink tabular-nums">{{ $stats['active_templates'] }} <span class="text-sm font-bold text-melk-muted">/ {{ $stats['total_templates'] }}</span></p>
            <p class="mt-1 text-[11px] text-melk-muted">تلقائية + يدوية (AR/EN)</p>
        </div>
        <div class="rounded-2xl bg-white p-4 border border-melk-sand/90 shadow-xs">
            <p class="text-[11px] font-bold text-melk-muted">عملاء لديهم بريد مسجّل</p>
            <p class="mt-1.5 text-2xl font-black text-melk-emerald tabular-nums">{{ number_format($stats['leads_with_email']) }}</p>
            <p class="mt-1 text-[11px] text-melk-muted">جاهزون للتواصل والحملات</p>
        </div>
        <div class="rounded-2xl bg-white p-4 border {{ $stats['failed_total'] > 0 ? 'border-rose-200 bg-rose-50/40' : 'border-melk-sand/90' }} shadow-xs">
            <p class="text-[11px] font-bold {{ $stats['failed_total'] > 0 ? 'text-rose-700' : 'text-melk-muted' }}">محاولات فاشلة</p>
            <p class="mt-1.5 text-2xl font-black tabular-nums {{ $stats['failed_total'] > 0 ? 'text-rose-700' : 'text-melk-ink' }}">{{ number_format($stats['failed_total']) }}</p>
            <p class="mt-1 text-[11px] text-melk-muted">قابلة لإعادة الإرسال بضغطة</p>
        </div>
        <div class="col-span-2 lg:col-span-1 rounded-2xl bg-melk-emerald text-white p-4 shadow-sm">
            <p class="text-[11px] font-bold text-melk-pistachio">حالة الربط الديناميكي</p>
            <p class="mt-1.5 text-base font-black truncate">{{ strtoupper((string) ($mailConfig['driver'] ?? 'log')) }}</p>
            <p class="mt-1 text-[11px] text-white/75 truncate" dir="ltr">{{ ($mailConfig['host'] ?? '') !== '' ? $mailConfig['host'] : 'Log Mode (آمن للتجربة)' }}</p>
        </div>
    </div>

    {{-- Clean Segmented Pill Tab Switcher --}}
    <div class="rounded-2xl bg-white p-2 border border-melk-sand/90 flex flex-wrap gap-1.5">
        @php
            $tabs = [
                'config' => 'إعدادات خادم البريد (SMTP)',
                'templates' => 'ستوديو القوالب الذكي (' . $stats['total_templates'] . ')',
                'campaign' => 'إرسال حملة مستهدفة',
                'logs' => 'سجل الإرسال والمتابعة (' . ($stats['sent_total'] + $stats['failed_total']) . ')',
            ];
        @endphp
        @foreach($tabs as $tKey => $tLabel)
            <a
                href="{{ route('admin.emails.index', ['tab' => $tKey]) }}"
                class="px-4 py-2.5 rounded-xl text-xs font-extrabold transition {{ $activeTab === $tKey ? 'bg-melk-emerald text-white shadow-xs' : 'text-melk-ink hover:bg-melk-cream' }}"
            >
                {{ $tLabel }}
            </a>
        @endforeach
    </div>

    {{-- ================================================================
         TAB 1: DYNAMIC SMTP & ROUTING CONFIGURATION (ZERO .ENV EDITS)
         ================================================================ --}}
    @if($activeTab === 'config')
        <div
            x-data="{
                driver: @js((string) ($mailConfig['driver'] ?? 'log')),
                host: @js((string) ($mailConfig['host'] ?? '')),
                port: @js((int) ($mailConfig['port'] ?? 587)),
                encryption: @js((string) ($mailConfig['encryption'] ?? 'tls')),
                presetHint: '',
                presets: @js($presets),
                applyPreset(key) {
                    const p = this.presets[key];
                    if (!p) return;
                    this.driver = p.driver;
                    this.host = p.host;
                    this.port = p.port;
                    this.encryption = p.encryption;
                    this.presetHint = p.hint;
                }
            }"
            class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start"
        >
            {{-- Main Dynamic Config Form --}}
            <form method="POST" action="{{ route('admin.emails.config.update') }}" class="xl:col-span-8 space-y-5">
                @csrf
                @method('PUT')

                {{-- Clear Architectural Guidance Banner --}}
                <div class="rounded-2xl bg-melk-sage/65 border border-melk-sage-border p-4 sm:p-5 space-y-1.5">
                    <p class="text-xs font-black text-melk-emerald">إدارة بريدية ديناميكية 100% — بدون تعديل ملف <code dir="ltr">.env</code></p>
                    <p class="text-xs text-melk-ink/85 leading-relaxed">
                        جميع إعدادات خادم البريد تُحفظ وتُطبّق لحظياً من هنا دون الحاجة للدخول على السيرفر. كلمة مرور الـ SMTP ومفاتيح الـ API تُشفّر تلقائياً داخل قاعدة البيانات، وفي حالة حدوث أي عطل مؤقت في الخادم الخارجي <strong>لا يتوقف تسجيل العملاء على الموقع أبداً</strong> بل يُسجّل الخطأ ويصلك تنبيه فوري على جرس الإشعارات.
                    </p>
                </div>

                {{-- Quick Provider Presets --}}
                <div class="rounded-2xl bg-white p-5 border border-melk-sand/90 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-black text-melk-emerald">تهيئة سريعة حسب مزود البريد (اضغط للملء التلقائي)</h2>
                        <span class="text-[11px] font-bold text-melk-muted">يضبط Host + Port + التشفير تلقائياً</span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach($presets as $pKey => $pInfo)
                            <button
                                type="button"
                                @click="applyPreset('{{ $pKey }}')"
                                class="px-3.5 py-2 rounded-xl border border-melk-sand bg-melk-alabaster hover:bg-melk-sage hover:border-melk-emerald/40 text-xs font-extrabold text-melk-ink transition cursor-pointer"
                            >
                                {{ $pInfo['label'] }}
                            </button>
                        @endforeach
                    </div>
                    <p x-show="presetHint" x-text="presetHint" x-cloak class="text-xs font-bold text-melk-emerald bg-melk-pistachio/45 px-3.5 py-2 rounded-xl"></p>
                </div>

                {{-- Server Settings Card --}}
                <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-melk-cream">
                        <div>
                            <h2 class="text-base font-black text-melk-ink">إعدادات الاتصال والـ SMTP</h2>
                            <p class="text-xs text-melk-muted mt-0.5">اختر «وضع التجربة Log» قبل الإطلاق، ثم انتقل إلى «SMTP» عند إدخال بيانات البريد الرسمي.</p>
                        </div>
                        <label class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-xl bg-melk-alabaster border border-melk-sand cursor-pointer">
                            <input type="checkbox" name="master_enabled" value="1" @checked(!empty($mailConfig['master_enabled']))>
                            <span class="text-xs font-black text-melk-emerald">تفعيل الإرسال البريدي العام</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-extrabold mb-1.5">محرك الإرسال (Driver) *</label>
                            <select name="driver" x-model="driver" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-bold">
                                <option value="smtp">SMTP (استضافة / Zoho / Gmail / Office365)</option>
                                <option value="log">Log Mode (وضع التجربة — بدون إرسال خارجي)</option>
                                <option value="resend">Resend API</option>
                                <option value="postmark">Postmark API</option>
                                <option value="sendmail">Sendmail (بريد السيرفر المحلي)</option>
                            </select>
                        </div>
                        <div x-show="driver === 'smtp'">
                            <label class="block text-xs font-extrabold mb-1.5">خادم SMTP (Host) *</label>
                            <input type="text" dir="ltr" name="host" x-model="host" placeholder="smtp.hostinger.com" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        </div>
                        <div x-show="driver === 'smtp'" class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-xs font-extrabold mb-1.5">المنفذ (Port)</label>
                                <input type="number" dir="ltr" name="port" x-model="port" min="1" max="65535" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm tabular-nums">
                            </div>
                            <div>
                                <label class="block text-xs font-extrabold mb-1.5">التشفير</label>
                                <select name="encryption" x-model="encryption" class="w-full min-h-[44px] px-2.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-bold">
                                    <option value="tls">TLS (587)</option>
                                    <option value="ssl">SSL (465)</option>
                                    <option value="none">بدون</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div x-show="driver === 'smtp'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-extrabold mb-1.5">اسم المستخدم (SMTP Username)</label>
                            <input type="text" dir="ltr" name="username" value="{{ $mailConfig['username'] ?? '' }}" placeholder="info@melkrealestate.eg" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        </div>
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <label class="text-xs font-extrabold">كلمة المرور (SMTP Password)</label>
                                @if($hasPassword)
                                    <span class="px-2 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald text-[10px] font-black">محفوظة ومشفّرة ✓</span>
                                @endif
                            </div>
                            <input type="password" dir="ltr" name="password" autocomplete="new-password" placeholder="{{ $hasPassword ? 'اتركه فارغاً للإبقاء على كلمة المرور الحالية' : 'أدخل كلمة مرور SMTP أو App Password' }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                            @if($hasPassword)
                                <label class="mt-1.5 inline-flex items-center gap-1.5 text-[11px] font-bold text-rose-700 cursor-pointer">
                                    <input type="checkbox" name="clear_password" value="1">
                                    <span>مسح كلمة المرور المحفوظة</span>
                                </label>
                            @endif
                        </div>
                    </div>

                    <div x-show="driver === 'resend' || driver === 'postmark'" x-cloak class="space-y-2">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-extrabold">مفتاح الخدمة (API Key / Token)</label>
                            @if($hasApiKey)
                                <span class="px-2 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald text-[10px] font-black">محفوظ ومشفّر ✓</span>
                            @endif
                        </div>
                        <input type="password" dir="ltr" name="api_key" autocomplete="new-password" placeholder="{{ $hasApiKey ? 'اتركه فارغاً للإبقاء على المفتاح الحالي' : 're_xxxxxxxx / postmark token' }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>

                    {{-- Sender Identity --}}
                    <div class="pt-4 border-t border-melk-cream grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-extrabold mb-1.5">اسم المُرسل (From Name) *</label>
                            <input type="text" name="from_name" required value="{{ $mailConfig['from_name'] ?? 'مِلك — Melk Real Estate' }}" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1.5">بريد المُرسل (From Address) *</label>
                            <input type="email" dir="ltr" name="from_address" required value="{{ $mailConfig['from_address'] ?? '' }}" placeholder="noreply@melkrealestate.eg" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1.5">بريد الرد (Reply-To)</label>
                            <input type="email" dir="ltr" name="reply_to_address" value="{{ $mailConfig['reply_to_address'] ?? '' }}" placeholder="info@melkrealestate.eg" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        </div>
                    </div>

                    {{-- Internal Routing --}}
                    <div class="pt-4 border-t border-melk-cream space-y-4">
                        <h3 class="text-sm font-black text-melk-emerald">توجيه تنبيهات العملاء الجدد للإدارة والمبيعات</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-extrabold mb-1.5">إيميلات الإدارة المستلمة للتنبيهات (افصل بفاصلة)</label>
                                <input type="text" dir="ltr" name="admin_recipients_text" value="{{ implode(', ', (array) ($mailConfig['admin_recipients'] ?? [])) }}" placeholder="admin@melkrealestate.eg, sales@melkrealestate.eg" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-extrabold mb-1.5">نسخة إضافية CC (اختياري)</label>
                                <input type="text" dir="ltr" name="cc_recipients_text" value="{{ implode(', ', (array) ($mailConfig['cc_recipients'] ?? [])) }}" placeholder="manager@melkrealestate.eg" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-2.5 text-xs font-bold text-melk-ink cursor-pointer">
                            <input type="checkbox" name="notify_assigned_agent" value="1" @checked(!empty($mailConfig['notify_assigned_agent']))>
                            <span>إرسال إيميل تنبيه تلقائي لمسؤول المبيعات فور إسناد عميل إليه من الـ CRM</span>
                        </label>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="min-h-[48px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark shadow-sm transition cursor-pointer">
                            حفظ وتفعيل إعدادات البريد
                        </button>
                    </div>
                </div>
            </form>

            {{-- Side Test Connection & Operational Notes --}}
            <div class="xl:col-span-4 space-y-5">
                <form method="POST" action="{{ route('admin.emails.test') }}" class="rounded-2xl bg-melk-emerald text-white p-6 shadow-md space-y-4">
                    @csrf
                    <div class="space-y-1">
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald text-[11px] font-black">فحص فوري</span>
                        <h3 class="text-lg font-black">اختبار اتصال البريد الإلكتروني</h3>
                        <p class="text-xs text-white/80 leading-relaxed">احفظ الإعدادات أولاً، ثم أرسل رسالة تجريبية لبريدك للتأكد أن الخادم يرسل بهوية «مِلك» بدون أخطاء.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-melk-pistachio mb-1.5">البريد المستهدف للاختبار</label>
                        <input type="email" dir="ltr" name="test_email" required value="{{ old('test_email', auth()->user()?->email) }}" class="w-full min-h-[44px] px-3.5 rounded-xl bg-white/12 border border-white/25 text-white placeholder:text-white/60 text-sm outline-none focus:border-melk-pistachio">
                    </div>
                    <button type="submit" class="w-full min-h-[46px] rounded-xl bg-melk-pistachio text-melk-emerald font-black text-sm hover:bg-white transition cursor-pointer">
                        إرسال رسالة اختبار الآن
                    </button>
                </form>

                <div class="rounded-2xl bg-white p-5 border border-melk-sand/90 space-y-3">
                    <h3 class="text-sm font-black text-melk-emerald">خريطة الإيميلات في منصة مِلك</h3>
                    <ul class="space-y-2.5 text-xs text-melk-ink/85 leading-relaxed">
                        <li class="p-3 rounded-xl bg-melk-alabaster border border-melk-sand/70">
                            <strong class="text-melk-emerald block">1. الإيميلات التلقائية (Automated):</strong>
                            تعمل فور تسجيل عميل جديد (تنبيه للإدارة + ترحيب للعميل إذا كتب بريده)، وعند إسناد عميل لمسؤول مبيعات، وعند إنشاء حساب موظف جديد.
                        </li>
                        <li class="p-3 rounded-xl bg-melk-alabaster border border-melk-sand/70">
                            <strong class="text-melk-emerald block">2. الإيميلات اليدوية من الـ CRM:</strong>
                            من داخل صفحة أي عميل يمكنك إضافة/تعديل بريده الإلكتروني (خاصةً من سجلوا من فورم الهيرو السريعة بالموبايل فقط) وإرسال بروشور المشروع PDF أو رسالة متابعة بضغطة زر.
                        </li>
                        <li class="p-3 rounded-xl bg-melk-alabaster border border-melk-sand/70">
                            <strong class="text-melk-emerald block">3. لغة العميل تلقائياً (AR / EN):</strong>
                            إذا سجّل العميل من النسخة الإنجليزية للموقع (`/en`) يصله الإيميل الترحيبي بالإنجليزية تلقائياً، وإذا سجّل من العربية يصله بالعربية.
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================
         TAB 2: SMART DYNAMIC TEMPLATE STUDIO (SPLIT SCREEN + LIVE PREVIEW)
         ================================================================ --}}
    @if($activeTab === 'templates' && $selectedTemplate)
        <div class="rounded-2xl bg-melk-sage/65 border border-melk-sage-border p-4 text-xs text-melk-ink/90 leading-relaxed">
            <strong class="text-melk-emerald">ستوديو القوالب الذكي:</strong> عدّل نصوص جميع الإيميلات التلقائية واليدوية بالعربية والإنجليزية. اضغط على أي <strong>متغيّر ذكي (Merge Tag)</strong> لإدراجه مباشرة في مكان المؤشر، ثم اضغط <strong>«معاينة حيّة بهوية مِلك»</strong> لمشاهدة الشكل النهائي قبل الحفظ.
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
            {{-- Templates Sidebar List --}}
            <div class="xl:col-span-4 space-y-4">
                <div class="rounded-2xl bg-white p-4 border border-melk-sand/90 space-y-2">
                    <p class="px-2 text-[11px] font-black text-melk-terracotta uppercase tracking-wide">إيميلات تلقائية (Automated)</p>
                    @foreach($templates->where('category', 'automated') as $tpl)
                        <a
                            href="{{ route('admin.emails.index', ['tab' => 'templates', 'template' => $tpl->key]) }}"
                            class="block p-3 rounded-xl border transition {{ $selectedTemplate->key === $tpl->key ? 'bg-melk-emerald text-white border-melk-emerald shadow-sm' : 'bg-melk-alabaster/70 text-melk-ink border-melk-sand/70 hover:bg-melk-sage/60' }}"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold">{{ $tpl->name_ar }}</span>
                                <span class="w-2 h-2 rounded-full shrink-0 {{ $tpl->is_active ? ($selectedTemplate->key === $tpl->key ? 'bg-melk-pistachio' : 'bg-emerald-500') : 'bg-amber-400' }}"></span>
                            </div>
                            <p class="mt-1 text-[11px] leading-relaxed {{ $selectedTemplate->key === $tpl->key ? 'text-white/75' : 'text-melk-muted' }} line-clamp-2">{{ $tpl->description_ar }}</p>
                        </a>
                    @endforeach
                </div>

                <div class="rounded-2xl bg-white p-4 border border-melk-sand/90 space-y-2">
                    <p class="px-2 text-[11px] font-black text-melk-emerald uppercase tracking-wide">قوالب يدوية للمبيعات والـ CRM (Manual)</p>
                    @foreach($templates->where('category', 'manual') as $tpl)
                        <a
                            href="{{ route('admin.emails.index', ['tab' => 'templates', 'template' => $tpl->key]) }}"
                            class="block p-3 rounded-xl border transition {{ $selectedTemplate->key === $tpl->key ? 'bg-melk-emerald text-white border-melk-emerald shadow-sm' : 'bg-melk-alabaster/70 text-melk-ink border-melk-sand/70 hover:bg-melk-sage/60' }}"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold">{{ $tpl->name_ar }}</span>
                                <span class="w-2 h-2 rounded-full shrink-0 {{ $tpl->is_active ? ($selectedTemplate->key === $tpl->key ? 'bg-melk-pistachio' : 'bg-emerald-500') : 'bg-amber-400' }}"></span>
                            </div>
                            <p class="mt-1 text-[11px] leading-relaxed {{ $selectedTemplate->key === $tpl->key ? 'text-white/75' : 'text-melk-muted' }} line-clamp-2">{{ $tpl->description_ar }}</p>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Template Editor + Live Branded Preview --}}
            <div
                x-data="{
                    lang: 'ar',
                    previewOpen: false,
                    previewMode: 'desktop',
                    previewLoading: false,
                    previewSubject: '',
                    previewHtml: '',
                    subjectAr: @js($selectedTemplate->subject_ar),
                    subjectEn: @js((string) ($selectedTemplate->subject_en ?? '')),
                    bodyAr: @js($selectedTemplate->body_ar),
                    bodyEn: @js((string) ($selectedTemplate->body_en ?? '')),
                    ctaAr: @js((string) ($selectedTemplate->cta_label_ar ?? '')),
                    ctaEn: @js((string) ($selectedTemplate->cta_label_en ?? '')),
                    ctaUrl: @js((string) ($selectedTemplate->cta_url_placeholder ?? '')),
                    insertTag(tag) {
                        const token = '{' + tag + '}';
                        const ref = this.lang === 'ar' ? this.$refs.bodyAr : this.$refs.bodyEn;
                        if (!ref) return;
                        const start = ref.selectionStart ?? ref.value.length;
                        const end = ref.selectionEnd ?? ref.value.length;
                        const updated = ref.value.slice(0, start) + token + ref.value.slice(end);
                        if (this.lang === 'ar') this.bodyAr = updated;
                        else this.bodyEn = updated;
                        this.$nextTick(() => {
                            ref.focus();
                            ref.setSelectionRange(start + token.length, start + token.length);
                        });
                    },
                    async loadPreview() {
                        this.previewLoading = true;
                        this.previewOpen = true;
                        try {
                            const res = await fetch('{{ route('admin.emails.templates.preview', $selectedTemplate) }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                                },
                                body: JSON.stringify({
                                    locale: this.lang,
                                    subject: this.lang === 'ar' ? this.subjectAr : this.subjectEn,
                                    body: this.lang === 'ar' ? this.bodyAr : this.bodyEn,
                                    cta_label: this.lang === 'ar' ? this.ctaAr : this.ctaEn,
                                    cta_url: this.ctaUrl
                                })
                            });
                            const data = await res.json();
                            this.previewSubject = data.subject || '';
                            this.previewHtml = data.html || '';
                        } catch (e) {
                            this.previewSubject = 'خطأ في تحميل المعاينة';
                        } finally {
                            this.previewLoading = false;
                        }
                    }
                }"
                class="xl:col-span-8 space-y-5"
            >
                <form method="POST" action="{{ route('admin.emails.templates.update', $selectedTemplate) }}" class="rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                    @csrf
                    @method('PUT')

                    <div class="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-melk-cream">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black {{ $selectedTemplate->category === 'automated' ? 'bg-melk-pistachio text-melk-emerald' : 'bg-melk-sage text-melk-emerald' }}">
                                    {{ $selectedTemplate->category === 'automated' ? 'تلقائي Automated' : 'يدوي Manual CRM' }}
                                </span>
                                <code class="text-[11px] text-melk-muted" dir="ltr">{{ $selectedTemplate->key }}</code>
                            </div>
                            <h2 class="mt-1.5 text-lg font-black text-melk-ink">{{ $selectedTemplate->name_ar }}</h2>
                            <p class="text-xs text-melk-muted mt-0.5">{{ $selectedTemplate->description_ar }}</p>
                        </div>

                        <label class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-melk-alabaster border border-melk-sand cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked($selectedTemplate->is_active)>
                            <span class="text-xs font-extrabold text-melk-emerald">القالب مفعّل</span>
                        </label>
                    </div>

                    {{-- Language Toggle + Merge Tags Bar --}}
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="inline-flex rounded-xl bg-melk-cream p-1 border border-melk-sand/70">
                            <button type="button" @click="lang = 'ar'" class="px-4 py-1.5 rounded-lg text-xs font-extrabold transition cursor-pointer" :class="lang === 'ar' ? 'bg-melk-emerald text-white' : 'text-melk-ink'">النسخة العربية (AR)</button>
                            <button type="button" @click="lang = 'en'" class="px-4 py-1.5 rounded-lg text-xs font-extrabold transition cursor-pointer" :class="lang === 'en' ? 'bg-melk-emerald text-white' : 'text-melk-ink'">English Version (EN)</button>
                        </div>
                        <button type="button" @click="loadPreview()" class="px-4 py-2 rounded-xl bg-melk-pistachio text-melk-emerald text-xs font-black hover:bg-melk-pistachio-soft border border-melk-emerald/15 transition cursor-pointer">
                            معاينة حيّة بهوية مِلك
                        </button>
                    </div>

                    {{-- Clickable Merge Tag Chips --}}
                    @if(!empty($selectedTemplate->available_variables))
                        <div class="p-3.5 rounded-xl bg-melk-alabaster border border-melk-sand/80 space-y-2">
                            <p class="text-[11px] font-extrabold text-melk-muted">المتغيرات الذكية المتاحة (اضغط على أي متغيّر لإدراجه في نص الرسالة — يمكنك استخدام <code dir="ltr">**نص**</code> للتعريض):</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($selectedTemplate->available_variables as $varName)
                                    <button
                                        type="button"
                                        @click="insertTag('{{ $varName }}')"
                                        dir="ltr"
                                        class="px-2.5 py-1 rounded-lg bg-white border border-melk-sage-border text-[11px] font-bold text-melk-emerald hover:bg-melk-emerald hover:text-white transition cursor-pointer"
                                    >
                                        { {{ $varName }} }
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Arabic Fields --}}
                    <div x-show="lang === 'ar'" class="space-y-4">
                        <div>
                            <label class="block text-xs font-extrabold mb-1.5">عنوان الإيميل — Subject (عربي) *</label>
                            <input type="text" name="subject_ar" required x-model="subjectAr" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1.5">نص التمهيد المختصر (Preheader — يظهر بجوار العنوان في صندوق الوارد)</label>
                            <input type="text" name="preheader_ar" value="{{ $selectedTemplate->preheader_ar }}" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1.5">محتوى الرسالة (عربي) *</label>
                            <textarea x-ref="bodyAr" name="body_ar" rows="9" required x-model="bodyAr" class="w-full p-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm leading-relaxed"></textarea>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-extrabold mb-1.5">نص الزر (CTA Button — عربي)</label>
                                <input type="text" name="cta_label_ar" x-model="ctaAr" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-extrabold mb-1.5">رابط الزر (أو متغيّر مثل {lead_admin_url} / {whatsapp_url})</label>
                                <input type="text" dir="ltr" name="cta_url_placeholder" x-model="ctaUrl" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                            </div>
                        </div>
                    </div>

                    {{-- English Fields --}}
                    <div x-show="lang === 'en'" x-cloak class="space-y-4">
                        <div>
                            <label class="block text-xs font-extrabold mb-1.5">Email Subject (English)</label>
                            <input type="text" dir="ltr" name="subject_en" x-model="subjectEn" class="w-full min-h-[44px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1.5">Preheader (English)</label>
                            <input type="text" dir="ltr" name="preheader_en" value="{{ $selectedTemplate->preheader_en }}" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1.5">Email Body (English)</label>
                            <textarea x-ref="bodyEn" dir="ltr" name="body_en" rows="9" x-model="bodyEn" class="w-full p-4 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm leading-relaxed"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-extrabold mb-1.5">CTA Button Label (English)</label>
                            <input type="text" dir="ltr" name="cta_label_en" x-model="ctaEn" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        </div>
                    </div>

                    <div class="pt-2 flex flex-wrap items-center justify-between gap-3">
                        <button type="submit" class="min-h-[46px] px-7 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark transition cursor-pointer">
                            حفظ تعديلات القالب
                        </button>
                        <button
                            type="submit"
                            form="reset-template-form"
                            onclick="return confirm('استعادة النص الافتراضي الأصلي لهذا القالب؟')"
                            class="px-4 py-2.5 rounded-xl bg-melk-cream text-melk-ink text-xs font-bold hover:bg-melk-sand transition cursor-pointer"
                        >
                            استعادة النص الافتراضي
                        </button>
                    </div>
                </form>

                <form id="reset-template-form" method="POST" action="{{ route('admin.emails.templates.reset', $selectedTemplate) }}" class="hidden">
                    @csrf
                </form>

                {{-- Live Branded Preview Frame --}}
                <div x-show="previewOpen" x-cloak x-transition class="rounded-2xl bg-white p-5 border border-melk-emerald/30 shadow-md space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-melk-cream">
                        <div>
                            <p class="text-xs font-black text-melk-emerald">معاينة حيّة ببيانات تجريبية واقعية</p>
                            <p class="text-xs font-bold text-melk-ink mt-0.5">العنوان: <span x-text="previewSubject"></span></p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="previewMode = 'desktop'" class="px-3 py-1 rounded-lg text-[11px] font-bold cursor-pointer" :class="previewMode === 'desktop' ? 'bg-melk-emerald text-white' : 'bg-melk-cream text-melk-ink'">ديسكتوب</button>
                            <button type="button" @click="previewMode = 'mobile'" class="px-3 py-1 rounded-lg text-[11px] font-bold cursor-pointer" :class="previewMode === 'mobile' ? 'bg-melk-emerald text-white' : 'bg-melk-cream text-melk-ink'">موبايل</button>
                            <button type="button" @click="previewOpen = false" class="px-2.5 py-1 rounded-lg bg-melk-cream text-melk-muted text-xs font-bold cursor-pointer">إغلاق</button>
                        </div>
                    </div>
                    <div class="flex justify-center bg-melk-cream/70 p-3 rounded-xl">
                        <template x-if="previewLoading">
                            <p class="py-12 text-xs font-bold text-melk-muted">جارٍ توليد المعاينة...</p>
                        </template>
                        <iframe
                            x-show="!previewLoading"
                            :srcdoc="previewHtml"
                            sandbox="allow-same-origin"
                            class="rounded-xl border border-melk-sand bg-white transition-all duration-200"
                            :class="previewMode === 'mobile' ? 'w-[375px] h-[560px]' : 'w-full h-[560px]'"
                            title="معاينة الإيميل"
                        ></iframe>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================
         TAB 3: TARGETED MANUAL CAMPAIGN / PROJECT UPDATE SENDER
         ================================================================ --}}
    @if($activeTab === 'campaign')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <form method="POST" action="{{ route('admin.emails.campaigns.send') }}" class="lg:col-span-8 rounded-2xl bg-white p-6 border border-melk-sand/90 space-y-5">
                @csrf
                <div class="rounded-xl bg-melk-sage/65 border border-melk-sage-border p-4 text-xs text-melk-ink/90 leading-relaxed">
                    <strong class="text-melk-emerald block mb-1">إرسال تحديث مشروع أو طرح جديد لمجموعة عملاء مستهدفة:</strong>
                    يُرسل البريد تلقائياً فقط للعملاء الذين لديهم بريد إلكتروني مسجّل (حالياً <strong class="text-melk-emerald tabular-nums">{{ $stats['leads_with_email'] }}</strong> عميل)، مع مراعاة لغة تسجيل كل عميل (`AR`/`EN`) وبحد أقصى 50 عميلاً في الدفعة لحماية سمعة خادم البريد.
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">اختر القالب *</label>
                        <select name="template_id" required class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-bold">
                            @foreach($templates->where('category', 'manual') as $tpl)
                                <option value="{{ $tpl->id }}">{{ $tpl->name_ar }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">المشروع المُراد إرسال تفاصيله (اختياري)</label>
                        <select name="project_id" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-bold">
                            <option value="">بدون ربط بمشروع محدد</option>
                            @foreach($projects as $p)
                                <option value="{{ $p->id }}">{{ $p->code ? "[{$p->code}] " : '' }}{{ $p->getTranslation('title', 'ar') }} {{ $p->hasBrochure() ? '(يوجد بروشور PDF)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">تصفية العملاء حسب الحالة</label>
                        <select name="filter_status" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-bold">
                            <option value="">كل الحالات</option>
                            @foreach(\App\Enums\LeadStatus::cases() as $st)
                                <option value="{{ $st->value }}">{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">تصفية العملاء المهتمين بمشروع محدد</label>
                        <select name="filter_project_id" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-bold">
                            <option value="">كل المشاريع</option>
                            @foreach($projects as $p)
                                <option value="{{ $p->id }}">{{ $p->getTranslation('title', 'ar') }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-extrabold mb-1.5">نص التحديث أو الرسالة المخصصة (يُدرج مكان <code dir="ltr">{custom_note}</code>)</label>
                    <textarea name="custom_note" rows="4" placeholder="مثال: يسعدنا إبلاغكم بفتح باب الانضمام لآخر 3 وحدات في مشروع أكتوبر الجديدة بخصم التكلفة الفعلي..." class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-sm outline-none focus:bg-white focus:border-melk-emerald"></textarea>
                </div>

                <label class="inline-flex items-center gap-2.5 text-xs font-bold text-melk-ink cursor-pointer">
                    <input type="checkbox" name="attach_brochure" value="1">
                    <span>إرفاق ملف بروشور المشروع (PDF) مع الرسالة تلقائياً إن وُجد</span>
                </label>

                <div>
                    <button type="submit" onclick="return confirm('تأكيد إرسال الحملة المستهدفة للعملاء المطابقين؟')" class="min-h-[48px] px-8 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark transition cursor-pointer">
                        إرسال الحملة المستهدفة الآن
                    </button>
                </div>
            </form>

            <div class="lg:col-span-4 rounded-2xl bg-white p-5 border border-melk-sand/90 space-y-3">
                <h3 class="text-sm font-black text-melk-emerald">متى أستخدم الحملة vs الإرسال الفردي؟</h3>
                <p class="text-xs text-melk-muted leading-relaxed">
                    • استخدم <strong>الإرسال الفردي من داخل ملف العميل</strong> عند متابعة عميل معين بعد مكالمة أو إرسال بروشور خاص له.<br><br>
                    • استخدم <strong>الحملة المستهدفة هنا</strong> عند إطلاق مشروع جديد، أو إرسال تحديث إنجاز هندسي لمجموعة من العملاء المهتمين بنفس المشروع أو المنطقة.
                </p>
            </div>
        </div>
    @endif

    {{-- ================================================================
         TAB 4: EMAIL DELIVERY LOGS & 1-CLICK RETRY
         ================================================================ --}}
    @if($activeTab === 'logs')
        <div class="space-y-4">
            <form method="GET" action="{{ route('admin.emails.index') }}" class="rounded-2xl bg-white p-4 border border-melk-sand/90 grid grid-cols-1 sm:grid-cols-12 gap-3">
                <input type="hidden" name="tab" value="logs">
                <input type="search" name="log_q" value="{{ $logFilters['log_q'] }}" placeholder="بحث بالمستلم أو العنوان..." class="sm:col-span-4 min-h-[40px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                <select name="log_status" class="sm:col-span-3 min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                    <option value="">كل الحالات</option>
                    <option value="sent" @selected($logFilters['log_status'] === 'sent')>تم الإرسال</option>
                    <option value="failed" @selected($logFilters['log_status'] === 'failed')>فشل الإرسال</option>
                    <option value="skipped" @selected($logFilters['log_status'] === 'skipped')>تم التخطي</option>
                </select>
                <select name="log_trigger" class="sm:col-span-3 min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                    <option value="">كل الأنواع</option>
                    <option value="automated" @selected($logFilters['log_trigger'] === 'automated')>تلقائي</option>
                    <option value="manual" @selected($logFilters['log_trigger'] === 'manual')>يدوي (CRM)</option>
                    <option value="campaign" @selected($logFilters['log_trigger'] === 'campaign')>حملة مستهدفة</option>
                    <option value="test" @selected($logFilters['log_trigger'] === 'test')>اختبار اتصال</option>
                </select>
                <button type="submit" class="sm:col-span-2 min-h-[40px] rounded-xl bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">تصفية</button>
            </form>

            <div class="rounded-2xl bg-white border border-melk-sand/90 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-start">
                        <thead class="bg-melk-alabaster text-xs font-extrabold text-melk-muted border-b border-melk-sand">
                            <tr>
                                <th class="py-3.5 px-4 text-start">المستلم</th>
                                <th class="py-3.5 px-4 text-start">العنوان / القالب</th>
                                <th class="py-3.5 px-4 text-start">النوع والمحرك</th>
                                <th class="py-3.5 px-4 text-start">الحالة</th>
                                <th class="py-3.5 px-4 text-start">التوقيت</th>
                                <th class="py-3.5 px-4 text-end">إجراء</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-melk-cream">
                            @forelse($logs as $log)
                                <tr class="hover:bg-melk-alabaster/60">
                                    <td class="py-3.5 px-4">
                                        <p class="font-extrabold text-xs text-melk-ink" dir="ltr">{{ $log->recipient_email }}</p>
                                        @if($log->recipient_name)<p class="text-[11px] text-melk-muted">{{ $log->recipient_name }}</p>@endif
                                        @if($log->lead)
                                            <a href="{{ route('admin.leads.show', $log->lead) }}" class="text-[11px] font-bold text-melk-emerald hover:underline">ملف العميل ←</a>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-xs">
                                        <p class="font-bold text-melk-ink">{{ $log->subject }}</p>
                                        <p class="text-[11px] text-melk-muted mt-0.5">
                                            {{ $log->template_key ?: 'custom' }}
                                            @if($log->attachment_name)
                                                • <span class="text-melk-emerald font-bold">مرفق: {{ $log->attachment_name }}</span>
                                            @endif
                                        </p>
                                        @if($log->error_message)
                                            <p class="mt-1 text-[11px] font-bold text-rose-700 bg-rose-50 px-2.5 py-1 rounded-lg">{{ $log->error_message }}</p>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-xs">
                                        <span class="inline-block px-2 py-0.5 rounded-md bg-melk-sage/75 text-melk-emerald text-[11px] font-extrabold">{{ $log->triggerLabel() }}</span>
                                        <p class="text-[11px] text-melk-muted mt-0.5">{{ strtoupper((string) ($log->mailer_used ?? '—')) }} • {{ strtoupper($log->locale) }}</p>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-extrabold border {{ $log->statusBadgeClasses() }}">
                                            {{ $log->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-xs text-melk-muted tabular-nums whitespace-nowrap">
                                        {{ $log->created_at?->format('Y-m-d H:i') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-end whitespace-nowrap">
                                        @if($log->status === 'failed' && !str_contains((string) $log->body_html, '[REDACTED_CREDENTIALS]'))
                                            <form method="POST" action="{{ route('admin.emails.logs.retry', $log) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-melk-emerald text-white text-xs font-extrabold hover:bg-melk-emerald-dark cursor-pointer">
                                                    إعادة إرسال
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-[11px] text-melk-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-12 text-center text-melk-muted font-bold">لا توجد رسائل مسجّلة حتى الآن.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-melk-cream">{{ $logs->links() }}</div>
            </div>
        </div>
    @endif
</div>
@endsection
