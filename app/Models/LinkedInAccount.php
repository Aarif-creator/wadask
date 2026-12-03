<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A connected LinkedIn account — the authenticated member's profile (type=person)
 * or a Company Page they administer (type=organization). The access + refresh
 * tokens are encrypted at rest. One workspace can connect several. Mirrors
 * ThreadsAccount.
 */
class LinkedInAccount extends Model
{
    protected $table = 'linkedin_accounts';

    protected $fillable = [
        'workspace_id', 'user_id', 'type',
        'member_id', 'org_urn', 'org_name', 'name', 'profile_pic_url',
        'access_token', 'refresh_token', 'token_expires_at', 'scopes',
        'status', 'last_error', 'meta_json',
    ];

    protected $casts = [
        'access_token'     => 'encrypted',
        'refresh_token'    => 'encrypted',
        'token_expires_at' => 'datetime',
        'scopes'           => 'array',
        'meta_json'        => 'array',
    ];

    protected $hidden = ['access_token', 'refresh_token'];

    public function scopeForWorkspace($q, int $workspaceId)
    {
        return $q->where('workspace_id', $workspaceId);
    }

    public function scopeConnected($q)
    {
        return $q->where('status', 'connected');
    }

    public function isLive(): bool
    {
        return $this->status === 'connected'
            && (! $this->token_expires_at || $this->token_expires_at->isFuture());
    }

    /** The author URN used on every share (person profile or company page). */
    public function authorUrn(): string
    {
        return $this->type === 'organization' && $this->org_urn
            ? (string) $this->org_urn
            : 'urn:li:person:' . $this->member_id;
    }

    /** A short human label for the composer / lists. */
    public function label(): string
    {
        if ($this->type === 'organization') {
            return (string) ($this->org_name ?: $this->org_urn ?: 'Company Page');
        }
        return (string) ($this->name ?: $this->member_id);
    }
}
