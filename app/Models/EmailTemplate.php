<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A reusable email template for the native email channel — authored in the
 * visual builder, selected as a campaign's content. `html` is send-ready;
 * `design` is the builder's project data for re-editing.
 */
class EmailTemplate extends Model
{
    protected $table = 'email_templates';

    protected $fillable = [
        'workspace_id', 'created_by', 'name', 'subject', 'html', 'mjml', 'design_json', 'status',
    ];

    protected $casts = [
        'design_json' => 'array',
    ];

    public function scopeForWorkspace($query, int $workspaceId)
    {
        return $query->where('workspace_id', $workspaceId);
    }

    /** A short plain-text preview of the template body, for cards/lists. */
    public function excerpt(int $len = 120): string
    {
        $html = (string) $this->html;
        // Drop MSO conditional comments and head/style/script blocks first, or
        // strip_tags() leaves their CSS/JS behind as visible text.
        $html = preg_replace('#<!--.*?-->#s', ' ', $html) ?? $html;
        $html = preg_replace('#<(head|style|script)\b[^>]*>.*?</\1>#is', ' ', $html) ?? $html;

        $text = trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return \Illuminate\Support\Str::limit($text, $len);
    }
}
