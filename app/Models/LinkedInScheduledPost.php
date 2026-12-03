<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A composed / scheduled LinkedIn post. Published by LinkedInScheduledPostSweeper
 * through /v2/ugcPosts. Mirrors the Threads scheduled-post shape so the unified
 * Social Calendar renders it alongside the other channels.
 */
class LinkedInScheduledPost extends Model
{
    protected $table = 'linkedin_scheduled_posts';

    protected $fillable = [
        'workspace_id', 'linkedin_account_id',
        'media_type', 'text', 'link_url', 'image_url', 'video_url', 'media_path', 'visibility',
        'media_urls', 'media_paths',
        'scheduled_at', 'status', 'pending', 'provider_post_urn', 'last_error', 'published_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'published_at' => 'datetime',
        'pending'      => 'boolean',
        'media_urls'   => 'array',
        'media_paths'  => 'array',
    ];

    public function scopeForWorkspace($q, int $workspaceId)
    {
        return $q->where('workspace_id', $workspaceId);
    }

    public function account()
    {
        return $this->belongsTo(LinkedInAccount::class, 'linkedin_account_id');
    }
}
