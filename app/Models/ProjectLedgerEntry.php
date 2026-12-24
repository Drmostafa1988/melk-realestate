<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectLedgerEntry extends Model
{
    protected $fillable = [
        'project_union_id',
        'project_stage_id',
        'entry_type',
        'title_ar',
        'title_en',
        'vendor_or_party',
        'amount_egp',
        'entry_date',
        'reference_no',
        'approved_by_auditor',
        'attachment_path',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_egp' => 'integer',
            'entry_date' => 'date',
            'approved_by_auditor' => 'boolean',
        ];
    }

    public function union(): BelongsTo
    {
        return $this->belongsTo(ProjectUnion::class, 'project_union_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(ProjectStage::class, 'project_stage_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function localizedTitle(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();
        if ($loc === 'en' && ! empty($this->title_en)) {
            return (string) $this->title_en;
        }

        return (string) $this->title_ar;
    }

    public function typeLabel(?string $locale = null): string
    {
        $en = ($locale ?? app()->getLocale()) === 'en';

        return match ($this->entry_type) {
            'deposit' => $en ? 'Pool Deposit' : 'إيداع في الحساب',
            'fee' => $en ? 'Supervision Fee' : 'أتعاب إشراف وإدارة',
            default => $en ? 'Approved Disbursement' : 'صرف مستخلص معتمد',
        };
    }
}
