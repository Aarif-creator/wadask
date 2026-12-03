<?php

namespace App\Services\Email;

use App\Models\Conversation;
use App\Models\EmailAccount;
use App\Models\EmailMessageId;
use App\Models\InboxMessage;
use App\Services\Email\Support\MessageId;
use Illuminate\Support\Facades\Log;

/**
 * The native email channel's outbound half, as InboxDispatcher sees it.
 *
 * One entry point — send(InboxMessage) — returning the same result shape as the
 * dispatcher's other channel branches (dispatchSms, dispatchTelegram), so the
 * dispatcher's email branch is a one-liner. Resolves the mailbox the thread
 * belongs to from raw_jid ('email:<accountId>:<address>'), threads the reply
 * onto the customer's existing message, and records the outbound Message-ID so
 * their reply threads back.
 */
class EmailClient
{
    /**
     * @return array{ok:bool, platform:string, provider_id:?string, local_only:bool, error:?string}
     */
    public function send(InboxMessage $msg): array
    {
        $fail = fn (string $why) => [
            'ok' => false, 'platform' => 'EMAIL', 'provider_id' => null, 'local_only' => false, 'error' => $why,
        ];

        $convo = $msg->conversation ?: Conversation::query()->whereKey($msg->conversation_id)->first();
        if (! $convo) {
            return $fail('This thread no longer exists.');
        }

        $box = EmailAccount::forConversation($convo);
        if (! $box) {
            return $fail('No mailbox is connected. Connect one from the Channels page first.');
        }
        if (! $box->active) {
            return $fail('The mailbox ' . $box->label() . ' is paused. Resume it to reply.');
        }

        // The recipient address is the peer segment of raw_jid.
        $to = EmailAccount::peerFromJid((string) $convo->raw_jid);
        if ($to === '' || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return $fail('This thread has no valid reply address.');
        }

        $body = (string) $msg->body;
        if (trim($body) === '') {
            return $fail('The message body is empty.');
        }

        [$subject, $headers] = $this->replyContext($convo, $msg);

        // The body may be HTML (an email template, or an operator who pasted
        // markup) or plain text. Send it AS HTML when it carries markup — with a
        // tag-stripped plain-text part for non-HTML clients — so templates and
        // formatted replies actually render instead of showing raw tags.
        $looksHtml = $body !== strip_tags($body);
        $html  = $looksHtml ? $body : null;
        $plain = $looksHtml
            ? trim(html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
            : $body;

        $files  = $this->attachmentsOf($msg);
        $result = (new MailSender($box))->send($to, $subject, $plain !== '' ? $plain : ' ', $html, $headers, $files);

        if (! $result['ok']) {
            return $fail($result['error'] ?? 'The mail server refused the message.');
        }

        // RECORD OUR OWN ID — this is what the customer's reply names in its
        // In-Reply-To, and the only thing that lets it thread back onto this
        // conversation instead of starting a new one.
        if ($result['message_id']) {
            try {
                EmailMessageId::claim((int) $convo->workspace_id, $result['message_id'], $box->id, $convo->id, 'out');
            } catch (\Throwable $e) {
                Log::warning('[EMAIL] could not record outbound message id', ['msg_id' => $msg->id, 'error' => $e->getMessage()]);
            }
        }

        return [
            'ok'          => true,
            'platform'    => 'EMAIL',
            'provider_id' => $result['message_id'],
            'local_only'  => false,
            'error'       => null,
        ];
    }

    /**
     * Subject and threading headers for a reply — what make it land inside the
     * customer's existing thread rather than opening a new one in their client.
     *
     * @return array{0:string, 1:array<string,string>}
     */
    private function replyContext(Conversation $convo, InboxMessage $msg): array
    {
        $last = InboxMessage::query()
            ->where('conversation_id', $convo->id)
            ->where('direction', 'in')
            ->whereKeyNot($msg->id)
            ->latest('id')
            ->first();

        $meta    = (array) (($last->meta ?? [])['email'] ?? []);
        $subject = trim((string) ($meta['subject'] ?? ''));
        $parent  = trim((string) ($meta['message_id'] ?? ''));

        if ($subject === '') {
            $subject = 'Message from ' . config('app.name');
        }

        // One "Re:" only.
        if (! preg_match('/^\s*re\s*:/i', $subject)) {
            $subject = 'Re: ' . $subject;
        }

        $headers = [];

        if ($parent !== '') {
            $headers['In-Reply-To'] = '<' . MessageId::normalise($parent) . '>';

            $chain   = MessageId::extract((string) ($meta['references'] ?? ''));
            $chain[] = MessageId::normalise($parent);

            $headers['References'] = implode(' ', array_map(
                fn ($id) => '<' . $id . '>',
                array_values(array_unique(array_filter($chain)))
            ));
        }

        return [$subject, $headers];
    }

    /**
     * An operator-attached file, read off the outbound row for the send.
     *
     * @return array<int, array{bytes:string, filename:string, mime:string}>
     */
    private function attachmentsOf(InboxMessage $msg): array
    {
        $path = (string) ($msg->media_path ?? '');
        if ($path === '') {
            return [];
        }

        try {
            $bytes = null;
            if (preg_match('#^https?://#i', $path)) {
                return []; // remote URL — leave it as a link in the body rather than fetching
            }
            foreach (['public', 'local'] as $disk) {
                if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($path)) {
                    $bytes = \Illuminate\Support\Facades\Storage::disk($disk)->get($path);
                    break;
                }
            }
            if ($bytes === null) {
                return [];
            }

            return [[
                'bytes'    => $bytes,
                'filename' => basename($path),
                'mime'     => (string) ($msg->media_type ?: 'application/octet-stream'),
            ]];
        } catch (\Throwable $e) {
            return [];
        }
    }
}
