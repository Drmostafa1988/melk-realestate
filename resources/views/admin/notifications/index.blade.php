@extends('admin.layouts.admin')

@section('title', 'الإشعارات اللحظية')
@section('page_title', 'مركز الإشعارات والتنبيهات اللحظية')

@section('header_actions')
    @if($unreadCount > 0)
        <form method="POST" action="{{ route('admin.notifications.read-all') }}">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-xl bg-melk-emerald text-white text-xs font-extrabold hover:bg-melk-emerald-dark transition cursor-pointer">
                تحديد الكل كمقروء ({{ $unreadCount }})
            </button>
        </form>
    @endif
@endsection

@section('content')
<div class="space-y-5">
    {{-- Operational RBAC & Live Bell Explanation Note --}}
    <div class="rounded-2xl bg-melk-sage/65 border border-melk-sage-border p-4 sm:p-5 space-y-1.5">
        <p class="text-xs font-black text-melk-emerald">كيف تعمل الإشعارات اللحظية وصلاحيات الظهور (RBAC)؟</p>
        <p class="text-xs text-melk-ink/85 leading-relaxed">
            • <strong>تحديث لحظي ذكي:</strong> جرس التنبيهات في الشريط العلوي يفحص التحديثات تلقائياً كل 8 ثوانٍ أثناء فتح الصفحة مع تنبيه منبثق (Toast) وصوت هادئ قابل للكتم.<br>
            • <strong>خصوصية تامة حسب الدور الوظيفي:</strong> المدير العام ومدير المبيعات يستلمون إشعارات العملاء الجدد وتحميلات البروشور، بينما يستلم مسؤول المبيعات إشعارات العملاء المُسندين إليه ومواعيد متابعته فقط، وتقتصر تنبيهات الأمان وأعطال SMTP على المدير العام.
        </p>
    </div>

    {{-- Filter Bar --}}
    <div class="rounded-2xl bg-white p-3.5 border border-melk-sand/90 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-1.5">
            <a href="{{ route('admin.notifications.index', array_filter(['type' => $type])) }}" class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition {{ $filter !== 'unread' ? 'bg-melk-emerald text-white' : 'bg-melk-alabaster text-melk-ink hover:bg-melk-sage' }}">
                الكل
            </a>
            <a href="{{ route('admin.notifications.index', array_filter(['filter' => 'unread', 'type' => $type])) }}" class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition {{ $filter === 'unread' ? 'bg-melk-emerald text-white' : 'bg-melk-alabaster text-melk-ink hover:bg-melk-sage' }}">
                غير مقروء ({{ $unreadCount }})
            </a>
        </div>

        <form method="GET" action="{{ route('admin.notifications.index') }}" class="flex items-center gap-2">
            @if($filter === 'unread')<input type="hidden" name="filter" value="unread">@endif
            <select name="type" onchange="this.form.submit()" class="min-h-[38px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
                <option value="">كل أنواع الإشعارات</option>
                <option value="lead_hot" @selected($type === 'lead_hot')>عميل ساخن</option>
                <option value="lead_created" @selected($type === 'lead_created')>عميل جديد</option>
                <option value="lead_duplicate" @selected($type === 'lead_duplicate')>إعادة اهتمام</option>
                <option value="lead_assigned" @selected($type === 'lead_assigned')>إسناد عميل</option>
                <option value="brochure_downloaded" @selected($type === 'brochure_downloaded')>تحميل بروشور</option>
                <option value="followup_due" @selected($type === 'followup_due')>موعد متابعة</option>
                <option value="email_failed" @selected($type === 'email_failed')>تنبيه بريد SMTP</option>
                <option value="security_login_alert" @selected($type === 'security_login_alert')>تنبيه أمني</option>
            </select>
        </form>
    </div>

    {{-- Notifications List --}}
    <div class="rounded-2xl bg-white border border-melk-sand/90 divide-y divide-melk-cream overflow-hidden">
        @forelse($notifications as $item)
            @php
                $badgeStyle = match ($item->severity) {
                    'danger' => 'bg-rose-50 text-rose-700 border-rose-200',
                    'warning' => 'bg-amber-50 text-amber-800 border-amber-200',
                    'success' => 'bg-melk-pistachio/75 text-melk-emerald border-melk-sage-border',
                    default => 'bg-melk-sage/75 text-melk-emerald border-melk-sage-border',
                };
            @endphp
            <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 {{ $item->isRead() ? 'bg-white' : 'bg-melk-alabaster/90' }}">
                <div class="space-y-1.5 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        @if(!$item->isRead())
                            <span class="w-2.5 h-2.5 rounded-full bg-melk-emerald shrink-0"></span>
                        @endif
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border {{ $badgeStyle }}">
                            {{ $item->typeLabel() }}
                        </span>
                        <span class="text-[11px] font-semibold text-melk-muted tabular-nums">
                            {{ $item->created_at?->locale('ar')->diffForHumans() }} — {{ $item->created_at?->format('Y-m-d H:i') }}
                        </span>
                    </div>
                    <h3 class="text-sm font-black text-melk-ink">{{ $item->title }}</h3>
                    <p class="text-xs text-melk-muted leading-relaxed">{{ $item->body }}</p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if($item->action_url)
                        <form method="POST" action="{{ route('admin.notifications.read', $item) }}">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-melk-emerald text-white text-xs font-extrabold hover:bg-melk-emerald-dark transition cursor-pointer">
                                {{ $item->action_label ?: 'فتح التفاصيل' }}
                            </button>
                        </form>
                    @elseif(!$item->isRead())
                        <form method="POST" action="{{ route('admin.notifications.read', $item) }}">
                            @csrf
                            <button type="submit" class="px-3 py-2 rounded-xl bg-melk-sage text-melk-emerald text-xs font-extrabold cursor-pointer">
                                تحديد كمقروء
                            </button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.notifications.destroy', $item) }}" onsubmit="return confirm('حذف هذا الإشعار؟')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-2 rounded-xl bg-melk-cream text-melk-muted hover:bg-rose-50 hover:text-rose-700 text-xs font-bold transition cursor-pointer">
                            حذف
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="p-12 text-center space-y-2">
                <p class="text-sm font-black text-melk-ink">لا توجد إشعارات حالياً</p>
                <p class="text-xs text-melk-muted">ستظهر هنا لحظياً فور تسجيل أي عميل جديد أو تحميل بروشور أو موعد متابعة.</p>
            </div>
        @endforelse
    </div>

    <div>{{ $notifications->links() }}</div>
</div>
@endsection
