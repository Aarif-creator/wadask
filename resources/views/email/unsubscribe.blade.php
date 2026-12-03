<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ ($mode ?? 'unsubscribed') === 'resubscribed' ? __('Re-subscribed') : __('Unsubscribed') }} · {{ $appName }}</title>
    <style>
        body { margin:0; font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif; background:#f4f5f7; color:#1f2937; }
        .card { max-width:460px; margin:12vh auto 0; background:#fff; border:1px solid #e6e8eb; border-radius:14px; padding:36px 32px; text-align:center; }
        .mark { width:48px; height:48px; border-radius:50%; background:#e7f6ee; color:#128C7E; display:grid; place-items:center; margin:0 auto 18px; }
        h1 { font-size:20px; margin:0 0 8px; }
        p { font-size:14px; line-height:1.6; color:#4b5563; margin:0; }
        .muted { color:#9ca3af; font-size:12px; margin-top:16px; }
        .resub { display:inline-block; margin-top:20px; font-size:13px; color:#128C7E; text-decoration:underline; }
    </style>
</head>
<body>
    <div class="card">
        <div class="mark">
            <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l4 4 10-10"/></svg>
        </div>

        @if (($mode ?? 'unsubscribed') === 'resubscribed')
            <h1>{{ __('You are subscribed again') }}</h1>
            <p>{{ __('You will receive emails from :app once more.', ['app' => $appName]) }}
                @if ($email) <br><span class="muted">{{ $email }}</span> @endif
            </p>
        @else
            <h1>{{ __('You have been unsubscribed') }}</h1>
            <p>{{ __('You will no longer receive marketing emails from :app.', ['app' => $appName]) }}
                @if ($email) <br><span class="muted">{{ $email }}</span> @endif
            </p>
            <p class="muted">{{ __('You will still receive essential account emails such as password resets.') }}</p>
            @if (!empty($resubscribeUrl))
                <a href="{{ $resubscribeUrl }}" class="resub">{{ __('Unsubscribed by mistake? Re-subscribe') }}</a>
            @endif
        @endif
    </div>
</body>
</html>
