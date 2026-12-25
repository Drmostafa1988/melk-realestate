@extends('admin.layouts.admin')

@section('title', 'تفاصيل العميل: ' . $lead->full_name)
@section('page_title', 'ملف العميل: ' . $lead->full_name)

@section('header_actions')
    <a href="{{ $lead->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-melk-emerald text-white text-xs font-extrabold hover:bg-melk-emerald-dark border border-melk-pistachio/35 transition">
        <svg class="w-4 h-4 text-melk-pistachio shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.49 0 .14 5.35.14 11.92c0 2.1.55 4.15 1.59 5.95L0 24l6.31-1.65a11.9 11.9 0 0 0 5.75 1.47h.01c6.57 0 11.92-5.35 11.92-11.92 0-3.18-1.24-6.17-3.47-8.42ZM12.07 21.8h-.01a9.88 9.88 0 0 1-5.04-1.38l-.36-.21-3.74.98 1-3.65-.24-.38a9.86 9.86 0 0 1-1.51-5.24c0-5.46 4.44-9.9 9.9-9.9 2.64 0 5.13 1.03 7 2.9a9.84 9.84 0 0 1 2.9 7c0 5.46-4.44 9.88-9.9 9.88Zm5.43-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.21 3.08.15.2 2.1 3.21 5.09 4.5.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/></svg>
        <span>واتساب مباشر</span>
    </a>
    <a href="{{ route('admin.leads.index') }}" class="px-4 py-2 rounded-xl bg-melk-cream text-melk-ink text-xs font-bold hover:bg-melk-sand transition">رجوع للقائمة</a>
@endsection

@section('content')
@php
    $brochureProjectsMap = $projects->mapWithKeys(fn ($p) => [$p->id => $p->hasBrochure()])->all();
    $defaultProjectId = $lead->project_id ?: ($projects->first()?->id ?? '');
@endphp

