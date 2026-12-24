@php
    $locale = app()->getLocale();
@endphp

@if($faqs->isNotEmpty())
<section id="faq" class="py-16 sm:py-20 lg:py-24 bg-melk-cream scroll-mt-20">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-12 space-y-2.5">
            <p class="text-xs sm:text-sm font-extrabold text-melk-terracotta">{{ $cms->text('faq_section.eyebrow', $locale) }}</p>
            <h2 class="text-3xl sm:text-4xl font-black text-melk-ink">{{ $cms->text('faq_section.title', $locale) }}</h2>
            <p class="text-sm sm:text-base text-melk-muted">{{ $cms->text('faq_section.subtitle', $locale) }}</p>
        </div>

        <div x-data="{ openId: {{ $faqs->first()->id }} }" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($faqs as $faq)
                <div data-melk-reveal style="--reveal-delay: {{ ($loop->index % 4) * 50 }}ms" class="rounded-2xl bg-white border border-melk-sand hover:border-melk-emerald/35 overflow-hidden self-start shadow-xs transition-all duration-200" :class="openId === {{ $faq->id }} ? 'border-melk-emerald/45 shadow-[var(--shadow-melk-card)]' : ''">
                    <button
                        type="button"
                        @click="openId = (openId === {{ $faq->id }} ? null : {{ $faq->id }})"
                        class="w-full px-6 py-5 text-start flex items-center justify-between gap-4 cursor-pointer hover:bg-melk-alabaster transition"
                    >
                        <span class="font-extrabold text-sm sm:text-base text-melk-ink leading-snug">
                            {{ $faq->getTranslation('question', $locale) }}
                        </span>
                        <span class="w-8 h-8 rounded-full bg-melk-cream text-melk-emerald flex items-center justify-center shrink-0 transition-transform duration-200" :class="openId === {{ $faq->id }} ? 'rotate-45 bg-melk-emerald text-white' : ''">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        </span>
                    </button>
                    <div
                        class="grid transition-[grid-template-rows,opacity] duration-400 ease-[cubic-bezier(0.22,1,0.36,1)]"
                        :class="openId === {{ $faq->id }} ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                    >
                        <div class="overflow-hidden">
                            <div class="px-6 pb-5 text-sm text-melk-muted leading-relaxed border-t border-melk-cream pt-3">
                                {{ $faq->getTranslation('answer', $locale) }}
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
