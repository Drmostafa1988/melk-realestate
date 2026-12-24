@extends('public.layouts.public')

@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $title = $post->getTranslation('title', $locale);
    $excerpt = $post->getTranslation('excerpt', $locale);
    $categoryName = $post->category?->getTranslation('name', $locale);
    $articleUrl = url()->current();
    $whatsappShareUrl = 'https://wa.me/?text=' . rawurlencode($title . ' — ' . $articleUrl);
@endphp

@section('content')
<div
    x-data="{
        progress: 0,
        copied: false,
        updateProgress() {
            const el = this.$refs.articleBody;
            if (!el) return;
            const rect = el.getBoundingClientRect();
            const total = Math.max(1, el.offsetHeight - window.innerHeight * 0.55);
            const passed = Math.max(0, -rect.top + 120);
            this.progress = Math.min(100, Math.max(0, Math.round((passed / total) * 100)));
        },
        async copyLink() {
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(@js($articleUrl));
                } else {
                    const tmp = document.createElement('input');
                    tmp.value = @js($articleUrl);
                    document.body.appendChild(tmp);
                    tmp.select();
                    document.execCommand('copy');
                    tmp.remove();
                }
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 2200);
                if (window.MelkSwal) {
                    window.MelkSwal.success(
                        @js($isRtl ? 'تم نسخ رابط المقال' : 'Article Link Copied'),
                        @js($isRtl ? 'يمكنك مشاركة المقال الآن مع العائلة والأصدقاء.' : 'You can now share this article anywhere.'),
                        { timer: 2400 }
                    );
                }
            } catch (e) {}
        }
    }"
    x-init="updateProgress()"
    @scroll.window.passive="updateProgress()"
