<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $appName }}</title>
</head>
<body style="margin:0; padding:0; background:#f4f5f7; -webkit-font-smoothing:antialiased;">
    <div style="display:none; max-height:0; overflow:hidden; opacity:0;">{{ \Illuminate\Support\Str::limit(strip_tags($bodyHtml), 120) }}</div>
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
                            {{-- Admin-authored HTML, already personalized by the batch job. --}}
                            {!! $bodyHtml !!}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 28px; border-top:1px solid #eef0f2; font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif; font-size:11.5px; line-height:1.6; color:#9ca3af;">
                            {{ __('You are receiving this because you have an account with :app.', ['app' => $appName]) }}<br>
                            <a href="{{ $unsubscribeUrl }}" style="color:#6b7280; text-decoration:underline;">{{ __('Unsubscribe from these emails') }}</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
