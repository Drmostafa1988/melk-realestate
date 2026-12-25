@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $cms = $cms ?? app(\App\Services\PageContentService::class);
    $showTransparency = (bool) data_get($cms->all(), 'transparency.show_section', true);
    $pillars = $cms->list('transparency.pillars');
    $portalUrl = \Illuminate\Support\Facades\Route::has('portal.login') ? route('portal.login') : url('/portal');
@endphp

@if($showTransparency)
<section
    id="transparency"
    data-melk-section="transparency"
    class="relative py-7 sm:py-9 lg:py-10 bg-gradient-to-br from-[#134630] via-melk-emerald to-[#0A291C] text-white overflow-hidden scroll-mt-16"
>
    {{-- Silky Organic Ambient Depth (Zero Square Grids) --}}
    <div class="pointer-events-none absolute -top-24 -end-24 w-[24rem] h-[24rem] rounded-full bg-melk-pistachio/10 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-24 -start-24 w-[24rem] h-[24rem] rounded-full bg-melk-emerald-mid/30 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-melk-pistachio/40 to-transparent" aria-hidden="true"></div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Compact Single-Band Top Header (Fits Effortlessly Above the Fold) --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-4 border-b border-white/12">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-2 px-3 py-0.5 rounded-full bg-white/10 border border-melk-pistachio/35 text-melk-pistachio text-[11px] font-black tracking-wide">
                    <span class="w-1.5 h-1.5 rounded-full bg-melk-pistachio"></span>
                    <span>{{ $cms->text('transparency.eyebrow', $locale) }}</span>
                </div>
                <h2 class="text-lg sm:text-2xl lg:text-[1.7rem] font-black leading-snug tracking-tight text-white">
                    {{ $cms->text('transparency.title', $locale) }}
                </h2>
            </div>

            <div class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-white/[0.08] border border-white/15 text-melk-pistachio text-xs font-extrabold self-start md:self-center shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                <span>{{ $cms->text('transparency.badge', $locale) }}</span>
            </div>
        </div>

        {{-- Strictly Top-Aligned 12-Column Grid (Zero Vertical Jump When Switching Tabs!) --}}
        <div class="mt-5 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-7 items-start">
            {{-- Left Column (5 cols): Anchored Editorial Transparency Pillars + CTAs --}}
            <div class="lg:col-span-5 space-y-4">
                <ol class="divide-y divide-white/10">
                    @foreach($pillars as $idx => $pillar)
                        <li class="group py-2.5 first:pt-0 last:pb-0 flex items-start gap-3">
                            <div class="w-8 h-8 rounded-full bg-melk-pistachio/15 group-hover:bg-melk-pistachio border border-melk-pistachio/45 text-melk-pistachio group-hover:text-melk-emerald flex items-center justify-center font-black text-[11px] tabular-nums shrink-0 transition-colors duration-200 mt-0.5">
                                0{{ $idx + 1 }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-[13.5px] sm:text-sm font-black text-white group-hover:text-melk-pistachio transition-colors">
                                    {{ $isRtl ? ($pillar['ar_t'] ?? '') : ($pillar['en_t'] ?? ($pillar['ar_t'] ?? '')) }}
                                </h3>
                                <p class="mt-0.5 text-[11.5px] sm:text-xs text-white/72 leading-relaxed">
                                    {{ $isRtl ? ($pillar['ar_d'] ?? '') : ($pillar['en_d'] ?? ($pillar['ar_d'] ?? '')) }}
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ol>

                {{-- Dual Action Buttons --}}
                <div class="pt-1 flex flex-wrap items-center gap-2.5">
                    <button
                        type="button"
                        data-melk-track-cta="transparency_register"
                        @click="$dispatch('open-lead-modal', { source: 'transparency_section' })"
                        class="melk-btn-pistachio inline-flex items-center gap-2 min-h-[42px] px-5 rounded-xl bg-melk-pistachio text-melk-emerald font-black text-xs sm:text-sm hover:bg-white cursor-pointer"
                    >
                        <span>{{ $cms->text('transparency.cta_primary', $locale) }}</span>
                        <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                    </button>

                    <a
                        href="{{ $portalUrl }}"
                        data-melk-track-cta="transparency_portal_login"
                        class="inline-flex items-center gap-2 min-h-[42px] px-4 rounded-xl bg-white/10 hover:bg-white/18 border border-white/25 text-white font-extrabold text-xs sm:text-sm transition"
                    >
                        <svg class="w-4 h-4 text-melk-pistachio" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                        <span>{{ $cms->text('transparency.cta_portal', $locale) }}</span>
                    </a>
                </div>
            </div>

            {{-- Right Column (7 cols): Locked-Height Flagship Live Co-Owners Portal Console (Zero Layout Shift & 100% Mobile Responsive!) --}}
            <div
                x-data="{ previewTab: 'bank' }"
                class="lg:col-span-7 min-w-0 w-full rounded-[1.5rem] bg-melk-cream text-melk-ink p-3.5 sm:p-5 shadow-[0_24px_60px_-20px_rgba(0,0,0,0.48)] border border-melk-pistachio/50 relative overflow-hidden"
            >
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-melk-emerald via-melk-pistachio to-melk-emerald" aria-hidden="true"></div>

                {{-- Console Header + Tab Switcher --}}
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-melk-sand">
                    <div class="flex items-start sm:items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-xl bg-melk-emerald text-melk-pistachio flex items-center justify-center font-black text-[11px] shrink-0 mt-0.5 sm:mt-0">
                            مِلك
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs sm:text-sm font-black text-melk-emerald leading-snug sm:truncate">
                                {{ $isRtl ? 'بوابة الملاك المباشرة — نموذج برج وادي النيل' : 'Live Co-Owners Portal — Wadi El-Nile Preview' }}
                            </p>
                            <p class="text-[10.5px] sm:text-[11px] text-melk-muted font-semibold leading-snug sm:truncate">
                                {{ $isRtl ? 'اتحاد ملاك (10 شركاء) • حساب بنكي مستقل ومراقب حسابات' : 'Owners Union (10 Co-Owners) • Independent Audited Escrow' }}
                            </p>
                        </div>
                    </div>

                    <div class="p-1 rounded-xl bg-white border border-melk-sand/90 grid grid-cols-3 sm:inline-flex gap-1 w-full sm:w-auto shrink-0">
                        <button
                            type="button"
                            @click="previewTab = 'bank'"
                            class="px-2 sm:px-2.5 py-1.5 rounded-lg text-[11px] font-extrabold transition cursor-pointer text-center leading-tight"
                            :class="previewTab === 'bank' ? 'bg-melk-emerald text-white' : 'text-melk-ink/80 hover:bg-melk-cream'"
                        >
                            {{ $isRtl ? 'الحساب البنكي' : 'Escrow' }}
                        </button>
                        <button
                            type="button"
                            @click="previewTab = 'stages'"
                            class="px-2 sm:px-2.5 py-1.5 rounded-lg text-[11px] font-extrabold transition cursor-pointer text-center leading-tight"
                            :class="previewTab === 'stages' ? 'bg-melk-emerald text-white' : 'text-melk-ink/80 hover:bg-melk-cream'"
                        >
                            {{ $isRtl ? 'مراحل البناء' : 'Stages' }}
                        </button>
                        <button
                            type="button"
                            @click="previewTab = 'issues'"
                            class="px-2 sm:px-2.5 py-1.5 rounded-lg text-[11px] font-extrabold transition cursor-pointer text-center leading-tight"
                            :class="previewTab === 'issues' ? 'bg-melk-emerald text-white' : 'text-melk-ink/80 hover:bg-melk-cream'"
                        >
                            {{ $isRtl ? 'المشاكل والحلول' : 'Union Board' }}
                        </button>
                    </div>
                </div>

                {{-- Locked-Height Stacked Grid Stage (grid-cols-1 + min-w-0 Prevents Any Mobile Overflow While Keeping ZERO Height Jump!) --}}
                <div class="mt-3 grid grid-cols-1">
                    {{-- Tab 1: Bank Account Ledger Preview --}}
                    <div
                        class="col-start-1 row-start-1 min-w-0 w-full space-y-2.5 transition-opacity duration-200"
                        :class="previewTab === 'bank' ? 'opacity-100 pointer-events-auto z-10' : 'opacity-0 pointer-events-none select-none z-0'"
                        :aria-hidden="previewTab !== 'bank'"
                    >
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            <div class="min-w-0 rounded-xl bg-white p-2.5 border border-melk-sand/85">
                                <p class="text-[10px] font-bold text-melk-muted leading-snug">{{ $isRtl ? 'إجمالي حساب المشروع' : 'Total Pool' }}</p>
                                <p class="mt-0.5 text-xs sm:text-sm font-black text-melk-emerald tabular-nums">10,000,000 <span class="text-[10px] font-bold text-melk-muted">{{ __('currency_egp') }}</span></p>
                            </div>
                            <div class="min-w-0 rounded-xl bg-white p-2.5 border border-melk-sand/85">
                                <p class="text-[10px] font-bold text-melk-muted leading-snug">{{ $isRtl ? 'المنصرف بمستخلصات' : 'Audited Spent' }}</p>
                                <p class="mt-0.5 text-xs sm:text-sm font-black text-melk-terracotta tabular-nums">3,000,000 <span class="text-[10px] font-bold text-melk-muted">(30%)</span></p>
                            </div>
                            <div class="col-span-2 sm:col-span-1 min-w-0 rounded-xl bg-melk-sage/80 p-2.5 border border-melk-sage-border flex sm:block items-center justify-between gap-2">
                                <p class="text-[10px] font-extrabold text-melk-emerald leading-snug">{{ $isRtl ? 'المتبقي في البنك' : 'Cash Left' }}</p>
                                <p class="sm:mt-0.5 text-xs sm:text-sm font-black text-melk-emerald tabular-nums">7,000,000 <span class="text-[10px] font-bold">{{ __('currency_egp') }}</span></p>
                            </div>
                        </div>

                        <div class="rounded-xl bg-white px-3 sm:px-3.5 py-1.5 border border-melk-sand/85 divide-y divide-melk-cream">
                            @foreach([
                                ['title_ar' => 'المرحلة 1 — سداد ثمن قطعة الأرض والتسجيل', 'title_en' => 'Stage 1 — Land Acquisition & Deed', 'amount' => '1,500,000', 'tag_ar' => 'مُعتمد', 'tag_en' => 'Audited'],
                                ['title_ar' => 'المرحلة 2 — أعمال الحفر والجسات والأساسات', 'title_en' => 'Stage 2 — Excavation & Foundations', 'amount' => '850,000', 'tag_ar' => 'مُعتمد', 'tag_en' => 'Audited'],
                                ['title_ar' => 'المرحلة 3 — صب خرسانة وأعمدة الدور الأول', 'title_en' => 'Stage 3 — First Floor Concrete', 'amount' => '650,000', 'tag_ar' => 'جاري', 'tag_en' => 'Active'],
                            ] as $row)
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-2 text-xs py-2.5 sm:py-2 min-w-0">
                                    <p class="font-bold text-melk-ink leading-snug sm:truncate min-w-0">{{ $isRtl ? $row['title_ar'] : $row['title_en'] }}</p>
                                    <div class="flex items-center justify-between sm:justify-end gap-2 shrink-0">
                                        <span class="font-black text-melk-emerald tabular-nums">{{ $row['amount'] }} {{ __('currency_egp') }}</span>
                                        <span class="px-2 py-0.5 rounded-full bg-melk-sage text-melk-emerald text-[10px] font-extrabold">{{ $isRtl ? $row['tag_ar'] : $row['tag_en'] }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Tab 2: Live Construction Stages Preview --}}
                    <div
                        class="col-start-1 row-start-1 min-w-0 w-full space-y-2 transition-opacity duration-200"
                        :class="previewTab === 'stages' ? 'opacity-100 pointer-events-auto z-10' : 'opacity-0 pointer-events-none select-none z-0'"
                        :aria-hidden="previewTab !== 'stages'"
                    >
                        @foreach([
                            ['ar' => 'شراء الأرض وتسجيل الملكية باسم الشركاء', 'en' => 'Land Purchase & Co-Owners Deed', 'pct' => 100, 'status_ar' => 'مكتملة', 'status_en' => 'Done'],
                            ['ar' => 'أعمال الحفر والخرسانة العادية والمسلحة', 'en' => 'Excavation & Structural Foundations', 'pct' => 100, 'status_ar' => 'مكتملة', 'status_en' => 'Done'],
                            ['ar' => 'أعمدة وسقف الدور الأول + صور وفيديو الموقع', 'en' => 'First Floor Structure + Site Media', 'pct' => 65, 'status_ar' => 'جاري التنفيذ', 'status_en' => 'Active'],
                            ['ar' => 'الأدوار المتكررة والواجهات والتشطيبات', 'en' => 'Upper Floors, Facade & Handover', 'pct' => 0, 'status_ar' => 'قادمة', 'status_en' => 'Upcoming'],
                        ] as $st)
                            <div class="rounded-xl bg-white px-3 sm:px-3.5 py-2.5 sm:py-2 border border-melk-sand/85 min-w-0">
                                <div class="flex flex-wrap sm:flex-nowrap items-start sm:items-center justify-between gap-1.5 sm:gap-2 text-xs font-extrabold min-w-0">
                                    <span class="text-melk-ink leading-snug sm:truncate min-w-0">{{ $isRtl ? $st['ar'] : $st['en'] }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] shrink-0 {{ $st['pct'] === 100 ? 'bg-melk-pistachio text-melk-emerald' : ($st['pct'] > 0 ? 'bg-melk-emerald text-white' : 'bg-melk-cream text-melk-muted') }}">
                                        {{ $isRtl ? $st['status_ar'] : $st['status_en'] }} • {{ $st['pct'] }}%
                                    </span>
                                </div>
                                <div class="mt-1.5 h-1.5 rounded-full bg-melk-cream overflow-hidden">
                                    <div class="h-full rounded-full bg-melk-emerald" style="width: {{ $st['pct'] }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Tab 3: Union Issues & Collaborative Solutions Preview --}}
                    <div
                        class="col-start-1 row-start-1 min-w-0 w-full space-y-2.5 transition-opacity duration-200"
                        :class="previewTab === 'issues' ? 'opacity-100 pointer-events-auto z-10' : 'opacity-0 pointer-events-none select-none z-0'"
                        :aria-hidden="previewTab !== 'issues'"
                    >
                        <div class="rounded-xl bg-white p-3 sm:p-3.5 border border-melk-sand/85 space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black">{{ $isRtl ? 'قيد التشاور مع الشركاء' : 'Open Union Discussion' }}</span>
                                <span class="text-[10px] font-bold text-melk-muted">{{ $isRtl ? '8 مشاركات من الملاك' : '8 Co-Owner Replies' }}</span>
                            </div>
                            <p class="text-xs sm:text-sm font-black text-melk-emerald leading-snug">
                                {{ $isRtl ? 'اختيار نوع المصعد الكهربائي وعروض الموردين المعتمدة' : 'Selecting Elevator Vendor & Comparing Direct Cost Quotes' }}
                            </p>
                            <p class="text-xs text-melk-muted leading-relaxed">
                                {{ $isRtl ? 'تم رفع 3 عروض أسعار مباشرة من المصانع بدون وسطاء للمقارنة والتصويت بين أعضاء اتحاد الملاك.' : '3 direct factory quotes uploaded for transparent comparison and voting among all 10 union co-owners.' }}
                            </p>
                        </div>
                        <div class="rounded-xl bg-melk-sage/65 p-3 sm:p-3.5 border border-melk-sage-border space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                <span class="px-2.5 py-0.5 rounded-full bg-melk-emerald text-melk-pistachio text-[10px] font-black">{{ $isRtl ? 'تم الاتفاق والحل' : 'Resolved Together' }}</span>
                                <span class="text-[10px] font-bold text-melk-emerald">{{ $isRtl ? 'توفير إضافي 140,000 ج.م' : '140,000 EGP Extra Saved' }}</span>
                            </div>
                            <p class="text-xs sm:text-sm font-black text-melk-ink leading-snug">
                                {{ $isRtl ? 'التعاقد المباشر على حديد التسليح بسعر المصنع للمرحلتين 2 و 3' : 'Direct Factory Steel Bulk Procurement for Stages 2 & 3' }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Crisp Bottom Status Bar --}}
                <div class="mt-3 pt-2.5 border-t border-melk-sand flex flex-wrap items-center justify-between gap-2 text-[11px] font-bold text-melk-muted">
                    <span>{{ $isRtl ? 'نموذج حي — يستلم كل شريك حسابه الفعلي فور التعاقد' : 'Live preview — real account issued upon signing' }}</span>
                    <span class="inline-flex items-center gap-1 text-melk-emerald font-black shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-melk-emerald"></span>
                        <span>{{ $isRtl ? 'مباشر 24/7' : 'Live 24/7' }}</span>
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>
@endif
