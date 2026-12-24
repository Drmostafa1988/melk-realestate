<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PixelDeliveryLog extends Model
{
    protected $fillable = [
        'lead_id',
        'project_id',
        'pixel_id',
        'event_name',
        'event_id',
        'channel',
        'delivery_status',
        'http_status',
        'attempt_count',
        'error_message',
        'payload_summary',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'http_status' => 'integer',
            'attempt_count' => 'integer',
            'payload_summary' => 'array',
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
}
