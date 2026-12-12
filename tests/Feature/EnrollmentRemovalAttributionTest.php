<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Course;
use App\Models\EnrollmentRemoval;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\TrainerPermission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Who ended an enrolment, in columns that can name either kind of person.
 *
 * The record was built for the admin's list, so the admin id and the name
 * column were the only places a remover was written down. The trainer's roster
 * removes enrolments too, and a trainer has no admin row: the trainer's name
 * went into that column with the admin id empty, so the id column said nobody
 * did it and the column's own name said admin.
 *
 * removed_by_type and removed_by_id point at the admin or the trainer. The name
 * column is removed_by_name: the snapshot the page prints.
 */
class EnrollmentRemovalAttributionTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    public function test_an_admin_removal_names_the_admin(): void
    {
        $admin = $this->signInAsAdmin();

        $student = Student::factory()->create(['name' => 'Mona Fathy', 'email' => 'mona@example.com']);
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $this->from(route('admin.students.showCourses', $student->id))
            ->post(route('admin.students.removeCourse', [$student->id, $course->id]))
            ->assertRedirect(route('admin.students.showCourses', $student->id));

        $removal = EnrollmentRemoval::firstOrFail();

        $this->assertSame(Admin::class, $removal->removed_by_type);
        $this->assertSame($admin->id, (int) $removal->removed_by_id);
        $this->assertTrue($removal->removedBy->is($admin));

        // the admin id still says the same thing, for the rows and the readers
        // that were built on it, and the snapshot is the name to print
        $this->assertSame($admin->id, (int) $removal->admin_id);
        $this->assertSame($admin->username, $removal->removed_by_name);
    }

    public function test_a_trainer_removal_names_the_trainer(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $student = $this->enrol($course, 'Amina Salah', 'amina@example.test', 'approve');
        // Removing a student is a granted ability now; these two tests are
        // about who the record names, so the trainer holds it first.
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/students/'.$student->id.'/remove')
            ->assertRedirect('/trainer/courses/'.$course->id);

        $removal = EnrollmentRemoval::firstOrFail();

        // the trainer is the person who ended it, and the record says so
        $this->assertSame(Trainer::class, $removal->removed_by_type);
        $this->assertSame($trainer->id, (int) $removal->removed_by_id);
        $this->assertTrue($removal->removedBy->is($trainer));

        // no admin did it, and the name to print is still the snapshot
        $this->assertNull($removal->admin_id);
        $this->assertSame($trainer->name, $removal->removed_by_name);
    }

    public function test_the_backfill_turns_an_existing_admin_row_into_the_morph_pair(): void
    {
        $admin = $this->signInAsAdmin();
        $student = Student::factory()->create();
        $course = Course::factory()->create();

        // A row written before the pair existed: it names the admin it knew in
        // the admin id, and has nothing in the two new columns.
        $legacy = $this->legacyRemoval($student, $course, $admin->id, $admin->username);

        // A row that named nobody has nobody to point at, and is left alone.
        $unnamed = $this->legacyRemoval($student, $course, null, null);

        $this->backfill();

        $backfilled = EnrollmentRemoval::findOrFail($legacy);
        $this->assertSame(Admin::class, $backfilled->removed_by_type);
        $this->assertSame($admin->id, (int) $backfilled->removed_by_id);
        $this->assertTrue($backfilled->removedBy->is($admin));

        // what it said before it was backfilled is still there
        $this->assertSame($admin->id, (int) $backfilled->admin_id);
        $this->assertSame($admin->username, $backfilled->removed_by_name);

        $stillUnnamed = EnrollmentRemoval::findOrFail($unnamed);
        $this->assertNull($stillUnnamed->removed_by_type);
        $this->assertNull($stillUnnamed->removed_by_id);
        $this->assertNull($stillUnnamed->removedBy);
    }

    public function test_the_students_page_names_the_admin_who_removed_the_student(): void
    {
        $admin = $this->signInAsAdmin();
        $student = Student::factory()->create();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $this->post(route('admin.students.removeCourse', [$student->id, $course->id]));

        // the label in each language, and the name the removal copied in
        foreach ([['en', 'Removed by'], ['ar', 'أزالها']] as [$locale, $label]) {
            $this->withSession(['locale' => $locale])
                ->get(route('admin.students.showCourses', $student->id))
                ->assertOk()
                ->assertSee($label)
                ->assertSee($admin->username);
        }
    }

    public function test_the_students_page_names_the_trainer_who_removed_the_student(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $student = $this->enrol($course, 'Amina Salah', 'amina@example.test', 'approve');
        // Removing a student is a granted ability now; these two tests are
        // about who the record names, so the trainer holds it first.
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/students/'.$student->id.'/remove');

        // The admin's page is where a removal is read, whoever made it: it
        // shows the trainer's name without loading the trainer to get it.
        $this->signInAsAdmin();

        foreach ([['en', 'Removed by'], ['ar', 'أزالها']] as [$locale, $label]) {
            $this->withSession(['locale' => $locale])
                ->get(route('admin.students.showCourses', $student->id))
                ->assertOk()
                ->assertSee($label)
                ->assertSee($trainer->name);
        }
    }

    public function test_the_page_prints_the_name_it_copied_when_the_account_is_gone(): void
    {
        $admin = $this->signInAsAdmin();
        $student = Student::factory()->create();
        $course = Course::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $this->post(route('admin.students.removeCourse', [$student->id, $course->id]));

        // A deleted account leaves the ids cleared and the name behind: the
        // page prints the copy, so it still says who removed the student.
        $admin->delete();
        DB::table('enrollment_removals')->update(['admin_id' => null, 'removed_by_id' => null]);

        $this->withSession(['locale' => 'en'])
            ->get(route('admin.students.showCourses', $student->id))
            ->assertOk()
            ->assertSee('Removed by')
            ->assertSee($admin->username);
    }

    /**
     * A removal written before the pair was filled in: the admin columns say
     * who it was, the new ones are empty.
     */
    private function legacyRemoval(Student $student, Course $course, ?int $adminId, ?string $name): int
    {
        return DB::table('enrollment_removals')->insertGetId([
            'student_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'course_id' => $course->id,
            'course_name' => $course->name,
            'status_at_removal' => 'approve',
            'admin_id' => $adminId,
            'removed_by_name' => $name,
            'removed_by_type' => null,
            'removed_by_id' => null,
            'removed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Run the migration's backfill again, over rows the migration never saw.
     */
    private function backfill(): void
    {
        require_once database_path('migrations/2026_12_12_140000_add_removed_by_to_enrollment_removals_table.php');

        (new \AddRemovedByToEnrollmentRemovalsTable())->backfill();
    }

    private function enrol(Course $course, string $name, string $email, string $status): Student
    {
        $student = Student::factory()->create(['name' => $name, 'email' => $email]);

        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => $status,
            'created_at' => now()->subDays(3),
            'updated_at' => now(),
        ]);

        return $student;
    }

    private function trainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        return $trainer;
    }

    private function signIn(Trainer $trainer): void
    {
        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])->assertRedirect('/trainer');
    }
}
