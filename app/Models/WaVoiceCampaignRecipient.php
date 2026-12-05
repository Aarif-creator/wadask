<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaVoiceCampaignRecipient extends Model
{
    protected $table = 'wa_voice_campaign_recipients';

    protected $fillable = [
        'campaign_id',
        'workspace_id',
        'contact_id',
        'name',
        'phone',
        'permission_status',
        'call_status',
        'duration_seconds',
        'cost_minor',
        'last_error',
        'called_at',
    ];

    protected $casts = [
        'called_at' => 'datetime',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(WaVoiceCampaign::class, 'campaign_id');
    }
}
