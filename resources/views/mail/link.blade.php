<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:24px;background:#07090d;font-family:Arial,Helvetica,sans-serif;color:#d3d9e2">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center">
    <table role="presentation" width="100%" style="max-width:520px;background:#11161f;border:1px solid #1d2531;border-radius:16px" cellpadding="0" cellspacing="0">
        <tr><td style="padding:28px">
            <div style="font-size:13px;letter-spacing:2px;text-transform:uppercase;color:#c4f03c;font-weight:bold">{{ config('app.name') }}</div>
            <h1 style="margin:12px 0 0;font-size:22px;color:#eef1f5">{{ $mailSubject }}</h1>
            <p style="margin:16px 0 0;font-size:15px;line-height:1.6">{{ $intro }}</p>
            @if ($actionUrl)
                <p style="margin:24px 0"><a href="{{ $actionUrl }}" style="display:inline-block;background:#c4f03c;color:#07090d;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:12px">{{ $actionText }}</a></p>
                <p style="margin:0;font-size:12px;color:#8b95a7;word-break:break-all">{{ $actionUrl }}</p>
            @endif
            @if ($outro)
                <p style="margin:20px 0 0;font-size:13px;color:#8b95a7">{{ $outro }}</p>
            @endif
        </td></tr>
    </table>
</td></tr></table>
</body>
</html>
