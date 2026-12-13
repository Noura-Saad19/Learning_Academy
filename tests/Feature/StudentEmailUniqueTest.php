<?php

namespace Tests\Feature;

use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
 * still holds two: what to do with those rows is somebody's decision, not a
 * migration's.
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
