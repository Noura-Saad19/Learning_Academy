<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Approve, reject, every delete and logout used to be GET routes, so a link a
 * browser prefetches or a mail client follows could approve an enrolment or
 * delete a course, with no CSRF token in the way. They are POST only now.
 *
 * The two halves of that are tested here: the old GET reaches nothing, and the
 * POST still does the work the dashboard depends on.
 */
class StateChangingActionsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Photos this test wrote itself, so it can delete records that point at
     * them without touching the photos the project ships.
     *
     * @var string[]
     */
    private $ownPhotos = [];

    private function ownPhoto(string $directory): string
    {
        $name = 'test-'.Str::lower(Str::random(12)).'.png';

        File::ensureDirectoryExists(public_path('uploads/'.$directory));
        File::put(public_path('uploads/'.$directory.'/'.$name), 'a photo only this test owns');
        $this->ownPhotos[] = 'uploads/'.$directory.'/'.$name;

        return $name;
    }

    protected function tearDown(): void
    {
        foreach ($this->ownPhotos as $relative) {
            File::delete(public_path($relative));
        }

        parent::tearDown();
    }

    private function enroll(Student $student, Course $course): void
    {
        $student->courses()->attach($course->id, ['status' => 'pending']);
    }

    private function enrollmentStatus(Student $student, Course $course): ?string
    {
        return DB::table('course_student')
            ->where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->value('status');
    }

    public function test_a_get_request_to_a_state_changing_route_changes_nothing(): void
    {
        $this->signInAsAdmin();

        $category = Category::factory()->create();
        $trainer = Trainer::factory()->create();
        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $this->enroll($student, $course);

        $urls = [
            route('admin.cats.delete', $category->id),
            route('admin.trainers.delete', $trainer->id),
            route('admin.courses.delete', $course->id),
            route('admin.courses.archive', $course->id),
            route('admin.courses.unarchive', $course->id),
            route('admin.students.delete', $student->id),
            route('admin.students.archive', $student->id),
            route('admin.students.unarchive', $student->id),
            route('admin.students.approveCourses', [$student->id, $course->id]),
            route('admin.students.rejectCourses', [$student->id, $course->id]),
            route('admin.students.removeCourse', [$student->id, $course->id]),
            route('admin.logout'),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertStatus(405);
        }

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('trainers', ['id' => $trainer->id]);
        $this->assertDatabaseHas('courses', ['id' => $course->id]);
        $this->assertDatabaseHas('students', ['id' => $student->id]);
        $this->assertSame('pending', $this->enrollmentStatus($student, $course));
        $this->assertNull($course->fresh()->archived_at);
        $this->assertNull($student->fresh()->archived_at);
        $this->assertAuthenticated('admin');
    }

    public function test_a_post_request_still_does_the_work(): void
    {
        $this->signInAsAdmin();

        // A delete removes the photo its record points at, so the two records
        // deleted here carry files of their own. The factories used to hand out
        // the names of the seeded photos, and this test then deleted those
        // tracked files from the checkout.
        $trainerPhoto = $this->ownPhoto('trainers');
        $coursePhoto = $this->ownPhoto('Courses');

        $category = Category::factory()->create();
        $this->from(route('admin.cats.index'))
            ->post(route('admin.cats.delete', $category->id))
            ->assertRedirect(route('admin.cats.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);

        $trainer = Trainer::factory()->create(['img' => $trainerPhoto]);
        $this->from(route('admin.trainers.index'))->post(route('admin.trainers.delete', $trainer->id));
        $this->assertDatabaseMissing('trainers', ['id' => $trainer->id]);
        $this->assertFileDoesNotExist(public_path('uploads/trainers/'.$trainerPhoto));

        $course = Course::factory()->create(['img' => $coursePhoto]);
        $this->from(route('admin.courses.index'))->post(route('admin.courses.delete', $course->id));
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
        $this->assertFileDoesNotExist(public_path('uploads/Courses/'.$coursePhoto));

        // and the photos the project ships are exactly where they were
        $this->assertFileExists(public_path('uploads/trainers/1.png'));
        $this->assertFileExists(public_path('uploads/Courses/11.png'));

        $student = Student::factory()->create();
        $this->from(route('admin.students.index'))->post(route('admin.students.delete', $student->id));
        $this->assertDatabaseMissing('students', ['id' => $student->id]);

        $approved = Student::factory()->create();
        $approvedCourse = Course::factory()->create();
        $this->enroll($approved, $approvedCourse);
        $this->from(route('admin.students.showCourses', $approved->id))
            ->post(route('admin.students.approveCourses', [$approved->id, $approvedCourse->id]));
        $this->assertSame('approve', $this->enrollmentStatus($approved, $approvedCourse));

        $rejected = Student::factory()->create();
        $rejectedCourse = Course::factory()->create();
        $this->enroll($rejected, $rejectedCourse);
        $this->from(route('admin.students.showCourses', $rejected->id))
            ->post(route('admin.students.rejectCourses', [$rejected->id, $rejectedCourse->id]), ['rejection_reason' => 'payment_window']);
        $this->assertSame('reject', $this->enrollmentStatus($rejected, $rejectedCourse));

        $this->post(route('admin.logout'));
        $this->assertGuest('admin');
    }

    public function test_every_destructive_delete_asks_before_it_runs(): void
    {
        $this->signInAsAdmin();

        Category::factory()->create(['name' => 'English']);
        Trainer::factory()->create(['name' => 'Robert Hayes']);
        Course::factory()->create(['name' => 'PHP Basics']);
        Student::factory()->create(['name' => 'Mona Ibrahim']);

        $pages = [
            route('admin.cats.index') => 'Delete the category',
            route('admin.trainers.index') => 'Delete the trainer',
            route('admin.courses.index') => 'Delete the course',
            route('admin.students.index') => 'Delete the student',
        ];

        foreach ($pages as $url => $wording) {
            $this->get($url)->assertOk()->assertSee('data-confirm="'.$wording, false);
        }
    }
}
