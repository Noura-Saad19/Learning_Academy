<?php

namespace Tests\Feature\Student;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * A student who has paid opens the lessons without waiting for the academy.
 *
 * The decision is the student's own: money in, lessons open, with the request
 * still sitting with the academy and the page saying so. Everything the rule
 * does not cover is checked beside it, because each of those cases is one line
 * away from the paid one: a request with no payment, a rejection that arrived
 * after the payment, a refund, a failed payment, and a payment for a different
 * course.
 *
 * The page and the route that streams the bytes are asked the same question in
 * the same test, so a page that shows a lesson the file route refuses cannot
 * pass here.
 */
class PaidPendingLessonAccessTest extends TestCase
{
    use RefreshDatabase;

    private const MP4 = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom";

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
        Storage::fake('lessons');
    }

    public function test_a_paid_student_whose_request_is_still_waiting_opens_the_lesson_and_its_file(): void
    {
        $lesson = $this->videoLesson();
        $student = $this->studentOn($lesson->course, 'pending');
        $this->payment($lesson->course, $student, Payment::PAID);

        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$lesson->course_id)
            ->assertOk()
            ->assertSee('Your payment went through, so the lessons below are open to you.')
            ->assertSee('Your request is still with the academy')
            ->assertSee('The first hour');

        $this->actingAs($student, 'student')
            ->get('/student/lessons/'.$lesson->id)
            ->assertOk()
            ->assertSee('The first hour');

        $this->actingAs($student, 'student')
            ->get('/student/lessons/'.$lesson->id.'/content')
            ->assertOk()
            ->assertHeader('Content-Type', 'video/mp4');
    }

    public function test_a_request_with_no_payment_is_still_waiting_and_gets_nothing(): void
    {
        $lesson = $this->videoLesson();
        $student = $this->studentOn($lesson->course, 'pending');

        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$lesson->course_id)
            ->assertForbidden()
            ->assertSee('Your request for this course is still waiting for the academy.');

        $this->actingAs($student, 'student')
            ->get('/student/lessons/'.$lesson->id)
            ->assertForbidden();

        $this->actingAs($student, 'student')
            ->get('/student/lessons/'.$lesson->id.'/content')
            ->assertForbidden();
    }

    public function test_a_rejection_stands_even_after_the_money_arrived(): void
    {
        $lesson = $this->videoLesson();
        $student = $this->studentOn($lesson->course, 'reject');
        $this->payment($lesson->course, $student, Payment::PAID);

        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$lesson->course_id)
            ->assertForbidden()
            ->assertSee('Your request for this course was not approved');

        $this->actingAs($student, 'student')
            ->get('/student/lessons/'.$lesson->id.'/content')
            ->assertForbidden();
    }

    public function test_a_refunded_payment_does_not_open_the_lessons(): void
    {
        $lesson = $this->videoLesson();
        $student = $this->studentOn($lesson->course, 'pending');
        $this->payment($lesson->course, $student, Payment::REFUNDED);

        $this->actingAs($student, 'student')
            ->get('/student/lessons/'.$lesson->id)
            ->assertForbidden();
    }

    public function test_a_failed_payment_does_not_open_the_lessons(): void
    {
        $lesson = $this->videoLesson();
        $student = $this->studentOn($lesson->course, 'pending');
        $this->payment($lesson->course, $student, Payment::FAILED);

        $this->actingAs($student, 'student')
            ->get('/student/lessons/'.$lesson->id)
            ->assertForbidden();
    }

    public function test_a_payment_for_another_course_does_not_open_this_one(): void
    {
        $lesson = $this->videoLesson();
        $other = Course::factory()->create();
        $student = $this->studentOn($lesson->course, 'pending');
        $this->payment($other, $student, Payment::PAID);

        $this->actingAs($student, 'student')
            ->get('/student/lessons/'.$lesson->id)
            ->assertForbidden();
    }

    public function test_a_payment_that_names_the_enrolment_counts_even_without_the_student_columns(): void
    {
        // The rows written before a payment knew which enrolment it paid for
        // carry the pair; the newer ones name the enrolment. Both answer.
        $lesson = $this->videoLesson();
        $student = $this->studentOn($lesson->course, 'pending');
        $enrolment = DB::table('course_student')
            ->where('course_id', $lesson->course_id)->where('student_id', $student->id)->value('id');

        Payment::create([
            'course_student_id' => $enrolment,
            'student_id' => $student->id,
            'course_id' => $lesson->course_id,
            'amount' => 150000,
            'status' => Payment::PAID,
            'method' => Payment::GATEWAY_PAYMOB,
            'paid_at' => now(),
        ]);

        $this->actingAs($student, 'student')
            ->get('/student/lessons/'.$lesson->id)
            ->assertOk();
    }

    private function payment(Course $course, Student $student, string $status): Payment
    {
        $enrolment = DB::table('course_student')
            ->where('course_id', $course->id)->where('student_id', $student->id)->value('id');

        return Payment::create([
            'course_student_id' => $enrolment,
            'student_id' => $student->id,
            'course_id' => $course->id,
            'amount' => 150000,
            'status' => $status,
            'method' => Payment::GATEWAY_PAYMOB,
            'paid_at' => $status === Payment::PAID ? now() : null,
        ]);
    }

    private function videoLesson(): Lesson
    {
        $course = Course::factory()->create();
        $lesson = Lesson::factory()->for($course)->create([
            'position' => 1,
            'title' => 'The first hour',
            'kind' => Lesson::KIND_VIDEO,
            'body' => null,
            'visibility' => Lesson::VISIBILITY_PUBLISHED,
        ]);

        $path = 'courses/'.$course->id.'/'.$lesson->id.'-clip.mp4';
        Storage::disk('lessons')->put($path, self::MP4.str_repeat('x', 32));

        $lesson->forceFill([
            'content_path' => $path,
            'content_name' => 'clip.mp4',
            'content_mime' => 'video/mp4',
            'content_size' => strlen(self::MP4.str_repeat('x', 32)),
        ])->save();

        return $lesson->fresh();
    }

    private function studentOn(Course $course, string $status): Student
    {
        $student = Student::factory()->create([
            'email' => $status.'-'.$course->id.'@example.test',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);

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
