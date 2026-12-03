<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A LinkedIn comment auto-reply rule. Mirrors ThreadsReplyRule. */
class LinkedInReplyRule extends Model
{
    protected $table = 'linkedin_reply_rules';

    protected $fillable = [
        'workspace_id', 'linkedin_account_id', 'post_urn',
        'match_type', 'keywords', 'reply_text', 'use_ai', 'ai_prompt',
        'active', 'matched_count', 'ai_agent_id',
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

    /** Does this rule match the given comment text? */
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
