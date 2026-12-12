<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\EnrollmentRemoval;
use App\Models\Student;
use App\Models\Trainer;
use App\Support\EmptyValue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A missing value is a dash, not a phrase. The screens used to say "not exist",
 * "Not recorded" and "Unknown", which read like a status of their own.
 */
class EmptyValueTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_helper_turns_an_absence_into_one_dash(): void
    {
        $this->assertSame('—', EmptyValue::of(null));
        $this->assertSame('—', EmptyValue::of(''));
        $this->assertSame('—', EmptyValue::of('   '));

        // A value that is present stays exactly as it was, including zero.
        $this->assertSame('01000000000', EmptyValue::of('01000000000'));
        $this->assertSame('0', EmptyValue::of(0));
        $this->assertSame('0', EmptyValue::of('0'));
    }

    public function test_the_trainers_list_shows_a_dash_where_a_phone_is_missing(): void
    {
        $this->signInAsAdmin();

        Trainer::factory()->create(['name' => 'No Phone Trainer', 'phone' => null]);
        Trainer::factory()->create(['name' => 'Has Phone Trainer', 'phone' => '01000000000']);

        $response = $this->get(route('admin.trainers.index'));
        $response->assertOk();
        $response->assertSee('No Phone Trainer');
        $response->assertSee('01000000000');
        $response->assertSee('—');
        $response->assertDontSee('not exist');
    }

    public function test_the_removal_history_shows_a_dash_for_what_was_not_recorded(): void
    {
        $this->signInAsAdmin();
        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $student->courses()->attach($course->id, ['status' => 'pending']);

        EnrollmentRemoval::create([
            'student_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'course_id' => $course->id,
            'course_name' => $course->name,
            'status_at_removal' => 'pending',
            'admin_id' => null,
            'removed_by_name' => null,
            'removed_at' => now(),
        ]);

        $response = $this->get(route('admin.students.showCourses', $student->id));
        $response->assertOk();
        // the admin who removed it was not recorded; the date was
        $response->assertSee('—');
        $response->assertDontSee('Not recorded');
    }

    public function test_the_arabic_pages_show_the_same_dash(): void
    {
        $this->signInAsAdmin();
        Trainer::factory()->create(['name' => 'No Phone Trainer', 'phone' => null]);

        $this->withSession(['locale' => 'ar'])
            ->get(route('admin.trainers.index'))
            ->assertOk()
            ->assertSee('—')
            ->assertDontSee('غير مسجَّل');
    }
}
