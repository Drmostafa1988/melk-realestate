<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrackingSession extends Model
{
    protected $fillable = [
        'visitor_hash',
        'session_key',
        'landing_path',
        'locale',
        'device_type',
        'referrer_host',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'max_scroll_depth',
        'page_views_count',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'max_scroll_depth' => 'integer',
            'page_views_count' => 'integer',
            'last_seen_at' => 'datetime',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(TrackingEvent::class);
    }
}
