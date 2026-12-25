<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class PortalMember extends Authenticatable
{
    use Notifiable;
    use SoftDeletes;

    protected $table = 'portal_members';

    protected $fillable = [
        'lead_id',
        'name',
        'email',
        'phone',
        'phone_normalized',
        'national_id_masked',
        'preferred_locale',
        'password',
        'must_change_password',
        'is_active',
        'deactivation_reason',
        'deactivated_at',
        'deactivated_by',
        'last_login_at',
        'created_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
            'deactivated_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public static function normalizePhone(string $raw): string
    {
        $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $latin = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $digits = preg_replace('/\D+/', '', str_replace($arabic, $latin, trim($raw))) ?? '';
        if (str_starts_with($digits, '0020')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '01') && strlen($digits) === 11) {
            $digits = '2'.$digits;
        }

        return $digits;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deactivator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deactivated_by');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(ProjectMembership::class)->orderByDesc('id');
    }

    public function activeMemberships(): HasMany
    {
        return $this->hasMany(ProjectMembership::class)
            ->whereIn('status', ['active', 'completed'])
            ->orderByDesc('id');
    }

    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(MemberPayment::class, ProjectMembership::class);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name)) ?: [];
        $first = mb_substr((string) ($parts[0] ?? 'م'), 0, 1);
        $second = mb_substr((string) ($parts[1] ?? ''), 0, 1);

        return trim($first.$second) ?: 'م';
    }

    /** WhatsApp click-to-chat number (digits only, Egypt normalized). */
    public function whatsappNumber(): string
    {
        $digits = self::normalizePhone($this->phone);

        return $digits !== '' ? $digits : preg_replace('/\D+/', '', $this->phone);
    }
}
