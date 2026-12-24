<?php

declare(strict_types=1);

namespace App\Enums;

enum ProjectType: string
{
    case Current = 'current';
    case Completed = 'completed';

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return match ($this) {
            self::Current => $locale === 'en' ? 'Current Projects' : 'المشاريع الحالية',
            self::Completed => $locale === 'en' ? 'Completed Projects' : 'المشاريع السابقة',
        };
    }
}
