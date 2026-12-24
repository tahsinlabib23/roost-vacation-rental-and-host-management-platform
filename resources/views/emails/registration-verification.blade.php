<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Verify your email · Roost</title></head>
<body style="background:#eee6d6;color:#29251d;font-family:Arial,sans-serif;padding:24px;line-height:1.7">
    <div style="max-width:560px;margin:auto;background:#fffaf2;padding:32px;border:1px solid #d3c8b6;border-radius:16px">
        <p style="color:#35422d;font-size:24px;font-weight:bold">roost</p>
        <h1 style="font-family:Georgia,serif">A good place to begin.</h1>
        <p>Verify your email before completing your Roost registration.</p>
        <p><a href="{{ $verificationUrl }}" style="display:inline-block;padding:12px 24px;background:#35422d;color:#ffffff;border-radius:24px">Verify email</a></p>
        <p>This single-use link expires in {{ $expiresInMinutes }} minutes. Finish registration before it expires.</p>
        <p>If you did not request this email, you can ignore it. No account has been created.</p>
        <p>If the button does not work, copy this link into your browser:</p>
        <p style="overflow-wrap:anywhere">{{ $verificationUrl }}</p>
    </div>
</body>
</html>
