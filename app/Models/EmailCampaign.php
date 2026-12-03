<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An admin email campaign — one broadcast to the platform's registered users,
 * delivered via the admin-configured SMTP. Recipients + per-recipient delivery
 * state live in EmailCampaignRecipient; the batch job maintains the counters.
 */
class EmailCampaign extends Model
{
    protected $fillable = [
        'admin_user_id', 'subject', 'body_html', 'template_key',
        'segment', 'registered_from', 'registered_to',
        'status', 'total_recipients', 'sent_count', 'failed_count',
        'started_at', 'completed_at',
    ];

    protected $casts = [
        'registered_from'  => 'date',
        'registered_to'    => 'date',
        'total_recipients' => 'integer',
        'sent_count'       => 'integer',
        'failed_count'     => 'integer',
        'started_at'       => 'datetime',
        'completed_at'     => 'datetime',
    ];

    /**
     * The merge tokens an admin can drop into a subject/body, resolved per
     * recipient at send time (see SendEmailCampaignBatchJob::tokenMap). One
     * source of truth so the composer UI and the sender never drift.
     */
    public static function mergeFields(): array
    {
        return [
            ['token' => '{{name}}',            'label' => __('Full name')],
            ['token' => '{{first_name}}',      'label' => __('First name')],
            ['token' => '{{email}}',           'label' => __('Email')],
            ['token' => '{{phone}}',           'label' => __('Phone / mobile')],
            ['token' => '{{city}}',            'label' => __('City')],
            ['token' => '{{state}}',           'label' => __('State / region')],
            ['token' => '{{country}}',         'label' => __('Country')],
            ['token' => '{{zip}}',             'label' => __('Zip / postal code')],
            ['token' => '{{unsubscribe_url}}', 'label' => __('Unsubscribe link')],
        ];
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(EmailCampaignRecipient::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }

    /** Pending recipients remaining (drives completion + progress). */
    public function pendingCount(): int
    {
        return (int) $this->recipients()->where('status', 'pending')->count();
    }

    /** 0-100 progress for the UI bar. */
    public function progressPct(): int
    {
        $total = max(1, (int) $this->total_recipients);
        return (int) round((($this->sent_count + $this->failed_count) / $total) * 100);
    }
}
