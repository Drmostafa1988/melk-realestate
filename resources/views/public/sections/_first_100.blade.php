@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $perks = $cms->list('first100.perks');
@endphp

@if(data_get($siteSettings, 'landing.show_first_100', true))
<section data-melk-section="first-100" class="bg-melk-emerald text-white py-16 sm:py-20 lg:py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- items-start keeps the right "أول 100 أسرة" column 100% anchored with ZERO vertical jump when accordions open --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">
            <div class="lg:col-span-5 lg:pt-4 space-y-4">
                <p class="text-xs sm:text-sm font-extrabold text-melk-pistachio">{{ $cms->text('first100.eyebrow', $locale) }}</p>
                <h2 class="text-4xl sm:text-5xl font-black text-melk-pistachio leading-[1.25]">{{ $cms->text('first100.title', $locale) }}</h2>
                <p class="text-xl sm:text-2xl font-extrabold text-white">{{ $cms->text('first100.subtitle', $locale) }}</p>
                <p class="text-sm sm:text-base text-white/75 leading-relaxed">{{ $cms->text('first100.description', $locale) }}</p>
            </div>

            <div class="lg:col-span-7" x-data="{ openPerk: null }">
                <ul class="divide-y divide-white/12">
                    @foreach($perks as $idx => $perk)
                        @php
                            $perkTitle = $perk[$locale] ?? $perk['ar'] ?? '';
                            $perkDesc = $perk['desc_'.$locale] ?? $perk['desc_ar'] ?? '';
                        @endphp
                        <li class="transition-colors duration-300 rounded-2xl" :class="openPerk === {{ $idx }} ? 'bg-white/[0.045]' : 'hover:bg-white/[0.025]'">
                            <button
                                type="button"
                                @click="openPerk = (openPerk === {{ $idx }} ? null : {{ $idx }})"
                                :aria-expanded="(openPerk === {{ $idx }}).toString()"
                                class="w-full py-4 sm:py-5 px-3 flex items-center justify-between gap-4 text-start text-base sm:text-lg font-bold transition cursor-pointer group"
                            >
                                <span
                                    class="transition-all duration-300 group-hover:text-melk-pistachio rtl:group-hover:-translate-x-1 ltr:group-hover:translate-x-1"
                                    :class="openPerk === {{ $idx }} ? 'text-melk-pistachio' : 'text-white'"
                                >
                                    {{ $perkTitle }}
                                </span>

                                <span class="inline-flex items-center gap-2.5 shrink-0">
                                    <span
                                        class="hidden sm:inline-block text-[11px] font-bold tracking-wide text-melk-pistachio/80 opacity-0 group-hover:opacity-100 transition-opacity duration-200"
                                        x-text="openPerk === {{ $idx }} ? @js($isRtl ? 'إغلاق' : 'Close') : @js($isRtl ? 'التفاصيل' : 'Details')"
                                    ></span>
                                    <svg
                                        class="w-5 h-5 text-melk-pistachio transition-transform duration-300 ease-out"
                                        :class="openPerk === {{ $idx }}
                                            ? 'rotate-45 text-white scale-110'
                                            : ({{ $idx === 0 ? 'openPerk === null' : 'false' }} ? 'melk-plus-hint group-hover:rotate-90 group-hover:scale-125' : 'group-hover:rotate-90 group-hover:scale-125')"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2.6"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                </span>
                            </button>

                            @if($perkDesc !== '')
                                {{-- Silky 60fps CSS Grid Row Height Animation (Zero Snap, Smooth Open & Close) --}}
                                <div
                                    class="grid transition-[grid-template-rows,opacity] duration-400 ease-[cubic-bezier(0.22,1,0.36,1)]"
                                    :class="openPerk === {{ $idx }} ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                                >
                                    <div class="overflow-hidden">
                                        <div class="px-3 pb-5 pt-0.5">
                                            <p class="border-s-2 border-melk-pistachio/75 ps-4 text-sm text-white/80 leading-relaxed">
                                                {{ $perkDesc }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>

                <div class="mt-5 rounded-2xl bg-white/8 border border-white/12 px-5 py-4 text-xs sm:text-sm text-white/80">
                    {{ $cms->text('first100.disclaimer', $locale) }}
                </div>
            </div>
        </div>
    </div>
</section>
@endif
