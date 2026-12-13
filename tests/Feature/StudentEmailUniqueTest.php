<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Review;
use App\Models\Student;
use App\Services\MergeDuplicateStudents;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/**
 * One row per email address.
 *
 * The password reset, the verification resend and the account lookups all find
 * a student by their address, and all of them were written as if the table held
 * one row per address. The database now holds that to be true, and the migration
 * that adds the index stops rather than touching a row when an older database
 * still holds two. Merging those rows is a decision somebody makes, through
 * academy:duplicates and the service behind it.
 */
class StudentEmailUniqueTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_students_cannot_hold_the_same_address(): void
    {
        Student::factory()->create(['email' => 'mona@example.com']);

        $this->expectException(QueryException::class);

        Student::factory()->create(['email' => 'mona@example.com']);
    }

    public function test_the_migration_refuses_to_run_over_two_rows_for_one_address(): void
    {
        $this->allowDuplicates();

        Student::factory()->create(['email' => 'mona@example.com']);
        Student::factory()->create(['email' => 'mona@example.com']);

        require_once database_path('migrations/2026_12_13_010000_make_student_emails_unique.php');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('mona@example.com - 2 rows');

        (new \MakeStudentEmailsUnique())->up();
    }

    public function test_the_migration_refuses_before_it_changes_anything(): void
    {
        $this->allowDuplicates();

        Student::factory()->create(['email' => 'mona@example.com']);
        Student::factory()->create(['email' => 'mona@example.com']);

        require_once database_path('migrations/2026_12_13_010000_make_student_emails_unique.php');

        try {
            (new \MakeStudentEmailsUnique())->up();
        } catch (RuntimeException $exception) {
            // the refusal is the point of the test; the rows are what matters
        }

        $this->assertSame(2, Student::count());
    }

    public function test_the_merge_keeps_the_row_someone_can_sign_in_to(): void
    {
        $this->allowDuplicates();

        $signedIn = Student::factory()->create([
            'email' => 'mona@example.com',
            'password' => Hash::make('midnight-academy-472'),
        ]);

        // what the enrolment form leaves behind: a row with no password, so
        // nobody can sign in to it
        $leftBehind = Student::factory()->create(['email' => 'mona@example.com']);

        $removed = app(MergeDuplicateStudents::class)->all();

        $this->assertSame([$leftBehind->id], $removed);
        $this->assertSame(1, Student::count());
        $this->assertSame($signedIn->id, Student::first()->id);
    }

    public function test_the_merge_moves_what_the_extra_row_owns(): void
    {
        $this->allowDuplicates();

        $kept = Student::factory()->create([
            'email' => 'mona@example.com',
            'password' => Hash::make('midnight-academy-472'),
        ]);
        $extra = Student::factory()->create(['email' => 'mona@example.com']);

        $both = Course::factory()->create();
        $onlyOnExtra = Course::factory()->create();

        $kept->courses()->attach($both->id, ['status' => 'pending']);
        $extra->courses()->attach($both->id, ['status' => 'approve']);
        $extra->courses()->attach($onlyOnExtra->id, ['status' => 'pending']);

        Review::factory()->create(['student_id' => $kept->id, 'course_id' => $both->id]);
        Review::factory()->published()->create(['student_id' => $extra->id, 'course_id' => $both->id]);
        Review::factory()->create(['student_id' => $extra->id, 'course_id' => $onlyOnExtra->id]);

        app(MergeDuplicateStudents::class)->all();

        $this->assertSame(1, Student::count());

        // two courses, one row each, and the approved answer won the shared one
        $this->assertSame(2, DB::table('course_student')->count());
        $this->assertSame(0, DB::table('course_student')->where('student_id', '<>', $kept->id)->count());
        $this->assertSame('approve', DB::table('course_student')
            ->where('student_id', $kept->id)->where('course_id', $both->id)->value('status'));
        $this->assertSame(1, DB::table('course_student')
            ->where('student_id', $kept->id)->where('course_id', $onlyOnExtra->id)->count());

        // the reviews the extra row wrote are still there, and the published
        // one won the course both rows had
        $this->assertSame(2, DB::table('reviews')->count());
        $this->assertSame('published', DB::table('reviews')
            ->where('student_id', $kept->id)->where('course_id', $both->id)->value('status'));
        $this->assertSame(1, DB::table('reviews')
            ->where('student_id', $kept->id)->where('course_id', $onlyOnExtra->id)->count());
    }

    public function test_rows_that_only_differ_in_case_are_the_same_address(): void
    {
        $this->allowDuplicates();

        $signedIn = Student::factory()->create([
            'email' => 'mona@example.com',
            'password' => Hash::make('midnight-academy-472'),
        ]);

        // MySQL compares an address without regard to case or trailing spaces,
        // so the index refuses this pair and the merge has to fold it first
        Student::factory()->create(['email' => 'Mona@Example.com ']);

        $removed = app(MergeDuplicateStudents::class)->all();

        $this->assertCount(1, $removed);
        $this->assertSame($signedIn->id, Student::first()->id);
    }

    /**
     * An older database still holds two rows for one address, so the index is
     * taken off for the length of a test to put them there.
     */
    private function allowDuplicates(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });
    }
}
