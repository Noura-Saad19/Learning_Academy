<?php

namespace Tests\Feature\Front;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The line the course page shows a student who already asked for the course,
 * and the button under it.
 *
 * An approved student is on the course, and the lessons live on their own page:
 * the button has to go there, or the page a student reaches from the site is a
 * dead end. Pending and rejected requests keep the requests button, and a guest
 * sees the request form as before.
 */
class CourseEnrolledLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    private function student(string $name = 'Mona Ibrahim'): Student
    {
        return Student::create([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);
    }

    private function coursePage(Course $course): string
    {
        return '/category/'.$course->category_id.'/course/'.$course->id;
    }

    public function test_an_approved_student_is_sent_to_the_lessons(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel Basics']);
        $student = $this->student();
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $page = $this->actingAs($student, 'student')->get($this->coursePage($course))->assertOk();

        $page->assertSee(route('student.courses.show', $course), false);
        $page->assertSee('Go to the lessons');
        // The button under the line is the way in, not a list of requests. (The
        // header still carries the student's own navigation.)
        $page->assertDontSee(__('front.course.my_requests'), false);
    }

    public function test_a_pending_or_rejected_student_keeps_the_requests_button(): void
    {
        foreach (['pending', 'reject'] as $index => $status) {
            $course = Course::factory()->create();
            $student = $this->student('Mona '.$index);
            $student->courses()->attach($course->id, ['status' => $status]);

            $page = $this->actingAs($student, 'student')->get($this->coursePage($course))->assertOk();

            $page->assertSee(__('front.course.my_requests'), false);
            $page->assertDontSee('Go to the lessons');
        }
    }

    public function test_a_guest_still_gets_the_request_form(): void
    {
        $course = Course::factory()->create();

        $this->get($this->coursePage($course))
            ->assertOk()
            ->assertDontSee('Go to the lessons');
    }
}
