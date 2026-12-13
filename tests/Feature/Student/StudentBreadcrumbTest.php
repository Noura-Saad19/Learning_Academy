<?php

namespace Tests\Feature\Student;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The trail on the student pages: the homepage, the student's own account page,
 * then the page itself (student/partials/breadcrumb.blade.php).
 *
 * "Student" names the account page, so it is a link to it everywhere except on
 * that page, and any other crumb that names a page a student can reach is a
 * link too. The trail is written from the language files, so an Arabic page
 * carries Arabic crumbs.
 */
class StudentBreadcrumbTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_enrollments_page_links_the_student_crumb_to_the_account_page(): void
    {
        $student = $this->student();
        $student->courses()->attach(Course::factory()->create()->id, ['status' => 'pending']);

        $response = $this->actingAs($student, 'student')->get(route('student.enrollments'));

        $response->assertOk();
        $response->assertSee('<a href="'.route('student.profile.edit').'">Student</a>', false);
        $response->assertSee('<span aria-current="page">My Enrollments</span>', false);
    }

    public function test_the_review_page_links_every_crumb_that_names_a_page(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Programming Course 2']);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $response = $this->actingAs($student, 'student')
            ->get(route('student.reviews.edit', $course->id));

        $response->assertOk();
        $response->assertSee('<a href="'.route('student.profile.edit').'">Student</a>', false);
        $response->assertSee('<a href="'.route('student.enrollments').'">My Enrollments</a>', false);
        $response->assertSee('<span aria-current="page">Review</span>', false);
    }

    public function test_the_account_page_does_not_link_a_crumb_to_itself(): void
    {
        $response = $this->actingAs($this->student(), 'student')->get(route('student.profile.edit'));

        $response->assertOk();
        $response->assertDontSee('<a href="'.route('student.profile.edit').'">Student</a>', false);
        $response->assertSee('<span aria-current="page">My Profile</span>', false);
    }

    public function test_the_trail_is_written_in_the_language_of_the_page(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Programming Course 2']);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $response = $this->actingAs($student, 'student')->withSession(['locale' => 'ar'])
            ->get(route('student.reviews.edit', $course->id));

        $response->assertOk();
        $response->assertSee('<a href="'.route('student.profile.edit').'">الطالب</a>', false);
        $response->assertSee('<a href="'.route('student.enrollments').'">تسجيلاتي</a>', false);
        $response->assertSee('<span aria-current="page">المراجعة</span>', false);
        $response->assertDontSee('>My Enrollments<', false);
    }

    private function student(): Student
    {
        return Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);
    }
}
