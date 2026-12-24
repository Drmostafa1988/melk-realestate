<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberPayment extends Model
{
    protected $fillable = [
        'project_membership_id',
        'project_stage_id',
        'title_ar',
        'title_en',
        'amount_egp',
        'paid_at',
        'payment_method',
        'reference_no',
        'receipt_path',
        'status',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_egp' => 'integer',
            'paid_at' => 'date',
        ];
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(ProjectMembership::class, 'project_membership_id');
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

    public function methodLabel(?string $locale = null): string
    {
        $en = ($locale ?? app()->getLocale()) === 'en';

        return match ($this->payment_method) {
            'cheque' => $en ? 'Bank Cheque' : 'شيك بنكي',
            'cash' => $en ? 'Bank Deposit (Cash)' : 'إيداع بنكي نقدي',
            'instapay' => 'InstaPay',
            default => $en ? 'Bank Transfer' : 'تحويل بنكي',
        };
    }

    public function statusLabel(?string $locale = null): string
    {
        $en = ($locale ?? app()->getLocale()) === 'en';

        return match ($this->status) {
            'pending' => $en ? 'Under Review' : 'قيد المراجعة',
            'rejected' => $en ? 'Rejected' : 'مرفوض',
            default => $en ? 'Confirmed' : 'مؤكد ومعتمد',
        };
    }
}
