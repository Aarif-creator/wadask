<?php

namespace App\Services\Email\OAuth;

use App\Models\EmailAccount;

/**
 * An identity provider that can hand us a bearer token for IMAP/SMTP XOAUTH2.
 *
 * Implementations are registered with TokenResolver under the same key stored in
 * email_accounts.oauth_provider ('google', 'microsoft'), so a mailbox is always
 * routed to the provider that actually issued its tokens.
 */
interface XOAuth2Provider
{
    /** The value stored in oauth_provider — 'google', 'microsoft'. */
    public function key(): string;

    /**
     * A valid access token for this mailbox, refreshing if it has expired.
     * Returns null when the mailbox must be reconnected by a human. MUST NOT
     * throw: it runs on both the poll path and the reply path.
     */
    public function accessTokenFor(EmailAccount $box): ?string;
}
