<?php

declare(strict_types=1);

namespace App\Enums;

enum UnitAvailability: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case SoldOut = 'sold_out';

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return match ($this) {
            self::Available => $locale === 'en' ? 'Available' : 'متاح',
            self::Reserved => $locale === 'en' ? 'Reserved' : 'محجوز',
            self::SoldOut => $locale === 'en' ? 'Sold Out' : 'مكتمل',
        };
    }
}
