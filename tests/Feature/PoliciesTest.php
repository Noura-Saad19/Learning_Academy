<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Course;
use App\Models\Review;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * What the policies answer, asked directly.
 *
 * The routes are covered by the feature tests around them. These ask the gates
 * the same questions, so a rule that moved into a policy can be checked without
 * a request, and so a guard that should never satisfy an ability is shown not
 * to.
 */
class PoliciesTest extends TestCase
{
    use RefreshDatabase;

    private function course(Trainer $trainer): Course
    {
        $category = Category::create(['name' => 'Design']);

        return Course::create([
            'name' => 'Laravel',
            'price' => 10,
            'small_desc' => 'short',
            'desc' => 'long',
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'language' => 'en',
            'img' => 'x.png',
        ]);
    }

    private function student(): Student
    {
        return Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);
    }

    public function test_an_admin_may_manage_the_catalog(): void
    {
        $admin = Admin::factory()->create();
        $category = Category::create(['name' => 'Design']);
        $trainer = Trainer::factory()->create();
        $course = $this->course($trainer);
        $student = $this->student();
        $review = Review::create([
            'student_id' => $student->id, 'course_id' => $course->id, 'rating' => 5, 'body' => 'Good',
        ]);

        $gate = Gate::forUser($admin);

        foreach (['viewAny', 'create'] as $ability) {
            $this->assertTrue($gate->allows($ability, Category::class), 'category '.$ability);
            $this->assertTrue($gate->allows($ability, Course::class), 'course '.$ability);
            $this->assertTrue($gate->allows($ability, Trainer::class), 'trainer '.$ability);
            $this->assertTrue($gate->allows($ability, Student::class), 'student '.$ability);
        }

        $this->assertTrue($gate->allows('update', $category));
        $this->assertTrue($gate->allows('delete', $category));
        $this->assertTrue($gate->allows('update', $course));
        $this->assertTrue($gate->allows('delete', $course));
        $this->assertTrue($gate->allows('archive', $course));
        $this->assertTrue($gate->allows('unarchive', $course));
        $this->assertTrue($gate->allows('decide', $course));
        $this->assertTrue($gate->allows('update', $trainer));
        $this->assertTrue($gate->allows('delete', $trainer));
        $this->assertTrue($gate->allows('update', $student));
        $this->assertTrue($gate->allows('delete', $student));
        $this->assertTrue($gate->allows('archive', $student));
        $this->assertTrue($gate->allows('unarchive', $student));
        $this->assertTrue($gate->allows('removeCourse', $student));
        $this->assertTrue($gate->allows('recordPayment', $student));
        $this->assertTrue($gate->allows('assignCourses', Student::class));
        $this->assertTrue($gate->allows('decideEnrollment', Student::class));
        $this->assertTrue($gate->allows('viewEnrollmentQueue', Student::class));
        $this->assertTrue($gate->allows('moderate', $review));
        $this->assertTrue($gate->allows('access-admin'));
    }

    public function test_a_trainer_works_on_their_own_courses_and_profile_only(): void
    {
        $trainer = Trainer::factory()->create();
        $other = Trainer::factory()->create();
        $own = $this->course($trainer);
        $foreign = $this->course($other);
        $student = $this->student();

        $gate = Gate::forUser($trainer);

        $this->assertTrue($gate->allows('view', $own));
        $this->assertFalse($gate->allows('decide', $own));
        $this->assertTrue($gate->allows('viewAny', Course::class));

        $this->assertFalse($gate->allows('view', $foreign));
        $this->assertFalse($gate->allows('decide', $foreign));
        $this->assertFalse($gate->allows('create', Course::class));
        $this->assertFalse($gate->allows('delete', $own));
        $this->assertFalse($gate->allows('archive', $own));

        $this->assertTrue($gate->allows('view', $trainer));
        $this->assertTrue($gate->allows('update', $trainer));
        $this->assertTrue($gate->allows('updatePassword', $trainer));
        $this->assertFalse($gate->allows('update', $other));
        $this->assertFalse($gate->allows('updatePassword', $other));

        // The dashboard is the admin's, and the catalog's records are not the
        // trainer's to manage.
        $this->assertFalse($gate->allows('access-admin'));
        $this->assertFalse($gate->allows('viewAny', Student::class));
        $this->assertFalse($gate->allows('update', $student));
    }

    public function test_a_student_satisfies_none_of_the_guarded_abilities(): void
    {
        $student = $this->student();
        $admin = Admin::factory()->create();
        $course = $this->course(Trainer::factory()->create());

        $gate = Gate::forUser($student);

        $this->assertFalse($gate->allows('access-admin'));
        $this->assertFalse($gate->allows('viewAny', Course::class));
        $this->assertFalse($gate->allows('view', $course));
        $this->assertFalse($gate->allows('viewAny', Student::class));
        $this->assertFalse($gate->allows('update', $student));
        $this->assertFalse($gate->allows('view', $admin));
    }

    public function test_an_admin_only_edits_their_own_account(): void
    {
        $admin = Admin::factory()->create();
        $other = Admin::factory()->create();

        $gate = Gate::forUser($admin);

        $this->assertTrue($gate->allows('view', $admin));
        $this->assertTrue($gate->allows('update', $admin));
        $this->assertTrue($gate->allows('updatePassword', $admin));

        $this->assertFalse($gate->allows('view', $other));
        $this->assertFalse($gate->allows('update', $other));
        $this->assertFalse($gate->allows('updatePassword', $other));
    }
}
