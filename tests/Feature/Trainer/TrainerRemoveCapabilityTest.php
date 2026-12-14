<?php

namespace Tests\Feature\Trainer;

use App\Models\Course;
use App\Models\EnrollmentRemoval;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\TrainerPermission;
use Database\Seeders\DemoTrainerSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Removing a student from a course is a capability the admin grants, not
 * something every trainer who teaches a course can do. It starts off for
 * everyone, the roster only offers the button to a trainer who holds it, and
 * the server refuses the request for one who does not.
 */
class TrainerRemoveCapabilityTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    public function test_every_trainer_starts_without_the_ability(): void
    {
        $trainer = Trainer::factory()->create();

        $this->assertFalse($trainer->hasAbility(TrainerPermission::REMOVE_STUDENT));
        $this->assertDatabaseCount('trainer_permissions', 0);
    }

    public function test_the_ability_is_one_row_per_trainer_and_ability(): void
    {
        $trainer = Trainer::factory()->create();

        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);

        $this->assertTrue($trainer->hasAbility(TrainerPermission::REMOVE_STUDENT));
        $this->assertDatabaseCount('trainer_permissions', 1);
        $this->assertDatabaseHas('trainer_permissions', [
            'trainer_id' => $trainer->id,
            'ability' => TrainerPermission::REMOVE_STUDENT,
        ]);
    }

    public function test_the_same_ability_cannot_be_granted_twice_by_a_second_write(): void
    {
        $trainer = Trainer::factory()->create();
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);

        $this->expectException(QueryException::class);

        DB::table('trainer_permissions')->insert([
            'trainer_id' => $trainer->id,
            'ability' => TrainerPermission::REMOVE_STUDENT,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_taking_the_ability_back_leaves_the_trainer_without_it(): void
    {
        $trainer = Trainer::factory()->create();
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);

        $trainer->revokeAbility(TrainerPermission::REMOVE_STUDENT);

        $this->assertFalse($trainer->hasAbility(TrainerPermission::REMOVE_STUDENT));
        $this->assertDatabaseCount('trainer_permissions', 0);

        // Taking back something that was never granted is not an error.
        $trainer->revokeAbility(TrainerPermission::REMOVE_STUDENT);
        $this->assertFalse($trainer->hasAbility(TrainerPermission::REMOVE_STUDENT));
    }

    public function test_deleting_a_trainer_takes_their_grants_with_them(): void
    {
        $trainer = Trainer::factory()->create();
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);
        $this->assertDatabaseCount('trainer_permissions', 1);

        $trainer->delete();

        $this->assertDatabaseCount('trainer_permissions', 0);
    }

    public function test_a_trainer_without_the_ability_has_no_remove_button(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $student = $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee('Amina Salah')
            ->assertDontSee(route('trainer.courses.remove', [$course->id, $student->id]), false)
            ->assertDontSee('>Remove<', false);
    }

    public function test_a_trainer_without_the_ability_is_refused_server_side(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $student = $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/students/'.$student->id.'/remove')
            ->assertForbidden()
            ->assertSee('The academy has not given you permission to remove students from a course.');

        // Refused means refused: the place is still taken and nothing was
        // written down as a removal.
        $this->assertSame(1, DB::table('course_student')->where('course_id', $course->id)->count());
        $this->assertSame(0, EnrollmentRemoval::count());
    }

    public function test_the_refusal_is_the_same_403_in_arabic(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $student = $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $this->signIn($trainer);

        $this->withSession(['locale' => 'ar'])
            ->post('/trainer/courses/'.$course->id.'/students/'.$student->id.'/remove')
            ->assertForbidden()
            ->assertSee('لم تمنحك الأكاديمية صلاحية إزالة الطلاب من الدورات.');

        $this->assertSame(1, DB::table('course_student')->where('course_id', $course->id)->count());
    }

    public function test_a_trainer_with_the_ability_can_remove_a_student(): void
    {
        $trainer = $this->trainer();
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $student = $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee(route('trainer.courses.remove', [$course->id, $student->id]), false);

        $this->post('/trainer/courses/'.$course->id.'/students/'.$student->id.'/remove')
            ->assertRedirect('/trainer/courses/'.$course->id)
            ->assertSessionHas('status', 'Amina Salah was removed from Laravel Basics. The place is free again.');

        $this->assertSame(0, DB::table('course_student')->where('course_id', $course->id)->count());
        $this->assertSame(1, EnrollmentRemoval::count());
    }

    public function test_another_trainers_course_is_still_not_found_rather_than_refused(): void
    {
        // A trainer who holds the ability still cannot reach someone else's
        // roster: ownership is a separate question from the capability.
        $trainer = $this->trainer();
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);
        $course = Course::factory()->for($this->trainer())->create();
        $student = $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/students/'.$student->id.'/remove')->assertNotFound();

        $this->assertSame(1, DB::table('course_student')->where('course_id', $course->id)->count());
    }

    public function test_the_email_and_csv_actions_do_not_ask_for_the_ability(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee(route('trainer.courses.email', $course->id), false)
            ->assertSee(route('trainer.courses.export', $course->id), false);

        $this->get('/trainer/courses/'.$course->id.'/roster.csv')->assertOk();
    }

    public function test_the_admin_grants_the_ability_when_creating_a_trainer(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.trainers.store'), [
            'name' => 'Mohamed Ahmed',
            'phone' => '01000000000',
            'speciality' => 'Web Development',
            'img' => \Illuminate\Http\UploadedFile::fake()->image('trainer.png'),
            'can_remove_students' => '1',
        ])->assertRedirect(route('admin.trainers.index'));

        $trainer = Trainer::where('name', 'Mohamed Ahmed')->firstOrFail();
        $this->assertTrue($trainer->hasAbility(TrainerPermission::REMOVE_STUDENT));
    }

    public function test_a_trainer_created_without_the_box_holds_nothing(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.trainers.store'), [
            'name' => 'Ahmed Fathy',
            'speciality' => 'Doctor',
            'img' => \Illuminate\Http\UploadedFile::fake()->image('trainer.png'),
            'can_remove_students' => '0',
        ])->assertRedirect(route('admin.trainers.index'));

        $trainer = Trainer::where('name', 'Ahmed Fathy')->firstOrFail();
        $this->assertFalse($trainer->hasAbility(TrainerPermission::REMOVE_STUDENT));
        $this->assertDatabaseCount('trainer_permissions', 0);
    }

    public function test_the_admin_edit_form_shows_the_grant_as_a_ticked_box(): void
    {
        $this->signInAsAdmin();
        $trainer = Trainer::factory()->create(['img' => 'nonexistent-photo.png']);
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);

        $this->get(route('admin.trainers.edit', $trainer->id))
            ->assertOk()
            ->assertViewHas('canRemoveStudents', true)
            ->assertSee('id="can_remove_students" value="1" checked', false);
    }

    public function test_the_admin_edit_form_shows_an_ungranted_trainer_unticked(): void
    {
        $this->signInAsAdmin();
        $trainer = Trainer::factory()->create(['img' => 'nonexistent-photo.png']);

        $this->get(route('admin.trainers.edit', $trainer->id))
            ->assertOk()
            ->assertViewHas('canRemoveStudents', false)
            ->assertDontSee('id="can_remove_students" value="1" checked', false)
            ->assertSee('id="can_remove_students" value="1"', false);
    }

    public function test_the_admin_takes_the_ability_back_on_the_edit_form(): void
    {
        $this->signInAsAdmin();
        $trainer = Trainer::factory()->create(['img' => 'nonexistent-photo.png']);
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);

        $this->post(route('admin.trainers.update'), [
            'id' => $trainer->id,
            'name' => $trainer->name,
            'speciality' => $trainer->speciality,
            'can_remove_students' => '0',
        ])->assertRedirect(route('admin.trainers.index'));

        $this->assertFalse($trainer->fresh()->hasAbility(TrainerPermission::REMOVE_STUDENT));
        $this->assertDatabaseCount('trainer_permissions', 0);
    }

    public function test_the_admin_grants_the_ability_to_an_existing_trainer(): void
    {
        $this->signInAsAdmin();
        $trainer = Trainer::factory()->create(['img' => 'nonexistent-photo.png']);

        $this->post(route('admin.trainers.update'), [
            'id' => $trainer->id,
            'name' => $trainer->name,
            'speciality' => $trainer->speciality,
            'can_remove_students' => '1',
        ])->assertRedirect(route('admin.trainers.index'));

        $this->assertTrue($trainer->fresh()->hasAbility(TrainerPermission::REMOVE_STUDENT));
    }

    public function test_the_checkbox_is_labelled_in_both_languages(): void
    {
        $this->signInAsAdmin();

        $this->get(route('admin.trainers.create'))
            ->assertOk()
            // The label says which courses: their own, and no others.
            ->assertSee('May remove students, from the courses they teach and no others')
            ->assertSee('Off unless you tick it.')
            ->assertSee('no power over another trainer');

        $this->withSession(['locale' => 'ar'])->get(route('admin.trainers.create'))
            ->assertOk()
            ->assertSee('يمكنه إزالة الطلاب، من الدورات التي يدرّسها هو فقط')
            ->assertSee('مغلقة ما لم تُفعّلها.')
            ->assertSee('ولا تمنحه سلطة على دورة مدرّب آخر');
    }

    public function test_the_demo_trainer_holds_the_ability_and_no_other_seeded_trainer_does(): void
    {
        $this->app->instance('env', 'local');
        $this->seed();

        $demo = Trainer::where('email', \App\Support\LocalTrainerDemo::EMAIL)->firstOrFail();
        $this->assertTrue($demo->hasAbility(TrainerPermission::REMOVE_STUDENT));

        // The five trainers the catalog is seeded with are granted nothing.
        $this->assertSame(6, Trainer::count());
        $this->assertSame(1, DB::table('trainer_permissions')->count());
        $this->assertSame($demo->id, (int) DB::table('trainer_permissions')->value('trainer_id'));

        foreach (Trainer::where('id', '!=', $demo->id)->get() as $other) {
            $this->assertFalse($other->hasAbility(TrainerPermission::REMOVE_STUDENT));
        }
    }

    public function test_the_demo_trainer_can_use_the_button_the_demo_shows(): void
    {
        $this->app->instance('env', 'local');
        $this->seed(DemoTrainerSeeder::class);

        $demo = Trainer::where('email', \App\Support\LocalTrainerDemo::EMAIL)->firstOrFail();
        $course = $demo->courses()->firstOrFail();
        $student = Student::where('email', 'trainer-demo-approve@learningacademy.test')->firstOrFail();

        $this->signIn($demo, DemoTrainerSeeder::PASSWORD);

        $this->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee(route('trainer.courses.remove', [$course->id, $student->id]), false);

        $this->post('/trainer/courses/'.$course->id.'/students/'.$student->id.'/remove', ['_token' => session()->token()])
            ->assertRedirect('/trainer/courses/'.$course->id);

        $this->assertSame(1, EnrollmentRemoval::count());
    }

    private function enrol(Course $course, string $name, string $email): Student
    {
        $student = Student::factory()->create(['name' => $name, 'email' => $email]);

        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'approve',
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

    private function signIn(Trainer $trainer, ?string $password = null): void
    {
        Auth::forgetGuards();

        // A test that puts the app in the local environment turns the real
        // CSRF check back on, so the form carries its token either way.
        $this->withSession(['_token' => 'remove-capability-csrf-token']);

        $this->post('/trainer/login', [
            'email' => $trainer->email,
            'password' => $password ?? self::PASSWORD,
            '_token' => session()->token(),
        ])->assertRedirect('/trainer');
    }
}
