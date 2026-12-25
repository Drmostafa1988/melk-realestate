@php
    $user = auth()->user();
    $roleName = $user?->getRoleNames()->first() ?? 'admin';
    $roleLabels = [
        'super_admin' => 'المدير العام',
        'sales_manager' => 'مدير المبيعات',
        'content_editor' => 'محرر محتوى',
        'sales_agent' => 'مسؤول مبيعات',
    ];
    $roleLabel = $roleLabels[$roleName] ?? $roleName;
    $navItems = [
        ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'label' => 'لوحة المتابعة', 'perm' => 'dashboard.view'],
        ['route' => 'admin.leads.index', 'match' => 'admin.leads.*', 'label' => 'العملاء المحتملين (CRM)', 'perm' => 'leads.view|leads.view_own'],
        ['route' => 'admin.portal.unions.index', 'match' => 'admin.portal.unions.*', 'label' => 'اتحادات المشاريع (الملاك)', 'perm' => 'portal.manage'],
        ['route' => 'admin.portal.members.index', 'match' => 'admin.portal.members.*', 'label' => 'حسابات بوابة الملاك', 'perm' => 'portal.manage'],
        ['route' => 'admin.projects.index', 'match' => 'admin.projects.*', 'label' => 'المشاريع (حالية وسابقة)', 'perm' => 'projects.manage'],
        ['route' => 'admin.content.edit', 'match' => 'admin.content.*', 'label' => 'محتوى الصفحات (CMS)', 'perm' => 'content.manage|settings.manage'],
        ['route' => 'admin.housing-models.index', 'match' => 'admin.housing-models.*', 'label' => 'بدائل السكن (كاردات)', 'perm' => 'content.manage|settings.manage'],
        ['route' => 'admin.calculator.edit', 'match' => 'admin.calculator.*', 'label' => 'حاسبة التوفير', 'perm' => 'calculator.manage'],
        ['route' => 'admin.testimonials.index', 'match' => 'admin.testimonials.*', 'label' => 'آراء العملاء (فيديو)', 'perm' => 'testimonials.manage'],
        ['route' => 'admin.faqs.index', 'match' => 'admin.faqs.*', 'label' => 'الأسئلة الشائعة', 'perm' => 'faqs.manage'],
        ['route' => 'admin.blog.index', 'match' => 'admin.blog.*', 'label' => 'المدونة والمقالات', 'perm' => 'blog.manage'],
        ['route' => 'admin.seo.index', 'match' => 'admin.seo.*', 'label' => 'مركز SEO والتحويلات', 'perm' => 'settings.manage|content.manage'],
        ['route' => 'admin.marketing.index', 'match' => 'admin.marketing.*', 'label' => 'التحليلات والتتبع (Pixels & CAPI)', 'perm' => 'settings.manage|leads.view'],
        ['route' => 'admin.emails.index', 'match' => 'admin.emails.*', 'label' => 'مركز البريد والقوالب', 'perm' => 'settings.manage'],
        ['route' => 'admin.notifications.index', 'match' => 'admin.notifications.*', 'label' => 'الإشعارات اللحظية', 'perm' => 'dashboard.view'],
        ['route' => 'admin.settings.edit', 'match' => 'admin.settings.*', 'label' => 'الإعدادات والتتبع واللوجو', 'perm' => 'settings.manage'],
        ['route' => 'admin.users.index', 'match' => 'admin.users.*', 'label' => 'الفريق والصلاحيات', 'perm' => 'users.manage'],
        ['route' => 'admin.audit-logs.index', 'match' => 'admin.audit-logs.*', 'label' => 'سجل النشاط', 'perm' => 'audit.view'],
    ];
    $initialUnreadCount = 0;
    if ($user) {
        try {
            $initialUnreadCount = \App\Models\AdminNotification::query()->forUser($user->id)->unread()->count();
        } catch (\Throwable) {
            $initialUnreadCount = 0;
        }
    }
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <meta name="theme-color" content="#12412D">
    <title>@yield('title', 'لوحة التحكم') | مِلك</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body x-data="{ sidebarOpen: false }" data-melk-admin="1" class="min-h-screen bg-[#F6F6F2] text-melk-ink antialiased">
    {{-- Mobile Backdrop --}}
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-40 bg-black/50 backdrop-blur-xs lg:hidden"></div>

    {{-- Executive Deep Forest Sidebar --}}
    <aside
        class="fixed inset-y-0 start-0 z-50 w-72 bg-melk-emerald text-white flex flex-col transition-transform duration-200 lg:translate-x-0 shadow-2xl"
        :class="sidebarOpen ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'"
    >
        <div class="h-16 px-5 flex items-center justify-between border-b border-white/10 shrink-0">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                <x-brand.logo variant="light" :show-tagline="true" size="sm" />
            </a>
            <button type="button" @click="sidebarOpen = false" class="lg:hidden w-9 h-9 rounded-xl bg-white/10 flex items-center justify-center text-white">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Embedded Thin Emerald/Pistachio Scrollbar Positioned Gracefully on the Outer Right Edge --}}
        <nav dir="ltr" class="flex-1 overflow-y-auto melk-sidebar-scroll px-3.5 py-3.5">
            <div dir="rtl" class="space-y-1">
                @foreach($navItems as $item)
                    @php
                        $perms = explode('|', $item['perm']);
                        $allowed = $user && ($user->isSuperAdmin() || collect($perms)->contains(fn ($p) => $user->can($p)));
                    @endphp
                    @if($allowed)
                        @php $active = request()->routeIs($item['match']); @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-[13px] font-bold transition {{ $active ? 'bg-melk-pistachio text-melk-emerald shadow-sm' : 'text-white/80 hover:bg-white/10 hover:text-white' }}"
                        >
                            <span>{{ $item['label'] }}</span>
                            @if($item['route'] === 'admin.notifications.index' && $initialUnreadCount > 0 && !$active)
                                <span class="px-1.5 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald text-[10px] font-black tabular-nums">{{ $initialUnreadCount > 99 ? '99+' : $initialUnreadCount }}</span>
                            @elseif($active)
                                <span class="w-2 h-2 rounded-full bg-melk-emerald"></span>
                            @endif
                        </a>
                    @endif
                @endforeach
            </div>
        </nav>

        <div class="p-3.5 border-t border-white/10 space-y-2.5 shrink-0">
            <a
                href="{{ route('admin.profile.edit') }}"
                class="group flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 transition {{ request()->routeIs('admin.profile.*') ? 'bg-melk-pistachio text-melk-emerald shadow-sm' : 'bg-white/8 hover:bg-white/15 text-white' }}"
                title="تعديل بيانات حسابي وكلمة المرور"
            >
                <div class="min-w-0">
                    <p class="text-xs font-extrabold truncate {{ request()->routeIs('admin.profile.*') ? 'text-melk-emerald' : 'text-white' }}">{{ $user?->name }}</p>
                    <p class="text-[11px] font-semibold mt-0.5 {{ request()->routeIs('admin.profile.*') ? 'text-melk-emerald/85' : 'text-melk-pistachio' }}">{{ $roleLabel }} • حسابي والأمان</p>
                </div>
                <svg class="w-4 h-4 shrink-0 transition-transform group-hover:rotate-45 {{ request()->routeIs('admin.profile.*') ? 'text-melk-emerald' : 'text-melk-pistachio/90' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ url('/') }}" target="_blank" class="flex-1 min-h-[38px] rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold flex items-center justify-center transition">
                    معاينة الموقع
                </a>
                <form method="POST" action="{{ route('admin.logout') }}" class="flex-1">
                    @csrf
                    <button type="submit" class="w-full min-h-[38px] rounded-xl bg-rose-500/20 hover:bg-rose-500 text-rose-100 hover:text-white text-xs font-bold transition cursor-pointer">
                        تسجيل الخروج
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="lg:ps-72 min-h-screen flex flex-col">
        {{-- Crisp Top Bar with Real-Time Smart Notification Bell --}}
        <header class="sticky top-0 z-30 h-16 sm:h-18 bg-white/95 backdrop-blur border-b border-melk-sand/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <button
                    type="button"
                    @click="sidebarOpen = true"
                    class="lg:hidden w-10 h-10 rounded-xl border border-melk-sand bg-melk-alabaster text-melk-emerald flex items-center justify-center shrink-0"
                    aria-label="فتح القائمة"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>
                <h1 class="text-base sm:text-xl font-black text-melk-ink truncate">@yield('page_title', 'لوحة المتابعة')</h1>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                {{-- Smart Real-Time Notification Bell (Right Next to "+ مشروع جديد" & Page Actions) --}}
                <div
                    x-data="melkNotificationBell({
                        pollUrl: '{{ route('admin.notifications.poll') }}',
                        readAllUrl: '{{ route('admin.notifications.read-all') }}',
                        readBaseUrl: '{{ url('/admin/notifications') }}',
                        archiveUrl: '{{ route('admin.notifications.index') }}',
                        initialUnread: {{ (int) $initialUnreadCount }},
                    })"
                    x-init="init()"
                    @keydown.escape.window="open = false"
                    class="relative"
                >
                    <button
                        type="button"
                        @click="toggle()"
                        class="relative w-10 h-10 sm:w-11 sm:h-11 rounded-xl border border-melk-sand bg-melk-alabaster hover:bg-melk-sage hover:border-melk-emerald/35 text-melk-emerald flex items-center justify-center transition cursor-pointer"
                        :class="open ? 'bg-melk-sage border-melk-emerald/40 shadow-xs' : ''"
                        aria-label="الإشعارات اللحظية"
                    >
                        <svg
                            class="w-5 h-5"
                            :class="swinging ? 'melk-bell-swing' : ''"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
                        </svg>

                        {{-- Live Unread Count Pill + Pulse Ring --}}
                        <template x-if="unreadCount > 0">
                            <span class="absolute -top-1.5 -start-1.5 inline-flex items-center justify-center min-w-[20px] h-5 px-1 rounded-full bg-melk-terracotta text-white text-[10px] font-black tabular-nums shadow-sm ring-2 ring-white">
                                <span x-show="swinging" class="melk-status-ping absolute inset-0 rounded-full bg-melk-terracotta opacity-75"></span>
                                <span class="relative" x-text="unreadCount > 99 ? '99+' : unreadCount"></span>
                            </span>
                        </template>
                    </button>

                    {{-- Smart Executive Notification Popover --}}
                    <div
                        x-show="open"
                        x-cloak
                        @click.outside="open = false"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 translate-y-1.5 scale-98"
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        class="absolute end-0 mt-2.5 w-[min(23.5rem,calc(100vw-1.5rem))] rounded-2xl bg-white border border-melk-sand shadow-[var(--shadow-melk-elevated)] overflow-hidden z-50"
                    >
                        {{-- Popover Header --}}
                        <div class="px-4 py-3 bg-melk-emerald text-white flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-melk-pistachio"></span>
                                <span class="text-xs font-black">الإشعارات اللحظية</span>
                                <span x-show="unreadCount > 0" class="px-2 py-0.5 rounded-full bg-melk-pistachio text-melk-emerald text-[10px] font-black tabular-nums" x-text="unreadCount + ' جديد'"></span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="toggleSound()"
                                    class="px-2 py-1 rounded-lg bg-white/12 hover:bg-white/20 text-[11px] font-bold transition cursor-pointer"
                                    :title="soundEnabled ? 'كتم صوت التنبيه' : 'تفعيل صوت التنبيه'"
                                    x-text="soundEnabled ? 'صوت: مفعّل' : 'صوت: صامت'"
                                ></button>
                                <button
                                    type="button"
                                    x-show="unreadCount > 0"
                                    @click="markAllRead()"
                                    class="px-2 py-1 rounded-lg bg-melk-pistachio/20 hover:bg-melk-pistachio hover:text-melk-emerald text-melk-pistachio text-[11px] font-extrabold transition cursor-pointer"
                                >
                                    قراءة الكل
                                </button>
                            </div>
                        </div>

                        {{-- Segmented Filter Switcher --}}
                        <div class="px-3.5 py-2.5 bg-melk-alabaster border-b border-melk-sand/70 flex items-center justify-between gap-2">
                            <div class="inline-flex rounded-xl bg-white p-0.5 border border-melk-sand/80">
                                <button type="button" @click="filter = 'all'" class="px-3 py-1 rounded-lg text-[11px] font-extrabold transition cursor-pointer" :class="filter === 'all' ? 'bg-melk-emerald text-white' : 'text-melk-muted hover:text-melk-ink'">الكل</button>
                                <button type="button" @click="filter = 'unread'" class="px-3 py-1 rounded-lg text-[11px] font-extrabold transition cursor-pointer" :class="filter === 'unread' ? 'bg-melk-emerald text-white' : 'text-melk-muted hover:text-melk-ink'">غير مقروء</button>
                            </div>
                            <span class="text-[10px] font-bold text-melk-muted">تحديث تلقائي مباشر</span>
                        </div>

                        {{-- Items Scroll List --}}
                        <div class="max-h-[22rem] overflow-y-auto divide-y divide-melk-cream">
                            <template x-if="filteredItems.length === 0">
                                <div class="py-10 px-4 text-center space-y-1">
                                    <p class="text-xs font-extrabold text-melk-ink" x-text="filter === 'unread' ? 'لا توجد إشعارات غير مقروءة' : 'لا توجد إشعارات بعد'"></p>
                                    <p class="text-[11px] text-melk-muted">ستظهر هنا لحظياً فور أي تسجيل عميل أو تحميل بروشور.</p>
                                </div>
                            </template>

                            <template x-for="item in filteredItems" :key="item.id">
                                <button
                                    type="button"
                                    @click="openItem(item)"
                                    class="w-full text-start px-4 py-3 hover:bg-melk-sage/35 transition flex items-start gap-3 cursor-pointer"
                                    :class="!item.is_read ? 'bg-melk-alabaster/90' : 'bg-white'"
                                >
                                    <span
                                        class="mt-0.5 w-8 h-8 rounded-xl shrink-0 flex items-center justify-center text-xs font-black"
                                        :class="{
                                            'bg-rose-100 text-rose-700': item.severity === 'danger',
                                            'bg-amber-100 text-amber-800': item.severity === 'warning',
                                            'bg-melk-pistachio text-melk-emerald': item.severity === 'success',
                                            'bg-melk-sage text-melk-emerald': item.severity === 'info'
                                        }"
                                        x-text="item.type === 'lead_hot' ? '!' : (item.type === 'brochure_downloaded' ? 'PDF' : (item.severity === 'danger' ? '⚠' : '●'))"
                                    ></span>
                                    <div class="min-w-0 flex-1 space-y-0.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[10px] font-black text-melk-emerald" x-text="item.type_label"></span>
                                            <span class="text-[10px] font-semibold text-melk-muted shrink-0" x-text="item.created_at_human"></span>
                                        </div>
                                        <p class="text-xs font-extrabold text-melk-ink leading-snug" x-text="item.title"></p>
                                        <p class="text-[11px] text-melk-muted leading-relaxed line-clamp-2" x-text="item.body"></p>
                                    </div>
                                    <span x-show="!item.is_read" class="mt-2 w-2 h-2 rounded-full bg-melk-emerald shrink-0"></span>
                                </button>
                            </template>
                        </div>

                        {{-- Footer Link --}}
                        <div class="px-4 py-2.5 bg-melk-alabaster border-t border-melk-sand/70 text-center">
                            <a :href="archiveUrl" class="text-xs font-extrabold text-melk-emerald hover:underline">
                                عرض سجل كل الإشعارات والتفاصيل ←
                            </a>
                        </div>
                    </div>
                </div>

                @yield('header_actions')
            </div>
        </header>

        {{-- Page Body (All Flash Success & Validation Errors Are Unified Via Branded MelkSwal) --}}
        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            @yield('content')
        </main>
    </div>

    <script>
        function melkNotificationBell(cfg) {
            return {
                open: false,
                filter: 'all',
                unreadCount: Number(cfg.initialUnread || 0),
                items: [],
                lastSeenId: 0,
                initialized: false,
                swinging: false,
                toast: null,
                toastTimer: null,
                pollTimer: null,
                baseTitle: document.title,
                archiveUrl: cfg.archiveUrl,
                soundEnabled: localStorage.getItem('melk_notif_sound') !== 'muted',

                get filteredItems() {
                    return this.filter === 'unread'
                        ? this.items.filter((i) => !i.is_read)
                        : this.items;
                },

                init() {
                    this.updateTabTitle();
                    this.fetchUpdates();

                    this.pollTimer = setInterval(() => {
                        if (document.visibilityState === 'visible') {
                            this.fetchUpdates();
                        }
                    }, 8000);

                    document.addEventListener('visibilitychange', () => {
                        if (document.visibilityState === 'visible') {
                            this.fetchUpdates();
                        }
                    });
                },

                toggle() {
                    this.open = !this.open;
                    if (this.open) {
                        this.fetchUpdates();
                    }
                },

                toggleSound() {
                    this.soundEnabled = !this.soundEnabled;
                    localStorage.setItem('melk_notif_sound', this.soundEnabled ? 'on' : 'muted');
                    if (this.soundEnabled) {
                        this.playChime();
                    }
                },

                async fetchUpdates() {
                    try {
                        const res = await fetch(cfg.pollUrl, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                        });
                        if (!res.ok) return;
                        const data = await res.json();

                        const incomingLatestId = Number(data.latest_id || 0);
                        const hadNewAlert = this.initialized && incomingLatestId > this.lastSeenId;

                        this.unreadCount = Number(data.unread_count || 0);
                        this.items = Array.isArray(data.items) ? data.items : [];

                        if (!this.initialized) {
                            this.lastSeenId = incomingLatestId;
                            this.initialized = true;
                        } else if (hadNewAlert) {
                            this.lastSeenId = incomingLatestId;
                            const newest = this.items.find((i) => !i.is_read) || this.items[0];
                            if (newest) {
                                this.triggerLiveAlert(newest);
                            }
                        }

                        this.updateTabTitle();
                    } catch (e) {
                        // Fail silently on transient network drops
                    }
                },

                triggerLiveAlert(item) {
                    this.swinging = false;
                    this.$nextTick(() => {
                        this.swinging = true;
                        setTimeout(() => { this.swinging = false; }, 1000);
                    });

                    if (this.soundEnabled) {
                        this.playChime();
                    }

                    // Always render centered on viewport via MelkSwal (never clipped inside sticky header)
                    if (window.MelkSwal) {
                        window.MelkSwal.notification(item, (selected) => this.openItem(selected));
                    }
                },

                async openItem(item) {
                    if (!item) return;
                    this.toast = null;
                    this.open = false;

                    if (!item.is_read) {
                        item.is_read = true;
                        this.unreadCount = Math.max(0, this.unreadCount - 1);
                        this.updateTabTitle();
                        try {
                            await fetch(cfg.readBaseUrl + '/' + item.id + '/read', {
                                method: 'POST',
                                keepalive: true,
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                },
                                credentials: 'same-origin',
                            });
                        } catch (e) {}
                    }

                    if (item.action_url) {
                        window.location.href = item.action_url;
                    }
                },

                async markAllRead() {
                    try {
                        const res = await fetch(cfg.readAllUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            credentials: 'same-origin',
                        });
                        if (res.ok) {
                            this.unreadCount = 0;
                            this.items = this.items.map((i) => ({ ...i, is_read: true }));
                            this.updateTabTitle();
                        }
                    } catch (e) {}
                },

                updateTabTitle() {
                    document.title = this.unreadCount > 0
                        ? '(' + this.unreadCount + ') ' + this.baseTitle
                        : this.baseTitle;
                },

                playChime() {
                    try {
                        const Ctx = window.AudioContext || window.webkitAudioContext;
                        if (!Ctx) return;
                        const ctx = new Ctx();
                        const now = ctx.currentTime;
                        [659.25, 880].forEach((freq, idx) => {
                            const osc = ctx.createOscillator();
                            const gain = ctx.createGain();
                            osc.type = 'sine';
                            osc.frequency.setValueAtTime(freq, now + idx * 0.11);
                            gain.gain.setValueAtTime(0.0001, now + idx * 0.11);
                            gain.gain.exponentialRampToValueAtTime(0.06, now + idx * 0.11 + 0.02);
                            gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.11 + 0.24);
                            osc.connect(gain);
                            gain.connect(ctx.destination);
                            osc.start(now + idx * 0.11);
                            osc.stop(now + idx * 0.11 + 0.26);
                        });
                    } catch (e) {}
                },
            };
        }

        // Unified Melk-Branded SweetAlert2 for Admin Flash Messages (Stays Open Until User Clicks OK)
        document.addEventListener('DOMContentLoaded', () => {
            if (!window.MelkSwal) return;
            @if(session('success'))
                window.MelkSwal.success('تم التنفيذ بنجاح', @js((string) session('success')));
            @elseif($errors->any())
                window.MelkSwal.error('يرجى مراجعة البيانات', @js(implode("\n", $errors->all())));
            @endif
        });
    </script>

    @stack('scripts')
</body>
</html>
