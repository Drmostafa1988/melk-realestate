<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

class Project extends Model
{
    use HasFactory;
    use HasTranslations;
    use SoftDeletes;

    /** @var array<int, string> */
    public array $translatable = [
        'title',
        'subtitle',
        'initiative_badge',
        'city',
        'district',
        'address',
        'building_summary',
        'apartments_summary',
        'current_stage_title',
        'current_stage_description',
        'completion_period_label',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'og_title',
        'og_description',
    ];

    protected $fillable = [
        'slug',
        'code',
        'type',
        'status',
        'title',
        'subtitle',
        'initiative_badge',
        'city',
        'district',
        'address',
        'building_summary',
        'apartments_summary',
        'current_stage_title',
        'current_stage_description',
        'completion_period_label',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'og_title',
        'og_description',
        'og_image',
        'robots_index',
        'robots_follow',
        'canonical_url',
        'custom_json_ld',
        'completion_percentage',
        'expected_delivery_date',
        'starting_area_sqm',
        'max_area_sqm',
        'total_units',
        'available_units',
        'cover_image',
        'cover_webp',
        'youtube_url',
        'map_embed_url',
        'map_link_url',
        'brochure_path',
        'is_featured',
        'sort_order',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ProjectType::class,
            'status' => ProjectStatus::class,
            'completion_percentage' => 'integer',
            'expected_delivery_date' => 'date',
            'starting_area_sqm' => 'integer',
            'max_area_sqm' => 'integer',
            'total_units' => 'integer',
            'available_units' => 'integer',
            'brochure_downloads_count' => 'integer',
            'is_featured' => 'boolean',
            'robots_index' => 'boolean',
            'robots_follow' => 'boolean',
            'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ProjectStatus::Published->value)
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('type', ProjectType::Current->value);
    }

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('type', ProjectType::Completed->value);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProjectMedia::class)->orderBy('sort_order')->orderBy('id');
    }

    public function gallery(): HasMany
    {
        return $this->hasMany(ProjectMedia::class)
            ->where('collection', 'gallery')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function floorPlans(): HasMany
    {
        return $this->hasMany(ProjectMedia::class)
            ->where('collection', 'floor_plan')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function units(): HasMany
    {
        return $this->hasMany(ProjectUnit::class)->orderBy('sort_order')->orderBy('id');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ProjectUpdate::class)->orderByDesc('milestone_date')->orderBy('sort_order');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function union(): HasOne
    {
        return $this->hasOne(ProjectUnion::class);
    }

    public function coverUrl(): ?string
    {
        $path = $this->cover_webp ?: $this->cover_image;
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    public function hasBrochure(): bool
    {
        return ! empty($this->brochure_path) && Storage::disk('public')->exists($this->brochure_path);
    }

    public function ogImageUrl(): ?string
    {
        $path = $this->og_image;
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }
}
