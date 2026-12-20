<?php

namespace Tests\Feature\Demo;

use App\Models\Course;
use App\Models\Student;
use App\Support\DemoBaseline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The cleanup that keeps the demo looking the way it shipped.
 *
 * Two promises are tested here, and they pull in opposite directions: what a
 * visitor added has to go, and what the demo shipped with has to stay - same
 * rows, same ids, same values, including the rows a visitor changed.
 */
class DemoCleanTest extends TestCase
{
    use RefreshDatabase;

    /** @var string[] */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['demo.enabled' => true]);

        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        DemoBaseline::capture();
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            File::delete($file);
        }

        parent::tearDown();
    }

    public function test_the_demos_own_rows_survive_a_clean(): void
    {
        $before = $this->counts();

        $this->artisan('demo:clean')->assertExitCode(0);

        $this->assertSame($before, $this->counts(), 'the seeded rows are the demo and must not be removed');

        // and they are the same rows, not rows that were deleted and written
        // again with new ids
        $this->assertTrue(DB::table('courses')->where('id', $before['first_course'])->exists());
        $this->assertSame($before['course_names'], DB::table('courses')->orderBy('id')->pluck('name')->all());
    }

    public function test_what_a_visitor_added_is_removed(): void
    {
        $before = $this->counts();

        $course = Course::factory()->create();
        $student = Student::factory()->create(['email_verified_at' => now()]);
        $baseCourse = DB::table('courses')->orderBy('id')->value('id');
        $baseStudent = DB::table('students')->orderBy('id')->value('id');

        DB::table('course_questions')->insert([
            'course_id' => $baseCourse,
            'student_id' => $baseStudent,
            'body' => 'A question a visitor asked',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('newsletters')->insert(['email' => 'visitor@example.test', 'created_at' => now(), 'updated_at' => now()]);

        $this->artisan('demo:clean')->assertExitCode(0);

        $this->assertFalse(Course::query()->whereKey($course->id)->exists());
        $this->assertFalse(Student::query()->whereKey($student->id)->exists());
        $this->assertSame(0, DB::table('course_questions')->where('body', 'A question a visitor asked')->count());
        $this->assertSame(0, DB::table('newsletters')->where('email', 'visitor@example.test')->count());

        $after = $this->counts();

        $this->assertSame($before['courses'], $after['courses']);
        $this->assertSame($before['students'], $after['students']);
        $this->assertSame($before['course_questions'], $after['course_questions']);
    }

    public function test_a_row_a_visitor_changed_is_put_back(): void
    {
        $this->assertGreaterThan(0, DB::table('demo_baseline')->where('table_name', 'course_student')->count(), 'the copy has to include the enrolments');

        $enrolment = DB::table('course_student')->orderBy('id')->first();

        $this->assertNotNull($enrolment, 'the demo seeds at least one enrolment');

        // whatever the demo shipped this row as, a visitor moving it is the
        // change to undo. The seeder writes both kinds, so the test reads the
        // value rather than assuming one.
        $original = $enrolment->status;
        $moved = $original === 'approve' ? 'pending' : 'approve';

        DB::table('course_student')->where('id', $enrolment->id)->update(['status' => $moved]);

        $this->artisan('demo:clean')->assertExitCode(0);

        $this->assertSame($original, DB::table('course_student')->where('id', $enrolment->id)->value('status'));
    }

    public function test_the_files_a_visitor_uploaded_go_and_the_pictures_the_repo_ships_stay(): void
    {
        $root = public_path('uploads');
        File::ensureDirectoryExists($root);

        $uploaded = $root.'/'.Str::uuid().'.jpg';
        $shipped = $root.'/demo-test-shipped.jpg';

        File::put($uploaded, 'visitor');
        File::put($shipped, 'repository');
        $this->files = [$uploaded, $shipped];

        $this->artisan('demo:clean')->assertExitCode(0);

        $this->assertFalse(File::exists($uploaded), 'a uuid-named file is a visitor upload');
        $this->assertTrue(File::exists($shipped), 'a hand-named picture is part of the demo');
    }

    public function test_it_refuses_without_a_copy_to_compare_against(): void
    {
        DB::table('demo_baseline')->delete();

        $counts = $this->counts();

        $this->artisan('demo:clean')->assertExitCode(1);

        $this->assertSame($counts, $this->counts(), 'nothing may be deleted when there is no copy');
    }

    public function test_it_refuses_when_demo_mode_is_off(): void
    {
        config(['demo.enabled' => false]);

        $counts = $this->counts();

        $this->artisan('demo:clean')->assertExitCode(1);

        $this->assertSame($counts, $this->counts());
    }

    public function test_the_copy_can_be_recorded_and_replaced(): void
    {
        $this->artisan('demo:baseline')->assertExitCode(0);

        $this->assertTrue(DemoBaseline::exists());

        $count = DB::table('demo_baseline')->count();

        // a second run without --fresh leaves the copy alone
        $this->artisan('demo:baseline')->assertExitCode(0);
        $this->assertSame($count, DB::table('demo_baseline')->count());

        // and with --fresh it records what is here now
        DB::table('newsletters')->insert(['email' => 'later@example.test', 'created_at' => now(), 'updated_at' => now()]);

        $this->artisan('demo:baseline', ['--fresh' => true])->assertExitCode(0);
        $this->assertSame($count + 1, DB::table('demo_baseline')->count());
    }

    public function test_a_row_keyed_by_a_uuid_that_starts_with_a_digit_is_kept(): void
    {
        // Notifications are keyed by a UUID. MySQL turns "22a69857-..." into the
        // number 22 when it is compared with one, so an id compared as an integer
        // makes this row a visitor's: it was deleted as extra and written back as
        // missing on the next run, every run. The cleanup must leave it alone.
        $student = DB::table('students')->value('id');

        DB::table('notifications')->insert([
            'id' => '22a69857-6546-49d2-807b-bc19b08f5429',
            'type' => 'App\\Notifications\\PaymentLinkExpired',
            'notifiable_type' => 'App\\Models\\Student',
            'notifiable_id' => $student,
            'data' => json_encode(['message' => 'a pay link ran out']),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DemoBaseline::capture();

        $result = DemoBaseline::clean();

        $this->assertSame(0, $result['deleted'], 'a row of the demo must not be counted as a visitor\'s');
        $this->assertSame(0, $result['restored'], 'and it must not be written back every run');
        $this->assertTrue(DB::table('notifications')->where('id', '22a69857-6546-49d2-807b-bc19b08f5429')->exists());
    }

    public function test_a_table_without_an_id_is_skipped_rather_than_failing(): void
    {
        if (! Schema::hasTable('trainer_password_resets')) {
            Schema::create('trainer_password_resets', function ($table) {
                $table->string('email');
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        DB::table('trainer_password_resets')->insert([
            'email' => 'someone@example.test',
            'token' => 'a-token',
            'created_at' => now(),
        ]);

        // Laravel's reset table has no id to compare rows by. The copy and the
        // cleanup have to leave it alone rather than fall over on it, which is
        // what happened the first time the cleanup ran on the live site.
        $this->assertGreaterThan(0, DemoBaseline::capture());

        $this->artisan('demo:clean')->assertExitCode(0);

        $this->assertTrue(DB::table('trainer_password_resets')->where('email', 'someone@example.test')->exists());
    }

    public function test_a_failure_half_way_leaves_the_demo_as_it_was(): void
    {
        $visitorCourse = Course::factory()->create(['name' => 'A course a visitor wrote']);
        $visitorStudent = Student::factory()->create(['email_verified_at' => now()]);

        // The visitor's student is deleted near the end of the run, after the
        // courses: the database refusing that delete means everything the
        // cleanup had already removed has to come back.
        DB::statement("CREATE TRIGGER demo_clean_failure BEFORE DELETE ON students BEGIN SELECT RAISE(ABORT, 'the database refused this one'); END");

        try {
            DemoBaseline::clean();
            $this->fail('the cleanup was expected to stop on the refused delete');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertStringContainsString('refused this one', $exception->getMessage());
        } finally {
            DB::statement('DROP TRIGGER IF EXISTS demo_clean_failure');
        }

        $this->assertTrue(
            DB::table('courses')->where('id', $visitorCourse->id)->exists(),
            'the course the cleanup deleted before it failed has to be back'
        );
        $this->assertTrue(DB::table('students')->where('id', $visitorStudent->id)->exists());
        $this->assertTrue(DemoBaseline::exists(), 'a failed run must not lose the copy');
    }

    /**
     * @return array<string, mixed>
     */
    private function counts(): array
    {
        return [
            'courses' => DB::table('courses')->count(),
            'students' => DB::table('students')->count(),
            'trainers' => DB::table('trainers')->count(),
            'course_questions' => DB::table('course_questions')->count(),
            'payments' => DB::table('payments')->count(),
            'notifications' => DB::table('notifications')->count(),
            'first_course' => DB::table('courses')->orderBy('id')->value('id'),
            'course_names' => DB::table('courses')->orderBy('id')->pluck('name')->all(),
        ];
    }
}
