<?php

namespace App\Services\Email;

use App\Events\Inbox\MessageReceived;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\EmailAccount;
use App\Models\EmailMessageId;
use App\Models\InboxMessage;
use App\Services\Email\Support\MailClass;
use App\Services\Email\Support\MessageId;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Turns one fetched message into inbox rows.
 *
 * Deliberately separate from the poller and free of any IMAP type: it takes the
 * plain array MailReader produces, so the whole ingest path — dedupe, threading,
 * contact attribution, counters — is testable without a mail server.
 *
 * WaDesk binding: an email thread carries its mailbox in raw_jid as
 * 'email:<accountId>:<address>' (the SMS/Telegram shape), not a
 * channel_connection_id column.
 */
class Ingest
{
    /** Preview text shown in the queue row. */
    private const PREVIEW_CHARS = 120;

    /** Hard ceiling on automatic replies to one address per hour. Not a setting. */
    private const MAX_AUTO_REPLIES_PER_HOUR = 3;

    /**
     * Store one message. Returns null when it was skipped (already imported, or
     * our own outgoing mail seen in a Sent folder) — skipping is normal.
     */
    public function store(EmailAccount $box, array $mail, string $folder = 'INBOX'): ?InboxMessage
    {
        $wsId      = (int) $box->workspace_id;
        $fromEmail = strtolower(trim((string) ($mail['from_email'] ?? '')));
        $messageId = trim((string) ($mail['message_id'] ?? ''));

        // OUR OWN MAIL, SEEN FROM THE OTHER SIDE. Without this, the moment a Sent
        // folder joins the poll list every outgoing reply reappears as a new
        // customer message.
        if ($fromEmail !== '' && $fromEmail === strtolower(trim((string) $box->email_address))) {
            return null;
        }

        // A message with no Message-ID cannot be deduplicated or threaded.
        // Synthesising a stable one from folder + UID (unique within a mailbox)
        // is better than dropping it.
        if ($messageId === '') {
            $messageId = 'no-id-' . $box->id . '-' . $folder . '-' . (int) ($mail['uid'] ?? 0)
                         . '@' . (MessageId::domainOf((string) $box->email_address) ?: 'localhost.localdomain');
        }

        // DEDUPE BY INSERT. Claiming the id first means two concurrent polls
        // cannot both get past here — the unique index decides, scoped to the
        // workspace so a mailing list reaching two tenants is imported by both.
        if (! EmailMessageId::claim($wsId, $messageId, $box->id, null, 'in')) {
            return null;
        }

        // Claim-first needs a rollback: a failure here would leave the id marked
        // seen with nothing stored, and every retry would dedupe itself away.
        try {
            return $this->persist($box, $mail, $folder, $fromEmail, $messageId);
        } catch (\Throwable $e) {
            EmailMessageId::release($wsId, $messageId);

            throw $e;
        }
    }

