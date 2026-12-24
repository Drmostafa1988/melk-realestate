<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectMembership extends Model
{
    protected $fillable = [
        'project_union_id',
        'portal_member_id',
        'unit_label',
        'floor_label',
        'area_sqm',
        'total_share_egp',
        'joined_at',
        'next_payment_due_date',
        'next_payment_amount_egp',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'area_sqm' => 'integer',
            'total_share_egp' => 'integer',
            'next_payment_amount_egp' => 'integer',
            'joined_at' => 'date',
            'next_payment_due_date' => 'date',
        ];
    }

    public function union(): BelongsTo
    {
        return $this->belongsTo(ProjectUnion::class, 'project_union_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(PortalMember::class, 'portal_member_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(MemberPayment::class)->orderByDesc('paid_at')->orderByDesc('id');
    }

    public function totalPaidEgp(): int
    {
        if ($this->relationLoaded('payments')) {
            return (int) $this->payments->where('status', 'confirmed')->sum('amount_egp');
        }

        return (int) $this->payments()->where('status', 'confirmed')->sum('amount_egp');
    }

    public function remainingShareEgp(): int
    {
        return max(0, (int) $this->total_share_egp - $this->totalPaidEgp());
    }

    public function paidPercentage(): float
    {
        if ((int) $this->total_share_egp <= 0) {
            return 0.0;
        }

        return round(min(100, ($this->totalPaidEgp() / (int) $this->total_share_egp) * 100), 1);
    }

    public function statusLabel(?string $locale = null): string
    {
        $en = ($locale ?? app()->getLocale()) === 'en';

        return match ($this->status) {
            'completed' => $en ? 'Completed' : 'مكتمل السداد',
            'suspended' => $en ? 'Suspended' : 'موقوف مؤقتاً',
            default => $en ? 'Active Co-Owner' : 'شريك فعّال',
        };
    }
}
