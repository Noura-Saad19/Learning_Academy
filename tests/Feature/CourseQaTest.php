<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Course;
use App\Models\CourseAnswer;
use App\Models\CourseQuestion;
use App\Models\Student;
use App\Models\Trainer;
use App\Notifications\CourseQuestionAnswered;
use App\Notifications\CourseQuestionAsked;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The questions on a course page, and who may ask, read, answer and moderate.
 *
 * The rule is the course, not the person: an approved student on the course asks
 * and reads, a student on another course does not, the trainer of that course
 * answers, and a trainer of another course does not. The answer is public to the
 * course, so there is no private thread between a student and a trainer.
 */
class CourseQaTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    public function test_an_approved_student_asks_and_the_trainer_is_told(): void
    {
        Notification::fake();

        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $student = $this->student();
        $this->enrol($course, $student, 'approve');
        $this->signIn($student);

        $this->post(route('student.courses.questions.store', $course->id), [
            'body' => 'How do I run the migrations on a fresh database?',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $question = CourseQuestion::firstOrFail();
        $this->assertSame($course->id, $question->course_id);
        $this->assertSame($student->id, $question->student_id);
        $this->assertNull($question->lesson_id);
        $this->assertFalse($question->isHidden());

        Notification::assertSentTo($trainer, CourseQuestionAsked::class);
    }

    public function test_a_student_who_is_not_approved_on_the_course_cannot_ask(): void
    {
        Notification::fake();

        $course = Course::factory()->create();
        $waiting = $this->student();
        $this->enrol($course, $waiting, 'pending');
        $this->signIn($waiting);

        $this->post(route('student.courses.questions.store', $course->id), [
            'body' => 'Am I allowed to ask before I am approved?',
        ])->assertStatus(403);

        $this->assertSame(0, CourseQuestion::count());
    }

    public function test_a_student_on_another_course_cannot_ask(): void
    {
        Notification::fake();

        $theirCourse = Course::factory()->create();
        $otherCourse = Course::factory()->create();
        $student = $this->student();
        $this->enrol($theirCourse, $student, 'approve');
        $this->signIn($student);

        // A course this student never asked about is a 404, the same answer the
        // lesson pages give and the same one a trainer gets for somebody else's
        // course. A request that is waiting is a 403, because that page is where
        // the student is told what happened to it.
        $this->post(route('student.courses.questions.store', $otherCourse->id), [
            'body' => 'This is not my course.',
        ])->assertStatus(404);

        $this->assertSame(0, CourseQuestion::count());
    }

    public function test_the_courses_trainer_answers_and_the_student_is_told(): void
    {
        Notification::fake();

        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $student = $this->student();
        $this->enrol($course, $student, 'approve');
        $question = CourseQuestion::create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'body' => 'Which PHP version does the course need?',
        ]);

        $this->signInTrainer($trainer);

        $this->post(route('trainer.questions.answer', ['course' => $course->id, 'question' => $question->id]), [
            'body' => 'PHP 8.2, and the suite runs on SQLite.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $answer = CourseAnswer::firstOrFail();
        $this->assertSame($trainer->id, $answer->trainer_id);
        $this->assertNull($answer->admin_id);

        Notification::assertSentTo($student, CourseQuestionAnswered::class);
    }

    public function test_a_trainer_of_another_course_cannot_answer(): void
    {
        Notification::fake();

        $course = Course::factory()->for($this->trainer())->create();
        $stranger = $this->trainer();
        $student = $this->student();
        $this->enrol($course, $student, 'approve');
        $question = CourseQuestion::create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'body' => 'A question on somebody else\'s course.',
        ]);

        $this->signInTrainer($stranger);

        $this->post(route('trainer.questions.answer', ['course' => $course->id, 'question' => $question->id]), [
            'body' => 'I should not be able to answer this.',
        ])->assertStatus(404);

        $this->assertSame(0, CourseAnswer::count());
    }

    public function test_hiding_a_question_needs_a_reason_and_the_academy_can_answer_too(): void
    {
        Notification::fake();

        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $student = $this->student();
        $this->enrol($course, $student, 'approve');
        $question = CourseQuestion::create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'body' => 'A question that will be hidden.',
        ]);

        $this->signInTrainer($trainer);

        $this->from(route('trainer.courses.show', $course->id))
            ->post(route('trainer.questions.hide', ['course' => $course->id, 'question' => $question->id]), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertNull($question->fresh()->hidden_at);

        $this->post(route('trainer.questions.hide', ['course' => $course->id, 'question' => $question->id]), [
            'reason' => 'It names another student.',
        ])->assertSessionHasNoErrors();

        $this->assertNotNull($question->fresh()->hidden_at);
        $this->assertSame('It names another student.', $question->fresh()->hidden_reason);

        // The academy answers when the trainer has not, and can hide too.
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');
        Auth::shouldUse('admin');

        $this->post(route('admin.questions.answer', $question->id), [
            'body' => 'The academy answers this one.',
        ])->assertSessionHasNoErrors();

        $answer = CourseAnswer::firstOrFail();
        $this->assertNull($answer->trainer_id);
        $this->assertSame($admin->id, $answer->admin_id);

        $this->post(route('admin.questions.hide', $question->id), ['reason' => 'Not for the course page.'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Not for the course page.', $question->fresh()->hidden_reason);
    }

    public function test_the_course_page_shows_the_question_and_the_answer_to_the_course(): void
    {
        Notification::fake();

        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $asker = $this->student();
        $classmate = $this->student();
        $this->enrol($course, $asker, 'approve');
        $this->enrol($course, $classmate, 'approve');
        $question = CourseQuestion::create([
            'course_id' => $course->id,
            'student_id' => $asker->id,
            'body' => 'Does the course cover queues?',
        ]);
        CourseAnswer::create([
            'course_question_id' => $question->id,
            'trainer_id' => $trainer->id,
            'body' => 'Two lessons on queues, and a third on failed jobs.',
        ]);

        $this->signIn($classmate);

        $this->get(route('student.courses.show', $course->id))
            ->assertOk()
            ->assertSee('Does the course cover queues?')
            ->assertSee('Two lessons on queues, and a third on failed jobs.')
            // The words themselves, not the key: a page that prints
            // student.course_qa.title has a lang block in the wrong place.
            ->assertSee('Asked by Mona')
            ->assertSee('Questions and answers')
            ->assertDontSee('student.course_qa.');
    }

    public function test_the_trainers_course_page_shows_the_questions_to_answer(): void
    {
        Notification::fake();

        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $student = $this->student();
        $this->enrol($course, $student, 'approve');
        CourseQuestion::create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'body' => 'When is the next live session?',
        ]);

        $this->signInTrainer($trainer);

        $this->get(route('trainer.courses.show', $course->id))
            ->assertOk()
            ->assertSee('When is the next live session?')
            ->assertSee('Questions from the course')
            ->assertDontSee('trainer.course_qa.');
    }

    public function test_the_academy_opens_the_moderation_list_and_reads_it_in_arabic(): void
    {
        Notification::fake();

        $course = Course::factory()->create();
        $student = $this->student();
        $this->enrol($course, $student, 'approve');
        CourseQuestion::create([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'body' => 'Is the certificate free?',
        ]);

        $this->actingAs(Admin::factory()->create(), 'admin');
        Auth::shouldUse('admin');

        $this->get(route('admin.questions.index'))
            ->assertOk()
            ->assertSee('Is the certificate free?')
            ->assertSee('Course questions')
            ->assertDontSee('admin.course_qa.');

        $this->withLocale('ar')->get(route('admin.questions.index'))
            ->assertOk()
            ->assertSee('أسئلة الدورات')
            ->assertDontSee('admin.course_qa.');
    }

    private function enrol(Course $course, Student $student, string $status): void
    {
        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function student(): Student
    {
        return Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona'.Student::count().'@example.test',
            'speciality' => 'Backend',
            'password' => Hash::make(self::PASSWORD),
            'email_verified_at' => now(),
        ]);
    }

    private function signIn(Student $student): void
    {
        Auth::forgetGuards();
        $this->actingAs($student, 'student');
    }

    private function trainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        return $trainer;
    }

    private function signInTrainer(Trainer $trainer): void
    {
        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])->assertRedirect('/trainer');
    }
}
