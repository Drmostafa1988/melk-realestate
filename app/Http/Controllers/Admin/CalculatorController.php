<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\CalculatorMode;
use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\CalculatorService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class CalculatorController extends Controller
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly CalculatorService $calculator,
        private readonly AuditLogService $audit,
    ) {}

    public function edit(): View
    {
        return view('admin.calculator.edit', [
            'config' => $this->calculator->config(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', Rule::enum(CalculatorMode::class)],
            'min_budget_egp' => ['required', 'integer', 'min:100000', 'max:20000000'],
            'max_budget_egp' => ['required', 'integer', 'gt:min_budget_egp', 'max:50000000'],
            'step_egp' => ['required', 'integer', 'min:50000', 'max:5000000'],
            'default_budget_egp' => ['required', 'integer', 'gte:min_budget_egp', 'lte:max_budget_egp'],
            'fixed_saving_percent' => ['required', 'numeric', 'min:5', 'max:85'],
            'disclaimer_ar' => ['nullable', 'string', 'max:600'],
            'disclaimer_en' => ['nullable', 'string', 'max:600'],
            'brackets' => ['nullable', 'array', 'max:10'],
            'brackets.*.min_egp' => ['required_with:brackets', 'integer', 'min:0'],
            'brackets.*.max_egp' => ['required_with:brackets', 'integer', 'gt:brackets.*.min_egp'],
            'brackets.*.saving_percent' => ['required_with:brackets', 'numeric', 'min:5', 'max:85'],
            'brackets.*.label_ar' => ['nullable', 'string', 'max:120'],
            'brackets.*.label_en' => ['nullable', 'string', 'max:120'],
        ]);

        $brackets = [];
        foreach (($data['brackets'] ?? []) as $row) {
            $brackets[] = [
                'min_egp' => (int) $row['min_egp'],
                'max_egp' => (int) $row['max_egp'],
                'saving_percent' => round((float) $row['saving_percent'], 1),
                'label_ar' => (string) ($row['label_ar'] ?? ''),
                'label_en' => (string) ($row['label_en'] ?? ''),
            ];
        }

        usort($brackets, static fn (array $a, array $b): int => $a['min_egp'] <=> $b['min_egp']);

        $newConfig = [
            'mode' => $data['mode'],
            'min_budget_egp' => (int) $data['min_budget_egp'],
            'max_budget_egp' => (int) $data['max_budget_egp'],
            'step_egp' => (int) $data['step_egp'],
            'default_budget_egp' => (int) $data['default_budget_egp'],
            'fixed_saving_percent' => round((float) $data['fixed_saving_percent'], 1),
            'brackets' => $brackets,
            'disclaimer' => [
                'ar' => (string) ($data['disclaimer_ar'] ?? ''),
                'en' => (string) ($data['disclaimer_en'] ?? ''),
            ],
        ];

        $old = $this->calculator->config();
        $this->settings->put('calculator', 'calculator', $newConfig);
        $this->audit->record('calculator.updated', null, ['mode' => $old['mode'], 'fixed' => $old['fixed_saving_percent']], ['mode' => $newConfig['mode'], 'fixed' => $newConfig['fixed_saving_percent']]);

        return back()->with('success', 'تم حفظ إعدادات حاسبة التوفير وتحديثها فوراً على الموقع.');
    }
}
