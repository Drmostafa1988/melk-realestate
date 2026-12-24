<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProjectStageMedia extends Model
{
    protected $table = 'project_stage_media';

    protected $fillable = [
        'project_stage_id',
        'path',
        'webp_path',
        'caption_ar',
        'caption_en',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(ProjectStage::class, 'project_stage_id');
    }

    public function imageUrl(): string
    {
        $target = $this->webp_path ?: $this->path;

        return Storage::disk('public')->url($target);
    }

    public function localizedCaption(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();
        if ($loc === 'en' && ! empty($this->caption_en)) {
            return (string) $this->caption_en;
        }

        return (string) ($this->caption_ar ?? '');
    }
}
