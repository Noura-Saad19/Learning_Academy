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
            ->withSession(['locale' => 'ar'])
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
            ->withSession(['locale' => 'ar'])
            ->get(route('student.notifications.index'))
            ->assertOk()
            ->assertSee('An old notice in the language it was sent in');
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
            ->withSession(['locale' => 'ar'])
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
