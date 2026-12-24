<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class ProjectUpdate extends Model
{
    use HasTranslations;

    /** @var array<int, string> */
    public array $translatable = ['title', 'description'];

    protected $fillable = [
        'project_id',
        'title',
        'description',
        'progress_percentage',
        'milestone_date',
        'image_path',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'progress_percentage' => 'integer',
            'milestone_date' => 'date',
            'sort_order' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
