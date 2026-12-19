{{-- Email apps ignore stylesheets, so the Roost colours are set inline. --}}
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>{{ $title }}</title></head>
<body style="margin:0;padding:24px;background:#eee6d6;color:#29251d;font-family:'Instrument Sans',Arial,sans-serif;font-size:16px;line-height:1.6;">
    <div style="max-width:560px;margin:0 auto;padding:28px;border:1px solid #d3c8b6;border-radius:15px;background:#f5eddf;">
        <p style="margin:0 0 18px;color:#35422d;font-family:'Source Serif 4',Georgia,serif;font-size:24px;">roost</p>
        <h1 style="margin:0 0 14px;font-family:'Source Serif 4',Georgia,serif;font-size:27px;font-weight:400;line-height:1.2;">{{ $title }}</h1>
        <p style="margin:0 0 18px;">Hello {{ $guestName }},<br>{{ $intro }}</p>
        <table role="presentation" style="width:100%;border-collapse:collapse;">
            @foreach ($facts as $label => $value)
                <tr>
                    <td style="padding:8px 12px 8px 0;border-top:1px solid #d3c8b6;color:#443b2f;vertical-align:top;">{{ $label }}</td>
                    <td style="padding:8px 0;border-top:1px solid #d3c8b6;font-weight:700;text-align:right;">{{ $value }}</td>
                </tr>
            @endforeach
        </table>
        @foreach ($sections as $heading => $text)
            <h2 style="margin:22px 0 6px;font-family:'Source Serif 4',Georgia,serif;font-size:20px;font-weight:400;">{{ $heading }}</h2>
            <p style="margin:0;">{!! nl2br(e($text)) !!}</p>
        @endforeach
        <p style="margin:26px 0 0;"><a href="{{ $url }}" style="display:inline-block;padding:12px 18px;border-radius:14px;background:#35422d;color:#f5eddf;font-weight:700;text-decoration:none;">View your check-in details</a></p>
    </div>
</body>
</html>
