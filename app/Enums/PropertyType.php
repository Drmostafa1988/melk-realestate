<?php

declare(strict_types=1);

namespace App\Enums;

enum PropertyType: string
{
    case Apartment = 'apartment';
    case Villa = 'villa';
    case Unspecified = 'unspecified';

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return match ($this) {
            self::Apartment => $locale === 'en' ? 'Apartment' : 'شقة',
            self::Villa => $locale === 'en' ? 'Villa' : 'فيلا',
            self::Unspecified => $locale === 'en' ? 'Undecided' : 'غير محدد',
        };
    }
}
