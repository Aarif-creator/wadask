{{--
 OAuth popup result. Posts the outcome back to the connect modal (the opener)
 and closes itself. Rendered by EmailConnectController@oauthCallback.
--}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $ok ? __('Connected') : __('Sign-in failed') }}</title>
</head>
<body style="margin:0;font-family:system-ui,-apple-system,'Segoe UI',sans-serif;background:#F7F6F2;color:#0B1F1C;display:flex;align-items:center;justify-content:center;min-height:100vh">
    <div style="text-align:center;padding:40px 28px;max-width:420px">
        <div style="width:48px;height:48px;border-radius:999px;margin:0 auto 16px;display:grid;place-items:center;background:{{ $ok ? '#DCFCE7' : '#FEE2E2' }};color:{{ $ok ? '#15803D' : '#B91C1C' }};font-size:22px">
            {{ $ok ? '✓' : '!' }}
        </div>
        <p style="font-size:15px;font-weight:600;margin:0 0 6px">{{ $ok ? __('Mailbox connected') : __('Could not connect') }}</p>
        <p style="font-size:13px;color:#4B5563;margin:0 0 14px;line-height:1.5">{{ $message }}</p>
        <p style="font-size:12px;color:#9CA3AF;margin:0">{{ __('You can close this window.') }}</p>
    </div>
    <script>
    (function () {
        try {
            if (window.opener) {
                window.opener.postMessage({
                    type: 'wadesk:device-connected',
                    channel: 'email',
                    ok: @json($ok),
                    message: @json($message)
                }, window.location.origin);
            }
        } catch (e) {}
        setTimeout(function () { try { window.close(); } catch (e) {} }, @json($ok ? 800 : 2600));
    })();
    </script>
</body>
</html>
