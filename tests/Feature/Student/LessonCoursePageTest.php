<?php

namespace Tests\Feature\Student;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The course page a student reads: the lessons in the trainer's order, what is
 * still unopened, and nothing that is still a draft.
 */
class LessonCoursePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_page_lists_the_lessons_in_order_and_leaves_the_drafts_out(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel Basics']);
        $student = $this->approved($course);

        Lesson::factory()->for($course)->create(['title' => 'Second in line', 'position' => 2, 'visibility' => Lesson::VISIBILITY_PREVIEW]);
        Lesson::factory()->for($course)->create(['title' => 'First in line', 'position' => 1, 'visibility' => Lesson::VISIBILITY_PUBLISHED]);
        Lesson::factory()->for($course)->create(['title' => 'Still a draft', 'position' => 3, 'visibility' => Lesson::VISIBILITY_DRAFT]);

        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$course->id)
            ->assertOk()
            ->assertSee('Laravel Basics')
            ->assertSeeInOrder(['First in line', 'Second in line'])
            ->assertDontSee('Still a draft')
            ->assertSee('2 lessons');
    }

    public function test_a_lesson_is_marked_unopened_until_the_student_opens_it(): void
    {
        $course = Course::factory()->create();
        $student = $this->approved($course);
        $first = Lesson::factory()->for($course)->create(['title' => 'Opened already', 'position' => 1]);
        $second = Lesson::factory()->for($course)->create(['title' => 'Not opened yet', 'position' => 2]);

        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$course->id)
            ->assertOk()
            ->assertSee(__('student.lessons.new'))
            // Nothing is finished yet, and opening a lesson will not change
            // that: the count is the student's own mark, not their visits.
            ->assertSee(__('student.lessons.progress_done', ['done' => 0]));

        $this->actingAs($student, 'student')->get('/student/lessons/'.$first->id)->assertOk();

        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$course->id)
            ->assertOk()
            ->assertSee(__('student.lessons.opened'))
            ->assertSee(__('student.lessons.new'))
            ->assertSee(__('student.lessons.progress_done', ['done' => 0]));

        // Opening the same lesson twice is one record, not two.
        $this->actingAs($student, 'student')->get('/student/lessons/'.$first->id)->assertOk();
        $this->actingAs($student, 'student')->get('/student/lessons/'.$first->id)->assertOk();
        $this->assertSame(1, DB::table('lesson_progress')->where('lesson_id', $first->id)->count());
        $this->assertSame(0, DB::table('lesson_progress')->where('lesson_id', $second->id)->count());
    }

    public function test_a_course_with_no_lessons_says_so_instead_of_showing_an_empty_table(): void
    {
        $course = Course::factory()->create();
        $student = $this->approved($course);

        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$course->id)
            ->assertOk()
            ->assertSee(__('student.lessons.empty_title'))
            ->assertDontSee('<table', false);
    }

    public function test_a_student_reads_a_lesson_between_its_neighbours(): void
    {
        $course = Course::factory()->create();
        $student = $this->approved($course);
        Lesson::factory()->for($course)->create(['title' => 'Before it', 'position' => 1]);
        $middle = Lesson::factory()->for($course)->create(['title' => 'The one in the middle', 'position' => 2]);
        Lesson::factory()->for($course)->create(['title' => 'After it', 'position' => 3]);

        $this->actingAs($student, 'student')
            ->get('/student/lessons/'.$middle->id)
            ->assertOk()
            ->assertSee(__('student.lessons.previous'))
            ->assertSee(__('student.lessons.next'))
            ->assertSee('Before it')
            ->assertSee('After it');
    }

    private function approved(Course $course): Student
    {
        $student = Student::factory()->create([
            'email' => 'reader-'.$course->id.'@example.test',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);

        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'approve',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $student;
    }
}
