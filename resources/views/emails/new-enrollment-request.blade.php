<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>New enrollment request</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; font-size: 15px; color: #222; line-height: 1.5;">
<p>A new enrollment request came in.</p>

<ul>
    <li>Student: {{$student->name}}</li>
    <li>Email: {{$student->email}}</li>
    @if($student->speciality)
        <li>Speciality: {{$student->speciality}}</li>
    @endif
    <li>Course: {{$course->name}}</li>
    <li>Course fee: {{$course->formatted_price}}</li>
</ul>

<p>Approve or reject it from the student page in the dashboard.</p>
</body>
</html>
