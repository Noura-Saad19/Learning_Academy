<?php

namespace App\Notifications;

use App\Models\Course;
use App\Models\CourseQuestion;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * A student asked a question on the course page.
 *
 * The trainer who teaches the course hears about it here, and the question is
 * public to the course: every approved student on it reads the question and the
 * answer, which is the point of asking on the page rather than in a private
 * thread.
 */
class CourseQuestionAsked extends AcademyNotification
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
            ->subject(__('emails.subjects.course_question', ['course' => $this->courseName()]))
            // The academy's own shell, not the framework's default one: the
            // default has no direction on it, so an Arabic sentence with a Latin
            // course name at its end came out with the name at the start.
            ->view('emails.notifications.course-question-asked', [
                'question' => $this->question,
                'course' => Course::find($this->question->course_id),
            ]);
    }

    public function toArray($notifiable): array
    {
        return [
            'kind' => 'course_question_asked',
            ...$this->title('notifications.course_question_asked.title', ['course' => $this->courseName()]),
            'url' => route('trainer.courses.show', ['course' => $this->question->course_id]),
        ];
    }

    private function courseName(): string
    {
        $course = Course::find($this->question->course_id);

        return (string) optional($course)->name;
    }
}
