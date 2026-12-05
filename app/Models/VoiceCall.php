<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoiceCall extends Model
{
    protected $table = 'voice_calls';

    protected $fillable = [
        'workspace_id',
        'voice_number_id',
        'user_id',
        'contact_id',
        'deal_id',
        'direction',
        'from_number',
        'to_number',
        'status',
        'monitor_mode',
        'duration_seconds',
        'recording_path',
        'transcript',
        'ai_summary',
        'external_call_id',
        'started_at',
        'ended_at',
        'meta',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at'   => 'datetime',
        'meta'       => 'array',
    ];

    public function voiceNumber(): BelongsTo
    {
        return $this->belongsTo(VoiceNumber::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
