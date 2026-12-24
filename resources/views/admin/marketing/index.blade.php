@extends('admin.layouts.admin')

@section('title', 'التحليلات والتتبع التسويقي (Pixels & CAPI)')
@section('page_title', 'مركز التحليلات وسلوك الزوار والتتبع التسويقي (Pixels & Meta CAPI)')

@section('header_actions')
    <div class="flex items-center gap-1.5 bg-melk-alabaster p-1 rounded-xl border border-melk-sand">
        @foreach([7 => '7 أيام', 30 => '30 يوماً', 90 => '90 يوماً'] as $d => $dl)
            <a href="{{ route('admin.marketing.index', ['tab' => $activeTab, 'days' => $d]) }}" class="px-3 py-1.5 rounded-lg text-xs font-black transition {{ $days === $d ? 'bg-melk-emerald text-white' : 'text-melk-ink hover:bg-melk-cream' }}">
                {{ $dl }}
            </a>
        @endforeach
    </div>
@endsection

@section('content')
@php
    $kpis = $summary['kpis'];
    $inter = $summary['interactions'];
    $scrolls = $summary['scroll_milestones'];
    $capiStats = $summary['capi_stats'];
    $maxSessions = max(1, (int) $kpis['sessions']);
@endphp

<div class="space-y-6">
    {{-- Segmented Pill Switcher --}}
    <div class="rounded-2xl bg-white p-2 border border-melk-sand/90 flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap gap-1.5">
            @foreach([
                'analytics' => '1. تحليلات الزوار والسكرول والـ Funnel',
                'pixels' => '2. إعدادات Pixels و Meta CAPI',
                'logs' => '3. سجل إرسال Meta CAPI (' . ($capiStats['sent'] + $capiStats['test_mode'] + $capiStats['failed']) . ')',
            ] as $tKey => $tLbl)
                <a
                    href="{{ route('admin.marketing.index', ['tab' => $tKey, 'days' => $days]) }}"
                    class="px-4 py-2 rounded-xl text-xs font-extrabold transition {{ $activeTab === $tKey ? 'bg-melk-emerald text-white shadow-xs' : 'text-melk-ink hover:bg-melk-cream' }}"
                >
                    {{ $tLbl }}
                </a>
            @endforeach
        </div>

        @if(auth()->user()->isSuperAdmin() && $activeTab === 'analytics')
            <form method="POST" action="{{ route('admin.marketing.reset') }}" onsubmit="return confirm('تحذير: سيتم مسح بيانات جلسات وأحداث التتبع السابقة نهائياً (لن تتأثر بيانات العملاء Leads). هل أنت متأكد؟')">
                @csrf @method('DELETE')
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-xs font-extrabold transition cursor-pointer">
                    تصفير إحصائيات الزيارات
                </button>
            </form>
        @endif
    </div>

    {{-- ==================== TAB 1: LIVE BEHAVIOR, SCROLL HEATMAP & FUNNEL ==================== --}}
    @if($activeTab === 'analytics')
        {{-- 6 KPI Strip --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
            <div class="rounded-2xl bg-white p-4 border border-melk-sand/90">
                <p class="text-[11px] font-bold text-melk-muted">زوار فريدون</p>
                <p class="mt-1.5 text-2xl font-black text-melk-emerald tabular-nums">{{ number_format($kpis['unique_visitors']) }}</p>
            </div>
            <div class="rounded-2xl bg-white p-4 border border-melk-sand/90">
                <p class="text-[11px] font-bold text-melk-muted">إجمالي الجلسات</p>
                <p class="mt-1.5 text-2xl font-black text-melk-ink tabular-nums">{{ number_format($kpis['sessions']) }}</p>
            </div>
            <div class="rounded-2xl bg-white p-4 border border-melk-sand/90">
                <p class="text-[11px] font-bold text-melk-muted">مشاهدات الصفحات</p>
                <p class="mt-1.5 text-2xl font-black text-melk-ink tabular-nums">{{ number_format($kpis['page_views']) }}</p>
            </div>
            <div class="rounded-2xl bg-white p-4 border border-melk-sand/90">
                <p class="text-[11px] font-bold text-melk-muted">متوسط عمق السكرول</p>
                <p class="mt-1.5 text-2xl font-black text-melk-emerald tabular-nums">{{ $kpis['avg_scroll'] }}%</p>
            </div>
            <div class="rounded-2xl bg-melk-sage/70 p-4 border border-melk-sage-border">
                <p class="text-[11px] font-extrabold text-melk-emerald">إجمالي العملاء (Leads)</p>
                <p class="mt-1.5 text-2xl font-black text-melk-emerald tabular-nums">{{ number_format($kpis['total_leads']) }}</p>
            </div>
            <div class="rounded-2xl bg-melk-emerald text-white p-4">
                <p class="text-[11px] font-bold text-melk-pistachio">نسبة التحويل (Conv.)</p>
                <p class="mt-1.5 text-2xl font-black text-white tabular-nums">{{ $kpis['conv_rate'] }}%</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Conversion Funnel --}}
            <div class="lg:col-span-6 rounded-3xl bg-white border border-melk-sand/90 p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-melk-cream pb-3">
                    <h2 class="text-base font-black text-melk-emerald">قمع التحويل المباشر (Conversion Funnel)</h2>
                    <span class="text-xs font-bold text-melk-muted">آخر {{ $days }} يوماً</span>
                </div>
                @php $topFunnel = max(1, (int) ($summary['funnel'][0]['count'] ?? 1)); @endphp
                <div class="space-y-3">
                    @foreach($summary['funnel'] as $step)
                        @php $w = min(100, max(4, round(($step['count'] / $topFunnel) * 100))); @endphp
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs font-extrabold">
                                <span class="text-melk-ink">{{ $step['label'] }}</span>
                                <span class="text-melk-emerald tabular-nums">{{ number_format($step['count']) }}</span>
                            </div>
                            <div class="h-2.5 rounded-full bg-melk-cream overflow-hidden">
                                <div class="h-full rounded-full bg-melk-emerald" style="width: {{ $w }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Scroll Depth + Contact & CTA Interactions --}}
            <div class="lg:col-span-6 space-y-5">
                <div class="rounded-3xl bg-white border border-melk-sand/90 p-6 space-y-4">
                    <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">نسب عمق السكرول (الزوار وصلوا لحد فين في الصفحة؟)</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @foreach([25, 50, 75, 90] as $depth)
                            @php
                                $cnt = (int) ($scrolls[$depth] ?? 0);
                                $pct = $kpis['sessions'] > 0 ? round(($cnt / $maxSessions) * 100) : 0;
                            @endphp
                            <div class="rounded-2xl bg-melk-alabaster border border-melk-sand/80 p-3.5 text-center">
                                <span class="text-xs font-black text-melk-emerald">{{ $depth }}% سكرول</span>
                                <p class="mt-1 text-xl font-black text-melk-ink tabular-nums">{{ number_format($cnt) }}</p>
                                <p class="text-[10px] font-bold text-melk-muted">{{ $pct }}% من الجلسات</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-3xl bg-white border border-melk-sand/90 p-6 space-y-3">
                    <h2 class="text-base font-black text-melk-emerald border-b border-melk-cream pb-3">التفاعلات ونقرات التواصل (CTAs & WhatsApp)</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                        <div class="rounded-2xl bg-melk-sage/60 border border-melk-sage-border p-3"><span class="text-melk-emerald font-bold block">نقرات واتساب</span><strong class="text-lg font-black text-melk-emerald tabular-nums">{{ number_format($inter['whatsapp_clicks']) }}</strong></div>
                        <div class="rounded-2xl bg-melk-alabaster border border-melk-sand/80 p-3"><span class="text-melk-muted font-bold block">نقرات الاتصال</span><strong class="text-lg font-black text-melk-ink tabular-nums">{{ number_format($inter['phone_clicks']) }}</strong></div>
                        <div class="rounded-2xl bg-melk-alabaster border border-melk-sand/80 p-3"><span class="text-melk-muted font-bold block">تفاعل الحاسبة</span><strong class="text-lg font-black text-melk-ink tabular-nums">{{ number_format($inter['calculator_used']) }}</strong></div>
                        <div class="rounded-2xl bg-melk-alabaster border border-melk-sand/80 p-3"><span class="text-melk-muted font-bold block">تشغيل الفيديوهات</span><strong class="text-lg font-black text-melk-ink tabular-nums">{{ number_format($inter['video_plays']) }}</strong></div>
                        <div class="rounded-2xl bg-melk-alabaster border border-melk-sand/80 p-3"><span class="text-melk-muted font-bold block">تحميل البروشور</span><strong class="text-lg font-black text-melk-ink tabular-nums">{{ number_format($inter['brochure_downloads']) }}</strong></div>
                        <div class="rounded-2xl bg-melk-alabaster border border-melk-sand/80 p-3"><span class="text-melk-muted font-bold block">نقرات أزرار CTA</span><strong class="text-lg font-black text-melk-ink tabular-nums">{{ number_format($inter['cta_clicks']) }}</strong></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Homepage Section Visibility Heatmap --}}
        <div class="rounded-3xl bg-white border border-melk-sand/90 p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-melk-cream pb-3">
                <div>
                    <h2 class="text-base font-black text-melk-emerald">خريطة تفاعل سكاشن الموقع (Section Reach Heatmap)</h2>
                    <p class="text-xs text-melk-muted mt-0.5">توضح بالضبط عدد الجلسات اللي وصلت وشافت كل سكشن أثناء التصفح بالسكرول.</p>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($summary['section_heatmap'] as $sec)
                    <div class="rounded-2xl bg-melk-alabaster border border-melk-sand/80 p-3.5 space-y-1.5">
                        <div class="flex items-center justify-between gap-2 text-xs font-extrabold">
                            <span class="text-melk-ink truncate">{{ $sec['label'] }}</span>
                            <span class="text-melk-emerald tabular-nums shrink-0">{{ $sec['sessions'] }} ({{ $sec['pct'] }}%)</span>
                        </div>
                        <div class="h-2 rounded-full bg-melk-cream overflow-hidden">
                            <div class="h-full rounded-full bg-melk-emerald" style="width: {{ $sec['pct'] }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- UTM Attribution, Devices & Latest Synced Leads --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="rounded-3xl bg-white border border-melk-sand/90 p-5 space-y-3">
                <h3 class="text-sm font-black text-melk-emerald border-b border-melk-cream pb-2.5">مصادر الزيارات (UTM Sources & Campaigns)</h3>
                <div class="space-y-1.5 text-xs">
                    @forelse($summary['utm_sources'] as $u)
                        <div class="flex justify-between py-1 border-b border-melk-cream/70"><span class="font-bold">{{ $u->label }}</span><strong class="text-melk-emerald tabular-nums">{{ $u->total }}</strong></div>
                    @empty
                        <p class="text-melk-muted font-semibold">لا توجد زيارات بوسوم UTM خلال الفترة المحددة.</p>
                    @endforelse
                </div>
                @if($summary['utm_campaigns']->isNotEmpty())
                    <p class="text-[11px] font-black text-melk-muted pt-2">الحملات (Campaigns)</p>
                    @foreach($summary['utm_campaigns'] as $c)
                        <div class="flex justify-between text-xs py-0.5"><span>{{ $c->label }}</span><strong class="tabular-nums">{{ $c->total }}</strong></div>
                    @endforeach
                @endif
            </div>

            <div class="rounded-3xl bg-white border border-melk-sand/90 p-5 space-y-3">
                <h3 class="text-sm font-black text-melk-emerald border-b border-melk-cream pb-2.5">الأجهزة واللغات وأكثر الصفحات زيارة</h3>
                <div class="flex flex-wrap gap-2 text-xs">
                    @foreach($summary['devices'] as $dv)
                        <span class="px-3 py-1 rounded-xl bg-melk-sage text-melk-emerald font-extrabold">{{ $dv->label }}: {{ $dv->total }}</span>
                    @endforeach
                    @foreach($summary['locales'] as $lc)
                        <span class="px-3 py-1 rounded-xl bg-melk-cream text-melk-ink font-extrabold">{{ strtoupper($lc->label) }}: {{ $lc->total }}</span>
                    @endforeach
                </div>
                <div class="space-y-1.5 text-xs pt-2">
                    @foreach($summary['top_pages'] as $tp)
                        <div class="flex justify-between py-1 border-b border-melk-cream/70"><span class="font-mono text-[11px] truncate max-w-[75%]" dir="ltr">{{ $tp->page_path }}</span><strong class="text-melk-emerald tabular-nums">{{ $tp->views }}</strong></div>
                    @endforeach
                </div>
            </div>

            <div class="rounded-3xl bg-white border border-melk-sand/90 p-5 space-y-3">
                <div class="flex items-center justify-between border-b border-melk-cream pb-2.5">
                    <h3 class="text-sm font-black text-melk-emerald">أحدث العملاء المسجلين (Leads Live)</h3>
                    <a href="{{ route('admin.leads.index') }}" class="text-[11px] font-extrabold text-melk-emerald hover:underline">كل العملاء ←</a>
                </div>
                <div class="space-y-2 text-xs">
                    @forelse($summary['recent_leads'] as $rl)
                        <a href="{{ route('admin.leads.show', $rl) }}" class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-melk-alabaster hover:bg-melk-sage/60 border border-melk-sand/70 transition">
                            <div class="min-w-0">
                                <p class="font-black text-melk-ink truncate">{{ $rl->full_name }}</p>
                                <p class="text-[10px] text-melk-muted">{{ \App\Http\Controllers\Admin\LeadController::sourceLabels()[$rl->source_page] ?? $rl->source_page }} @if($rl->utm_source) • {{ $rl->utm_source }} @endif</p>
                            </div>
                            <span class="text-[10px] font-bold text-melk-emerald shrink-0">{{ $rl->created_at?->diffForHumans() }}</span>
                        </a>
                    @empty
                        <p class="text-melk-muted font-semibold">لا يوجد عملاء مسجلون في هذه الفترة.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Live Recent Visitor Activity Stream --}}
        <div class="rounded-3xl bg-white border border-melk-sand/90 p-6 space-y-3">
            <div class="flex items-center justify-between border-b border-melk-cream pb-3">
                <div>
                    <h3 class="text-sm font-black text-melk-emerald">البث المباشر لأحدث تفاعلات الزوار على الموقع</h3>
                    <p class="text-[11px] text-melk-muted mt-0.5">آخر 25 حركة سكرول، مشاهدة سكشن، نقر واتساب، أو استخدام حاسبة التوفير لحظة بلحظة.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-melk-pistachio text-melk-emerald text-[10px] font-black">LIVE</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
                @forelse($summary['recent_events']->take(15) as $ev)
                    <div class="rounded-xl bg-melk-alabaster border border-melk-sand/75 px-3 py-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <span class="font-black text-melk-emerald">{{ $ev->event_name }}</span>
                            @if($ev->target_label)
                                <span class="text-melk-muted font-bold"> • {{ $ev->target_label }}</span>
                            @endif
                            <p class="text-[10px] text-melk-muted truncate" dir="ltr">{{ $ev->page_path }} • {{ $ev->session?->device_type ?? 'web' }}</p>
                        </div>
                        <span class="text-[10px] font-bold text-melk-muted shrink-0">{{ $ev->created_at?->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="text-xs text-melk-muted font-semibold col-span-full py-4 text-center">لم تُسجّل أحداث تصفح بعد — افتح الصفحة الرئيسية واعمل سكرول لتشاهدها تظهر هنا فوراً.</p>
                @endforelse
            </div>
        </div>
    @endif

    {{-- ==================== TAB 2: PIXELS & META CAPI CONFIGURATION ==================== --}}
    @if($activeTab === 'pixels')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <form method="POST" action="{{ route('admin.marketing.config.update') }}" class="lg:col-span-8 rounded-3xl bg-white border border-melk-sand/90 p-6 space-y-5">
                @csrf @method('PUT')
                <div class="border-b border-melk-cream pb-3">
                    <h2 class="text-base font-black text-melk-emerald">إعدادات Meta Pixel و Conversions API (CAPI) و Google Analytics</h2>
                    <p class="text-xs text-melk-muted mt-0.5">يُشفّر Access Token تلقائياً في قاعدة البيانات (بدون أي تعديل في ملف .env)، ويُرسل أحداث Lead و QualifiedLead و JoinedUnion تلقائياً من السيرفر ومن المتصفح مع منع التكرار.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">Meta Pixel ID / Dataset ID</label>
                        <input type="text" dir="ltr" name="meta_pixel_id" value="{{ $config['meta_pixel_id'] }}" placeholder="123456789012345" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">Google Analytics 4 (GA4)</label>
                        <input type="text" dir="ltr" name="ga4_measurement_id" value="{{ $config['ga4_measurement_id'] }}" placeholder="G-XXXXXXXXXX" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">Google Tag Manager (GTM)</label>
                        <input type="text" dir="ltr" name="gtm_container_id" value="{{ $config['gtm_container_id'] }}" placeholder="GTM-XXXXXXX" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-melk-cream">
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">
                            Meta Conversions API Access Token
                            @if($config['has_capi_token'])
                                <span class="text-melk-emerald">(محفوظ ومشفّر ✓)</span>
                            @endif
                        </label>
                        <input type="password" dir="ltr" name="meta_capi_token" placeholder="{{ $config['has_capi_token'] ? 'اتركه فارغاً للإبقاء على المفتاح الحالي' : 'EAA...' }}" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
                        @if($config['has_capi_token'])
                            <label class="inline-flex items-center gap-1.5 mt-2 text-[11px] font-bold text-rose-700 cursor-pointer">
                                <input type="checkbox" name="clear_capi_token" value="1">
                                <span>مسح Access Token المحفوظ</span>
                            </label>
                        @endif
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold mb-1.5">Meta Test Event Code (اختياري لاختبار Events Manager)</label>
                        <input type="text" dir="ltr" name="capi_test_event_code" value="{{ $config['capi_test_event_code'] }}" placeholder="TEST12345" class="w-full min-h-[42px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-sm">
                    </div>
                </div>

                <div class="flex flex-wrap gap-5 pt-2">
                    <label class="inline-flex items-center gap-2 text-xs font-extrabold text-melk-emerald cursor-pointer">
                        <input type="checkbox" name="first_party_enabled" value="1" @checked($config['first_party_enabled'])>
                        <span>تفعيل التتبع الداخلي للزوار والسكرول والـ Funnel</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-extrabold text-melk-emerald cursor-pointer">
                        <input type="checkbox" name="capi_enabled" value="1" @checked($config['capi_enabled'])>
                        <span>تفعيل الإرسال السيرفر سايد Meta CAPI</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-extrabold text-melk-ink cursor-pointer">
                        <input type="checkbox" name="cookie_consent_enabled" value="1" @checked($config['cookie_consent_enabled'])>
                        <span>إظهار بانر موافقة الكوكيز</span>
                    </label>
                </div>

                <button type="submit" class="min-h-[46px] px-7 rounded-xl bg-melk-emerald text-white font-black text-sm hover:bg-melk-emerald-dark cursor-pointer">
                    حفظ إعدادات التتبع و Meta CAPI
                </button>
            </form>

            <div class="lg:col-span-4 rounded-3xl bg-gradient-to-br from-melk-emerald to-melk-emerald-dark text-white p-6 space-y-4">
                <h3 class="text-base font-black text-melk-pistachio">اختبار اتصال Meta CAPI الآن</h3>
                <p class="text-xs text-white/80 leading-relaxed">
                    بعد إدخال Pixel ID و Access Token (و Test Event Code إن وجد)، اضغط بالأسفل لإرسال حدث اختبار فوري والتأكد من استجابة سيرفرات Meta في سجل الأحداث.
                </p>
                <div class="grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="rounded-2xl bg-white/10 p-3"><p class="text-white/70">تم الإرسال</p><p class="text-lg font-black text-melk-pistachio tabular-nums">{{ $capiStats['sent'] }}</p></div>
                    <div class="rounded-2xl bg-white/10 p-3"><p class="text-white/70">اختبار</p><p class="text-lg font-black text-white tabular-nums">{{ $capiStats['test_mode'] }}</p></div>
                    <div class="rounded-2xl bg-white/10 p-3"><p class="text-white/70">فشل</p><p class="text-lg font-black text-rose-300 tabular-nums">{{ $capiStats['failed'] }}</p></div>
                </div>
                <form method="POST" action="{{ route('admin.marketing.capi.test') }}">
                    @csrf
                    <button type="submit" class="w-full min-h-[46px] rounded-xl bg-melk-pistachio text-melk-emerald font-black text-xs hover:bg-white transition cursor-pointer">
                        إرسال حدث اختبار Meta CAPI
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- ==================== TAB 3: META CAPI DELIVERY LOGS ==================== --}}
    @if($activeTab === 'logs')
        <div class="space-y-4">
            <form method="GET" action="{{ route('admin.marketing.index') }}" class="rounded-2xl bg-white p-4 border border-melk-sand/90 flex flex-wrap items-center gap-3">
                <input type="hidden" name="tab" value="logs">
                <input type="hidden" name="days" value="{{ $days }}">
                <select name="event_name" class="min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs min-w-[160px]">
                    <option value="">كل الأحداث</option>
                    @foreach(['Lead', 'QualifiedLead', 'JoinedUnion', 'TestEvent'] as $evName)
                        <option value="{{ $evName }}" @selected(($filters['event_name'] ?? '') === $evName)>{{ $evName }}</option>
                    @endforeach
                </select>
                <select name="status" class="min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs min-w-[160px]">
                    <option value="">كل الحالات</option>
                    @foreach(['sent' => 'Sent (تم الإرسال)', 'test_mode' => 'Test Mode', 'failed' => 'Failed (فشل)', 'skipped' => 'Skipped'] as $stK => $stV)
                        <option value="{{ $stK }}" @selected(($filters['status'] ?? '') === $stK)>{{ $stV }}</option>
                    @endforeach
                </select>
                <button type="submit" class="min-h-[40px] px-5 rounded-xl bg-melk-emerald text-white text-xs font-black cursor-pointer">تصفية</button>
            </form>

            <div class="rounded-3xl bg-white border border-melk-sand/90 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead class="bg-melk-alabaster border-b border-melk-sand text-xs font-black text-melk-muted">
                        <tr>
                            <th class="px-5 py-3">الحدث</th>
                            <th class="px-4 py-3">العميل / المشروع</th>
                            <th class="px-4 py-3">Event ID</th>
                            <th class="px-4 py-3">الحالة</th>
                            <th class="px-4 py-3">HTTP</th>
                            <th class="px-4 py-3">التوقيت</th>
                            <th class="px-5 py-3">تفاصيل الخطأ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-melk-cream text-xs">
                        @forelse($logs as $log)
                            <tr>
                                <td class="px-5 py-3.5 font-black text-melk-emerald">{{ $log->event_name }}</td>
                                <td class="px-4 py-3.5">
                                    @if($log->lead)
                                        <a href="{{ route('admin.leads.show', $log->lead_id) }}" class="font-bold text-melk-ink hover:underline">{{ $log->lead->full_name }}</a>
                                    @else
                                        <span class="text-melk-muted">اختبار / عام</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 font-mono text-[11px]" dir="ltr">{{ \Illuminate\Support\Str::limit($log->event_id, 22) }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="px-2.5 py-0.5 rounded-full font-black {{ $log->delivery_status === 'sent' ? 'bg-melk-pistachio text-melk-emerald' : ($log->delivery_status === 'failed' ? 'bg-rose-50 text-rose-700' : 'bg-amber-100 text-amber-800') }}">
                                        {{ $log->delivery_status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 tabular-nums">{{ $log->http_status ?: '—' }}</td>
                                <td class="px-4 py-3.5 tabular-nums text-melk-muted">{{ $log->created_at?->format('Y-m-d H:i') }}</td>
                                <td class="px-5 py-3.5 text-rose-700 max-w-xs truncate">{{ $log->error_message ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-10 text-center text-melk-muted font-bold">لا توجد سجلات إرسال CAPI حتى الآن.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($logs, 'hasPages') && $logs->hasPages())
                <div class="p-4 border-t border-melk-cream">{{ $logs->links() }}</div>
            @endif
        </div>
        </div>
    @endif
</div>
@endsection
