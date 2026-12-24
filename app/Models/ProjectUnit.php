<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UnitAvailability;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class ProjectUnit extends Model
{
    use HasTranslations;

    /** @var array<int, string> */
    public array $translatable = ['label', 'floor_type', 'specs_summary'];

    protected $fillable = [
        'project_id',
        'label',
        'floor_type',
        'area_sqm',
        'garden_area_sqm',
        'rooms_count',
        'bathrooms_count',
        'specs_summary',
        'availability_status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'area_sqm' => 'integer',
            'garden_area_sqm' => 'integer',
            'rooms_count' => 'integer',
            'bathrooms_count' => 'integer',
            'availability_status' => UnitAvailability::class,
            'sort_order' => 'integer',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
