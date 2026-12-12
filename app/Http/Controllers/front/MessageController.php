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

        // the footer asks for json, so the answer can be shown where the box is
        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Thanks, you are on the list.',
            ]);
        }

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

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Thanks, your message is with us. We will get back to you.',
            ]);
        }

        return back();
    }

    public function enroll(Request $request)
    {

        $data = $request->validate([
            'name' => 'nullable|string|max:191',
            'email' => 'required|email|max:191',
            'speciality' => 'nullable|string|max:191',
            'course_id' => 'required|exists:courses,id',
        ], [], [
            'course_id' => 'course',
        ]);


        // validate() only returns the keys that were present, and both of these
        // are nullable, so a post that leaves them out has no such keys at all.
        $name = $data['name'] ?? null;
        $speciality = $data['speciality'] ?? null;

        // An archived course is off the public site and takes no new requests,
        // so a page left open in a browser cannot put one in.
        $course = Course::find($data['course_id']);

        if ($course === null || $course->isArchived()) {
            return $this->refuse($request, 'That course is no longer open for enrolment. Please pick another one.');
        }

        $old_student = Student::select('id', 'archived_at')->where('email', $data['email'])->first();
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
            // An archived student is one the academy has closed. Enrolling the
            // same email again would put them back in the queue, so the visitor
            // is asked to contact the academy instead.
            if ($old_student->archived_at !== null) {
                return $this->refuse($request, 'That email belongs to a student account the academy has closed. Please contact the academy if you would like to enrol again.');
            }

            $student_id = $old_student->id;

            if ($name !== null) {
                $old_student->update(['name' => $name]);
            }

            if ($speciality !== null) {
                $old_student->update(['speciality' => $speciality]);
            }
        }


        // One row per student per course. Asking twice used to insert a second
        // pending row, which counted twice on the dashboard and listed the same
        // course twice on the student's own page.
        $status = DB::table('course_student')
            ->where('student_id', $student_id)
            ->where('course_id', $data['course_id'])
            ->value('status');

        if ($status !== null) {
            return $this->refuse($request, $this->alreadyAsked($status, $course));
        }

        DB::table('course_student')->insert([
            'course_id' => $data['course_id'],
            'student_id' => $student_id,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        $student = Student::find($student_id);

        Mail::to($student->email)->send(new EnrollmentSubmitted($student, $course));

        // Each admin gets their own copy, so nobody sees the other addresses.
        foreach (Admin::pluck('email') as $admin_email) {
            Mail::to($admin_email)->send(new NewEnrollmentRequest($student, $course));
        }

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Your request is in. We emailed you a copy, and the academy will answer it.',
            ]);
        }

        return back();
    }

    /**
     * Turn a visitor away with a message the enrol form knows how to show,
     * whether it posted with the script or without it.
     */
    private function refuse(Request $request, string $message)
    {
        // The enrol form answers without a reload, so the refusal has to come
        // back as the field errors the script already knows how to show, not as
        // a redirect it cannot read.
        if ($request->wantsJson()) {
            return response()->json([
                'ok' => false,
                'message' => $message,
                'errors' => ['enrollment' => [$message]],
            ], 422);
        }

        return back()->withErrors(['enrollment' => $message]);
    }

    /**
     * What to tell a visitor who already has a row for this course.
     */
    private function alreadyAsked($status, $course)
    {
        $name = $course === null ? 'this course' : $course->name;

        if ($status === 'approve') {
            return 'You are already enrolled in '.$name.'.';
        }

        if ($status === 'reject') {
            return 'Your earlier request for '.$name.' was not approved. Please contact the academy if you would like to ask again.';
        }

        return 'You already asked for '.$name.'. We will email you as soon as there is an answer.';
    }
}
