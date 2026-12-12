<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Enrollment decision</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; font-size: 15px; color: #222; line-height: 1.5;">
<p>Hello {{$student->name}},</p>

@if($status === 'approve')
    <p>Good news: your enrollment in <strong>{{$course->name}}</strong> is approved.
        We will be in touch with the schedule.</p>
@else
    <p>We are sorry: your request to enroll in <strong>{{$course->name}}</strong> was not approved this time.
        You are welcome to ask about another course.</p>
@endif

<p>Thanks,<br>{{config('mail.from.name')}}</p>
</body>
</html>
