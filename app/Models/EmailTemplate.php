<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    protected $fillable = [
        'key',
        'name_ar',
        'description_ar',
        'category',
        'audience',
        'is_active',
        'subject_ar',
        'subject_en',
        'preheader_ar',
        'preheader_en',
        'body_ar',
        'body_en',
        'cta_label_ar',
        'cta_label_en',
        'cta_url_placeholder',
        'available_variables',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'available_variables' => 'array',
        ];
    }

    public function scopeAutomated(Builder $query): Builder
    {
        return $query->where('category', 'automated');
    }

    public function scopeManual(Builder $query): Builder
    {
        return $query->where('category', 'manual');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function subjectFor(string $locale): string
    {
        if ($locale === 'en' && is_string($this->subject_en) && trim($this->subject_en) !== '') {
            return $this->subject_en;
        }

        return $this->subject_ar;
    }

    public function preheaderFor(string $locale): string
    {
        if ($locale === 'en' && is_string($this->preheader_en) && trim($this->preheader_en) !== '') {
            return $this->preheader_en;
        }

        return (string) ($this->preheader_ar ?? '');
    }

    public function bodyFor(string $locale): string
    {
        if ($locale === 'en' && is_string($this->body_en) && trim($this->body_en) !== '') {
            return $this->body_en;
        }

        return $this->body_ar;
    }

    public function ctaLabelFor(string $locale): string
    {
        if ($locale === 'en' && is_string($this->cta_label_en) && trim($this->cta_label_en) !== '') {
            return $this->cta_label_en;
        }

        return (string) ($this->cta_label_ar ?? '');
    }
}
