<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LeadPriority;
use App\Enums\LeadStatus;
use App\Enums\PropertyType;
use App\Enums\TargetTimeline;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'project_id',
        'assigned_to',
        'full_name',
        'phone',
        'phone_normalized',
        'email',
        'preferred_city',
        'budget_tier',
        'calculator_budget_egp',
        'calculator_estimated_saving_egp',
        'property_type',
        'target_timeline',
        'message',
        'source_page',
        'locale',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'referrer_url',
        'ip_address',
        'status',
        'priority',
        'next_followup_at',
        'contacted_at',
    ];

    protected function casts(): array
    {
        return [
            'calculator_budget_egp' => 'integer',
            'calculator_estimated_saving_egp' => 'integer',
            'property_type' => PropertyType::class,
            'target_timeline' => TargetTimeline::class,
            'status' => LeadStatus::class,
            'priority' => LeadPriority::class,
            'next_followup_at' => 'datetime',
            'contacted_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->latest('id');
    }

    public function emailLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class)->latest('id');
    }

    public function portalMember(): HasOne
    {
        return $this->hasOne(PortalMember::class);
    }

    public function whatsappUrl(?string $customText = null): string
    {
        $digits = preg_replace('/\D+/', '', $this->phone_normalized ?: $this->phone) ?? '';
        if (str_starts_with($digits, '01') && strlen($digits) === 11) {
            $digits = '2'.$digits;
        }
        $text = $customText ?? "مرحباً أستاذ {$this->full_name}، معك فريق مِلك بخصوص طلب تسجيل اهتمامك في امتلاك وحدتك بسعر التكلفة.";

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($text);
    }
}
