<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Automated "your plan expires soon — please renew" reminder. Transactional
 * (account/billing), so it is sent regardless of marketing opt-out. Subject +
 * body arrive ALREADY personalized from PlanExpiryReminderService.
 */
class PlanExpiryReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $subjectLine,
        public string $bodyHtml,
        public string $renewUrl,
        public ?string $appName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.plan-expiry',
            with: [
                'bodyHtml' => $this->bodyHtml,
                'renewUrl' => $this->renewUrl,
                'appName'  => $this->appName ?: config('app.name'),
            ],
        );
    }
}