    private function persist(EmailAccount $box, array $mail, string $folder, string $fromEmail, string $messageId): InboxMessage
    {
        $wsId  = (int) $box->workspace_id;
        $convo = $this->conversationFor($box, $mail, $fromEmail);

        $subject = trim((string) ($mail['subject'] ?? '')) ?: '(no subject)';
        $text    = (string) ($mail['text'] ?? '');
        $when    = ($mail['date'] ?? null) instanceof Carbon ? $mail['date'] : Carbon::now();

        // Is a human actually waiting? Bounces, out-of-office and newsletters all
        // arrive through the same door as real mail.
        $class = MailClass::of($mail);

        $create = [
            'conversation_id' => $convo->id,
            'direction'       => 'in',
            'body'            => $text,
            'from_number'     => $fromEmail ?: null,
            'to_number'       => (string) $box->email_address,
            'status'          => 'received',
            'media_path'      => null,
            'meta'            => ['email' => array_filter([
                'message_id'  => $messageId,
                'in_reply_to' => (string) ($mail['in_reply_to'] ?? ''),
                'references'  => (string) ($mail['references'] ?? ''),
                'subject'     => $subject,
                'from_name'   => (string) ($mail['from_name'] ?? ''),
                'folder'      => $folder,
                'class'       => $class,
                'uid'         => (int) ($mail['uid'] ?? 0),
                'mailbox_id'  => $box->id,
                'html'        => (string) ($mail['html'] ?? ''),
                'attachments' => $this->attachmentMeta($mail),
            ], fn ($v) => $v !== null && $v !== '' && $v !== [])],
            'sent_at'      => $when,
            'delivered_at' => $when,
        ];
        if (Schema::hasColumn('inbox_messages', 'provider')) {
            $create['provider'] = 'email';
        }

        $inbox = InboxMessage::create($create);

        // Point the claimed id at the thread it belongs to, so a later reply
        // quoting it threads here.
        EmailMessageId::attach($wsId, $messageId, $convo->id, $inbox->id);

        $convo->forceFill([
            'last_message_at' => $when,
            'last_inbound_at' => $when,
            // The subject belongs in the PREVIEW, not the title — titling by
            // subject plus threading-per-subject would yield a page of rows per
            // correspondent, where every other channel shows one row per person.
            'preview'      => Str::limit(trim($subject . ' — ' . $text), self::PREVIEW_CHARS),
            'provider'     => 'email',
            'inbox_status' => $convo->inbox_status === 'resolved' ? 'open' : $convo->inbox_status,
        ])->save();

        // Drives the queue aggregate, the unread filter, the badge and the alert.
        // EVERY inbound message badges — a bounce is something the operator must
        // see; a newsletter is at worst filterable noise.
        if (Schema::hasColumn('conversations', 'unread_count')) {
            $convo->increment('unread_count');
        }

        try {
            event(new MessageReceived($inbox->id, $convo->id, $wsId, 'in', null));
        } catch (\Throwable $e) {
            Log::warning('[EMAIL] MessageReceived failed: ' . $e->getMessage());
        }

        $this->runAutomation($box, $convo, $text, $fromEmail, $class, (string) $box->email_address);

        return $inbox;
    }

    /**
     * The thread this message belongs to. Threading first, sender second: a
     * mailbox with two subjects from one person is two threads, but a reply must
     * land on the thread it is replying TO.
     */
    private function conversationFor(EmailAccount $box, array $mail, string $fromEmail): Conversation
    {
        $wsId = (int) $box->workspace_id;

        $parents = MessageId::parents(
            (string) ($mail['in_reply_to'] ?? ''),
            (string) ($mail['references'] ?? '')
        );

        if ($parents) {
            $existingId = EmailMessageId::conversationFor($wsId, $parents);
            if ($existingId) {
                $convo = Conversation::query()->whereKey($existingId)->where('workspace_id', $wsId)->first();
                if ($convo) {
                    return $convo;
                }
            }
        }

        // A new thread, keyed by sender AND this mailbox (via raw_jid), so the
        // same person writing to support@ and sales@ gets one thread per address
        // rather than one that replies from the wrong one.
        $name  = trim((string) ($mail['from_name'] ?? '')) ?: $fromEmail;
        $title = $name !== '' ? $name : 'Unknown sender';
        $jid   = $box->jidFor($fromEmail ?: ('unknown-' . $box->id));

        $convo = Conversation::firstOrCreate(
            [
                'workspace_id' => $wsId,
                'channel'      => 'email',
                'raw_jid'      => $jid,
            ],
            [
                'title'           => $title,
                'provider'        => 'email',
                'origin'          => 'email',
                'status'          => 'pending',
                'inbox_status'    => 'open',
                'last_message_at' => Carbon::now(),
                // Email is not phone-addressed — keep it out of numeric lookups.
                'contact_digits'  => null,
            ]
        );

        $this->attachContact($convo, $wsId, $fromEmail, $name);

        return $convo;
    }

    /** Link the sender to a Contact so the inbox panel and /contacts show them. */
    private function attachContact(Conversation $convo, int $wsId, string $fromEmail, string $name): void
    {
        if ($fromEmail === '' || $convo->contact_id) {
            return;
        }

        try {
            $contact = Contact::forSocialSender($wsId, 'email', $fromEmail, $name, null, 'Source: Email');
            if ($contact) {
                $convo->forceFill(['contact_id' => $contact->id])->save();
            }
        } catch (\Throwable $e) {
            Log::warning('[EMAIL] contact capture failed: ' . $e->getMessage());
        }
    }

