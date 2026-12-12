<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Enrollment request received</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; font-size: 15px; color: #222; line-height: 1.5;">
<p>Hello {{$student->name}},</p>

<p>We received your request to enroll in <strong>{{$course->name}}</strong>.</p>

<p>Our team answers requests by hand, so you will get another email as soon as there is an answer.
    You can also follow the request from your account.</p>

<p>Course fee: {{$course->formatted_price}}</p>

<p>Thanks,<br>{{config('mail.from.name')}}</p>
</body>
</html>
