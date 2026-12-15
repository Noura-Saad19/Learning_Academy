<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Course;
use App\Models\CourseAnswer;
use App\Models\CourseQuestion;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * An answer the academy wrote is rendered with the admin's username.
 *
 * admins has no name column - it has username - and four pages eager-loaded the
 * Admin relation as admin:id,name, so the query itself failed and the trainer
 * course page answered 500. These two tests render that page and the academy's
 * question list with an academy answer present, which covers the select and the
 * name printed under the answer.
 */
class AdminAnswerAuthorTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    public function test_the_trainer_course_page_renders_an_answer_the_academy_wrote(): void
    {
        [$trainer, $course, $admin] = $this->courseWithAnAcademyAnswer();

        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])
            ->assertRedirect('/trainer');

        // The whole line under the answer, not just the name: the trainer's
        // header does not print it, but a bare username assertion would also
        // pass on any page that shows who is signed in.
        $this->get(route('trainer.courses.show', $course->id))
            ->assertOk()
            ->assertSee(__('student.course_qa.answer_by', ['name' => $admin->username]));
    }

    public function test_the_academy_question_page_renders_an_answer_the_academy_wrote(): void
    {
        [, , $admin] = $this->courseWithAnAcademyAnswer();

        $this->actingAs($admin, 'admin');
        Auth::shouldUse('admin');

        $this->get(route('admin.questions.index'))
            ->assertOk()
            ->assertSee(__('student.course_qa.answer_by', ['name' => $admin->username]));
    }

    /**
     * A course whose one question is answered by an admin rather than the trainer.
     *
     * @return array{0: Trainer, 1: Course, 2: Admin}
     */
    private function courseWithAnAcademyAnswer(): array
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        $course = Course::factory()->for($trainer)->create();

        $question = CourseQuestion::create([
            'course_id' => $course->id,
            'student_id' => Student::factory()->create()->id,
            'body' => 'Does the course cover queues?',
        ]);

        $admin = Admin::factory()->create(['username' => 'academy-desk']);

        CourseAnswer::create([
            'course_question_id' => $question->id,
            'admin_id' => $admin->id,
            'body' => 'It does, in the second week.',
        ]);

        return [$trainer, $course, $admin];
    }
}
