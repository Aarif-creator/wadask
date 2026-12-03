<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One row per plan-expiry reminder already queued for a (workspace, threshold,
 * billing period). The unique index guarantees a reminder is sent at most once
 * per period per threshold.
 */
class PlanExpiryReminder extends Model
{
    protected $fillable = [
        'workspace_id', 'days', 'period_ends_on', 'email', 'sent_at',
    ];

    protected $casts = [
        'period_ends_on' => 'date',
        'sent_at'        => 'datetime',
    ];
}
