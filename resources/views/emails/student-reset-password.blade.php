<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Set a new password</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; font-size: 15px; color: #222; line-height: 1.5;">
<p>Hello {{$student->name}},</p>

<p>Someone asked to set a new password for the student account on this address. If that was you, choose one below.</p>

<p>
    <a href="{{$url}}" style="display: inline-block; padding: 10px 18px; background: #ff663b; color: #fff; text-decoration: none;">
        Set a new password
    </a>
</p>

<p>If the button does not work, copy this link into your browser:</p>
<p style="word-break: break-all;">{{$url}}</p>

<p>The link works once, and for {{intdiv(\App\Mail\StudentResetPassword::LINK_LIFETIME_MINUTES, 60)}} hour.
    If it has expired, ask for another one from the login page.</p>

<p>If this was not you, ignore this email: your password stays as it is.</p>

<p>Thanks,<br>{{config('mail.from.name') ?: 'Learning Academy'}}</p>
</body>
</html>