>
    {{-- Live Reading Progress Bar --}}
    <div class="fixed top-16 sm:top-[68px] inset-x-0 z-30 h-1 bg-melk-sage/60 pointer-events-none" aria-hidden="true">
        <div class="h-full bg-gradient-to-l from-melk-emerald via-melk-emerald-mid to-melk-pistachio transition-[width] duration-150 ease-out" :style="`width: ${progress}%`"></div>
    </div>

    {{-- Full-Width Executive Deep Emerald Editorial Hero Band --}}
    <section class="relative bg-melk-emerald text-white py-12 sm:py-16 lg:py-20 overflow-hidden">
        <div class="pointer-events-none absolute inset-0 opacity-20" style="background-image: linear-gradient(to right, rgba(215,236,167,0.18) 1px, transparent 1px), linear-gradient(to bottom, rgba(215,236,167,0.18) 1px, transparent 1px); background-size: 46px 46px;" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -top-24 -start-20 w-80 h-80 rounded-full bg-melk-pistachio/12 blur-3xl" aria-hidden="true"></div>

        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Breadcrumb --}}
            <nav class="flex flex-wrap items-center gap-2 text-xs font-bold text-melk-pistachio mb-5" aria-label="Breadcrumb">
                <a href="{{ \App\Support\LocalizedUrl::route('public.home') }}" class="hover:underline">{{ __('nav_home') }}</a>
                <span class="text-white/40">/</span>
                <a href="{{ \App\Support\LocalizedUrl::route('public.blog.index') }}" class="hover:underline">{{ __('nav_blog') }}</a>
                @if($categoryName)
                    <span class="text-white/40">/</span>
                    <span class="text-white/85">{{ $categoryName }}</span>
                @endif
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end">
                <div class="lg:col-span-8 space-y-4">
                    <div class="flex flex-wrap items-center gap-2.5">
                        @if($categoryName)
                            <span class="px-3.5 py-1 rounded-full bg-melk-pistachio text-melk-emerald text-xs font-black">
                                {{ $categoryName }}
                            </span>
                        @endif
                        <span class="px-3 py-1 rounded-full bg-white/12 border border-white/15 text-xs font-bold text-white/90">
                            {{ $post->reading_time_minutes }} {{ __('blog_reading_time') }}
                        </span>
                        @if($post->published_at)
                            <time datetime="{{ $post->published_at->toDateString() }}" class="text-xs font-bold text-white/75 tabular-nums">
                                {{ $post->published_at->format('Y-m-d') }}
                            </time>
                        @endif
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-[2.7rem] font-black leading-[1.24] tracking-tight">
                        {{ $title }}
                    </h1>

                    @if($excerpt)
                        <p class="text-sm sm:text-base lg:text-lg text-white/80 leading-relaxed max-w-3xl">
                            {{ $excerpt }}
                        </p>
                    @endif
                </div>

                {{-- Hero Share & Reading Actions --}}
                <div class="lg:col-span-4 flex flex-wrap lg:justify-end items-center gap-2.5">
                    <button
                        type="button"
                        @click="copyLink()"
                        class="inline-flex items-center gap-2 min-h-[42px] px-4 rounded-xl bg-white/12 hover:bg-melk-pistachio text-white hover:text-melk-emerald border border-white/20 text-xs font-extrabold transition cursor-pointer"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244"/></svg>
                        <span x-text="copied ? @js($isRtl ? 'تم النسخ ✓' : 'Copied ✓') : @js($isRtl ? 'نسخ رابط المقال' : 'Copy Link')"></span>
                    </button>
                    <a
                        href="{{ $whatsappShareUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 min-h-[42px] px-4 rounded-xl bg-melk-pistachio text-melk-emerald hover:bg-white text-xs font-black transition"
                    >
                        <span>{{ $isRtl ? 'مشاركة واتساب' : 'Share WhatsApp' }}</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- Full 12-Column Balanced Editorial Body + Sticky Conversion Sidebar --}}
    <section class="py-12 sm:py-16 bg-melk-cream">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
            {{-- Primary Reading Column (8 Columns) --}}
            <article x-ref="articleBody" class="lg:col-span-8 space-y-8">
                @if($post->imageUrl())
                    <div class="melk-hero-media group relative rounded-[1.75rem] overflow-hidden border border-melk-sand shadow-[var(--shadow-melk-elevated)] aspect-[16/9] bg-melk-emerald-dark">
                        <img src="{{ $post->imageUrl() }}" alt="{{ $title }}" class="melk-hero-media-img w-full h-full object-cover">
                        <div class="melk-hero-sheen z-[5]" aria-hidden="true"></div>
                    </div>
                @endif

                {{-- Rich Sanitized Article Surface --}}
                <div class="rounded-[1.75rem] bg-white p-6 sm:p-10 lg:p-12 border border-melk-sand shadow-[var(--shadow-melk-card)]">
                    <div class="melk-blog-prose space-y-5 text-melk-ink/90 leading-[2] text-base sm:text-[17.5px]
                        [&_h2]:text-2xl [&_h2]:sm:text-[1.65rem] [&_h2]:font-black [&_h2]:text-melk-emerald [&_h2]:pt-5 [&_h2]:pb-2 [&_h2]:border-b [&_h2]:border-melk-cream
                        [&_h3]:text-xl [&_h3]:font-extrabold [&_h3]:text-melk-emerald [&_h3]:pt-4
                        [&_h4]:text-lg [&_h4]:font-extrabold [&_h4]:text-melk-ink [&_h4]:pt-3
                        [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:space-y-2
                        [&_ol]:list-decimal [&_ol]:ps-6 [&_ol]:space-y-2
                        [&_blockquote]:border-s-4 [&_blockquote]:border-melk-pistachio [&_blockquote]:bg-melk-alabaster [&_blockquote]:px-5 [&_blockquote]:py-4 [&_blockquote]:rounded-e-2xl [&_blockquote]:font-bold [&_blockquote]:text-melk-emerald
                        [&_a]:text-melk-emerald [&_a]:font-bold [&_a]:underline [&_a]:decoration-melk-pistachio [&_a]:decoration-2">
                        {!! $cleanContent !!}
                    </div>

                    {{-- Article Footer Strip (Editorial Credit + Share + Back to Blog) --}}
                    <div class="mt-10 pt-6 border-t border-melk-sand/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <span class="w-11 h-11 rounded-2xl bg-melk-emerald text-melk-pistachio font-black text-sm flex items-center justify-center shrink-0">
                                {{ $isRtl ? 'مِلك' : 'M' }}
                            </span>
                            <div>
                                <p class="text-sm font-black text-melk-ink">{{ $isRtl ? 'فريق مِلك التحريري والهندسي' : 'MELK Advisory & Editorial Team' }}</p>
                                <p class="text-xs text-melk-muted">{{ $isRtl ? 'دليلك الموثوق للتملك العقاري بسعر التكلفة' : 'Your trusted guide to build-at-cost home ownership' }}</p>
                            </div>
                        </div>

                        <a
                            href="{{ \App\Support\LocalizedUrl::route('public.blog.index') }}"
                            class="melk-btn-secondary inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-melk-emerald/25 bg-melk-alabaster text-melk-emerald text-xs font-extrabold hover:bg-melk-sage"
                        >
                            <span>{{ __('cta_all_articles') }}</span>
                            <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                        </a>
                    </div>
                </div>
            </article>

            {{-- Sticky Executive Sidebar (4 Columns — Rich Context, Lead Capture & Live Projects) --}}
            <aside class="lg:col-span-4 space-y-6 lg:sticky lg:top-24">
                {{-- Quick Article Facts Card --}}
                <div class="rounded-3xl bg-white p-6 border border-melk-sand shadow-[var(--shadow-melk-card)] space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-black text-melk-emerald">{{ $isRtl ? 'بطاقة المقال' : 'Article Snapshot' }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald text-[11px] font-black tabular-nums" x-text="progress + '%'"></span>
                    </div>
                    <dl class="divide-y divide-melk-cream text-xs sm:text-sm">
                        @if($categoryName)
                            <div class="py-2.5 flex justify-between gap-3">
                                <dt class="text-melk-muted font-semibold">{{ $isRtl ? 'التصنيف' : 'Category' }}</dt>
                                <dd class="font-extrabold text-melk-emerald">{{ $categoryName }}</dd>
                            </div>
                        @endif
                        <div class="py-2.5 flex justify-between gap-3">
                            <dt class="text-melk-muted font-semibold">{{ $isRtl ? 'مدة القراءة' : 'Reading Time' }}</dt>
                            <dd class="font-extrabold text-melk-ink tabular-nums">{{ $post->reading_time_minutes }} {{ __('blog_reading_time') }}</dd>
                        </div>
                        @if($post->published_at)
                            <div class="py-2.5 flex justify-between gap-3">
                                <dt class="text-melk-muted font-semibold">{{ $isRtl ? 'تاريخ النشر' : 'Published' }}</dt>
                                <dd class="font-bold text-melk-ink tabular-nums">{{ $post->published_at->format('Y-m-d') }}</dd>
                            </div>
                        @endif
                    </dl>
                    <a
                        href="{{ \App\Support\LocalizedUrl::route('public.home') }}#calculator"
                        class="melk-btn-secondary w-full min-h-[42px] px-4 rounded-xl bg-melk-sage/75 border border-melk-sage-border text-melk-emerald font-extrabold text-xs flex items-center justify-center gap-2 hover:bg-melk-pistachio/70"
                    >
                        <span>{{ $isRtl ? 'جرّب حاسبة التوفير العقاري الآن' : 'Try the Live Savings Calculator' }}</span>
                        <svg class="w-3.5 h-3.5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                    </a>
                </div>

                {{-- Executive Lead Conversion Card (Matches Project Details Sidebar!) --}}
                <div
                    x-data="{
                        full_name: '', phone: '', email: '', website_url: '',
                        submitting: false,
                        async send() {
                            this.submitting = true;
                            try {
                                const res = await window.melkSubmitLead('{{ route('public.leads.store') }}', {
                                    full_name: this.full_name,
                                    phone: this.phone,
                                    email: this.email,
                                    website_url: this.website_url,
                                    source_page: 'landing_form',
                                    locale: '{{ $locale }}',
                                    utm_source: sessionStorage.getItem('melk_utm_source') || 'blog',
                                    utm_campaign: sessionStorage.getItem('melk_utm_campaign') || @js($post->slug)
                                }, '{{ $locale }}');
                                if (res.ok) {
                                    this.full_name = ''; this.phone = ''; this.email = '';
                                }
                            } finally { this.submitting = false; }
                        }
                    }"
                    class="rounded-3xl bg-melk-emerald text-white p-6 shadow-xl border border-melk-pistachio/20 space-y-4"
                >
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald text-[11px] font-black mb-2">
                            {{ __('brand_name') }} — {{ __('brand_tagline') }}
                        </span>
                        <h3 class="text-lg font-black text-white leading-snug">{{ $cms->text('page_blog.cta_title', $locale) }}</h3>
                        <p class="mt-1 text-xs text-white/80 leading-relaxed">{{ $cms->text('page_blog.cta_subtitle', $locale) }}</p>
                    </div>

                    <form @submit.prevent="send()" class="space-y-3">
                        <input type="text" x-model="website_url" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                        <input type="text" required x-model="full_name" placeholder="{{ __('form_name_placeholder') }}" class="w-full min-h-[44px] px-3.5 rounded-xl bg-white/10 border border-white/20 text-white placeholder:text-white/60 text-sm outline-none focus:border-melk-pistachio">
                        <input type="tel" required dir="ltr" x-model="phone" placeholder="{{ __('form_phone_placeholder') }}" class="w-full min-h-[44px] px-3.5 rounded-xl bg-white/10 border border-white/20 text-white placeholder:text-white/60 text-sm outline-none focus:border-melk-pistachio text-start">
                        <input type="email" dir="ltr" x-model="email" placeholder="{{ __('form_email_project_placeholder') }}" class="w-full min-h-[44px] px-3.5 rounded-xl bg-white/10 border border-white/20 text-white placeholder:text-white/60 text-sm outline-none focus:border-melk-pistachio text-start">
                        <button type="submit" :disabled="submitting" class="melk-btn-pistachio w-full min-h-[46px] rounded-xl bg-melk-pistachio text-melk-emerald font-black text-sm hover:bg-white cursor-pointer disabled:opacity-60">
                            <span x-show="!submitting">{{ __('cta_register_interest') }}</span>
                            <span x-show="submitting" x-cloak>{{ __('form_sending') }}</span>
                        </button>
                    </form>
                </div>

                {{-- Featured Open Projects Mini-Cards --}}
                @if(isset($featuredProjects) && $featuredProjects->isNotEmpty())
                    <div class="rounded-3xl bg-white p-6 border border-melk-sand shadow-[var(--shadow-melk-card)] space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-black text-melk-emerald">{{ __('projects_current') }}</h3>
                            <a href="{{ \App\Support\LocalizedUrl::route('public.projects.index') }}" class="text-[11px] font-extrabold text-melk-terracotta hover:underline">{{ __('cta_all_projects') }}</a>
                        </div>
                        <div class="space-y-3">
                            @foreach($featuredProjects as $fp)
                                <a href="{{ \App\Support\LocalizedUrl::route('public.projects.show', $fp) }}" class="melk-card-lift group flex items-center gap-3 p-2.5 rounded-2xl bg-melk-alabaster border border-melk-sand/80 hover:border-melk-emerald/40">
                                    <div class="w-16 h-16 rounded-xl overflow-hidden bg-melk-emerald shrink-0">
                                        @if($fp->coverUrl())
                                            <img src="{{ $fp->coverUrl() }}" alt="{{ $fp->getTranslation('title', $locale) }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center text-[11px] font-black text-melk-pistachio">{{ $fp->code ?: 'MELK' }}</div>
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-[11px] font-bold text-melk-terracotta truncate">{{ $fp->getTranslation('city', $locale) }}</p>
                                        <p class="text-xs font-black text-melk-ink group-hover:text-melk-emerald transition truncate">{{ $fp->getTranslation('title', $locale) }}</p>
                                        <p class="mt-1 text-[11px] font-extrabold text-melk-emerald tabular-nums">{{ __('project_progress') }}: {{ $fp->completion_percentage }}%</p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </aside>
        </div>
    </section>

    {{-- Full-Width Visual Related Articles Band --}}
    @if($relatedPosts->isNotEmpty())
        <section class="py-12 sm:py-16 bg-white border-t border-melk-sand/70">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between gap-4 mb-8">
                    <h2 class="text-2xl sm:text-3xl font-black text-melk-ink">{{ __('blog_related') }}</h2>
                    <a href="{{ \App\Support\LocalizedUrl::route('public.blog.index') }}" class="text-sm font-extrabold text-melk-emerald hover:underline">
                        {{ __('cta_all_articles') }}
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($relatedPosts as $rel)
                        <a href="{{ \App\Support\LocalizedUrl::route('public.blog.show', $rel) }}" class="melk-card-lift group rounded-3xl overflow-hidden bg-melk-cream/60 border border-melk-sand hover:border-melk-emerald/45 flex flex-col">
                            <div class="aspect-[16/9] bg-gradient-to-br from-melk-emerald to-[#1D5B40] overflow-hidden">
                                @if($rel->imageUrl())
                                    <img src="{{ $rel->imageUrl() }}" alt="{{ $rel->getTranslation('title', $locale) }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                @else
                                    <div class="w-full h-full flex items-center justify-center p-5 text-sm font-extrabold text-melk-pistachio">
                                        {{ $rel->category?->getTranslation('name', $locale) ?? __('nav_blog') }}
                                    </div>
                                @endif
                            </div>
                            <div class="p-5 bg-white flex-1 flex flex-col justify-between gap-3">
                                <div>
                                    <p class="text-xs font-bold text-melk-terracotta mb-1.5">{{ $rel->reading_time_minutes }} {{ __('blog_reading_time') }}</p>
                                    <h3 class="font-black text-base text-melk-ink group-hover:text-melk-emerald transition leading-snug">
                                        {{ $rel->getTranslation('title', $locale) }}
                                    </h3>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-xs font-extrabold text-melk-emerald">
                                    <span>{{ __('cta_read_article') }}</span>
                                    <svg class="w-3.5 h-3.5 rtl:rotate-180 transition-transform duration-300 rtl:group-hover:-translate-x-1 ltr:group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>
@endsection
