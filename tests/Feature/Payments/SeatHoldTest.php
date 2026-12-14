<?php

namespace Tests\Feature\Payments;

use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * The place an unpaid request keeps.
 *
 * Asking for a place holds it for the payment window, so a student cannot sit
 * on the last seat for ever without paying. When the window runs out the place
 * goes back to the course and the payment is marked expired; the request itself
 * stays, waiting for the academy's answer, because a student who did not pay is
 * not a student who was rejected.
 */
class SeatHoldTest extends PaymentScenario
{
    public function test_the_hold_expires_and_the_place_goes_back(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel Basics', 'capacity' => 1]);
        $first = $this->student('First Student', 'first@example.com');
        $second = $this->student('Second Student', 'second@example.com');

        $held = $this->requestPlace($first, $course);
        $waiting = $this->requestPlace($second, $course);

        // the second request is in the queue but holds nothing: the one place
        // is being held by the first
        $this->assertTrue($held->holdIsActive());
        $this->assertNull($waiting->hold_expires_at);

        $this->travel(49)->hours();

        $this->artisan('payments:release-expired')->assertExitCode(0);

        $released = $held->fresh();
        $this->assertNotNull($released->expired_at);
        $this->assertSame('unpaid-expired', $released->state());
        // the money was never taken, so it is not a failed payment
        $this->assertSame(Payment::UNPAID, $released->status);

        // the request is still there and it is closed, with the reason on the
        // row: the place went back because the link ran out, and the student is
        // told once so they can ask again. It is not a rejection by the academy.
        $this->assertSame('reject', $this->requestStatus($first, $course));
        $this->assertNotNull(DB::table('course_student')
            ->where('student_id', $first->id)
            ->where('course_id', $course->id)
            ->value('expired_at'));

        // and the place is free for the request that was next in line
        $this->admin();
        $this->post(route('admin.students.approveCourses', [$second->id, $course->id]))
            ->assertRedirect();

        $this->assertSame('approve', $this->requestStatus($second, $course));
        $this->assertSame(1, DB::table('course_student')->where('course_id', $course->id)->where('status', 'approve')->count());
    }

    public function test_a_paid_request_never_loses_its_place(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel Basics', 'capacity' => 1]);
        $student = $this->student();

        $payment = $this->requestPlace($student, $course);

        $this->post($this->simulateUrl($payment))->assertRedirect();
        $this->assertSame(Payment::PAID, $payment->fresh()->status);

        // long after the window, and after the command that releases holds
        $this->travel(30)->days();
        $this->artisan('payments:release-expired')->assertExitCode(0);

        $paid = $payment->fresh();
        $this->assertSame(Payment::PAID, $paid->status);
        $this->assertNull($paid->expired_at);

        // the academy can still confirm the place, and it is still there
        $this->admin();
        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]))->assertRedirect();

        $this->assertSame('approve', $this->requestStatus($student, $course));
    }

    public function test_the_last_place_cannot_be_sold_twice(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel Basics', 'capacity' => 1]);
        $first = $this->student('First Student', 'first@example.com');
        $second = $this->student('Second Student', 'second@example.com');

        $held = $this->requestPlace($first, $course);
        $this->requestPlace($second, $course);

        $this->admin();

        // the place is held by an unpaid request, so the second one cannot be
        // confirmed into it
        $this->post(route('admin.students.approveCourses', [$second->id, $course->id]))
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'is full'));
        $this->assertSame('pending', $this->requestStatus($second, $course));

        // once the holder has paid, they are the one who gets it
        $this->post($this->simulateUrl($held))->assertRedirect();
        $this->post(route('admin.students.approveCourses', [$first->id, $course->id]))->assertRedirect();

        $this->assertSame('approve', $this->requestStatus($first, $course));
        $this->assertSame('pending', $this->requestStatus($second, $course));
        $this->assertSame(1, DB::table('course_student')->where('course_id', $course->id)->where('status', 'approve')->count());
    }

    public function test_a_student_the_academy_already_confirmed_is_not_dropped_when_the_window_passes(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel Basics', 'capacity' => 1]);
        $student = $this->student();

        $payment = $this->requestPlace($student, $course);

        $this->admin();
        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]))->assertRedirect();
        $this->assertSame('approve', $this->requestStatus($student, $course));

        $this->travel(49)->hours();
        $this->artisan('payments:release-expired')->assertExitCode(0);

        // the place is theirs, paid or not: the fee is the academy's to chase,
        // not a reason to take a confirmed place away
        $this->assertNull($payment->fresh()->expired_at);
        $this->assertSame('approve', $this->requestStatus($student, $course));
    }

    public function test_the_command_says_how_many_places_it_released(): void
    {
        Mail::fake();

        $course = $this->course(['capacity' => 5]);

        $this->requestPlace($this->student('First Student', 'first@example.com'), $course);
        $this->requestPlace($this->student('Second Student', 'second@example.com'), $course);

        $this->travel(49)->hours();

        $this->artisan('payments:release-expired')
            ->expectsOutput('2 places were released.')
            ->assertExitCode(0);

        $this->assertSame(2, Payment::whereNotNull('expired_at')->count());
    }

    public function test_reading_the_page_agrees_with_the_command_before_it_runs(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->travel(49)->hours();

        // no command has run, and the page still reads the place as released,
        // because the window on the row is what decides
        $this->assertSame('unpaid-expired', $payment->fresh()->state());

        $this->get($this->payUrl($payment))
            ->assertOk()
            ->assertSee('The place was released');
    }
}