<div class="mb-5">
    @include('admin.portal._credentials_banner')
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    {{-- Main Lead Details, Manual Email Composer & Activity Timeline --}}
    <div class="lg:col-span-8 space-y-6">
        <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 shadow-xs">
            <h2 class="text-base font-black text-melk-emerald mb-4">بيانات العميل والاحتياج العقاري</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="p-3.5 rounded-xl bg-melk-alabaster"><dt class="text-xs text-melk-muted">الاسم</dt><dd class="font-extrabold mt-0.5">{{ $lead->full_name }}</dd></div>
                <div class="p-3.5 rounded-xl bg-melk-alabaster"><dt class="text-xs text-melk-muted">الموبايل / واتساب</dt><dd class="font-extrabold mt-0.5 tabular-nums" dir="ltr">{{ $lead->phone }}</dd></div>
                <div class="p-3.5 rounded-xl bg-melk-alabaster">
                    <dt class="text-xs text-melk-muted">البريد الإلكتروني</dt>
                    <dd class="font-extrabold mt-0.5 {{ $lead->email ? 'text-melk-emerald' : 'text-melk-muted' }}" dir="ltr">
                        {{ $lead->email ?: 'غير مسجّل بعد — أضفه من خانة التعديل أو الإرسال' }}
                    </dd>
                </div>
                <div class="p-3.5 rounded-xl bg-melk-alabaster"><dt class="text-xs text-melk-muted">المنطقة المفضلة</dt><dd class="font-bold mt-0.5">{{ $lead->preferred_city ?: '—' }}</dd></div>
                <div class="p-3.5 rounded-xl bg-melk-alabaster"><dt class="text-xs text-melk-muted">شريحة الميزانية</dt><dd class="font-extrabold text-melk-emerald mt-0.5">{{ $lead->budget_tier ?: '—' }}</dd></div>
                <div class="p-3.5 rounded-xl bg-melk-alabaster"><dt class="text-xs text-melk-muted">نوع السكن / التوقيت</dt><dd class="font-bold mt-0.5">{{ $lead->property_type?->label('ar') ?: '—' }} • {{ $lead->target_timeline?->label('ar') ?: '—' }}</dd></div>
                @if($lead->calculator_budget_egp)
                    <div class="p-3.5 rounded-xl bg-melk-pistachio/45"><dt class="text-xs text-melk-emerald font-bold">ميزانية الحاسبة</dt><dd class="font-black text-melk-emerald mt-0.5 tabular-nums">{{ number_format($lead->calculator_budget_egp) }} ج.م</dd></div>
                    <div class="p-3.5 rounded-xl bg-melk-pistachio/45"><dt class="text-xs text-melk-emerald font-bold">التوفير المتوقع</dt><dd class="font-black text-melk-emerald mt-0.5 tabular-nums">{{ number_format($lead->calculator_estimated_saving_egp) }} ج.م</dd></div>
                @endif
            </dl>
            @if($lead->message)
                <div class="mt-4 p-4 rounded-xl bg-melk-cream text-sm leading-relaxed">
                    <p class="text-xs font-extrabold text-melk-terracotta mb-1">رسالة العميل:</p>
                    <p>{{ $lead->message }}</p>
                </div>
            @endif
            <div class="mt-4 pt-4 border-t border-melk-cream flex flex-wrap gap-3 text-xs text-melk-muted">
                <span>المصدر: <strong>{{ \App\Http\Controllers\Admin\LeadController::sourceLabels()[$lead->source_page] ?? $lead->source_page }}</strong></span>
                <span>لغة التسجيل: <strong>{{ $lead->locale === 'en' ? 'English' : 'العربية' }}</strong></span>
                @if($lead->utm_source)<span>UTM Source: <strong>{{ $lead->utm_source }}</strong></span>@endif
                @if($lead->utm_campaign)<span>UTM Campaign: <strong>{{ $lead->utm_campaign }}</strong></span>@endif
                @if($lead->project)<span>المشروع: <strong>{{ $lead->project->getTranslation('title', 'ar') }}</strong></span>@endif
            </div>
        </div>

        {{-- Smart Manual Email & Brochure PDF Sender Panel --}}
        <div
            x-data="{
                templateKey: 'manual_project_brochure',
                projectId: @js((string) $defaultProjectId),
                brochureMap: @js($brochureProjectsMap),
                attachBrochure: true,
                get selectedHasBrochure() {
                    return !!this.brochureMap[this.projectId];
                }
            }"
            class="rounded-2xl bg-white p-6 border border-melk-emerald/25 shadow-xs space-y-4"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-black text-melk-emerald">إرسال بريد إلكتروني / بروشور مشروع للعميل (يدوي)</h2>
                    <p class="text-xs text-melk-muted mt-0.5">يُرسل الرسالة بهوية «مِلك» الرسمية ويُسجّلها تلقائياً في سجل المتابعة أدناه.</p>
                </div>
                @if(auth()->user()->isSuperAdmin() || auth()->user()->can('emails.manage') || auth()->user()->can('settings.manage'))
                    <a href="{{ route('admin.emails.index', ['tab' => 'templates']) }}" class="text-xs font-extrabold text-melk-emerald hover:underline">تعديل القوالب ←</a>
                @endif
            </div>

            {{-- Explicit Operational Note Requested by User --}}
            <div class="rounded-xl bg-melk-sage/65 border border-melk-sage-border p-3.5 text-xs text-melk-ink/90 leading-relaxed">
                <strong class="text-melk-emerald">ملاحظة تشغيلية ذكية:</strong>
                فورم الهيرو السريعة تكتفي بالاسم والموبايل لرفع سرعة التسجيل. إذا سجّل العميل بالموبايل فقط وحصلت على بريده الإلكتروني أثناء المكالمة، يمكنك كتابة بريده هنا مباشرة (أو في لوحة التعديل الجانبية) — سيُحفظ تلقائياً في ملف العميل ويُرسل له البروشور PDF أو رسالة المتابعة بضغطة زر!
            </div>

            <form method="POST" action="{{ route('admin.leads.send-email', $lead) }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">البريد الإلكتروني للعميل *</label>
                        <input type="email" dir="ltr" name="recipient_email" required value="{{ old('recipient_email', $lead->email) }}" placeholder="client@example.com" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">قالب الرسالة *</label>
                        <select name="template_key" x-model="templateKey" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs sm:text-sm font-bold">
                            @foreach($manualTemplates as $mt)
                                <option value="{{ $mt->key }}">{{ $mt->name_ar }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-extrabold mb-1.5">المشروع المرتبط بالرسالة / البروشور</label>
                        <select name="project_id" x-model="projectId" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs sm:text-sm font-bold">
                            <option value="">بدون مشروع محدد</option>
                            @foreach($projects as $p)
                                <option value="{{ $p->id }}">{{ $p->code ? "[{$p->code}] " : '' }}{{ $p->getTranslation('title', 'ar') }} {{ $p->hasBrochure() ? '— PDF متاح ✓' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">لغة الرسالة</label>
                        <select name="locale" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs sm:text-sm font-bold">
                            <option value="ar" @selected($lead->locale !== 'en')>العربية (AR)</option>
                            <option value="en" @selected($lead->locale === 'en')>English (EN)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-extrabold mb-1.5">عنوان مخصص (اختياري — اتركه فارغاً لاستخدام عنوان القالب التلقائي)</label>
                    <input type="text" name="subject" value="{{ old('subject') }}" placeholder="مثال: بروشور مشروع مِلك أكتوبر الجديدة وتفاصيل السداد" class="w-full min-h-[42px] px-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm">
                </div>

                <div>
                    <label class="block text-xs font-extrabold mb-1.5">رسالة / ملاحظة مخصصة للعميل (تُدرج داخل القالب)</label>
                    <textarea name="custom_note" rows="3" placeholder="مثال: سعدت بمكالمتك اليوم يا أستاذ {{ $lead->full_name }}، مرفق لحضرتك البروشور الكامل وموعد جلستنا يوم الخميس الساعة 4 عصراً..." class="w-full p-3.5 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm">{{ old('custom_note') }}</textarea>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-extrabold cursor-pointer" :class="selectedHasBrochure ? 'text-melk-emerald' : 'text-melk-muted'">
                        <input type="checkbox" name="attach_brochure" value="1" x-model="attachBrochure" :disabled="!selectedHasBrochure">
                        <span x-show="selectedHasBrochure">إرفاق ملف بروشور المشروع (PDF) تلقائياً مع الرسالة</span>
                        <span x-show="!selectedHasBrochure" x-cloak>اختر مشروعاً يحتوي على بروشور PDF لتفعيل الإرفاق</span>
                    </label>
                    <button type="submit" class="min-h-[44px] px-6 rounded-xl bg-melk-emerald text-white text-xs sm:text-sm font-black hover:bg-melk-emerald-dark transition cursor-pointer">
                        إرسال البريد الإلكتروني الآن
                    </button>
                </div>
            </form>

            @if($lead->emailLogs->isNotEmpty())
                <div class="pt-4 border-t border-melk-cream space-y-2">
                    <p class="text-xs font-black text-melk-ink">آخر الإيميلات المرسلة لهذا العميل ({{ $lead->emailLogs->count() }})</p>
                    <div class="space-y-2">
                        @foreach($lead->emailLogs->take(5) as $eLog)
                            <div class="p-3 rounded-xl bg-melk-alabaster border border-melk-sand/70 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div>
                                    <p class="font-bold text-melk-ink">{{ $eLog->subject }}</p>
                                    <p class="text-[11px] text-melk-muted">
                                        {{ $eLog->triggerLabel() }} • {{ $eLog->sender?->name ?? 'تلقائي' }} • <span dir="ltr">{{ $eLog->created_at?->format('Y-m-d H:i') }}</span>
                                        @if($eLog->attachment_name) • <strong class="text-melk-emerald">PDF مرفق</strong> @endif
                                    </p>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border {{ $eLog->statusBadgeClasses() }}">
                                    {{ $eLog->statusLabel() }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Add Activity Note + Timeline --}}
        <div class="rounded-2xl bg-white p-6 border border-melk-sand/90 shadow-xs space-y-5">
            <h2 class="text-base font-black text-melk-emerald">سجل المتابعات والملاحظات</h2>

            <form method="POST" action="{{ route('admin.leads.notes.store', $lead) }}" class="space-y-3 p-4 rounded-xl bg-melk-alabaster border border-melk-sand/70">
                @csrf
                <div class="flex flex-wrap gap-2">
                    <select name="type" class="min-h-[40px] px-3 rounded-xl border border-melk-sand bg-white text-xs font-bold">
                        <option value="call">مكالمة هاتفية</option>
                        <option value="whatsapp">رسالة واتساب</option>
                        <option value="note">ملاحظة داخلية</option>
                    </select>
                </div>
                <textarea name="body" rows="2" required placeholder="سجّل ملخص المكالمة أو الخطوة القادمة مع العميل..." class="w-full p-3 rounded-xl border border-melk-sand bg-white text-sm outline-none focus:border-melk-emerald"></textarea>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">حفظ في السجل</button>
            </form>

            <div class="space-y-3">
                @foreach($lead->activities as $act)
                    <div class="p-4 rounded-xl border {{ $act->type === 'email' ? 'border-melk-sage-border bg-melk-sage/30' : 'border-melk-cream bg-melk-alabaster/60' }}">
                        <div class="flex items-center justify-between text-xs text-melk-muted mb-1">
                            <span class="font-extrabold text-melk-ink">{{ $act->user?->name ?? 'النظام' }}</span>
                            <span class="tabular-nums">{{ $act->created_at?->format('Y-m-d H:i') }}</span>
                        </div>
                        <p class="text-sm text-melk-ink">{{ $act->body }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Pipeline Update Sidebar --}}
    <div class="lg:col-span-4 space-y-5">
        <form method="POST" action="{{ route('admin.leads.update', $lead) }}" class="rounded-2xl bg-white p-6 border border-melk-sand/90 shadow-xs space-y-4">
            @csrf
            @method('PATCH')
            <h2 class="text-base font-black text-melk-emerald">تحديث بيانات وحالة المتابعة</h2>

            <div>
                <label class="block text-xs font-extrabold mb-1.5">البريد الإلكتروني للعميل (إضافة / تعديل)</label>
                <input type="email" dir="ltr" name="email" value="{{ old('email', $lead->email) }}" placeholder="أضف الإيميل بعد المكالمة لإرسال البروشور..." class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster focus:bg-white focus:border-melk-emerald outline-none text-sm">
                <p class="mt-1 text-[11px] text-melk-muted">يُستخدم لإرسال البروشور ورسائل المتابعة اليدوية من هذا الملف.</p>
            </div>

            <div>
                <label class="block text-xs font-extrabold mb-1.5">الحالة الحالية</label>
                <select name="status" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-bold">
                    @foreach(\App\Enums\LeadStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected($lead->status === $st)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-extrabold mb-1.5">الأولوية</label>
                <select name="priority" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm font-bold">
                    @foreach(\App\Enums\LeadPriority::cases() as $pr)
                        <option value="{{ $pr->value }}" @selected($lead->priority === $pr)>{{ $pr->label() }}</option>
                    @endforeach
                </select>
            </div>

            @if(auth()->user()->isSuperAdmin() || auth()->user()->can('leads.manage'))
                <div>
                    <label class="block text-xs font-extrabold mb-1.5">مسؤول المبيعات</label>
                    <select name="assigned_to" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                        <option value="">غير مسند</option>
                        @foreach($agents as $a)
                            <option value="{{ $a->id }}" @selected($lead->assigned_to === $a->id)>{{ $a->name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[11px] text-melk-muted">عند تغيير المسؤول يصل له إشعار لحظي + إيميل تنبيه تلقائي.</p>
                </div>
            @endif

            <div>
                <label class="block text-xs font-extrabold mb-1.5">موعد المتابعة القادم</label>
                <input type="datetime-local" name="next_followup_at" value="{{ $lead->next_followup_at?->format('Y-m-d\TH:i') }}" class="w-full min-h-[44px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                <p class="mt-1 text-[11px] text-melk-muted">عند حلول الموعد سيظهر تذكير تلقائي في جرس الإشعارات.</p>
            </div>

            <button type="submit" class="w-full min-h-[46px] rounded-xl bg-melk-emerald text-white font-extrabold text-sm hover:bg-melk-emerald-dark transition cursor-pointer">حفظ التعديلات</button>
        </form>

        {{-- One-Click Manual Promotion to Co-Owners Transparency Portal (Strictly After Contract Signing) --}}
        @if(auth()->user()->isSuperAdmin() || auth()->user()->can('portal.manage'))
            <div class="rounded-2xl bg-gradient-to-br from-melk-emerald to-melk-emerald-dark text-white p-5 border border-melk-pistachio/35 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-black text-melk-pistachio">بوابة الملاك واتحاد المشروع</h3>
                    <span class="px-2 py-0.5 rounded-full bg-white/15 text-[10px] font-extrabold">يدوي بعد التعاقد</span>
                </div>

                @if($lead->portalMember)
                    <p class="text-xs text-white/85 leading-relaxed">
                        هذا العميل لديه بالفعل حساب مالك فعّال في بوابة الشفافية!
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('admin.portal.members.index', ['q' => $lead->portalMember->phone]) }}" class="flex-1 min-h-[40px] px-3 rounded-xl bg-melk-pistachio text-melk-emerald text-xs font-black flex items-center justify-center">
                            عرض حساب المالك
                        </a>
                        <form method="POST" action="{{ route('admin.portal.members.reset-password', $lead->portalMember) }}" class="flex-1">
                            @csrf
                            <button type="submit" class="w-full min-h-[40px] px-3 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-extrabold cursor-pointer">
                                إعادة إرسال بيانات الدخول
                            </button>
                        </form>
                    </div>
                @else
                    <p class="text-xs text-white/80 leading-relaxed">
                        عند توقيع العقد الرسمي مع العميل، أنشئ له حسابه في «بوابة الملاك» فوراً وأرسل بياناته عبر واتساب والإيميل بضغطة زر.
                    </p>
                    <form method="POST" action="{{ route('admin.portal.members.store') }}" class="space-y-2.5">
                        @csrf
                        <input type="hidden" name="lead_id" value="{{ $lead->id }}">
                        <input type="hidden" name="from_lead_page" value="1">
                        <input type="hidden" name="name" value="{{ $lead->full_name }}">
                        <input type="hidden" name="phone" value="{{ $lead->phone }}">
                        <input type="hidden" name="email" value="{{ $lead->email }}">
                        <input type="hidden" name="preferred_locale" value="{{ $lead->locale ?: 'ar' }}">
                        <input type="hidden" name="send_welcome_email" value="1">

                        <div>
                            <label class="block text-[11px] font-bold text-melk-pistachio mb-1">اتحاد المشروع</label>
                            <select name="project_union_id" class="w-full min-h-[40px] px-3 rounded-xl bg-white text-melk-ink text-xs font-bold">
                                <option value="">حساب مالك فقط (الربط لاحقاً)</option>
                                @foreach($unions as $u)
                                    <option value="{{ $u->id }}" @selected($lead->project_id === $u->project_id)>{{ $u->union_name_ar }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="unit_label" placeholder="الوحدة (مثال: شقة 201)" class="min-h-[38px] px-3 rounded-xl bg-white/10 border border-white/20 text-white placeholder:text-white/55 text-xs">
                            <input type="number" name="total_share_egp" min="0" placeholder="إجمالي الحصة (ج.م)" class="min-h-[38px] px-3 rounded-xl bg-white/10 border border-white/20 text-white placeholder:text-white/55 text-xs">
                        </div>
                        <button type="submit" class="w-full min-h-[42px] rounded-xl bg-melk-pistachio text-melk-emerald font-black text-xs hover:bg-white transition cursor-pointer">
                            ترقية لمالك وإصدار بيانات الدخول ←
                        </button>
                    </form>
                @endif
            </div>
        @endif

        @if(auth()->user()->isSuperAdmin() || auth()->user()->can('leads.delete'))
            <form method="POST" action="{{ route('admin.leads.destroy', $lead) }}" onsubmit="return confirm('تأكيد أرشفة وحذف هذا العميل؟')" class="rounded-2xl bg-rose-50/70 p-4 border border-rose-200">
                @csrf
                @method('DELETE')
                <button type="submit" class="w-full min-h-[40px] rounded-xl bg-rose-600 text-white text-xs font-extrabold hover:bg-rose-700 cursor-pointer">أرشفة وحذف العميل</button>
            </form>
        @endif
    </div>
</div>
@endsection
