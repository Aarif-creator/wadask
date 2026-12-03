<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A connected X (Twitter) account. OAuth 2.0 tokens are encrypted at rest. The
 * access token is short (~2h); the refresh token (offline.access) keeps it live.
 * One workspace can connect several accounts. Mirrors ThreadsAccount.
 */
class XAccount extends Model
{
    protected $table = 'x_accounts';

    protected $fillable = [
        'workspace_id', 'user_id',
        'x_user_id', 'username', 'name', 'profile_image_url',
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

    public function label(): string
    {
        return '@' . ($this->username ?: $this->x_user_id);
    }
}
