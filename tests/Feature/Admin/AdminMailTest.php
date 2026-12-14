<?php

namespace Tests\Feature\Admin;

use App\Mail\CourseAnnouncement;
use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The academy writing to one student, to a class, or to a trainer.
 *
 * The trainer already had this for their own course. These pin the same three
 * questions for the admin: who it is for, who actually receives it, and that a
 * message with nothing to say is refused rather than sent empty.
 */
class AdminMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    private function course(string $name = 'Laravel From Scratch'): Course
    {
        return Course::factory()->create([
            'name' => $name,
            'category_id' => Category::factory()->create()->id,
        ]);
    }

    public function test_the_page_is_a_form_with_the_three_audiences_and_who_to_write_to(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $student = Student::factory()->create(['name' => 'Amina Salah', 'email' => 'amina@example.test']);
        $trainer = Trainer::factory()->create(['name' => 'Hala Mansour']);
        $course = $this->course();

        $this->get(route('admin.mail.index'))
            ->assertOk()
            ->assertSee('One student')
            ->assertSee('Everyone on a course')
            ->assertSee('A trainer')
            ->assertSee('Amina Salah')
            ->assertSee('Hala Mansour')
            ->assertSee($course->name)
            ->assertSee('name="message"', false)
            ->assertSee(route('admin.mail.send'), false);
    }

    public function test_a_message_to_one_student_reaches_that_student_and_nobody_else(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $student = Student::factory()->create(['name' => 'Amina Salah', 'email' => 'amina@example.test']);
        $other = Student::factory()->create(['name' => 'Other Student', 'email' => 'other@example.test']);

        $this->post(route('admin.mail.send'), [
            'audience' => 'student',
            'student_id' => $student->id,
            'subject' => 'About your place',
            'message' => 'Your place is confirmed.',
        ])->assertRedirect(route('admin.mail.index'))->assertSessionHas('status', 'Sent to 1 readers.');

        Mail::assertSent(CourseAnnouncement::class, 1);
        Mail::assertSent(CourseAnnouncement::class, fn ($mail) => $mail->hasTo('amina@example.test')
            && $mail->announcementSubject === 'About your place');
        Mail::assertNotSent(CourseAnnouncement::class, fn ($mail) => $mail->hasTo('other@example.test'));
    }

    public function test_a_message_to_a_course_reaches_only_the_confirmed_places(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $course = $this->course();

        $approved = Student::factory()->create(['email' => 'approved@example.test']);
        $approved->courses()->attach($course->id, ['status' => 'approve']);

        $waiting = Student::factory()->create(['email' => 'waiting@example.test']);
        $waiting->courses()->attach($course->id, ['status' => 'pending']);

        $this->post(route('admin.mail.send'), [
            'audience' => 'course',
            'course_id' => $course->id,
            'subject' => 'The room has changed',
            'message' => 'We start at nine now.',
        ])->assertRedirect(route('admin.mail.index'))->assertSessionHas('status', 'Sent to 1 readers.');

        Mail::assertSent(CourseAnnouncement::class, 1);
        Mail::assertSent(CourseAnnouncement::class, fn ($mail) => $mail->hasTo('approved@example.test'));
        Mail::assertNotSent(CourseAnnouncement::class, fn ($mail) => $mail->hasTo('waiting@example.test'));
    }

    public function test_a_message_to_a_trainer_reaches_the_trainer(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $trainer = Trainer::factory()->create(['name' => 'Hala Mansour', 'email' => 'hala@example.test']);

        $this->post(route('admin.mail.send'), [
            'audience' => 'trainer',
            'trainer_id' => $trainer->id,
            'subject' => 'Your new course',
            'message' => 'Please send the outline.',
        ])->assertRedirect(route('admin.mail.index'))->assertSessionHas('status', 'Sent to 1 readers.');

        Mail::assertSent(CourseAnnouncement::class, fn ($mail) => $mail->hasTo('hala@example.test'));
    }

    public function test_a_message_with_nothing_to_say_is_refused(): void
    {
        Mail::fake();
        $this->signInAsAdmin();

        $student = Student::factory()->create();

        $this->post(route('admin.mail.send'), [
            'audience' => 'student',
            'student_id' => $student->id,
            'subject' => '',
            'message' => '',
        ])->assertSessionHasErrors(['subject', 'message']);

        Mail::assertNothingSent();

        // and a message with nobody chosen says which choice is missing
        $this->post(route('admin.mail.send'), [
            'audience' => 'course',
            'subject' => 'Hello',
            'message' => 'Words.',
        ])->assertSessionHasErrors(['course_id']);

        Mail::assertNothingSent();
    }
}