    /**
     * Routing → AI → keyword, exactly as the other channels run it.
     *
     * Routing is safe on anything (it assigns, tags, starts clocks). Auto-replying
     * is the dangerous half, gated by mayAutoReply(): answering an autoresponder
     * provokes theirs, so automated mail is only answered when the operator opts
     * in, and even then a per-address guard caps it.
     */
    private function runAutomation(EmailAccount $box, Conversation $convo, string $text, string $fromEmail, string $class, string $selfAddress): void
    {
        try {
            // FLOW FIRST — reuse the Node email flow engine (same one the other
            // channels use). Resolve a published flow by keyword to START, else
            // RESUME a parked one. A consumed handoff skips routing/AI/keyword so
            // the customer never gets a flow step AND a separate auto-reply. Contact
            // vars are seeded so {{first_name}} etc. resolve in flow messages.
            try {
                $startFlow = EmailFlowBridge::resolveStartFlow($box, $text);
                $consumed  = EmailFlowBridge::handoff(
                    $box, $convo, $text,
                    $startFlow ? $startFlow->decoded_flow_data : null,
                    $startFlow?->id,
                    EmailFlowBridge::contactVars($convo),
                );
                if ($consumed) {
                    return;
                }
            } catch (\Throwable $e) {
                Log::warning('[EMAIL] flow handoff failed: ' . $e->getMessage());
            }

            app(\App\Services\Inbox\RoutingEngine::class)->applyToInbound(
                $convo->fresh() ?: $convo,
                ['message_text' => $text, 'contact_phone' => ''],
                isFollowUp: ! $convo->wasRecentlyCreated,
            );

            $convo = $convo->fresh() ?: $convo;

            if (! $this->mayAutoReply($convo, $class, $fromEmail)) {
                return;
            }

            if ($convo->assignee_agent_id) {
                app(\App\Services\AiAgentService::class)->respondIfAssigned($convo);
            } else {
                app(\App\Services\Inbox\KeywordReplyDispatcher::class)
                    ->maybeDispatch($convo, $text, $fromEmail, $selfAddress, null);
            }
        } catch (\Throwable $e) {
            Log::warning('[EMAIL] automation failed: ' . $e->getMessage());
        }
    }

    /**
     * May we send an AUTOMATIC reply to this message? Two independent gates:
     * email_autoreply_to_automated decides whether automated mail is answered at
     * all (default off — a loop otherwise), and even then replyGuard() caps one
     * address to a few replies an hour.
     */
    private function mayAutoReply(Conversation $convo, string $class, string $fromEmail): bool
    {
        if ($class !== MailClass::HUMAN) {
            $allowed = (string) \App\Models\SystemSetting::get('email_autoreply_to_automated', '0') === '1';
            if (! $allowed) {
                return false;
            }
        }

        return $this->replyGuard((int) $convo->workspace_id, $fromEmail);
    }

    /** At most MAX_AUTO_REPLIES_PER_HOUR automatic replies to one address. Fail-open. */
    private function replyGuard(int $wsId, string $fromEmail): bool
    {
        if ($fromEmail === '' || $wsId <= 0) {
            return true;
        }

        try {
            $key   = 'email:autoreply:' . $wsId . ':' . sha1($fromEmail);
            $count = (int) \Illuminate\Support\Facades\Cache::get($key, 0);

            if ($count >= self::MAX_AUTO_REPLIES_PER_HOUR) {
                Log::info('[EMAIL] auto-reply suppressed — loop guard', ['ws' => $wsId, 'to' => $fromEmail, 'count' => $count]);

                return false;
            }

            \Illuminate\Support\Facades\Cache::put($key, $count + 1, 3600);
        } catch (\Throwable $e) {
            return true;
        }

        return true;
    }

    /** Attachment metadata for the message row (content itself lands later). */
    private function attachmentMeta(array $mail): array
    {
        $out = [];
        foreach ((array) ($mail['attachments'] ?? []) as $a) {
            $out[] = array_filter([
                'filename'  => (string) ($a['filename'] ?? 'attachment'),
                'mime'      => (string) ($a['mime'] ?? ''),
                'size'      => (int) ($a['size'] ?? 0),
                'inline'    => (bool) ($a['inline'] ?? false),
                'too_large' => (bool) ($a['too_large'] ?? false),
            ], fn ($v) => $v !== null && $v !== '');
        }

        return $out;
    }
}
