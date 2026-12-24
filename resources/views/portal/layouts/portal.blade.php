@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $dir = $isRtl ? 'rtl' : 'ltr';
    $member = auth('member')->user();
    $customLogoPath = data_get($siteSettings ?? [], 'branding.logo_path');
    $customLogoUrl = $customLogoPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($customLogoPath) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <meta name="theme-color" content="#12412D">
    <title>@yield('title', $isRtl ? 'بوابة الملاك للشفافية المباشرة' : 'Co-Owners Transparency Portal') | {{ $isRtl ? 'مِلك' : 'MELK' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    x-data="{
        lightboxImage: '',
        lightboxCaption: '',
        videoUrl: '',
        videoTitle: '',
        openImage(url, cap) { this.lightboxImage = url; this.lightboxCaption = cap || ''; },
        closeImage() { this.lightboxImage = ''; this.lightboxCaption = ''; },
        openVideo(url, title) { this.videoUrl = url + (url.includes('?') ? '&autoplay=1' : '?autoplay=1'); this.videoTitle = title || ''; },
        closeVideo() { this.videoUrl = ''; this.videoTitle = ''; }
    }"
    @keydown.escape.window="closeImage(); closeVideo()"
    class="min-h-screen bg-[#F5F6F0] text-melk-ink antialiased pb-24 md:pb-12"
>
    {{-- Luxury Sticky Glass Top Bar --}}
    <header class="sticky top-0 z-40 bg-white/92 backdrop-blur-md border-b border-melk-sand/85 shadow-[0_6px_24px_-14px_rgba(18,65,45,0.16)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-[70px] flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('portal.dashboard') }}" class="shrink-0">
                    <x-brand.logo variant="dark" :show-tagline="false" size="sm" :custom-logo-url="$customLogoUrl" />
                </a>
                <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-melk-sage border border-melk-sage-border text-melk-emerald text-[11px] font-black">
                    <span class="w-1.5 h-1.5 rounded-full bg-melk-emerald animate-pulse"></span>
                    <span>{{ $isRtl ? 'بوابة الملاك' : 'Co-Owners Portal' }}</span>
                </span>
            </div>

            <div class="flex items-center gap-2 sm:gap-2.5">
                <a
                    href="{{ route('portal.locale', $isRtl ? 'en' : 'ar') }}"
                    class="min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster hover:bg-melk-sage text-melk-emerald text-xs font-extrabold flex items-center transition"
                >
                    {{ $isRtl ? 'EN' : 'عربي' }}
                </a>

                <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-melk-cream border border-melk-sand/80">
                    <span class="w-7 h-7 rounded-lg bg-melk-emerald text-melk-pistachio text-xs font-black flex items-center justify-center">
                        {{ $member?->initials() }}
                    </span>
                    <div class="leading-tight">
                        <p class="text-xs font-black text-melk-ink max-w-[140px] truncate">{{ $member?->name }}</p>
                        <p class="text-[10px] font-bold text-melk-muted">{{ $isRtl ? 'شريك ومالك' : 'Verified Owner' }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('portal.logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="min-h-[38px] px-3.5 rounded-xl bg-melk-emerald/8 hover:bg-rose-600 text-melk-emerald hover:text-white text-xs font-extrabold transition cursor-pointer"
                    >
                        {{ $isRtl ? 'خروج' : 'Sign Out' }}
                    </button>
                </form>
            </div>
        </div>
    </header>

    {{-- Main Workspace (Unified MelkSwal for All Success & Error Alerts) --}}
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 sm:pt-8">
        @yield('content')
    </main>

    {{-- Full-Screen Site Photo Lightbox --}}
    <div
        x-show="lightboxImage !== ''"
        x-cloak
        @click.self="closeImage()"
        class="fixed inset-0 z-50 bg-melk-emerald-dark/92 backdrop-blur-md flex items-center justify-center p-4"
    >
        <button type="button" @click="closeImage()" class="fixed top-4 end-4 z-[60] px-4 py-2 rounded-full bg-white text-melk-emerald font-black text-xs shadow-xl cursor-pointer">
            {{ $isRtl ? 'إغلاق ×' : 'Close ×' }}
        </button>
        <div @click.stop class="max-w-4xl w-full flex flex-col items-center">
            <img :src="lightboxImage" :alt="lightboxCaption" class="max-h-[82vh] rounded-3xl shadow-2xl border-2 border-melk-pistachio/50 object-contain">
            <p x-show="lightboxCaption" x-text="lightboxCaption" class="mt-3 text-sm font-bold text-white/95 text-center"></p>
        </div>
    </div>

    {{-- Site Walkthrough Video Lightbox --}}
    <div
        x-show="videoUrl !== ''"
        x-cloak
        @click.self="closeVideo()"
        class="fixed inset-0 z-50 bg-melk-emerald-dark/92 backdrop-blur-md flex items-center justify-center p-4"
    >
        <button type="button" @click="closeVideo()" class="fixed top-4 end-4 z-[60] px-4 py-2 rounded-full bg-white text-melk-emerald font-black text-xs shadow-xl cursor-pointer">
            {{ $isRtl ? 'إغلاق الفيديو ×' : 'Close Video ×' }}
        </button>
        <div @click.stop class="max-w-4xl w-full flex flex-col items-center">
            <div class="w-full aspect-video max-h-[80vh] rounded-3xl overflow-hidden bg-black shadow-2xl border-2 border-melk-pistachio/50">
                <template x-if="videoUrl !== ''">
                    <iframe :src="videoUrl" class="w-full h-full" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                </template>
            </div>
            <p x-show="videoTitle" x-text="videoTitle" class="mt-3 text-sm font-bold text-white/95 text-center"></p>
        </div>
    </div>

    @stack('portal_bottom_nav')

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (!window.MelkSwal) return;
            @if(session('portal_success'))
                window.MelkSwal.success(@js($isRtl ? 'تم التنفيذ بنجاح' : 'Done Successfully'), @js((string) session('portal_success')));
            @elseif($errors->any())
                window.MelkSwal.error(@js($isRtl ? 'يرجى مراجعة البيانات' : 'Please Check Your Input'), @js(implode("\n", $errors->all())));
            @endif
        });
    </script>
</body>
</html>
