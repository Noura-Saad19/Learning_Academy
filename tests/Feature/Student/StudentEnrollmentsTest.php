<?php

namespace Tests\Feature\Student;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentEnrollmentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_guest_is_sent_to_the_student_login_page(): void
    {
        $this->get(route('student.enrollments'))
            ->assertRedirect(route('student.login'));
    }

    public function test_a_student_sees_their_requests_and_their_statuses(): void
    {
        $student = $this->student();

        $pending = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $approved = Course::factory()->create(['name' => 'Advanced PHP']);
        $rejected = Course::factory()->create(['name' => 'UI Basics']);

        $student->courses()->attach($pending->id, ['status' => 'pending']);
        $student->courses()->attach($approved->id, ['status' => 'approve']);
        $student->courses()->attach($rejected->id, ['status' => 'reject']);

        $response = $this->actingAs($student, 'student')->get(route('student.enrollments'));

        $response->assertOk();
        $response->assertSee('Laravel From Scratch');
        $response->assertSee('Advanced PHP');
        $response->assertSee('UI Basics');
        $response->assertSee('Pending');
        $response->assertSee('Approved');
        $response->assertSee('Rejected');
    }

    public function test_a_student_does_not_see_another_students_requests(): void
    {
        $student = $this->student();
        $other = Student::create([
            'name' => 'Other Student',
            'email' => 'other@example.com',
            'password' => Hash::make('secret-password'),
        ]);

        $ownCourse = Course::factory()->create(['name' => 'My Own Course']);
        $otherCourse = Course::factory()->create(['name' => 'Someone Elses Course']);

        $student->courses()->attach($ownCourse->id, ['status' => 'pending']);
        $other->courses()->attach($otherCourse->id, ['status' => 'pending']);

        $response = $this->actingAs($student, 'student')->get(route('student.enrollments'));

        $response->assertOk();
        $response->assertSee('My Own Course');
        $response->assertDontSee('Someone Elses Course');
    }

    public function test_a_student_without_requests_sees_the_empty_state(): void
    {
        $response = $this->actingAs($this->student(), 'student')->get(route('student.enrollments'));

        $response->assertOk();
        $response->assertSee('You have not asked to enroll in any course yet.');
    }

    public function test_an_admin_session_does_not_open_the_student_area(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get(route('student.enrollments'))
            ->assertRedirect(route('student.login'));
    }

    private function student(): Student
    {
        return Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
        ]);
    }
}
