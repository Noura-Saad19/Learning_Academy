<?php

namespace App\Mail;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * A message a trainer writes to everyone on one course.
 *
 * The words are the trainer's own, so nothing here translates them. Only the
 * frame around them is translated, and it is written in the student's language,
 * which is set before the message is rendered.
 */
class CourseAnnouncement extends Mailable
{
    use Queueable, SerializesModels;

    public $student;

    public $course;

    public $announcementSubject;

    public $announcementBody;

    /**
     * A reader is anybody the academy writes to: a student, or a trainer. The
     * course is there when the message is about one, which is why a message to
     * a trainer has none.
     */
    public function __construct($student, ?Course $course, string $subject, string $body)
    {
        $this->student = $student;
        $this->course = $course;
        $this->announcementSubject = $subject;
        $this->announcementBody = $body;

        $this->locale = $student->locale ?: app()->getLocale();
    }

    public function build()
    {
        return $this->subject($this->announcementSubject)
            ->view('emails.course-announcement');
    }
}
