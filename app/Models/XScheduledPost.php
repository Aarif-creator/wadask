<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A composed / scheduled X (Twitter) post. Published by XScheduledPostSweeper
 * via POST /2/tweets. Mirrors the Threads / LinkedIn scheduled-post shape so the
 * unified Social Calendar renders it alongside the other channels.
 */
class XScheduledPost extends Model
{
    protected $table = 'x_scheduled_posts';

    protected $fillable = [
        'workspace_id', 'x_account_id',
        'media_type', 'text', 'image_url', 'video_url', 'media_path',
        'scheduled_at', 'status', 'pending', 'provider_tweet_id', 'last_error', 'published_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'published_at' => 'datetime',
        'pending'      => 'boolean',
    ];

    public function scopeForWorkspace($q, int $workspaceId)
    {
        return $q->where('workspace_id', $workspaceId);
    }

    public function account()
    {
        return $this->belongsTo(XAccount::class, 'x_account_id');
    }
}
