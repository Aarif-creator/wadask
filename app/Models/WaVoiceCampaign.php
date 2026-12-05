<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WaVoiceCampaign extends Model
{
    protected $table = 'wa_voice_campaigns';

    protected $fillable = [
        'workspace_id',
        'user_id',
        'name',
        'caller_type',
        'caller_id_ref',
        'caller_label',
        'strategy',
        'assistant_id',
        'audio_path',
        'greeting_text',
        'amd_policy',
        'window_start',
        'window_end',
        'timezone',
        'concurrency_limit',
        'allow_outside_24h',
        'status',
        'total_targets',
        'called_count',
        'callable_count',
        'failed_count',
        'estimated_cost_minor',
        'actual_cost_minor',
        'meta',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'allow_outside_24h' => 'boolean',
        'meta'              => 'array',
        'started_at'        => 'datetime',
        'completed_at'      => 'datetime',
    ];

    public const RATE_PER_MIN_MINOR = 4; // $0.04/min default rate card

    public function assistant(): BelongsTo
    {
        return $this->belongsTo(AiCallAssistant::class, 'assistant_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(WaVoiceCampaignRecipient::class, 'campaign_id');
    }
}
