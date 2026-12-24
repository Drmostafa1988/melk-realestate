<?php

declare(strict_types=1);

namespace App\Enums;

enum TargetTimeline: string
{
    case Soon = 'soon';
    case WithinYear = 'within_year';
    case TwoThreeYears = 'two_three_years';
    case Browsing = 'browsing';

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return match ($this) {
            self::Soon => $locale === 'en' ? 'Soon' : 'قريبًا',
            self::WithinYear => $locale === 'en' ? 'Within 1 Year' : 'خلال سنة',
            self::TwoThreeYears => $locale === 'en' ? 'Within 2–3 Years' : 'خلال 2–3 سنوات',
            self::Browsing => $locale === 'en' ? 'Just Exploring' : 'أبحث فقط حاليًا',
        };
    }
}
