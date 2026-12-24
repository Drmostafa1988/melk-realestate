<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectIssue extends Model
{
    protected $fillable = [
        'project_union_id',
        'created_by_user_id',
        'created_by_member_id',
        'title_ar',
        'title_en',
        'description_ar',
        'description_en',
        'proposed_solution_ar',
        'proposed_solution_en',
        'category',
        'priority',
        'status',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function union(): BelongsTo
    {
        return $this->belongsTo(ProjectUnion::class, 'project_union_id');
    }

    public function authorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function authorMember(): BelongsTo
    {
        return $this->belongsTo(PortalMember::class, 'created_by_member_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ProjectIssueComment::class)->orderBy('id');
    }

    public function localizedTitle(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();
        if ($loc === 'en' && ! empty($this->title_en)) {
            return (string) $this->title_en;
        }

        return (string) $this->title_ar;
    }

    public function localizedDescription(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();
        if ($loc === 'en' && ! empty($this->description_en)) {
            return (string) $this->description_en;
        }

        return (string) $this->description_ar;
    }

    public function localizedSolution(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();
        if ($loc === 'en' && ! empty($this->proposed_solution_en)) {
            return (string) $this->proposed_solution_en;
        }

        return (string) ($this->proposed_solution_ar ?? '');
    }

    public function statusLabel(?string $locale = null): string
    {
        $en = ($locale ?? app()->getLocale()) === 'en';

        return match ($this->status) {
            'open' => $en ? 'Open' : 'مفتوح للنقاش',
            'agreed' => $en ? 'Consensus Reached' : 'تم الاتفاق',
            'resolved' => $en ? 'Resolved' : 'تم الحل والإغلاق',
            default => $en ? 'Discussing Together' : 'قيد التشاور مع الشركاء',
        };
    }

    public function categoryLabel(?string $locale = null): string
    {
        $en = ($locale ?? app()->getLocale()) === 'en';

        return match ($this->category) {
            'financial' => $en ? 'Financial' : 'مالي ومحاسبي',
            'legal' => $en ? 'Legal & Permits' : 'قانوني وتراخيص',
            'procurement' => $en ? 'Suppliers & Tenders' : 'موردين ومشتريات',
            'general' => $en ? 'General Union' : 'شؤون الاتحاد',
            default => $en ? 'Engineering & Site' : 'هندسي وتنفيذي',
        };
    }

    public function priorityLabel(?string $locale = null): string
    {
        $en = ($locale ?? app()->getLocale()) === 'en';

        return match ($this->priority) {
            'urgent' => $en ? 'Urgent' : 'عاجل',
            'important' => $en ? 'Important' : 'مهم',
            default => $en ? 'Normal' : 'عادي',
        };
    }
}
