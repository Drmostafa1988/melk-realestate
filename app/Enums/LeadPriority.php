<?php

declare(strict_types=1);

namespace App\Enums;

enum LeadPriority: string
{
    case Hot = 'hot';
    case Warm = 'warm';
    case Cold = 'cold';

    public function label(): string
    {
        return match ($this) {
            self::Hot => 'أولوية عالية',
            self::Warm => 'متوسط',
            self::Cold => 'متابعة لاحقة',
        };
    }
}
