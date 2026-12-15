<?php

namespace App\Notifications;

use App\Models\Course;
use App\Models\CourseQuestion;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The answer to a student's course question is up.
 *
 * One notice per answer, to the student who asked: the answer itself is on the
 * course page for the whole course, and this only says it is there.
 */
class CourseQuestionAnswered extends AcademyNotification
{
    public $question;

    public function __construct(CourseQuestion $question)
    {
        $this->question = $question;
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return $this->mail()
            ->subject(__('emails.subjects.course_answer', ['course' => $this->courseName()]))
            ->view('emails.notifications.course-question-answered', [
                'question' => $this->question,
                'course' => Course::find($this->question->course_id),
            ]);
    }

    public function toArray($notifiable): array
    {
        return [
            'kind' => 'course_question_answered',
            ...$this->title('notifications.course_question_answered.title', ['course' => $this->courseName()]),
            'url' => route('student.courses.show', ['course' => $this->question->course_id]),
        ];
    }

    private function courseName(): string
    {
        $course = Course::find($this->question->course_id);

        return (string) optional($course)->name;
    }
}
