<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Verify your email · Roost</title></head>
<body style="background:#eee6d6;color:#29251d;font-family:Arial,sans-serif;padding:24px;line-height:1.7">
    <div style="max-width:560px;margin:auto;background:#fffaf2;padding:32px;border:1px solid #d3c8b6;border-radius:16px">
        <p style="color:#35422d;font-size:24px;font-weight:bold">roost</p>
        <h1 style="font-family:Georgia,serif">A good place to begin.</h1>
        <p>Verify your email before completing your Roost registration.</p>
        <p>Enter this six-digit code on the Roost registration page:</p>
        <p style="font-size:32px;font-weight:bold;letter-spacing:6px">{{ $verificationCode }}</p>
        <p>This single-use code expires in {{ $expiresInMinutes }} minutes. Do not share it.</p>
        <p>If you did not request this email, ignore it. No account has been created.</p>
    </div>
</body>
</html>
