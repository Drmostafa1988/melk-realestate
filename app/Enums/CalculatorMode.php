<?php

declare(strict_types=1);

namespace App\Enums;

enum CalculatorMode: string
{
    case FixedPercentage = 'fixed_percentage';
    case TieredBrackets = 'tiered_brackets';

    public function label(): string
    {
        return match ($this) {
            self::FixedPercentage => 'نسبة توفير ثابتة',
            self::TieredBrackets => 'شرائح حسب الميزانية',
        };
    }
}
