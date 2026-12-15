<?php

namespace App\Notifications;

use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Somebody asked for a place on a course.
 *
 * The trainer teaching that course hears about it for the first time here: the
 * queue they answer lives in their own workspace, and until this notice existed
 * nothing told them a request had arrived. Every admin hears about it too, so a
 * request is never waiting on one person's inbox alone.
 *
 * One class covers both readers because it is one event. The row and the mail
 * are shaped for whoever is reading: the trainer is pointed at the course they
 * teach, an admin at the request queue, and the mail says "your course" only
 * for the trainer, who is the one who owns it.
 */
class EnrollmentRequested extends AcademyNotification
{
    public $student;

    public $course;

    public function __construct(Student $student, Course $course)
    {
        $this->student = $student;
        $this->course = $course;
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return $this->mail()
            ->subject(__('emails.subjects.new_request', ['course' => $this->course->name]))
            ->view('emails.notifications.enrollment-requested', [
                'student' => $this->student,
                'course' => $this->course,
                'forTrainer' => $notifiable instanceof Trainer,
                // The money side of the request: a reader answering it needs to
                // know whether the fee is in, so the same notice carries it.
                'payment' => $this->payment(),
            ]);
    }

    /**
     * What is owed for the place, if a payment row was written for it.
     */
    private function payment()
    {
        $enrolmentId = \Illuminate\Support\Facades\DB::table('course_student')
            ->where('course_id', $this->course->id)
            ->where('student_id', $this->student->id)
            ->value('id');

        return $enrolmentId === null
            ? null
            : \App\Models\Payment::where('course_student_id', $enrolmentId)->first();
    }

    public function toArray($notifiable): array
    {
        $forTrainer = $notifiable instanceof Trainer;

        return [
            'kind' => 'enrollment_requested',
            ...$this->title(
                $forTrainer
                    ? 'notifications.enrollment_requested.trainer_title'
                    : 'notifications.enrollment_requested.admin_title',
                ['course' => $this->course->name]
            ),
            ...$this->body('notifications.enrollment_requested.body', [
                'student' => $this->student->name,
                'course' => $this->course->name,
            ]),
            // A trainer answers from their own course page; an admin from the
            // request queue, which is where every request is listed.
            'url' => $forTrainer
                ? route('trainer.courses.show', $this->course->id)
                : route('admin.requests.index'),
        ];
    }
}
