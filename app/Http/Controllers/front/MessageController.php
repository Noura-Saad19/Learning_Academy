<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Mail\EnrollmentSubmitted;
use App\Mail\NewEnrollmentRequest;
use App\Models\Admin;
use App\Models\Course;
use App\Models\Message;
use App\Models\Newsletter;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
class MessageController extends Controller
{

    public function newsletter(Request $request)
    {

        $data = $request->validate([
            'email' => 'required|email|max:191'
        ]);

        Newsletter::create($data);

        return back();
    }

    public function contact(Request $request)
    {

        $data = $request->validate([
            'name' => 'required|string|max:191',
            'email' => 'required|email|max:191',
            'subject' => 'nullable|string|max:191',
            'message' => 'required|string|max:10000',
        ]);

        Message::create($data);

        return back();
    }

    public function enroll(Request $request)
    {

        $data = $request->validate([
            'name' => 'nullable|string|max:191',
            'email' => 'required|email|max:191',
            'speciality' => 'nullable|string|max:191',
            'course_id' => 'required|exists:courses,id',
        ]);


        // validate() only returns the keys that were present, and both of these
        // are nullable, so a post that leaves them out has no such keys at all.
        $name = $data['name'] ?? null;
        $speciality = $data['speciality'] ?? null;

        $old_student = Student::select('id')->where('email', $data['email'])->first();
        if ($old_student == null) {
            // students.name is NOT NULL, so a new student needs something in it
            // even when the post left it out. The part of the email before the
            // @ keeps the enrolment and stays recognisable in the dashboard.
            $student = Student::create([
                'name' => $name ?? Str::before($data['email'], '@'),
                'email' => $data['email'],
                'speciality' => $speciality,
            ]);
            $student_id = $student->id;

        } else {
            $student_id = $old_student->id;

            if ($name !== null) {
                $old_student->update(['name' => $name]);
            }

            if ($speciality !== null) {
                $old_student->update(['speciality' => $speciality]);
            }
        }


        DB::table('course_student')->insert([
            'course_id' => $data['course_id'],
            'student_id' => $student_id,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $student = Student::find($student_id);
        $course = Course::find($data['course_id']);

        Mail::to($student->email)->send(new EnrollmentSubmitted($student, $course));

        // Each admin gets their own copy, so nobody sees the other addresses.
        foreach (Admin::pluck('email') as $admin_email) {
            Mail::to($admin_email)->send(new NewEnrollmentRequest($student, $course));
        }

        return back();
    }
}
