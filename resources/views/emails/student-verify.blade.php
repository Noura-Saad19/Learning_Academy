<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Verify your email address</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; font-size: 15px; color: #222; line-height: 1.5;">
<p>Hello {{$student->name}},</p>

<p>Confirm that this address belongs to you and your student account is ready.</p>

<p>
    <a href="{{$url}}" style="display: inline-block; padding: 10px 18px; background: #ff663b; color: #fff; text-decoration: none;">
        Verify my email address
    </a>
</p>

<p>If the button does not work, copy this link into your browser:</p>
<p style="word-break: break-all;">{{$url}}</p>

<p>The link works for {{intdiv(\App\Mail\StudentVerifyEmail::LINK_LIFETIME_MINUTES, 60)}} hours.
    If it has expired, ask for a new one from the verification page.</p>

<p>If you did not create this account, ignore this email and nothing will happen.</p>

<p>Thanks,<br>{{config('mail.from.name') ?: 'Learning Academy'}}</p>
</body>
</html>
