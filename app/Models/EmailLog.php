<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    protected $fillable = [
        'template_key',
        'lead_id',
        'project_id',
        'sent_by',
        'recipient_email',
        'recipient_name',
        'cc_emails',
        'subject',
        'body_html',
        'locale',
        'trigger_type',
        'status',
        'mailer_used',
        'attachment_path',
        'attachment_name',
        'error_message',
        'meta_json',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'cc_emails' => 'array',
            'meta_json' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'sent' => 'تم الإرسال',
            'failed' => 'فشل الإرسال',
            'skipped' => 'تم التخطي',
            default => $this->status,
        };
    }

    public function statusBadgeClasses(): string
    {
        return match ($this->status) {
            'sent' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            'failed' => 'bg-rose-50 text-rose-700 border-rose-200',
            'skipped' => 'bg-amber-50 text-amber-800 border-amber-200',
            default => 'bg-melk-cream text-melk-muted border-melk-sand',
        };
    }

    public function triggerLabel(): string
    {
        return match ($this->trigger_type) {
            'automated' => 'تلقائي',
            'manual' => 'يدوي (CRM)',
            'test' => 'اختبار اتصال',
            'campaign' => 'حملة مستهدفة',
            default => $this->trigger_type,
        };
    }
}
