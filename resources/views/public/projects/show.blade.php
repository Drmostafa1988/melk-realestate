@extends('public.layouts.public')

@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $title = $project->getTranslation('title', $locale);
    $subtitle = $project->getTranslation('subtitle', $locale);
    $whatsappNumber = preg_replace('/\D+/', '', (string) data_get($siteSettings, 'contact.whatsapp_number', '201000000000')) ?: '201000000000';
    $projectWaMsg = $isRtl
        ? "مرحباً فريق مِلك، أستفسر عن مشروع ({$title}) {$project->code}."
        : "Hello MELK team, I am inquiring about project ({$title}) {$project->code}.";

    $galleryImages = collect();
    if ($project->coverUrl()) {
        $galleryImages->push(['url' => $project->coverUrl(), 'caption' => $title]);
    }
    foreach ($project->gallery as $m) {
        $galleryImages->push(['url' => $m->url(), 'caption' => $m->getTranslation('caption', $locale) ?: $title]);
    }
@endphp

@section('whatsapp_message', $projectWaMsg)

@section('content')
<div x-data="{ lightboxSrc: '', lightboxCaption: '' }">
    {{-- Project Hero Band --}}
    <section class="bg-melk-emerald text-white py-12 sm:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-melk-pistachio mb-3">
                <a href="{{ \App\Support\LocalizedUrl::route('public.projects.index', ['type' => $project->type->value]) }}" class="hover:underline">
                    {{ $project->type->label($locale) }}
                </a>
                <span>/</span>
                <span class="text-white/80">{{ $project->code ?: $title }}</span>
            </div>

            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="space-y-3 max-w-3xl">
                    <div class="flex flex-wrap items-center gap-2">
                        @if($project->code)
                            <span class="px-3 py-1 rounded-full bg-melk-pistachio text-melk-emerald text-xs font-black">{{ $project->code }}</span>
                        @endif
                        @if($project->getTranslation('initiative_badge', $locale))
                            <span class="px-3 py-1 rounded-full bg-white/15 text-white text-xs font-bold">{{ $project->getTranslation('initiative_badge', $locale) }}</span>
                        @endif
                    </div>
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black leading-tight">{{ $title }}</h1>
                    @if($subtitle)
                        <p class="text-sm sm:text-base text-white/80 leading-relaxed">{{ $subtitle }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    @if($project->hasBrochure())
                        <a
                            href="{{ route('public.projects.brochure', $project) }}"
                            class="inline-flex items-center gap-2 min-h-[48px] px-5 py-3 rounded-xl bg-melk-pistachio text-melk-emerald font-extrabold text-sm hover:bg-white transition"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                            <span>{{ __('cta_download_brochure') }}</span>
                        </a>
                    @endif
                    <a
                        href="https://wa.me/{{ $whatsappNumber }}?text={{ rawurlencode($projectWaMsg) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 min-h-[48px] px-5 py-3 rounded-xl bg-melk-emerald-dark/80 border border-melk-pistachio/45 text-white font-extrabold text-sm hover:bg-melk-pistachio hover:text-melk-emerald transition"
                    >
                        <svg class="w-4 h-4 text-melk-pistachio shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.49 0 .14 5.35.14 11.92c0 2.1.55 4.15 1.59 5.95L0 24l6.31-1.65a11.9 11.9 0 0 0 5.75 1.47h.01c6.57 0 11.92-5.35 11.92-11.92 0-3.18-1.24-6.17-3.47-8.42ZM12.07 21.8h-.01a9.88 9.88 0 0 1-5.04-1.38l-.36-.21-3.74.98 1-3.65-.24-.38a9.86 9.86 0 0 1-1.51-5.24c0-5.46 4.44-9.9 9.9-9.9 2.64 0 5.13 1.03 7 2.9a9.84 9.84 0 0 1 2.9 7c0 5.46-4.44 9.88-9.9 9.88Zm5.43-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.21 3.08.15.2 2.1 3.21 5.09 4.5.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/></svg>
                        <span>{{ __('cta_whatsapp_us') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Main Project Body (Modeled on Reference Site Depth + Melk Emerald/Beige Luxury UI) --}}
    <section class="py-12 sm:py-16 bg-melk-cream">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10">
            {{-- Left / Primary Content Column --}}
            <div class="lg:col-span-8 space-y-8">
                {{-- Gallery Slider --}}
                @if($galleryImages->isNotEmpty())
                    <div x-data="{ idx: 0, images: @js($galleryImages->values()) }" class="rounded-3xl overflow-hidden bg-white border border-melk-sand shadow-[var(--shadow-melk-card)]">
                        <div class="relative aspect-[16/10] bg-melk-emerald-dark">
                            <img
                                :src="images[idx].url"
                                :alt="images[idx].caption"
                                @click="lightboxSrc = images[idx].url; lightboxCaption = images[idx].caption"
                                class="w-full h-full object-cover cursor-zoom-in"
                            >
                            <template x-if="images.length > 1">
                                <div>
                                    <button type="button" @click="idx = (idx - 1 + images.length) % images.length" class="absolute top-1/2 -translate-y-1/2 start-3 w-10 h-10 rounded-full bg-black/50 text-white hover:bg-melk-emerald flex items-center justify-center cursor-pointer">
                                        <svg class="w-5 h-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                                    </button>
                                    <button type="button" @click="idx = (idx + 1) % images.length" class="absolute top-1/2 -translate-y-1/2 end-3 w-10 h-10 rounded-full bg-black/50 text-white hover:bg-melk-emerald flex items-center justify-center cursor-pointer">
                                        <svg class="w-5 h-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                        @if($galleryImages->count() > 1)
                            <div class="p-3 flex gap-2 overflow-x-auto bg-melk-alabaster">
                                <template x-for="(img, i) in images" :key="i">
                                    <button type="button" @click="idx = i" class="w-20 h-14 rounded-xl overflow-hidden shrink-0 border-2 transition cursor-pointer" :class="idx === i ? 'border-melk-emerald' : 'border-transparent opacity-70 hover:opacity-100'">
                                        <img :src="img.url" :alt="img.caption" class="w-full h-full object-cover">
                                    </button>
                                </template>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Building & Apartments Specs Cards (Exact Reference Structure: العمارة + الشقق + المرحلة دلوقتي) --}}
                <div class="rounded-3xl bg-white p-6 sm:p-8 border border-melk-sand shadow-[var(--shadow-melk-card)] space-y-7">
                    @if($project->getTranslation('building_summary', $locale))
                        <div>
                            <h2 class="text-xl font-black text-melk-emerald mb-2.5">{{ __('project_building') }}</h2>
                            <p class="text-sm sm:text-base text-melk-ink/85 leading-relaxed">{{ $project->getTranslation('building_summary', $locale) }}</p>
                        </div>
                    @endif

                    @if($project->getTranslation('apartments_summary', $locale))
                        <div class="pt-6 border-t border-melk-cream">
                            <h2 class="text-xl font-black text-melk-emerald mb-2.5">{{ __('project_apartments') }}</h2>
                            <p class="text-sm sm:text-base text-melk-ink/85 leading-relaxed">{{ $project->getTranslation('apartments_summary', $locale) }}</p>
                        </div>
                    @endif

                    {{-- Structured Units Table / Cards --}}
                    @if($project->units->isNotEmpty())
                        <div class="pt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach($project->units as $unit)
                                <div class="rounded-2xl bg-melk-cream/75 border border-melk-sand p-4 space-y-2">
                                    <div class="flex items-start justify-between gap-2">
                                        <h3 class="font-extrabold text-sm sm:text-base text-melk-ink">{{ $unit->getTranslation('label', $locale) }}</h3>
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold shrink-0 {{ $unit->availability_status === \App\Enums\UnitAvailability::Available ? 'bg-melk-pistachio text-melk-emerald' : 'bg-melk-sand text-melk-muted' }}">
                                            {{ $unit->availability_status->label($locale) }}
                                        </span>
                                    </div>
                                    <div class="flex flex-wrap gap-3 text-xs font-bold text-melk-emerald tabular-nums">
                                        @if($unit->area_sqm)<span>{{ $unit->area_sqm }} {{ __('sqm') }}</span>@endif
                                        @if($unit->garden_area_sqm)<span>+ {{ $isRtl ? 'حديقة' : 'Garden' }} {{ $unit->garden_area_sqm }} {{ __('sqm') }}</span>@endif
                                        @if($unit->rooms_count)<span>{{ $unit->rooms_count }} {{ $isRtl ? 'غرف' : 'Beds' }}</span>@endif
                                        @if($unit->bathrooms_count)<span>{{ $unit->bathrooms_count }} {{ $isRtl ? 'حمام' : 'Baths' }}</span>@endif
                                    </div>
                                    @if($unit->getTranslation('specs_summary', $locale))
                                        <p class="text-xs text-melk-muted leading-relaxed">{{ $unit->getTranslation('specs_summary', $locale) }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- Current Construction Stage + Progress Bar --}}
                    <div class="pt-6 border-t border-melk-cream space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-xl font-black text-melk-emerald">{{ __('project_current_stage') }}</h2>
                            <span class="px-3.5 py-1 rounded-full bg-melk-emerald text-melk-pistachio font-black text-sm tabular-nums">
                                {{ $project->completion_percentage }}%
                            </span>
                        </div>
                        <div class="w-full h-3 rounded-full bg-melk-sage overflow-hidden">
                            <div class="h-full rounded-full bg-melk-emerald" style="width: {{ min(100, max(0, $project->completion_percentage)) }}%"></div>
                        </div>
                        @if($project->getTranslation('current_stage_title', $locale))
                            <p class="font-extrabold text-melk-ink">{{ $project->getTranslation('current_stage_title', $locale) }}</p>
                        @endif
                        @if($project->getTranslation('current_stage_description', $locale))
                            <p class="text-sm sm:text-base text-melk-muted leading-relaxed">{{ $project->getTranslation('current_stage_description', $locale) }}</p>
                        @endif
                    </div>
                </div>

                {{-- Architectural Floor Plans Lightbox Gallery --}}
                @if($project->floorPlans->isNotEmpty())
                    <div class="rounded-3xl bg-white p-6 sm:p-8 border border-melk-sand shadow-[var(--shadow-melk-card)]">
                        <h2 class="text-xl font-black text-melk-emerald mb-5">{{ __('project_floor_plans') }}</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach($project->floorPlans as $plan)
                                <button
                                    type="button"
                                    @click="lightboxSrc = @js($plan->url()); lightboxCaption = @js($plan->getTranslation('caption', $locale) ?: __('project_floor_plans'))"
                                    class="group rounded-2xl overflow-hidden border border-melk-sand bg-melk-alabaster text-start cursor-zoom-in"
                                >
                                    <div class="aspect-[4/3] overflow-hidden">
                                        <img src="{{ $plan->url() }}" alt="{{ $plan->getTranslation('caption', $locale) }}" loading="lazy" class="w-full h-full object-contain group-hover:scale-105 transition duration-300">
                                    </div>
                                    @if($plan->getTranslation('caption', $locale))
                                        <p class="px-4 py-3 text-xs font-extrabold text-melk-ink">{{ $plan->getTranslation('caption', $locale) }}</p>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Construction Updates Timeline --}}
                @if($project->updates->isNotEmpty())
                    <div class="rounded-3xl bg-white p-6 sm:p-8 border border-melk-sand shadow-[var(--shadow-melk-card)]">
                        <h2 class="text-xl font-black text-melk-emerald mb-5">{{ __('project_updates_timeline') }}</h2>
                        <div class="space-y-4">
                            @foreach($project->updates as $upd)
                                <div class="flex gap-4 p-4 rounded-2xl bg-melk-cream/70 border border-melk-sand/80">
                                    <div class="shrink-0 w-14 h-14 rounded-2xl bg-melk-emerald text-melk-pistachio flex flex-col items-center justify-center font-black text-sm tabular-nums">
                                        {{ $upd->progress_percentage }}%
                                    </div>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="font-extrabold text-melk-ink">{{ $upd->getTranslation('title', $locale) }}</h3>
                                            @if($upd->milestone_date)
                                                <span class="text-xs font-bold text-melk-terracotta">{{ $upd->milestone_date->format('Y-m-d') }}</span>
                                            @endif
                                        </div>
                                        @if($upd->getTranslation('description', $locale))
                                            <p class="mt-1 text-sm text-melk-muted">{{ $upd->getTranslation('description', $locale) }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Optional Project Video --}}
                @if($videoEmbedUrl)
                    <div class="rounded-3xl bg-white p-6 sm:p-8 border border-melk-sand shadow-[var(--shadow-melk-card)]">
                        <div class="aspect-video rounded-2xl overflow-hidden bg-black">
                            <iframe src="{{ $videoEmbedUrl }}" class="w-full h-full" frameborder="0" allowfullscreen loading="lazy"></iframe>
                        </div>
                    </div>
                @endif

                {{-- Google Map Embed + Open Map Button --}}
                @if($mapEmbedUrl || $project->map_link_url)
                    <div class="rounded-3xl bg-white p-6 sm:p-8 border border-melk-sand shadow-[var(--shadow-melk-card)] space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-xl font-black text-melk-emerald">{{ __('project_location_map') }}</h2>
                                @if($project->getTranslation('address', $locale))
                                    <p class="text-sm text-melk-muted mt-0.5">{{ $project->getTranslation('address', $locale) }}</p>
                                @endif
                            </div>
                            @if($project->map_link_url)
                                <a href="{{ $project->map_link_url }}" target="_blank" rel="noopener noreferrer" class="px-4 py-2.5 rounded-xl border border-melk-emerald/25 text-melk-emerald text-xs font-extrabold hover:bg-melk-sage transition">
                                    {{ __('cta_open_map') }}
                                </a>
                            @endif
                        </div>
                        @if($mapEmbedUrl)
                            <div class="aspect-[16/9] rounded-2xl overflow-hidden border border-melk-sand">
                                <iframe src="{{ $mapEmbedUrl }}" class="w-full h-full" style="border:0;" allowfullscreen loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Sticky Sidebar: Project Facts + Direct Project Inquiry Form --}}
            <aside class="lg:col-span-4 space-y-6">
                <div class="rounded-3xl bg-white p-6 border border-melk-sand shadow-[var(--shadow-melk-card)] space-y-4">
                    <h3 class="text-lg font-black text-melk-emerald">{{ $isRtl ? 'ملخص سريع' : 'Quick Specs' }}</h3>
                    <dl class="divide-y divide-melk-cream text-sm">
                        @if($project->getTranslation('city', $locale))
                            <div class="py-2.5 flex justify-between gap-3"><dt class="text-melk-muted">{{ $isRtl ? 'المدينة' : 'City' }}</dt><dd class="font-extrabold text-melk-ink">{{ $project->getTranslation('city', $locale) }}</dd></div>
                        @endif
                        @if($project->starting_area_sqm)
                            <div class="py-2.5 flex justify-between gap-3"><dt class="text-melk-muted">{{ __('project_areas') }}</dt><dd class="font-extrabold text-melk-ink tabular-nums">{{ $project->starting_area_sqm }}–{{ $project->max_area_sqm ?? $project->starting_area_sqm }} {{ __('sqm') }}</dd></div>
                        @endif
                        @if($project->total_units)
                            <div class="py-2.5 flex justify-between gap-3"><dt class="text-melk-muted">{{ __('project_units_total') }}</dt><dd class="font-extrabold text-melk-ink tabular-nums">{{ $project->total_units }}</dd></div>
                        @endif
                        @if($project->available_units !== null && $project->type === \App\Enums\ProjectType::Current)
                            <div class="py-2.5 flex justify-between gap-3"><dt class="text-melk-muted">{{ __('project_units_available') }}</dt><dd class="font-extrabold text-melk-emerald tabular-nums">{{ $project->available_units }}</dd></div>
                        @endif
                        @if($project->expected_delivery_date)
                            <div class="py-2.5 flex justify-between gap-3"><dt class="text-melk-muted">{{ __('project_delivery') }}</dt><dd class="font-extrabold text-melk-ink tabular-nums">{{ $project->expected_delivery_date->format('Y-m-d') }}</dd></div>
                        @endif
                    </dl>
                </div>

                {{-- Project-Tied Inquiry Form --}}
                <div
                    x-data="{
                        full_name: '', phone: '', email: '', message: '', website_url: '',
                        submitting: false, done: false, error: '',
                        async send() {
                            this.submitting = true; this.error = '';
                            try {
                                const result = await window.melkSubmitLead('{{ route('public.leads.store') }}', {
                                    project_id: {{ $project->id }},
                                    full_name: this.full_name,
                                    phone: this.phone,
                                    email: this.email,
                                    message: this.message,
                                    website_url: this.website_url,
                                    source_page: 'project_page',
                                    locale: '{{ $locale }}',
                                    utm_source: sessionStorage.getItem('melk_utm_source') || '',
                                    utm_campaign: sessionStorage.getItem('melk_utm_campaign') || ''
                                }, '{{ $locale }}');
                                if (!result.ok) return;
                                this.full_name = ''; this.phone = ''; this.email = ''; this.message = '';
                            } finally { this.submitting = false; }
                        }
                    }"
                    class="sticky top-24 rounded-3xl bg-melk-emerald text-white p-6 sm:p-7 shadow-xl"
                >
                    <h3 class="text-xl font-black text-melk-pistachio">{{ __('project_inquire_title') }}</h3>
                    <p class="mt-1.5 text-xs sm:text-sm text-white/80 leading-relaxed">{{ __('project_inquire_subtitle') }}</p>

                    <template x-if="done">
                        <div class="mt-5 rounded-2xl bg-melk-pistachio text-melk-emerald p-4 text-sm font-extrabold">
                            {{ __('form_success_title') }} {{ __('form_success_body') }}
                        </div>
                    </template>

                    <form x-show="!done" @submit.prevent="send()" class="mt-5 space-y-3.5">
                        <input type="text" x-model="website_url" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                        <input type="text" required x-model="full_name" placeholder="{{ __('form_name_placeholder') }}" class="w-full min-h-[44px] px-4 rounded-xl bg-white/10 border border-white/20 text-white placeholder:text-white/60 text-sm outline-none focus:border-melk-pistachio">
                        <input type="tel" required dir="ltr" x-model="phone" placeholder="{{ __('form_phone_placeholder') }}" class="w-full min-h-[44px] px-4 rounded-xl bg-white/10 border border-white/20 text-white placeholder:text-white/60 text-sm outline-none focus:border-melk-pistachio text-start">
                        <input type="email" dir="ltr" x-model="email" placeholder="{{ __('form_email_project_placeholder') }}" class="w-full min-h-[44px] px-4 rounded-xl bg-white/10 border border-white/20 text-white placeholder:text-white/60 text-sm outline-none focus:border-melk-pistachio text-start">
                        <textarea rows="3" x-model="message" placeholder="{{ __('form_message_placeholder') }}" class="w-full p-3.5 rounded-xl bg-white/10 border border-white/20 text-white placeholder:text-white/60 text-sm outline-none focus:border-melk-pistachio"></textarea>
                        <p x-show="error" x-text="error" class="text-xs font-bold text-rose-200"></p>
                        <button type="submit" :disabled="submitting" class="w-full min-h-[46px] rounded-xl bg-melk-pistachio text-melk-emerald font-black text-sm hover:bg-white transition cursor-pointer disabled:opacity-60">
                            <span x-show="!submitting">{{ __('cta_register_interest') }}</span>
                            <span x-show="submitting" x-cloak>{{ __('form_sending') }}</span>
                        </button>
                    </form>
                </div>
            </aside>
        </div>
    </section>

    {{-- Related Projects Section --}}
    @if($relatedProjects->isNotEmpty())
        <section class="py-12 sm:py-16 bg-white border-t border-melk-sand/70">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between gap-4 mb-8">
                    <h2 class="text-2xl sm:text-3xl font-black text-melk-ink">
                        {{ $cms->text('page_projects.related_title', $locale) }}
                    </h2>
                    <a href="{{ \App\Support\LocalizedUrl::route('public.projects.index') }}" class="text-sm font-extrabold text-melk-emerald hover:underline">
                        {{ __('cta_all_projects') }}
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($relatedProjects as $rel)
                        <a href="{{ \App\Support\LocalizedUrl::route('public.projects.show', $rel) }}" class="group rounded-3xl overflow-hidden bg-melk-cream/60 border border-melk-sand hover:border-melk-emerald/40 transition block">
                            <div class="aspect-[16/10] bg-melk-emerald overflow-hidden">
                                @if($rel->coverUrl())
                                    <img src="{{ $rel->coverUrl() }}" alt="{{ $rel->getTranslation('title', $locale) }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                @endif
                            </div>
                            <div class="p-5 bg-white space-y-1.5">
                                <p class="text-xs font-bold text-melk-terracotta">{{ $rel->getTranslation('city', $locale) }} {{ $rel->code ? '• '.$rel->code : '' }}</p>
                                <h3 class="font-black text-base text-melk-ink group-hover:text-melk-emerald transition">{{ $rel->getTranslation('title', $locale) }}</h3>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Lightbox Modal for Gallery & Floor Plans --}}
    <div x-show="lightboxSrc" x-cloak @keydown.escape.window="lightboxSrc = ''" @click="lightboxSrc = ''" class="fixed inset-0 z-50 bg-black/90 p-4 flex flex-col items-center justify-center">
        <img :src="lightboxSrc" :alt="lightboxCaption" class="max-h-[82vh] max-w-full rounded-2xl shadow-2xl object-contain" @click.stop>
        <p x-show="lightboxCaption" x-text="lightboxCaption" class="mt-3 text-sm font-bold text-white/90"></p>
    </div>
</div>
@endsection
