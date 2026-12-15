<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\WinbackEmail;
use App\Notifications\CourseWentQuiet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The nudge to a student who stopped opening their lessons: once per student per
 * course, never to a finished student, never to one who withdrew, and off when
 * the academy sets the threshold to zero.
 */
class WinBackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The academy's settings row, which carries the threshold.
        $this->seedSiteWideContent();
    }

    public function test_a_quiet_student_is_nudged_once_and_never_again(): void
    {
        Notification::fake();

        [$student, $course] = $this->quietStudent();

        $this->artisan('students:win-back')->assertSuccessful();

        Notification::assertSentTo($student, CourseWentQuiet::class);
        $this->assertSame(1, WinbackEmail::count());
        $this->assertSame($course->id, WinbackEmail::first()->course_id);

        // The second morning writes to nobody.
        $this->artisan('students:win-back')->assertSuccessful();

        Notification::assertSentToTimes($student, CourseWentQuiet::class, 1);
        $this->assertSame(1, WinbackEmail::count());
    }

    public function test_a_student_who_finished_is_not_nudged(): void
    {
        Notification::fake();

        [$student, $course] = $this->quietStudent();

        Certificate::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'serial' => 'CERT-1',
            'student_name' => $student->name,
            'course_name' => $course->name,
            'lessons_count' => 1,
            'issued_at' => now(),
        ]);

        $this->artisan('students:win-back')->assertSuccessful();

        Notification::assertNotSentTo($student, CourseWentQuiet::class);
        $this->assertSame(0, WinbackEmail::count());
    }

    public function test_a_student_who_was_removed_or_never_approved_is_not_nudged(): void
    {
        Notification::fake();

        [$student, $course] = $this->quietStudent('reject');

        $this->artisan('students:win-back')->assertSuccessful();

        Notification::assertNotSentTo($student, CourseWentQuiet::class);
        $this->assertSame(0, WinbackEmail::count());
    }

    public function test_a_student_who_opened_a_lesson_recently_is_not_nudged(): void
    {
        Notification::fake();

        [$student] = $this->quietStudent(null, 3);

        $this->artisan('students:win-back')->assertSuccessful();

        Notification::assertNotSentTo($student, CourseWentQuiet::class);
    }

    public function test_the_threshold_is_the_academys_and_zero_turns_it_off(): void
    {
        Notification::fake();

        [$student] = $this->quietStudent();

        DB::table('settings')->update(['winback_days' => 0]);

        $this->artisan('students:win-back')->assertSuccessful();

        Notification::assertNotSentTo($student, CourseWentQuiet::class);
        $this->assertSame(0, WinbackEmail::count());
    }

    /**
     * A student approved on a course who last opened a lesson a while ago.
     *
     * @return array{0: Student, 1: Course}
     */
    private function quietStudent(?string $status = 'approve', int $daysAgo = 30): array
    {
        $trainer = Trainer::factory()->create();
        $course = Course::factory()->for($trainer)->create();
        $lesson = Lesson::factory()->create(['course_id' => $course->id]);

        $student = Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona'.Student::count().'@example.test',
            'speciality' => 'Backend',
            'password' => Hash::make('midnight-academy-472'),
            'email_verified_at' => now(),
        ]);

        if ($status !== null) {
            DB::table('course_student')->insert([
                'course_id' => $course->id,
                'student_id' => $student->id,
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('lesson_progress')->insert([
            'student_id' => $student->id,
            'lesson_id' => $lesson->id,
            'first_opened_at' => now()->subDays($daysAgo + 1),
            'last_opened_at' => now()->subDays($daysAgo),
        ]);

        return [$student, $course];
    }
}
