<?php

namespace Tests\Feature\Payments;

use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * What the academy sees about the money.
 *
 * The fee is due when the request is made, so the request queue has to say
 * whether it has been paid - and let an admin narrow the list to the ones that
 * have not, because chasing them is the point of recording it at all.
 */
class AdminPaymentVisibilityTest extends PaymentScenario
{
    public function test_the_queue_shows_the_payment_beside_the_request(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $this->requestPlace($this->student('Mona Ibrahim'), $course);

        $this->admin();

        $this->get(route('admin.requests.index'))
            ->assertOk()
            ->assertSee('Payment')
            ->assertSee('Unpaid')
            ->assertSee('1,500.00 EGP');
    }

    public function test_the_queue_can_be_narrowed_to_the_requests_nobody_has_paid_for(): void
    {
        Mail::fake();

        $paidCourse = $this->course(['name' => 'Paid Course']);
        $unpaidCourse = $this->course(['name' => 'Unpaid Course']);

        $paid = $this->requestPlace($this->student('Paid Student', 'payer@example.com'), $paidCourse);
        $this->post($this->simulateUrl($paid))->assertRedirect();
        $this->requestPlace($this->student('Unpaid Student', 'debtor@example.com'), $unpaidCourse);

        $this->admin();

        $this->get(route('admin.requests.index', ['status' => 'all', 'payment' => 'unpaid']))
            ->assertOk()
            ->assertSee('Unpaid Student')
            ->assertDontSee('Paid Student');

        $this->get(route('admin.requests.index', ['status' => 'all', 'payment' => 'paid']))
            ->assertOk()
            ->assertSee('Paid Student')
            ->assertDontSee('Unpaid Student');
    }

    public function test_the_tabs_carry_the_payment_filter(): void
    {
        Mail::fake();

        $this->requestPlace($this->student(), $this->course());

        $this->admin();

        $this->get(route('admin.requests.index', ['status' => 'all', 'payment' => 'unpaid']))
            ->assertOk()
            ->assertSee('payment=unpaid', false);
    }

    public function test_an_expired_hold_reads_as_unpaid_and_released(): void
    {
        Mail::fake();

        $payment = $this->requestPlace($this->student(), $this->course());

        $this->travel(49)->hours();
        $this->artisan('payments:release-expired')->assertExitCode(0);

        $this->admin();

        $this->get(route('admin.requests.index', ['status' => 'all', 'payment' => 'unpaid-expired']))
            ->assertOk()
            ->assertSee('Unpaid - place released')
            ->assertViewHas('requests', fn ($page) => $page->total() === 1);

        // and it is not in the plain unpaid list any more: that place is gone
        $this->get(route('admin.requests.index', ['status' => 'all', 'payment' => 'unpaid']))
            ->assertOk()
            ->assertViewHas('requests', fn ($page) => $page->total() === 0);
    }

    public function test_a_students_course_list_shows_what_is_owed_on_each_place(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student();

        $this->requestPlace($student, $course);

        $this->admin();

        $this->get(route('admin.students.showCourses', $student->id))
            ->assertOk()
            ->assertSee('Payment')
            ->assertSee('Unpaid')
            ->assertSee('1,500.00 EGP');
    }

    public function test_a_request_written_before_payments_existed_still_reads(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Old Course']);
        $student = $this->student('Old Student', 'old@example.com');

        // a row from before this table existed: no payment row at all
        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(0, Payment::count());

        $this->admin();

        $this->get(route('admin.requests.index'))
            ->assertOk()
            ->assertSee('Old Student')
            ->assertSee('No payment recorded');

        // and it counts as unpaid when the admin is looking for money to chase
        $this->get(route('admin.requests.index', ['status' => 'all', 'payment' => 'unpaid']))
            ->assertOk()
            ->assertSee('Old Student');
    }

    public function test_the_students_own_list_shows_the_payment_and_a_way_to_it(): void
    {
        Mail::fake();

        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student();

        $payment = $this->requestPlace($student, $course);

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertSee('Laravel From Scratch')
            ->assertSee('Unpaid')
            ->assertSee('Pay now')
            ->assertSee('signature=', false);
    }
}
