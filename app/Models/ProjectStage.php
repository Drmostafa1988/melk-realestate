<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\EmbedUrlService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectStage extends Model
{
    protected $fillable = [
        'project_union_id',
        'title_ar',
        'title_en',
        'description_ar',
        'description_en',
        'status',
        'completion_percent',
        'planned_cost_egp',
        'actual_cost_egp',
        'started_at',
        'completed_at',
        'video_url',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'completion_percent' => 'integer',
            'planned_cost_egp' => 'integer',
            'actual_cost_egp' => 'integer',
            'sort_order' => 'integer',
            'started_at' => 'date',
            'completed_at' => 'date',
        ];
    }

    public function union(): BelongsTo
    {
        return $this->belongsTo(ProjectUnion::class, 'project_union_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProjectStageMedia::class)->orderBy('sort_order')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(MemberPayment::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(ProjectLedgerEntry::class);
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

        return (string) ($this->description_ar ?? '');
    }

    public function embedVideoUrl(): ?string
    {
        if (empty($this->video_url)) {
            return null;
        }

        return app(EmbedUrlService::class)->videoEmbedUrl($this->video_url);
    }

    public function statusLabel(?string $locale = null): string
    {
        $en = ($locale ?? app()->getLocale()) === 'en';

        return match ($this->status) {
            'completed' => $en ? 'Completed' : 'مكتملة',
            'in_progress' => $en ? 'In Progress' : 'جاري التنفيذ',
            default => $en ? 'Upcoming' : 'قادمة',
        };
    }
}
