<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CalculatorMode;

final class CalculatorService
{
    public function __construct(
        private readonly SettingsService $settings
    ) {}

    /** @return array<string, mixed> */
    public function config(): array
    {
        /** @var array<string, mixed> $cfg */
        $cfg = $this->settings->get('calculator', []);

        $min = max(100000, (int) ($cfg['min_budget_egp'] ?? 1500000));
        $max = max($min + 500000, (int) ($cfg['max_budget_egp'] ?? 9000000));
        $step = max(50000, (int) ($cfg['step_egp'] ?? 100000));
        $default = min($max, max($min, (int) ($cfg['default_budget_egp'] ?? 3000000)));
        $mode = CalculatorMode::tryFrom((string) ($cfg['mode'] ?? 'fixed_percentage')) ?? CalculatorMode::FixedPercentage;
        $fixedPercent = min(85.0, max(5.0, (float) ($cfg['fixed_saving_percent'] ?? 55.0)));

        $brackets = [];
        foreach (($cfg['brackets'] ?? []) as $bracket) {
            if (! is_array($bracket)) {
                continue;
            }
            $brackets[] = [
                'min_egp' => max(0, (int) ($bracket['min_egp'] ?? 0)),
                'max_egp' => max(0, (int) ($bracket['max_egp'] ?? 0)),
                'saving_percent' => min(85.0, max(5.0, (float) ($bracket['saving_percent'] ?? $fixedPercent))),
                'label_ar' => (string) ($bracket['label_ar'] ?? ''),
                'label_en' => (string) ($bracket['label_en'] ?? ''),
            ];
        }

        usort($brackets, static fn (array $a, array $b): int => $a['min_egp'] <=> $b['min_egp']);

        return [
            'mode' => $mode->value,
            'min_budget_egp' => $min,
            'max_budget_egp' => $max,
            'step_egp' => $step,
            'default_budget_egp' => $default,
            'fixed_saving_percent' => $fixedPercent,
            'brackets' => $brackets,
            'disclaimer' => $cfg['disclaimer'] ?? ['ar' => '', 'en' => ''],
        ];
    }

    /**
     * Authoritative server-side calculation (mirrors Alpine.js frontend state 1:1).
     *
     * @return array{
     *   mode: string,
     *   market_price_egp: int,
     *   melk_price_egp: int,
     *   savings_egp: int,
     *   saving_percent: float,
     *   bracket_label_ar: string|null,
     *   bracket_label_en: string|null
     * }
     */
    public function evaluate(int $budgetEgp): array
    {
        $cfg = $this->config();
        $clamped = min($cfg['max_budget_egp'], max($cfg['min_budget_egp'], $budgetEgp));

        $savingPercent = (float) $cfg['fixed_saving_percent'];
        $labelAr = null;
        $labelEn = null;

        if ($cfg['mode'] === CalculatorMode::TieredBrackets->value && $cfg['brackets'] !== []) {
            $matched = null;
            foreach ($cfg['brackets'] as $bracket) {
                if ($clamped >= $bracket['min_egp'] && $clamped <= $bracket['max_egp']) {
                    $matched = $bracket;
                    break;
                }
            }
            // Fallback cleanly to closest boundary bracket if user budget lands between gaps
            if ($matched === null) {
                $first = $cfg['brackets'][0];
                $last = $cfg['brackets'][count($cfg['brackets']) - 1];
                $matched = $clamped < $first['min_egp'] ? $first : $last;
            }
            $savingPercent = (float) $matched['saving_percent'];
            $labelAr = $matched['label_ar'] !== '' ? $matched['label_ar'] : null;
            $labelEn = $matched['label_en'] !== '' ? $matched['label_en'] : null;
        }

        $savings = (int) round($clamped * ($savingPercent / 100));
        $melkPrice = max(0, $clamped - $savings);

        return [
            'mode' => $cfg['mode'],
            'market_price_egp' => $clamped,
            'melk_price_egp' => $melkPrice,
            'savings_egp' => $savings,
            'saving_percent' => round($savingPercent, 1),
            'bracket_label_ar' => $labelAr,
            'bracket_label_en' => $labelEn,
        ];
    }
}
