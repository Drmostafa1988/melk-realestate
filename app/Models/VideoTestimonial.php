<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

class VideoTestimonial extends Model
{
    use HasTranslations;

    /** @var array<int, string> */
    public array $translatable = ['client_name', 'client_subtitle', 'quote'];

    protected $fillable = [
        'client_name',
        'client_subtitle',
        'quote',
        'video_provider',
        'video_url',
        'thumbnail_path',
        'thumbnail_webp',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('id');
    }

    public function thumbnailUrl(): ?string
    {
        $path = $this->thumbnail_webp ?: $this->thumbnail_path;
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }
}
