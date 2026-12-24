<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectUnion extends Model
{
    protected $fillable = [
        'project_id',
        'union_name_ar',
        'union_name_en',
        'bank_name',
        'bank_account_masked',
        'auditor_name',
        'supervision_fee_percent',
        'withdrawal_penalty_percent',
        'total_pool_egp',
        'target_members_count',
        'whatsapp_group_url',
        'site_location_url',
        'governance_notes_ar',
        'governance_notes_en',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'supervision_fee_percent' => 'float',
            'withdrawal_penalty_percent' => 'float',
            'total_pool_egp' => 'integer',
            'target_members_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(ProjectMembership::class)->orderBy('id');
    }

    public function activeMemberships(): HasMany
    {
        return $this->hasMany(ProjectMembership::class)
            ->whereIn('status', ['active', 'completed'])
            ->orderBy('id');
    }

    public function stages(): HasMany
    {
        return $this->hasMany(ProjectStage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(ProjectLedgerEntry::class)->orderByDesc('entry_date')->orderByDesc('id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(ProjectIssue::class)->orderByDesc('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProjectUnionDocument::class)->orderByDesc('id');
    }

    public function localizedName(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();
        if ($loc === 'en' && ! empty($this->union_name_en)) {
            return (string) $this->union_name_en;
        }

        return (string) $this->union_name_ar;
    }

    public function localizedNotes(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();
        if ($loc === 'en' && ! empty($this->governance_notes_en)) {
            return (string) $this->governance_notes_en;
        }

        return (string) ($this->governance_notes_ar ?? '');
    }

    public function totalDisbursedEgp(): int
    {
        if ($this->relationLoaded('ledgerEntries')) {
            return (int) $this->ledgerEntries
                ->whereIn('entry_type', ['disbursement', 'fee'])
                ->sum('amount_egp');
        }

        return (int) $this->ledgerEntries()
            ->whereIn('entry_type', ['disbursement', 'fee'])
            ->sum('amount_egp');
    }

    public function totalExtraDepositsEgp(): int
    {
        if ($this->relationLoaded('ledgerEntries')) {
            return (int) $this->ledgerEntries
                ->where('entry_type', 'deposit')
                ->sum('amount_egp');
        }

        return (int) $this->ledgerEntries()
            ->where('entry_type', 'deposit')
            ->sum('amount_egp');
    }

    public function effectivePoolEgp(): int
    {
        return max(0, (int) $this->total_pool_egp + $this->totalExtraDepositsEgp());
    }

    public function remainingBalanceEgp(): int
    {
        return max(0, $this->effectivePoolEgp() - $this->totalDisbursedEgp());
    }

    public function spentPercentage(): float
    {
        $pool = $this->effectivePoolEgp();
        if ($pool <= 0) {
            return 0.0;
        }

        return round(min(100, ($this->totalDisbursedEgp() / $pool) * 100), 1);
    }

    public function overallCompletionPercent(): int
    {
        $stages = $this->relationLoaded('stages') ? $this->stages : $this->stages()->get();
        if ($stages->isEmpty()) {
            return (int) ($this->project?->completion_percentage ?? 0);
        }

        return (int) round((float) $stages->avg('completion_percent'));
    }
}
