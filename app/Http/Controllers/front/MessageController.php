<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Mail\EnrollmentSubmitted;
use App\Support\FormFillTime;
use App\Mail\NewEnrollmentRequest;
use App\Models\Admin;
use App\Models\Course;
use App\Models\Message;
use App\Models\Newsletter;
use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
class MessageController extends Controller
{
    /**
     * The field that only a script fills in. It is hidden in the markup.
     */
    private const HONEYPOT_FIELD = 'website';

    public function newsletter(Request $request)
    {

        $data = $request->validate([
            'email' => 'required|email|max:191'
        ]);

        // One row per address. The same address typed with a capital letter is
        // the same subscriber, so it is stored in lower case, and the unique
        // index on the column keeps a second box from adding it twice.
        $email = Str::lower(trim($data['email']));

        try {
            $subscription = Newsletter::firstOrCreate(['email' => $email]);
            $message = $subscription->wasRecentlyCreated
                ? __('messages.front.newsletter_thanks')
                : __('messages.front.newsletter_already');
        } catch (QueryException $e) {
            // Another box answered at the same moment: the unique index kept
            // one row, and this visitor is told the same thing as any repeat.
            $message = __('messages.front.newsletter_already');
        }

        // the footer asks for json, so the answer can be shown where the box is
        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
            ]);
        }

        return back()->with('status', $message);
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
                'message' => __('messages.front.contact_thanks'),
            ]);
        }

        return back();
    }

    public function enroll(Request $request)
    {
        // The page handed out a sealed timestamp when it was rendered. A script
        // that never loaded the page has none, and one that did not wait for a
        // person to type sends it back too soon. Neither reaches the database.
        $verdict = FormFillTime::verdict($request->input(FormFillTime::FIELD));

        if ($verdict !== 'ok') {
            return $this->refuseForm($request, $verdict);
        }

        // A field no visitor can see and no browser fills in. A script that
        // fills it is answered as though it worked, so it learns nothing, and
        // nothing is written.
        if ($request->filled(self::HONEYPOT_FIELD)) {
            Log::info('Enrolment form honeypot was filled, so nothing was saved.', ['ip' => $request->ip()]);

            return $this->enrolled($request, true);
        }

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

        // An archived course is off the public site and takes no new requests,
        // so a page left open in a browser cannot put one in.
        $course = Course::find($data['course_id']);

        if ($course === null || $course->isArchived()) {
            return $this->refuse($request, 'That course is no longer open for enrolment. Please pick another one.');
        }

        // The address links the request to a row and never rewrites one. This
        // form is open to anyone, so it used to change the name and the
        // speciality of whoever already owned the address: knowing an email was
        // enough to edit that student's record.
        $student = Student::where('email', $data['email'])->first();

        // An archived student is one the academy has closed. Enrolling the same
        // email again would put them back in the queue, so the visitor is asked
        // to contact the academy instead.
        if ($student !== null && $student->isArchived()) {
            return $this->refuse($request, 'That email belongs to a student account the academy has closed. Please contact the academy if you would like to enrol again.');
        }

        if ($student === null) {
            // students.name is NOT NULL, so a new student needs something in it
            // even when the post left it out. The part of the email before the
            // @ keeps the enrolment and stays recognisable in the dashboard.
            $student = Student::create([
                'name' => $name ?? Str::before($data['email'], '@'),
                'email' => $data['email'],
                'speciality' => $speciality,
            ]);
        }

        $student_id = $student->id;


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

        // The row is saved, so the request stands. Mail goes out afterwards and
        // a mail server that is down must not turn a saved request into an
        // error page: the student would think it failed, ask again, and be told
        // they had already asked. Each message is written in the language of
        // the person receiving it.
        $copy_sent = true;

        try {
            Mail::to($student->email)
                ->locale($student->locale ?: config('app.locale'))
                ->send(new EnrollmentSubmitted($student, $course));
        } catch (\Throwable $e) {
            $copy_sent = false;
            Log::error('Enrolment request saved, but the student copy did not go out', [
                'student_id' => $student->id,
                'course_id' => $course->id,
                'error' => $e->getMessage(),
            ]);
        }

        // Each admin gets their own copy, so nobody sees the other addresses.
        // One address failing does not stop the rest.
        foreach (Admin::query()->get(['email', 'locale']) as $admin) {
            try {
                Mail::to($admin->email)
                    ->locale($admin->locale ?: config('app.locale'))
                    ->send(new NewEnrollmentRequest($student, $course));
            } catch (\Throwable $e) {
                Log::error('Enrolment request saved, but an admin copy did not go out', [
                    'course_id' => $course->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $this->enrolled($request, $copy_sent);
    }

    /**
     * The answer to a request that has been saved, whether or not its copy
     * could be emailed.
     */
    private function enrolled(Request $request, bool $copy_sent)
    {
        $message = $copy_sent
            ? __('messages.front.enroll_thanks')
            : __('messages.front.enroll_thanks_no_copy');

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
            ]);
        }

        return back()->with('status', $message);
    }

    /**
     * The answer to a form that came back without a usable timestamp, or too
     * soon after the page was rendered.
     */
    private function refuseForm(Request $request, string $verdict)
    {
        $message = $verdict === 'too_fast'
            ? 'That was too quick. Please send the form again.'
            : 'This form is out of date. Please reload the page and send it again.';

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
        $name = $course === null ? __('messages.front.this_course') : $course->name;

        if ($status === 'approve') {
            return __('messages.front.already_enrolled', ['course' => $name]);
        }

        if ($status === 'reject') {
            return __('messages.front.already_rejected', ['course' => $name]);
        }

        return __('messages.front.already_pending', ['course' => $name]);
    }
}
