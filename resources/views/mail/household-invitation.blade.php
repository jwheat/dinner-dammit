<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>You're invited</title>
</head>
<body style="margin:0;padding:32px 16px;background:#F8F5ED;font-family:ui-sans-serif,system-ui,-apple-system,'Segoe UI',sans-serif;color:#29372E;">
    <div style="max-width:520px;margin:0 auto;background:#FFFFFF;border:1px solid #E8DFD0;border-radius:16px;padding:32px;">
        <p style="margin:0 0 4px;font-size:14px;letter-spacing:0.08em;text-transform:uppercase;color:#52664B;">What the Hell's for Dinner?</p>

        <h1 style="margin:0 0 16px;font-size:26px;line-height:1.25;color:#29372E;">
            You're invited to {{ $household->name }}.
        </h1>

        <p style="margin:0 0 16px;font-size:16px;line-height:1.5;">
            Someone wants a second opinion on dinner. Possibly a third. Accept below and bring your appetite.
        </p>

        <p style="margin:0 0 24px;">
            <a href="{{ $acceptUrl }}"
               style="display:inline-block;background:#A64B35;color:#FFFFFF;text-decoration:none;font-weight:600;padding:12px 20px;border-radius:10px;">
                Accept invitation
            </a>
        </p>

        <p style="margin:0 0 8px;font-size:14px;line-height:1.5;color:#52664B;">
            This link works once and expires {{ $expiresAt->toFormattedDateString() }}.
        </p>

        <p style="margin:0;font-size:14px;line-height:1.5;color:#52664B;">
            If the button doesn't work, copy this address into your browser:<br>
            <span style="word-break:break-all;color:#29372E;">{{ $acceptUrl }}</span>
        </p>

        <p style="margin:24px 0 0;font-size:14px;color:#788B70;">Dinner. Figured out.</p>
    </div>
</body>
</html>
