<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Dedupe/audit row for an X mention the auto-reply sweeper has processed. */
class XReplyLog extends Model
{
    protected $table = 'x_reply_log';

    protected $fillable = [
        'workspace_id', 'x_account_id', 'mention_tweet_id', 'action', 'rule_id', 'reply_tweet_id', 'note',
    ];

    public function scopeForWorkspace($q, int $workspaceId)
    {
        return $q->where('workspace_id', $workspaceId);
    }
}
