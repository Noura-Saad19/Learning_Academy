<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SendMailRequest;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use App\Services\AnnounceToRoster;
use Illuminate\Http\Request;

/**
 * The academy writing to one person or to a class.
 *
 * The trainer already had this for their own course. The admin has it now for
 * the same three kinds of reader, and it is the same path: the same request
 * rules, the same mailable, the same per-reader sending with a count of who was
 * reached and who was not. Nothing here is a second mailer.
 */
class MailController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Student::class);

        return view('admin.mail.index', [
            'audience' => in_array($request->query('audience'), ['student', 'course', 'trainer'], true)
                ? $request->query('audience')
                : 'student',
            'students' => Student::orderBy('name')->get(['id', 'name', 'email']),
            'courses' => Course::orderBy('name')->get(['id', 'name', 'name_ar']),
            'trainers' => Trainer::orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function send(SendMailRequest $request, AnnounceToRoster $messages)
    {
        $data = $request->validated();

        $course = null;
        $readers = collect();

        if ($data['audience'] === 'course') {
            $course = Course::findOrFail($data['course_id']);
            $this->authorize('viewAny', Student::class);

            $result = $messages->handle($course, $data['subject'], $data['message']);
        } else {
            if ($data['audience'] === 'student') {
                $readers = Student::whereKey($data['student_id'])->get();
            } else {
                $readers = Trainer::whereKey($data['trainer_id'])->get();
            }

            if ($readers->isEmpty()) {
                return back()->withErrors(['audience' => __('admin.mail.errors.no_reader')])->withInput();
            }

            $result = $messages->toReaders($readers, null, $data['subject'], $data['message']);
        }

        if ($result['sent'] === 0 && $result['failed'] === 0) {
            $status = __('admin.mail.none');
        } elseif ($result['failed'] === 0) {
            $status = __('admin.mail.sent', ['count' => $result['sent']]);
        } else {
            $status = __('admin.mail.partial', ['count' => $result['sent'], 'failed' => $result['failed']]);
        }

        return redirect(route('admin.mail.index'))->with('status', $status);
    }
}
