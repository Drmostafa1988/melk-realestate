<?php

declare(strict_types=1);

namespace App\Enums;

enum LeadStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Qualified = 'qualified';
    case MeetingScheduled = 'meeting_scheduled';
    case JoinedUnion = 'joined_union';
    case Unqualified = 'unqualified';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::New => 'جديد',
            self::Contacted => 'تم التواصل',
            self::Qualified => 'عميل مؤهل',
            self::MeetingScheduled => 'موعد / معاينة',
            self::JoinedUnion => 'انضم للاتحاد',
            self::Unqualified => 'غير مطابق',
            self::Lost => 'لم يكتمل',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::New => 'bg-sky-50 text-sky-800 border-sky-200',
            self::Contacted => 'bg-indigo-50 text-indigo-800 border-indigo-200',
            self::Qualified => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            self::MeetingScheduled => 'bg-amber-50 text-amber-800 border-amber-200',
            self::JoinedUnion => 'bg-melk-emerald text-white border-melk-emerald',
            self::Unqualified => 'bg-slate-100 text-slate-600 border-slate-200',
            self::Lost => 'bg-rose-50 text-rose-700 border-rose-200',
        };
    }
}
