<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An X (Twitter) mention auto-reply rule. */
class XReplyRule extends Model
{
    protected $table = 'x_reply_rules';

    protected $fillable = [
        'workspace_id', 'x_account_id',
        'match_type', 'keywords', 'reply_text', 'use_ai', 'ai_prompt',
        'active', 'matched_count', 'last_seen_tweet_id', 'ai_agent_id',
    ];

    protected $casts = [
        'use_ai'        => 'boolean',
        'active'        => 'boolean',
        'matched_count' => 'integer',
    ];

    public function scopeForWorkspace($q, int $workspaceId)
    {
        return $q->where('workspace_id', $workspaceId);
    }

    public function matches(string $text): bool
    {
        $text = mb_strtolower(trim($text));
        if ($this->match_type === 'any') {
            return true;
        }
        $words = array_filter(array_map('trim', explode(',', mb_strtolower((string) $this->keywords))));
        foreach ($words as $w) {
            if ($w === '') continue;
            if ($this->match_type === 'exact' && $text === $w) return true;
            if ($this->match_type === 'contains' && str_contains($text, $w)) return true;
        }
        return false;
    }
}
