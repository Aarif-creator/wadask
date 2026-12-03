<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One recipient of an EmailCampaign. Created up front (status=pending) and
 * flipped to sent/failed by SendEmailCampaignBatchJob, so progress is live and
 * re-dispatching a batch never double-sends (the job skips non-pending rows).
 */
class EmailCampaignRecipient extends Model
{
    protected $fillable = [
        'email_campaign_id', 'user_id', 'email', 'name',
        'status', 'error', 'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(EmailCampaign::class, 'email_campaign_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
