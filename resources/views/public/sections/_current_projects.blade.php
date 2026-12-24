@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
@endphp

@if($currentProjects->isNotEmpty())
<section id="projects" class="py-16 sm:py-20 lg:py-24 bg-white scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-12">
            <div class="space-y-2">
                <p class="text-xs sm:text-sm font-extrabold text-melk-terracotta">{{ $cms->text('projects_section.eyebrow', $locale) }}</p>
                <h2 class="text-3xl sm:text-4xl font-black text-melk-ink">{{ $cms->text('projects_section.title', $locale) }}</h2>
                <p class="text-sm sm:text-base text-melk-muted max-w-xl">{{ $cms->text('projects_section.subtitle', $locale) }}</p>
            </div>
            <a
                href="{{ \App\Support\LocalizedUrl::route('public.projects.index') }}"
                class="melk-btn-secondary group inline-flex items-center justify-center gap-2 min-h-[46px] px-5 py-2.5 rounded-xl border border-melk-emerald/25 bg-melk-cream text-melk-emerald font-extrabold text-sm hover:bg-melk-emerald hover:text-white shrink-0"
            >
                <span>{{ $cms->text('projects_section.cta_all', $locale) }}</span>
                <svg class="w-4 h-4 rtl:rotate-180 transition-transform duration-300 rtl:group-hover:-translate-x-1 ltr:group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($currentProjects as $project)
                <article data-melk-reveal style="--reveal-delay: {{ $loop->index * 80 }}ms" class="melk-card-lift group rounded-3xl overflow-hidden bg-melk-cream/60 border border-melk-sand hover:border-melk-emerald/45 shadow-[var(--shadow-melk-card)] flex flex-col">
                    {{-- Cover Image / Architectural Placeholder --}}
                    <a href="{{ \App\Support\LocalizedUrl::route('public.projects.show', $project) }}" class="relative block aspect-[16/10] bg-gradient-to-br from-melk-emerald to-[#1D5B40] overflow-hidden">
                        @if($project->coverUrl())
                            <img src="{{ $project->coverUrl() }}" alt="{{ $project->getTranslation('title', $locale) }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-107 transition duration-700 ease-out">
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center p-6 text-center relative">
                                <div class="absolute inset-0 opacity-15" style="background-image: linear-gradient(to right, #D7ECA7 1px, transparent 1px), linear-gradient(to bottom, #D7ECA7 1px, transparent 1px); background-size: 28px 28px;"></div>
                                <span class="relative text-4xl font-black text-melk-pistachio/90 tracking-wider">{{ $project->code ?: 'MELK' }}</span>
                                <span class="relative mt-2 text-xs font-bold text-white/80">{{ $project->getTranslation('city', $locale) }}</span>
                            </div>
                        @endif
                        <div class="absolute top-3 start-3 flex flex-wrap gap-2">
                            @if($project->code)
                                <span class="px-3 py-1 rounded-full bg-melk-emerald/90 backdrop-blur text-melk-pistachio text-xs font-black">{{ $project->code }}</span>
                            @endif
                            @if($project->getTranslation('initiative_badge', $locale))
                                <span class="px-3 py-1 rounded-full bg-white/92 backdrop-blur text-melk-ink text-[11px] font-extrabold">{{ $project->getTranslation('initiative_badge', $locale) }}</span>
                            @endif
                        </div>
                    </a>

                    <div class="p-6 flex-1 flex flex-col justify-between gap-5 bg-white">
                        <div class="space-y-2.5">
                            <p class="text-xs font-bold text-melk-terracotta">
                                {{ $project->getTranslation('city', $locale) }}
                                @if($project->getTranslation('district', $locale))
                                    — {{ $project->getTranslation('district', $locale) }}
                                @endif
                            </p>
                            <h3 class="text-xl font-black text-melk-ink group-hover:text-melk-emerald transition">
                                <a href="{{ \App\Support\LocalizedUrl::route('public.projects.show', $project) }}">
                                    {{ $project->getTranslation('title', $locale) }}
                                </a>
                            </h3>
                            <p class="text-sm text-melk-muted line-clamp-2 leading-relaxed">
                                {{ $project->getTranslation('subtitle', $locale) }}
                            </p>
                        </div>

                        <div class="space-y-4">
                            {{-- Specs Row --}}
                            <div class="grid grid-cols-2 gap-2.5 text-xs">
                                @if($project->starting_area_sqm)
                                    <div class="rounded-xl bg-melk-cream px-3 py-2">
                                        <span class="block text-melk-muted">{{ __('project_areas') }}</span>
                                        <span class="font-extrabold text-melk-ink tabular-nums">
                                            {{ $project->starting_area_sqm }}@if($project->max_area_sqm && $project->max_area_sqm !== $project->starting_area_sqm)–{{ $project->max_area_sqm }}@endif {{ __('sqm') }}
                                        </span>
                                    </div>
                                @endif
                                @if($project->available_units !== null)
                                    <div class="rounded-xl bg-melk-sage/75 px-3 py-2">
                                        <span class="block text-melk-muted">{{ __('project_units_available') }}</span>
                                        <span class="font-extrabold text-melk-emerald tabular-nums">
                                            {{ $project->available_units }} / {{ $project->total_units ?? $project->available_units }}
                                        </span>
                                    </div>
                                @endif
                            </div>

                            {{-- Progress Bar --}}
                            <div>
                                <div class="flex items-center justify-between text-xs font-bold mb-1.5">
                                    <span class="text-melk-muted">{{ __('project_progress') }}</span>
                                    <span class="text-melk-emerald font-black tabular-nums">{{ $project->completion_percentage }}%</span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-melk-sage overflow-hidden">
                                    <div class="h-full rounded-full bg-melk-emerald transition-all duration-700" style="width: {{ min(100, max(0, $project->completion_percentage)) }}%"></div>
                                </div>
                            </div>

                            <a
                                href="{{ \App\Support\LocalizedUrl::route('public.projects.show', $project) }}"
                                class="melk-btn-primary w-full min-h-[44px] rounded-xl bg-melk-emerald text-white font-extrabold text-sm flex items-center justify-center gap-2 hover:bg-melk-emerald-dark"
                            >
                                <span>{{ __('cta_view_project') }}</span>
                                <svg class="w-4 h-4 text-melk-pistachio rtl:rotate-180 transition-transform duration-300 rtl:group-hover:-translate-x-1 ltr:group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
