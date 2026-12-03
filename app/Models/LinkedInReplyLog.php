<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Dedupe/audit row for a LinkedIn comment the auto-reply sweeper has processed. */
class LinkedInReplyLog extends Model
{
    protected $table = 'linkedin_reply_log';

    protected $fillable = [
        'workspace_id', 'linkedin_account_id', 'comment_urn', 'action', 'rule_id', 'note',
    ];

    public function scopeForWorkspace($q, int $workspaceId)
    {
        return $q->where('workspace_id', $workspaceId);
    }
}
