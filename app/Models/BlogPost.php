<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BlogPostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

class BlogPost extends Model
{
    use HasFactory;
    use HasTranslations;
    use SoftDeletes;

    /** @var array<int, string> */
    public array $translatable = [
        'title',
        'excerpt',
        'content',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'og_title',
        'og_description',
    ];

    protected $fillable = [
        'category_id',
        'author_id',
        'slug',
        'title',
        'excerpt',
        'content',
        'featured_image',
        'featured_webp',
        'reading_time_minutes',
        'status',
        'published_at',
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
    ];

    protected function casts(): array
    {
        return [
            'status' => BlogPostStatus::class,
            'published_at' => 'datetime',
            'reading_time_minutes' => 'integer',
            'views_count' => 'integer',
            'robots_index' => 'boolean',
            'robots_follow' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereIn('status', [BlogPostStatus::Published->value, BlogPostStatus::Scheduled->value])
            ->where(function (Builder $q): void {
                $q->where(function (Builder $pub): void {
                    $pub->where('status', BlogPostStatus::Published->value)
                        ->where(function (Builder $date): void {
                            $date->whereNull('published_at')->orWhere('published_at', '<=', now());
                        });
                })->orWhere(function (Builder $sched): void {
                    $sched->where('status', BlogPostStatus::Scheduled->value)
                        ->whereNotNull('published_at')
                        ->where('published_at', '<=', now());
                });
            });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function imageUrl(): ?string
    {
        $path = $this->featured_webp ?: $this->featured_image;
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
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
