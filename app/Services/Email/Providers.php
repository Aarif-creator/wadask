<?php

namespace App\Services\Email;

/**
 * The mail providers a workspace can connect, and the settings each one needs.
 *
 * A class rather than an array in a Blade file so the connect form, the
 * server-side validation and the tests all read the SAME hosts. When the
 * catalogue lived only in the view, the form offered presets the controller did
 * not accept.
 *
 * Most of what is here is knowledge that costs an afternoon to rediscover: Apple
 * does not answer on 465, Zoho runs one data centre per region and refuses an
 * account from the wrong one, Proton Bridge speaks STARTTLS on its own ports,
 * and GMX takes an ordinary account password where everyone else wants an app
 * password.
 */
class Providers
{
    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        return [
            [
                'key' => 'gmail', 'label' => 'Gmail (IMAP/SMTP)', 'mark' => 'M',
                'imap' => 'imap.gmail.com', 'imap_port' => 993,
                'smtp' => 'smtp.gmail.com', 'smtp_port' => 465,
                'guide' => __('Turn on 2-Step Verification, then create an app password in your Google Account security settings.'),
                'guide_url' => 'https://myaccount.google.com/apppasswords',
                'note' => __('Gmail needs an app password here (not your normal password).'),
            ],
            [
                'key' => 'exchange', 'label' => 'Exchange / Office', 'mark' => 'E',
                'imap' => '', 'imap_port' => 993,
                'smtp' => '', 'smtp_port' => 587,
                'guide' => __('Your own on-premises Exchange server. Ask your admin for the hostname — usually mail.yourcompany.com, or the address shown in Outlook under Account Settings.'),
                'guide_url' => null,
                'note' => __('For self-hosted Exchange only. Microsoft 365 and personal Outlook.com, Hotmail.com or Live.com addresses cannot use a password.'),
            ],
            [
                'key' => 'yahoo', 'label' => 'Yahoo Mail', 'mark' => 'Y',
                'imap' => 'imap.mail.yahoo.com', 'imap_port' => 993,
                'smtp' => 'smtp.mail.yahoo.com', 'smtp_port' => 465,
                'guide' => __('Account Security → Generate app password.'),
                'guide_url' => 'https://login.yahoo.com/myaccount/security/',
                'note' => __('Yahoo is withdrawing app passwords. If the option is greyed out, this account cannot be connected.'),
            ],
            [
                'key' => 'zoho', 'label' => 'Zoho Mail', 'mark' => 'Z',
                'imap' => 'imap.zoho.com', 'imap_port' => 993,
                'smtp' => 'smtp.zoho.com', 'smtp_port' => 465,
                'guide' => __('Zoho Accounts → Security → App Passwords. IMAP must also be on: Mail Settings → IMAP Access.'),
                'guide_url' => 'https://accounts.zoho.com/home#security/app_password',
                'note' => __('Pick your data centre below — a .in account is refused by the .com host.'),
                'regions' => [
                    'com'    => ['label' => 'Global (.com)', 'imap' => 'imap.zoho.com',     'smtp' => 'smtp.zoho.com'],
                    'in'     => ['label' => 'India (.in)',   'imap' => 'imap.zoho.in',      'smtp' => 'smtp.zoho.in'],
                    'eu'     => ['label' => 'Europe (.eu)',  'imap' => 'imap.zoho.eu',      'smtp' => 'smtp.zoho.eu'],
                    'com.au' => ['label' => 'Australia',     'imap' => 'imap.zoho.com.au',  'smtp' => 'smtp.zoho.com.au'],
                    'jp'     => ['label' => 'Japan (.jp)',   'imap' => 'imap.zoho.jp',      'smtp' => 'smtp.zoho.jp'],
                    'ca'     => ['label' => 'Canada',        'imap' => 'imap.zohocloud.ca', 'smtp' => 'smtp.zohocloud.ca'],
                ],
            ],
            [
                'key' => 'icloud', 'label' => 'iCloud Mail', 'mark' => 'A',
                'imap' => 'imap.mail.me.com', 'imap_port' => 993,
                // 587, deliberately. Apple does not answer on 465 at all.
                'smtp' => 'smtp.mail.me.com', 'smtp_port' => 587,
                'smtp_encryption' => 'starttls',
                'guide' => __('appleid.apple.com → Sign-In and Security → App-Specific Passwords.'),
                'guide_url' => 'https://appleid.apple.com/account/manage',
                'note' => __('Two-factor must be on first, and sign in with your @icloud.com address — not the Apple ID, if they differ.'),
            ],
            [
                'key' => 'aol', 'label' => 'AOL Mail', 'mark' => 'A',
                'imap' => 'imap.aol.com', 'imap_port' => 993,
                'smtp' => 'smtp.aol.com', 'smtp_port' => 465,
                'guide' => __('AOL Account Security → Generate app password.'),
                'guide_url' => 'https://login.aol.com/account/security',
                'note' => __('AOL runs on Yahoo. Also covers @aim.com, @love.com and @games.com.'),
            ],
            [
                'key' => 'proton', 'label' => 'ProtonMail Bridge', 'mark' => 'P',
                'imap' => '127.0.0.1', 'imap_port' => 1143,
                'smtp' => '127.0.0.1', 'smtp_port' => 1025,
                'imap_encryption' => 'starttls',
                'smtp_encryption' => 'starttls',
                'verify_tls' => false,
                'guide' => __('Open Proton Mail Bridge and copy the username and password it shows for this mailbox — they are Bridge\'s own, not your Proton password.'),
                'guide_url' => 'https://proton.me/mail/bridge',
                'note' => __('Bridge must be installed AND RUNNING on this server, not your laptop — it serves mail on 127.0.0.1. Needs a paid Proton plan.'),
            ],
            [
                'key' => 'fastmail', 'label' => 'Fastmail', 'mark' => 'F',
                'imap' => 'imap.fastmail.com', 'imap_port' => 993,
                'smtp' => 'smtp.fastmail.com', 'smtp_port' => 465,
                'guide' => __('Settings → Privacy & Security → Integrations → App Passwords.'),
                'guide_url' => 'https://app.fastmail.com/settings/security/apppasswords',
                'note' => __('Also covers @fastmail.fm, @sent.com and custom domains on Fastmail. Paid account required.'),
            ],
            [
                'key' => 'gmx', 'label' => 'GMX Mail', 'mark' => 'G',
                'imap' => 'imap.gmx.com', 'imap_port' => 993,
                'smtp' => 'mail.gmx.com', 'smtp_port' => 465,
                'guide' => __('Turn IMAP on first: Settings → POP3 & IMAP → Enable. Then use your account password, or an app password if you have 2FA.'),
                'guide_url' => 'https://www.gmx.com/mail/settings/',
                'note' => __('Also covers @gmx.de, @gmx.net, @gmx.at, @gmx.ch and @gmx.co.uk — all on these same servers.'),
                'accepts_account_password' => true,
            ],
            [
                'key' => 'yandex', 'label' => 'Yandex Mail', 'mark' => 'Y',
                'imap' => 'imap.yandex.com', 'imap_port' => 993,
                'smtp' => 'smtp.yandex.com', 'smtp_port' => 465,
                'guide' => __('Turn IMAP on first: Settings → Email clients. Then Yandex ID → Security → App passwords.'),
                'guide_url' => 'https://id.yandex.com/security/app-passwords',
                'note' => __('Covers @yandex.com, @yandex.ru, @ya.ru and Yandex 360 custom domains.'),
            ],
            [
                'key' => 'mailru', 'label' => 'Mail.ru', 'mark' => '@',
                'imap' => 'imap.mail.ru', 'imap_port' => 993,
                'smtp' => 'smtp.mail.ru', 'smtp_port' => 465,
                'guide' => __('Settings → Security → Passwords for external applications.'),
                'guide_url' => 'https://account.mail.ru/user/2-step-auth/passwords/',
                'note' => __('Covers @mail.ru, @inbox.ru, @bk.ru and @list.ru.'),
            ],
            [
                'key' => 'other', 'label' => 'Custom IMAP/SMTP', 'mark' => '@',
                'imap' => '', 'imap_port' => 993,
                'smtp' => '', 'smtp_port' => 465,
                'guide' => __('Any mailbox that speaks IMAP and SMTP — enter its own server details.'),
                'guide_url' => null,
                'note' => __('If the login name differs from the address (cPanel mailboxes, SES and SendGrid relays), set it under Advanced.'),
            ],
        ];
    }

    /** @return array<string, array<string, mixed>> */
    public static function keyed(): array
    {
        $out = [];
        foreach (self::all() as $p) {
            $out[$p['key']] = $p;
        }

        return $out;
    }

    /** @return array<int, string> */
    public static function keys(): array
    {
        return array_column(self::all(), 'key');
    }

    public static function find(string $key): ?array
    {
        return self::keyed()[$key] ?? null;
    }

    /**
     * The connection defaults for a provider, ready to merge into a mailbox.
     * Empty hosts (Exchange, Custom) are returned as empty strings rather than
     * omitted, so the caller can tell "this provider has no preset" apart from
     * "this provider was not found".
     *
     * @return array<string, mixed>
     */
    public static function defaultsFor(string $key, ?string $region = null): array
    {
        $p = self::find($key);

        if ($p === null) {
            return [];
        }

        $imapHost = (string) $p['imap'];
        $smtpHost = (string) $p['smtp'];

        if ($region !== null && isset($p['regions'][$region])) {
            $imapHost = $p['regions'][$region]['imap'];
            $smtpHost = $p['regions'][$region]['smtp'];
        }

        return [
            'provider'        => $key,
            'imap_host'       => $imapHost,
            'imap_port'       => (int) $p['imap_port'],
            'imap_encryption' => (string) ($p['imap_encryption'] ?? 'ssl'),
            'smtp_host'       => $smtpHost,
            'smtp_port'       => (int) $p['smtp_port'],
            'smtp_encryption' => (string) ($p['smtp_encryption'] ?? 'ssl'),
            'verify_tls'      => (bool) ($p['verify_tls'] ?? true),
        ];
    }
}
