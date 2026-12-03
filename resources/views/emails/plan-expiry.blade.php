<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $appName }}</title>
</head>
<body style="margin:0; padding:0; background:#f4f5f7; -webkit-font-smoothing:antialiased;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f7; padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px; width:100%; background:#ffffff; border-radius:12px; overflow:hidden; border:1px solid #e6e8eb;">
                    <tr>
                        <td style="padding:20px 28px; border-bottom:1px solid #eef0f2;">
                            <span style="font-family:Georgia,'Times New Roman',serif; font-size:18px; color:#111827; font-weight:600;">{{ $appName }}</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px; font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif; font-size:15px; line-height:1.6; color:#1f2937;">
                            {{-- Admin-authored reminder body, already personalized. --}}
                            {!! $bodyHtml !!}
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px 0 4px;">
                                <tr>
                                    <td style="border-radius:999px; background:#128C7E;">
                                        <a href="{{ $renewUrl }}" style="display:inline-block; padding:11px 26px; font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif; font-size:14px; font-weight:600; color:#ffffff; text-decoration:none; border-radius:999px;">{{ __('Renew / Subscribe') }}</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px; border-top:1px solid #eef0f2; font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif; font-size:11.5px; line-height:1.6; color:#9ca3af;">
                            {{ __('This is an account notice about your :app subscription.', ['app' => $appName]) }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
