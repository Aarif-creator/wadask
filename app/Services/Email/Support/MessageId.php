<?php

namespace App\Services\Email\Support;

/**
 * RFC 5322 Message-ID handling — normalise, hash, and mint.
 *
 * Everything about email threading and deduplication hangs off this one value,
 * and it arrives in inconsistent shapes: with or without angle brackets, with
 * surrounding whitespace, in mixed case, and occasionally folded across lines by
 * a sending MTA. Comparing two of them without normalising first is how a reply
 * fails to thread onto a message we demonstrably already have.
 */
class MessageId
{
    /**
     * Strip angle brackets, folding whitespace and case. The domain half is
     * case-insensitive per RFC 5322 and the local half is technically
     * case-sensitive — but no real MTA varies it, and treating the whole id
     * case-insensitively costs nothing while catching providers that re-case it.
     */
    public static function normalise(string $raw): string
    {
        // Unfold first: a header split across lines arrives with CRLF + WSP.
        $v = preg_replace('/\r?\n[ \t]+/', ' ', trim($raw)) ?? $raw;
        $v = trim($v);
        $v = ltrim($v, '<');
        $v = rtrim($v, '>');

        return strtolower(trim($v));
    }

    /**
     * The fixed-width key stored in email_message_ids.message_hash. Hashed
     * rather than stored raw because RFC 5322 allows 998 octets and any
     * printable character; a varchar index would overflow or collide on a prefix.
     */
    public static function hash(string $raw): string
    {
        return hash('sha256', self::normalise($raw));
    }

    /**
     * Every id referenced by an inbound message's threading headers, newest
     * intent first. In-Reply-To is the DIRECT parent and References is the
     * ancestry chain, so In-Reply-To is checked first and the chain is walked
     * from the end backwards.
     *
     * @return array<int, string> normalised ids, de-duplicated
     */
    public static function parents(?string $inReplyTo, ?string $references): array
    {
        $out = [];

        foreach (self::extract((string) $inReplyTo) as $id) {
            $out[] = $id;
        }

        // References is oldest-first; the closest ancestor is at the end.
        foreach (array_reverse(self::extract((string) $references)) as $id) {
            $out[] = $id;
        }

        return array_values(array_unique(array_filter($out)));
    }

    /**
     * Pull every <id> out of a raw header value. Falls back to treating the
     * whole value as one id when it carries no angle brackets — some senders omit
     * them, and dropping those breaks threading for exactly the clients least
     * likely to be tested against.
     *
     * @return array<int, string>
     */
    public static function extract(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return [];
        }

        if (preg_match_all('/<([^<>]+)>/', $raw, $m)) {
            return array_map([self::class, 'normalise'], $m[1]);
        }

        $parts = preg_split('/\s+/', $raw) ?: [];

        return array_values(array_filter(array_map([self::class, 'normalise'], $parts)));
    }

    /**
     * Mint an id for an outbound message.
     *
     * We mint our own rather than reading Symfony's, because Symfony generates
     * the Message-ID inside getPreparedHeaders() on a CLONE of the header bag and
     * Mailer::send() returns void, so the id never appears on the object we hold
     * and reading it back after send() yields null every time. Message.php only
     * generates one when the header is ABSENT, so stamping our own before send
     * means ours is the id on the wire AND the id we can store — which is what an
     * inbound reply's In-Reply-To is matched against.
     */
    public static function mint(string $domain): string
    {
        $domain = trim($domain);

        if ($domain === '' || ! preg_match('/^[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/', $domain)) {
            $domain = 'localhost.localdomain';
        }

        return bin2hex(random_bytes(16)) . '@' . strtolower($domain);
    }

    /** The domain half of an address, for minting ids that look like they belong. */
    public static function domainOf(string $address): string
    {
        $at = strrpos($address, '@');

        return $at === false ? '' : substr($address, $at + 1);
    }
}
