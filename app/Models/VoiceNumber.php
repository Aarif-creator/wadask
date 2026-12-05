<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VoiceNumber extends Model
{
    protected $table = 'voice_numbers';

    protected $fillable = [
        'workspace_id',
        'user_id',
        'name',
        'provider',
        'sip_domain',
        'username',
        'password',
        'caller_id_number',
        'caller_id_name',
        'inbound_dids',
        'inbound_handler',
        'inbound_assistant_id',
        'inbound_flow_id',
        'outbound_proxy',
        'port',
        'transport',
        'max_concurrent_calls',
        'monthly_minutes_cap',
        'codecs',
        'registration_status',
        'last_error',
        'last_checked_at',
        'is_active',
    ];

    protected $hidden = ['password'];

    protected $casts = [
        'password'        => SafeEncrypted::class,
        'inbound_dids'    => 'array',
        'codecs'          => 'array',
        'is_active'       => 'boolean',
        'last_checked_at' => 'datetime',
    ];

    public const PROVIDERS = [
        'telnyx' => [
            'label'       => 'Telnyx (WSS)',
            'transport'   => 'WSS',
            'port'        => 7443,
            'sip_domain'  => 'sip.telnyx.com',
            'wss_capable' => true,
            'hint'        => 'Browser WebRTC works directly over WSS without an Asterisk server.',
        ],
        'twilio' => [
            'label'       => 'Twilio Voice (TLS)',
            'transport'   => 'TLS',
            'port'        => 5061,
            'sip_domain'  => 'your-domain.pstn.twilio.com',
            'wss_capable' => false,
            'hint'        => 'Requires Asterisk media server for SIP TLS trunking and call monitoring.',
        ],
        'plivo' => [
            'label'       => 'Plivo Zentrunk (TLS + SRTP)',
            'transport'   => 'TLS',
            'port'        => 5061,
            'sip_domain'  => 'zt.plivo.com',
            'wss_capable' => false,
            'hint'        => 'Zentrunk TLS + SRTP trunking.',
        ],
        'sinch' => [
            'label'       => 'Sinch Voice',
            'transport'   => 'TLS',
            'port'        => 5061,
            'sip_domain'  => 'sip.sinch.com',
            'wss_capable' => false,
            'hint'        => 'Sinch Elastic SIP trunking.',
        ],
        'messagebird' => [
            'label'       => 'MessageBird',
            'transport'   => 'TLS',
            'port'        => 5061,
            'sip_domain'  => 'sip.messagebird.com',
            'wss_capable' => false,
            'hint'        => 'MessageBird SIP Voice.',
        ],
        'custom_sip' => [
            'label'       => 'Custom SIP Server / Asterisk',
            'transport'   => 'WSS',
            'port'        => 8089,
            'sip_domain'  => 'pbx.yourdomain.com',
            'wss_capable' => true,
            'hint'        => 'Any Asterisk, FreeSWITCH, Kamailio, or custom SIP PBX.',
        ],
    ];

    public const CODECS = ['opus', 'PCMU', 'PCMA', 'G722'];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function assistant(): BelongsTo
    {
        return $this->belongsTo(AiCallAssistant::class, 'inbound_assistant_id');
    }

    public function calls(): HasMany
    {
        return $this->hasMany(VoiceCall::class);
    }

    public function isWssCapable(): bool
    {
        return strtoupper((string) $this->transport) === 'WSS';
    }
}
