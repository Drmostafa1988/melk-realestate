<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectIssueComment extends Model
{
    protected $fillable = [
        'project_issue_id',
        'user_id',
        'portal_member_id',
        'body',
        'is_official_decision',
    ];

    protected function casts(): array
    {
        return [
            'is_official_decision' => 'boolean',
        ];
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(ProjectIssue::class, 'project_issue_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(PortalMember::class, 'portal_member_id');
    }
}
