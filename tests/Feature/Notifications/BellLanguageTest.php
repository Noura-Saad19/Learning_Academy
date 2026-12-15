<?php

namespace Tests\Feature\Notifications;

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The bell reads in the language of the page, not the language the notice was
 * written in.
 *
 * A notice is written once and read later. The title is stored as a key and its
 * values, so the page in front of the reader decides the language. A row written
 * before the key was stored keeps its rendered sentence and still prints it.
 */
class BellLanguageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    private function student(): Student
    {
        return Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.test',
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);
    }

    private function notice(Student $student, array $data): void
    {
        $student->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\AcademyNotification',
            'data' => $data,
            'read_at' => null,
        ]);
    }

    public function test_a_stored_notice_reads_in_the_language_of_the_page(): void
    {
        $student = $this->student();

        // written while the reader's language was English, read on an Arabic page
        $this->notice($student, [
            'title' => 'Payment failed for Laravel From The Start',
            'title_key' => 'notifications.payment_failed.title',
            'title_params' => ['course' => 'Laravel From The Start'],
            'url' => '/student/enrollments',
        ]);

        $response = $this->actingAs($student, 'student')
            ->withLocale('ar')
            ->get(route('student.notifications.index'));

        $response->assertOk();
        $response->assertSee(__('notifications.payment_failed.title', ['course' => 'Laravel From The Start']));
        $response->assertDontSee('Payment failed for Laravel From The Start');
    }

    public function test_a_notice_written_before_the_key_existed_still_shows_its_sentence(): void
    {
        $student = $this->student();

        $this->notice($student, [
            'title' => 'An old notice in the language it was sent in',
            'url' => '/student/enrollments',
        ]);

        $this->actingAs($student, 'student')
            ->withLocale('ar')
            ->get(route('student.notifications.index'))
            ->assertOk()
            ->assertSee('An old notice in the language it was sent in');
    }

    public function test_the_sentence_under_the_title_reads_in_the_language_of_the_page(): void
    {
        $student = $this->student();

        // Written while the reader's language was English, read on an Arabic page.
        $this->notice($student, [
            'title' => 'Payment failed for Laravel From The Start',
            'title_key' => 'notifications.payment_failed.title',
            'title_params' => ['course' => 'Laravel From The Start'],
            'body' => 'The payment did not go through.',
            'body_key' => 'notifications.payment_failed.body',
            'body_params' => [],
            'url' => '/student/enrollments',
        ]);

        $this->actingAs($student, 'student')
            ->withLocale('ar')
            ->get(route('student.notifications.index'))
            ->assertOk()
            ->assertSee(__('notifications.payment_failed.body'))
            ->assertDontSee('The payment did not go through.');
    }

    public function test_a_notice_written_before_the_body_key_existed_still_shows_its_sentence(): void
    {
        $student = $this->student();

        $this->notice($student, [
            'title' => 'An old notice',
            'body' => 'A sentence from the day it was sent.',
            'url' => '/student/enrollments',
        ]);

        $this->actingAs($student, 'student')
            ->withLocale('ar')
            ->get(route('student.notifications.index'))
            ->assertOk()
            ->assertSee('A sentence from the day it was sent.');
    }

    public function test_a_dispatched_notice_stores_its_sentence_as_a_key(): void
    {
        // The rows the classes write, not a row written by hand: this is what
        // makes the panel read in one language rather than half in each.
        $trainer = \App\Models\Trainer::factory()->create(['email' => 'coach@example.test']);
        $course = \App\Models\Course::factory()->for($trainer)->create(['name' => 'Laravel From Scratch']);
        $student = $this->student();

        $this->actingAs($student, 'student')->post(route('student.enrollments.request', $course->id));

        $row = $trainer->notifications()->first();
        $this->assertNotNull($row, 'the request wrote no notice');
        $this->assertSame('notifications.enrollment_requested.body', $row->data['body_key'] ?? null);
        $this->assertSame('Laravel From Scratch', $row->data['body_params']['course'] ?? null);
        $this->assertStringContainsString('Mona Ibrahim', $row->data['body']);
    }

    public function test_the_bell_carries_the_same_words_as_the_notifications_page(): void
    {
        $student = $this->student();

        $this->notice($student, [
            'title' => 'Payment failed for Laravel From The Start',
            'title_key' => 'notifications.payment_failed.title',
            'title_params' => ['course' => 'Laravel From The Start'],
            'url' => '/student/enrollments',
        ]);

        $html = $this->actingAs($student, 'student')
            ->withLocale('ar')
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString(
            __('notifications.payment_failed.title', ['course' => 'Laravel From The Start']),
            $html
        );
        $this->assertStringNotContainsString('Payment failed for Laravel From The Start', $html);
    }
}
