<?php

namespace App\Services\Email\Support;

/**
 * What KIND of mail this is — and specifically, whether a human is waiting for
 * an answer.
 *
 * A shared team inbox treats every inbound message as a customer needing a
 * reply. Email is the only channel here where that is routinely wrong: delivery
 * failures, out-of-office autoresponders, newsletters and no-reply notifications
 * all arrive through the same door as real mail. Filed as ordinary threads they
 * inflate the unread count, trip SLA timers, trigger auto-replies at robots —
 * and, for autoresponders, can start a loop where our auto-reply provokes theirs.
 *
 * The classification is deliberately conservative: anything not positively
 * identified is treated as a real person, because burying a genuine customer is
 * far worse than showing one newsletter in the inbox.
 */
class MailClass
{
    public const HUMAN     = 'human';
    public const BOUNCE    = 'bounce';
    public const AUTOREPLY = 'autoreply';
    public const BULK      = 'bulk';

    /** @param array<string, mixed> $mail a MailReader-normalised message */
    public static function of(array $mail): string
    {
        if (self::isBounce($mail)) {
            return self::BOUNCE;
        }
        if (self::isAutoReply($mail)) {
            return self::AUTOREPLY;
        }
        if (self::isBulk($mail)) {
            return self::BULK;
        }

        return self::HUMAN;
    }

    public static function needsReply(array $mail): bool
    {
        return self::of($mail) === self::HUMAN;
    }

    /** A delivery failure report (RFC 3462 MIME type is the reliable signal). */
    private static function isBounce(array $mail): bool
    {
        $ct = (string) ($mail['content_type'] ?? '');

        if (str_contains($ct, 'report-type=delivery-status') || str_contains($ct, 'delivery-status')) {
            return true;
        }

        $local = strtok((string) ($mail['from_email'] ?? ''), '@') ?: '';
        if (in_array($local, ['mailer-daemon', 'postmaster'], true)) {
            return true;
        }

        // An empty Return-Path (<>) is the null reverse-path a bounce is REQUIRED
        // to use. Weak on its own, so it only counts with a failure-shaped subject.
        $rp = trim((string) ($mail['return_path'] ?? ''));
        if ($rp === '<>' || $rp === '') {
            $subject = strtolower((string) ($mail['subject'] ?? ''));
            foreach (['undeliverable', 'delivery status notification', 'returned mail',
                      'mail delivery failed', 'delivery has failed', 'failure notice'] as $needle) {
                if (str_contains($subject, $needle)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** An out-of-office or other autoresponder (RFC 3834 + the common X- headers). */
    private static function isAutoReply(array $mail): bool
    {
        $auto = (string) ($mail['auto_submitted'] ?? '');
        // 'no' explicitly means "a human sent this".
        if ($auto !== '' && $auto !== 'no') {
            return true;
        }

        if (trim((string) ($mail['x_autoreply'] ?? '')) !== '') {
            return true;
        }

        return in_array((string) ($mail['precedence'] ?? ''), ['auto_reply', 'auto-reply'], true);
    }

    /** A newsletter, notification or mailing list. */
    private static function isBulk(array $mail): bool
    {
        if (trim((string) ($mail['list_id'] ?? '')) !== '') {
            return true;
        }
        if (trim((string) ($mail['list_unsub'] ?? '')) !== '') {
            return true;
        }
        if (in_array((string) ($mail['precedence'] ?? ''), ['bulk', 'list', 'junk'], true)) {
            return true;
        }

        // no-reply@ is the sender telling us plainly that answering is pointless.
        $local = strtok((string) ($mail['from_email'] ?? ''), '@') ?: '';

        return in_array(str_replace(['-', '.', '_'], '', $local), ['noreply', 'donotreply'], true);
    }
}
