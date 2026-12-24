<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectUnionDocument extends Model
{
    protected $fillable = [
        'project_union_id',
        'title_ar',
        'title_en',
        'category',
        'file_path',
        'file_size_kb',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'file_size_kb' => 'integer',
        ];
    }

    public function union(): BelongsTo
    {
        return $this->belongsTo(ProjectUnion::class, 'project_union_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function localizedTitle(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();
        if ($loc === 'en' && ! empty($this->title_en)) {
            return (string) $this->title_en;
        }

        return (string) $this->title_ar;
    }

    public function categoryLabel(?string $locale = null): string
    {
        $en = ($locale ?? app()->getLocale()) === 'en';

        return match ($this->category) {
            'permit' => $en ? 'Building Permit' : 'تراخيص البناء',
            'financial_report' => $en ? 'Auditor Report' : 'تقرير مراقب الحسابات',
            'engineering' => $en ? 'Engineering Drawings' : 'مستندات هندسية',
            'bylaws' => $en ? 'Union Bylaws' : 'لائحة اتحاد الملاك',
            default => $en ? 'Official Contract' : 'عقود وملكية الأرض',
        };
    }
}
