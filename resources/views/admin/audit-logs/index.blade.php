@extends('admin.layouts.admin')

@section('title', 'سجل النشاط')
@section('page_title', 'سجل النشاط الأمني والإداري (Audit Log)')

@section('content')
<div class="space-y-4">
    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="rounded-2xl bg-white p-4 border border-melk-sand/90 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
        <input type="search" name="action" value="{{ $filters['action'] ?? '' }}" placeholder="الإجراء (lead / project / seo / login)..." class="lg:col-span-3 min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
        <select name="actor_id" class="lg:col-span-2 min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs font-bold">
            <option value="">كل المستخدمين</option>
            @foreach($actors as $ac)
                <option value="{{ $ac->id }}" @selected(($filters['actor_id'] ?? '') == $ac->id)>{{ $ac->name }}</option>
            @endforeach
        </select>
        <input type="text" dir="ltr" name="ip" value="{{ $filters['ip'] ?? '' }}" placeholder="IP Address" class="lg:col-span-2 min-h-[40px] px-3 rounded-xl border border-melk-sand bg-melk-alabaster text-xs">
        <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="lg:col-span-2 min-h-[40px] px-2.5 rounded-xl border border-melk-sand bg-melk-alabaster text-xs" title="من تاريخ">
        <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="lg:col-span-1 min-h-[40px] px-2 rounded-xl border border-melk-sand bg-melk-alabaster text-xs" title="إلى تاريخ">
        <div class="lg:col-span-2 flex gap-1.5">
            <button type="submit" class="flex-1 min-h-[40px] rounded-xl bg-melk-emerald text-white text-xs font-extrabold cursor-pointer">تصفية</button>
            @if(collect($filters ?? [])->filter()->isNotEmpty())
                <a href="{{ route('admin.audit-logs.index') }}" class="px-3 min-h-[40px] rounded-xl bg-melk-cream text-melk-ink text-xs font-bold flex items-center">مسح</a>
            @endif
        </div>
    </form>

    <div class="rounded-2xl bg-white border border-melk-sand/90 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-start">
                <thead class="bg-melk-alabaster font-extrabold text-melk-muted border-b border-melk-sand">
                    <tr>
                        <th class="py-3 px-4 text-start">الوقت</th>
                        <th class="py-3 px-4 text-start">المستخدم</th>
                        <th class="py-3 px-4 text-start">الإجراء</th>
                        <th class="py-3 px-4 text-start">IP</th>
                        <th class="py-3 px-4 text-start">التفاصيل</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-melk-cream">
                    @forelse($logs as $log)
                        <tr>
                            <td class="py-3 px-4 tabular-nums whitespace-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="py-3 px-4 font-bold">{{ $log->actor?->name ?? 'النظام' }}</td>
                            <td class="py-3 px-4"><span class="px-2.5 py-1 rounded-lg bg-melk-sage text-melk-emerald font-extrabold">{{ $log->action }}</span></td>
                            <td class="py-3 px-4 tabular-nums" dir="ltr">{{ $log->ip_address }}</td>
                            <td class="py-3 px-4 text-melk-muted max-w-md truncate" dir="ltr">{{ $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-melk-muted font-bold">لا توجد سجلات نشاط بعد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-melk-cream">{{ $logs->links() }}</div>
    </div>
</div>
@endsection
