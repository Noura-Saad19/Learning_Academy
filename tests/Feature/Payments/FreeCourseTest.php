<?php

namespace Tests\Feature\Payments;

use App\Models\Course;
use App\Models\Payment;
use App\Models\Student;
use App\Support\RevenueReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * A course that costs nothing.
 *
 * A payment row records money a gateway takes. A free course takes none, so it
 * writes no row at all: no hold that can expire, nothing for the revenue report
 * to count as a payment, and nothing for the pay button or the test button to
 * settle.
 */
class FreeCourseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    private function student(): Student
    {
        return Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.test',
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);
    }

    public function test_a_free_course_writes_no_payment_row_at_all(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Free Open Day', 'price' => 0, 'capacity' => 20]);

        $this->actingAs($student, 'student')
            ->post(route('student.enrollments.request', $course->id))
            ->assertRedirect();

        // the request exists, and nothing about money does
        $this->assertSame(1, DB::table('course_student')->where('student_id', $student->id)->count());
        $this->assertSame(0, Payment::where('student_id', $student->id)->count());
    }

    public function test_the_students_own_page_says_the_course_is_free(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Free Open Day', 'price' => 0, 'capacity' => 20]);

        $this->actingAs($student, 'student')->post(route('student.enrollments.request', $course->id));

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertSee(__('student.enrollments.free'))
            ->assertDontSee(__('student.enrollments.pay_now'));
    }

    public function test_a_priced_course_still_writes_the_payment_it_always_did(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['price' => 1500, 'capacity' => 20]);

        $this->actingAs($student, 'student')->post(route('student.enrollments.request', $course->id));

        $payment = Payment::where('student_id', $student->id)->firstOrFail();

        $this->assertSame(150000, (int) $payment->amount);
        $this->assertSame(Payment::UNPAID, $payment->status);
    }

    public function test_the_revenue_report_counts_nothing_for_a_free_enrolment(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['price' => 0, 'capacity' => 20]);

        $this->actingAs($student, 'student')->post(route('student.enrollments.request', $course->id));

        $totals = (new RevenueReport(now()->subDay(), now()->addDay()))->totals();

        $this->assertSame(0, (int) $totals['collected']);
        $this->assertSame(0, (int) $totals['paid_count']);
    }

    public function test_the_test_button_cannot_settle_a_payment_of_nothing(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['price' => 0]);

        // a row of zero written by hand, the way a bug would leave one behind
        $payment = Payment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'amount' => 0,
            'currency' => 'EGP',
            'status' => Payment::UNPAID,
            'gateway' => Payment::GATEWAY_PAYMOB,
        ]);

        // the route sits behind a signed link, so the address is built the way
        // the page builds it
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'payments.simulate',
            now()->addHour(),
            ['payment' => $payment->id]
        );

        $this->actingAs($student, 'student')->post($url)->assertNotFound();

        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_at);
    }
}
