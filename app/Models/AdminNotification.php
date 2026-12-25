<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminNotification extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'severity',
        'title',
        'body',
        'action_url',
        'action_label',
        'entity_type',
        'entity_id',
        'meta_json',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'meta_json' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'lead_hot' => 'عميل ساخن',
            'lead_created' => 'عميل جديد',
            'lead_duplicate' => 'إعادة اهتمام',
            'lead_assigned' => 'إسناد عميل',
            'brochure_downloaded' => 'تحميل بروشور',
            'followup_due' => 'موعد متابعة',
            'email_failed' => 'تنبيه بريد',
            'security_login_alert' => 'تنبيه أمني',
            'portal_issue_created' => 'موضوع جديد بالملاك',
            'portal_issue_comment' => 'مشاركة باتحاد الملاك',
            'portal_password_changed' => 'تحديث أمان مالك',
            default => 'إشعار',
        };
    }

    /** @return array<string, mixed> */
    public function toApiPayload(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'type_label' => $this->typeLabel(),
            'severity' => $this->severity,
            'title' => $this->title,
            'body' => $this->body,
            'action_url' => $this->action_url,
            'action_label' => $this->action_label ?: 'عرض التفاصيل',
            'is_read' => $this->isRead(),
            'created_at_human' => $this->created_at?->locale('ar')->diffForHumans() ?? 'الآن',
            'created_at_iso' => $this->created_at?->toIso8601String(),
        ];
    }
}
