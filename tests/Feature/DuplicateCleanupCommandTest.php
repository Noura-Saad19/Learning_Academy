<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The command that cleans up a database the seeders duplicated.
 */
class DuplicateCleanupCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_report_deletes_nothing(): void
    {
        Category::factory()->create(['name' => 'Programming']);
        $extra = Category::factory()->create(['name' => 'Programming']);
        $course = Course::factory()->create(['category_id' => $extra->id]);

        $this->artisan('academy:duplicates')->assertExitCode(0);

        $this->assertSame(2, Category::count());
        $this->assertSame($extra->id, $course->fresh()->category_id);
    }

    public function test_a_clean_database_has_nothing_to_report(): void
    {
        Category::factory()->create(['name' => 'Programming']);

        $this->artisan('academy:duplicates')->assertExitCode(0);

        $this->assertSame(1, Category::count());
    }

    public function test_removing_keeps_the_oldest_row_and_moves_the_courses(): void
    {
        $keep = Category::factory()->create(['name' => 'Programming']);
        $extra = Category::factory()->create(['name' => 'Programming']);
        $course = Course::factory()->create(['category_id' => $extra->id]);

        $this->artisan('academy:duplicates --remove --force')->assertExitCode(0);

        $this->assertSame(1, Category::count());
        $this->assertSame($keep->id, Category::first()->id);
        $this->assertSame($keep->id, $course->fresh()->category_id);
    }

    public function test_a_row_without_a_twin_is_left_alone(): void
    {
        Category::factory()->create(['name' => 'Programming']);
        Category::factory()->create(['name' => 'Medical']);
        $student = Student::factory()->create(['email' => 'mona@example.test']);

        $this->artisan('academy:duplicates --remove --force')->assertExitCode(0);

        $this->assertSame(2, Category::count());
        $this->assertDatabaseHas('students', ['id' => $student->id]);
    }

    public function test_two_students_with_one_email_become_one_and_keep_their_enrolments(): void
    {
        // the unique index on students.email is in place now, so an older
        // database that still holds both rows has to be imitated the same way
        // the enrolment duplicates above are
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });

        $course = Course::factory()->create();
        $keep = Student::factory()->create(['email' => 'mona@example.test']);
        $extra = Student::factory()->create(['email' => 'mona@example.test']);

        $keep->courses()->attach($course->id, ['status' => 'approve']);
        $extra->courses()->attach($course->id, ['status' => 'pending']);

        $this->artisan('academy:duplicates --remove --force')->assertExitCode(0);

        $this->assertSame(1, Student::count());
        $this->assertSame(1, DB::table('course_student')->count());
        $this->assertSame($keep->id, DB::table('course_student')->value('student_id'));
        $this->assertSame('approve', DB::table('course_student')->value('status'));
    }

    public function test_two_enrolments_for_the_same_course_keep_the_approved_one(): void
    {
        // an older database can still hold both rows, so the unique index is
        // taken off for this test to put them there
        Schema::table('course_student', function (Blueprint $table) {
            $table->dropUnique(['student_id', 'course_id']);
        });

        $course = Course::factory()->create();
        $student = Student::factory()->create();

        DB::table('course_student')->insert([
            ['course_id' => $course->id, 'student_id' => $student->id, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()],
            ['course_id' => $course->id, 'student_id' => $student->id, 'status' => 'approve', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->artisan('academy:duplicates --remove --force')->assertExitCode(0);

        $this->assertSame(1, DB::table('course_student')->count());
        $this->assertSame('approve', DB::table('course_student')->value('status'));
    }
}
