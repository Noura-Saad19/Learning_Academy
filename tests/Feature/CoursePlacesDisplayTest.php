<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CoursePlacesDisplayTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedSiteWideContent();
    }

    public function test_trainer_course_cards_show_remaining_places_and_full_state_in_both_languages(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Limited course', 'capacity' => 3]);
        $this->enrollment($course, 'approve');
        $this->enrollment($course, 'pending');
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])->assertRedirect('/trainer');

        $this->withLocale('en')->get('/trainer')->assertOk()->assertSee('2 places left');
        $course->update(['capacity' => 1]);
        $this->withLocale('en')->get('/trainer')->assertOk()->assertSee('Full');
        $this->withLocale('ar')->get('/trainer')->assertOk()->assertSee('مكتملة العدد');
    }

    public function test_admin_course_list_shows_remaining_places_but_not_for_unlimited_courses(): void
    {
        $this->signInAsAdmin();
        $limited = Course::factory()->create(['name' => 'Limited course', 'capacity' => 3]);
        $this->enrollment($limited, 'approve');
        $this->enrollment($limited, 'pending');
        Course::factory()->create(['name' => 'Unlimited course', 'capacity' => null]);

        $this->withLocale('en')->get(route('admin.courses.index'))->assertOk()->assertSee('2 places left');
        $this->withLocale('ar')->get(route('admin.courses.index'))->assertOk()->assertSee('مقعدان متبقيان');
        $unlimited = $this->withLocale('en')->get(route('admin.courses.index'))->assertOk();
        $unlimited->assertSee('&mdash;', false);
        $this->assertSame(1, substr_count($unlimited->getContent(), '&mdash;'), 'only the course with no capacity gets a dash');
        $limited->update(['capacity' => 1]);
        $this->withLocale('en')->get(route('admin.courses.index'))->assertSee('Full');
        $this->assertSame(1, substr_count($this->withLocale('en')->get(route('admin.courses.index'))->getContent(), 'Full'));
    }

    public function test_public_course_page_shows_remaining_places_and_full_state_in_both_languages(): void
    {
        $course = Course::factory()->create(['name' => 'Limited course', 'capacity' => 3]);
        $this->enrollment($course, 'approve');
        $this->enrollment($course, 'pending');

        $this->withLocale('en')->get(route('front.show', [$course->category_id, $course->id]))->assertOk()->assertSee('2 places left');
        $this->withLocale('ar')->get(route('front.show', [$course->category_id, $course->id]))
            ->assertOk()->assertSee('مقعدان متبقيان');
        $course->update(['capacity' => 1]);
        $this->withLocale('en')->get(route('front.show', [$course->category_id, $course->id]))->assertSee('Full');
        // No capacity means the course takes everyone, and the page says that
        // in words rather than leaving a bare dash beside the label.
        $course->update(['capacity' => null]);
        $this->withLocale('en')->get(route('front.show', [$course->category_id, $course->id]))
            ->assertOk()->assertSee('Places left')->assertSee('Unlimited')->assertDontSee('&mdash;', false);
        $this->withLocale('ar')->get(route('front.show', [$course->category_id, $course->id]))
            ->assertOk()->assertSee('المقاعد المتبقية')->assertSee('بلا حد أقصى')->assertDontSee('&mdash;', false);
    }

    private function trainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        return $trainer;
    }

    private function enrollment(Course $course, string $status): Student
    {
        $student = Student::factory()->create();
        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $student;
    }
}
