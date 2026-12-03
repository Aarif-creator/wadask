<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * A single rendered email-campaign message. The subject + HTML body are passed
 * in ALREADY personalized (the batch job substitutes {{name}}/{{email}}), so
 * this mailable only wraps the body in the campaign shell and attaches the
 * unsubscribe link + List-Unsubscribe header (one-click opt-out, compliance).
 *
 * Sent through the admin-configured SMTP: MailConfig::apply() runs per request
 * and on the queue worker boot, so Mail::to()->send() already uses it.
 */
class EmailCampaignMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $subjectLine,
        public string $bodyHtml,
        public string $unsubscribeUrl,
        public ?string $recipientName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function headers(): Headers
    {
        // RFC 8058 one-click unsubscribe — mail clients surface a native
        // "Unsubscribe" button and inbox providers rank the sender better.
        return new Headers(text: [
            'List-Unsubscribe'      => '<' . $this->unsubscribeUrl . '>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.campaign',
            with: [
                'bodyHtml'       => $this->bodyHtml,
                'unsubscribeUrl' => $this->unsubscribeUrl,
                'recipientName'  => $this->recipientName,
                'appName'        => config('app.name'),
            ],
        );
    }
}
