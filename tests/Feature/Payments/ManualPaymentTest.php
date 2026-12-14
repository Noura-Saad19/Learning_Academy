<?php

namespace Tests\Feature\Payments;

use App\Models\AuditEntry;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Payments\PaymentScenario;

/**
 * Money the academy took itself: cash at the desk, or a transfer that arrived.
 *
 * The gateway is not the only way money comes in, and a student who paid cash
 * has paid. These tests hold the four places that have to agree about it: the
 * row the admin records, the student's own course page, the revenue report, and
 * the audit log.
 */
class ManualPaymentTest extends PaymentScenario
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    private function record(Student $student, $course, array $overrides = [])
    {
        return $this->post(route('admin.students.recordPayment', [$student->id, $course->id]), array_merge([
            'amount' => 1500,
            'method' => 'cash',
            'received_on' => '2026-12-10',
            'reference' => 'receipt-17',
        ], $overrides));
    }

    public function test_the_row_the_admin_records_says_paid_and_says_how_it_came_in(): void
    {
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student('Mona Ibrahim');
        $payment = $this->requestPlace($student, $course);

        $admin = $this->admin();

        $this->record($student, $course)->assertRedirect()->assertSessionHasNoErrors();

        $payment->refresh();

        $this->assertSame(Payment::PAID, $payment->status);
        // What actually came in, in the smallest unit: the form takes pounds.
        $this->assertSame(150000, (int) $payment->amount);
        $this->assertSame(Payment::SOURCE_MANUAL, $payment->source);
        $this->assertSame('cash', $payment->method);
        $this->assertSame('receipt-17', $payment->reference);
        $this->assertSame($admin->id, (int) $payment->recorded_by);
        $this->assertSame('2026-12-10', $payment->paid_at->toDateString());
        // No gateway took it, and nothing on the row can be read as one.
        $this->assertNull($payment->gateway);
        $this->assertNull($payment->gateway_reference);
        // The place is settled, so it is not holding or expiring anything.
        $this->assertNull($payment->hold_expires_at);
        $this->assertNull($payment->expired_at);
    }

    public function test_the_amount_is_what_came_in_rather_than_the_course_fee(): void
    {
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student('Mona Ibrahim');
        $payment = $this->requestPlace($student, $course);

        $this->admin();

        // A part payment: the student brought half, and the row says so.
        $this->record($student, $course, ['amount' => 750])->assertSessionHasNoErrors();

        $this->assertSame(75000, (int) $payment->refresh()->amount);
        $this->assertSame(Payment::PAID, $payment->status);
    }

    public function test_the_students_own_page_reads_paid_with_the_method_and_the_reference(): void
    {
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student('Mona Ibrahim');
        $this->requestPlace($student, $course);

        $this->admin();
        $this->record($student, $course)->assertSessionHasNoErrors();

        $this->get(route('admin.students.showCourses', $student->id))
            ->assertOk()
            ->assertSee('Paid')
            ->assertSee('1,500.00 EGP')
            ->assertSee('Cash')
            ->assertSee('receipt-17')
            // Once the money is in, there is nothing left to record on this row.
            ->assertDontSee('Record a payment');
    }

    public function test_the_form_starts_at_the_course_fee_and_asks_how_it_came_in(): void
    {
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student('Mona Ibrahim');
        $this->requestPlace($student, $course);

        $this->admin();

        $page = $this->get(route('admin.students.showCourses', $student->id))->assertOk();

        $page->assertSee('Record a payment')
            ->assertSee('Amount received')
            ->assertSee('How it came in')
            ->assertSee('Bank transfer')
            // The fee as the form's starting figure, in whole pounds.
            ->assertSee('value="1500"', false);
    }

    public function test_the_report_counts_the_money_as_collected(): void
    {
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student('Mona Ibrahim');
        $this->requestPlace($student, $course);

        $this->admin();
        $this->record($student, $course)->assertSessionHasNoErrors();

        $this->get(route('admin.revenue.index', ['from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()
            ->assertSee('Laravel From Scratch')
            ->assertSee('1,500.00 EGP');
    }

    public function test_the_audit_log_says_who_recorded_it_and_what_came_in(): void
    {
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student('Mona Ibrahim');
        $this->requestPlace($student, $course);

        $admin = $this->admin();
        $this->record($student, $course)->assertSessionHasNoErrors();

        $entry = AuditEntry::where('action', 'manual_payment_recorded')->orderByDesc('id')->first();

        $this->assertNotNull($entry, 'Recording a payment left no audit entry.');
        $this->assertSame($admin->id, (int) $entry->admin_id);
        $this->assertSame('student', $entry->subject_type);
        $this->assertSame($student->id, (int) $entry->subject_id);
        $this->assertSame('Mona Ibrahim', $entry->subject_label);

        $changes = $entry->changes;
        $this->assertSame('Laravel From Scratch', $changes['course']['new']);
        $this->assertSame('1,500.00 EGP', $changes['amount']['new']);
        $this->assertSame('cash', $changes['method']['new']);
    }

    public function test_a_request_that_is_already_paid_does_not_take_a_second_receipt(): void
    {
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student('Mona Ibrahim');
        $payment = $this->requestPlace($student, $course);

        $this->admin();
        $this->record($student, $course)->assertSessionHasNoErrors();
        $this->record($student, $course, ['amount' => 400])->assertSessionHas('error');

        $payment->refresh();
        $this->assertSame(150000, (int) $payment->amount);
        $this->assertSame(1, Payment::where('student_id', $student->id)->count());
        $this->assertSame(1, AuditEntry::where('action', 'manual_payment_recorded')->count());
    }

    public function test_a_student_with_no_request_on_the_course_has_nothing_to_record(): void
    {
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student('Mona Ibrahim');

        $this->admin();

        $this->record($student, $course)->assertSessionHas('error');

        $this->assertSame(0, Payment::where('student_id', $student->id)->count());
    }

    public function test_the_amount_and_the_day_and_the_method_are_all_checked(): void
    {
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student('Mona Ibrahim');
        $payment = $this->requestPlace($student, $course);

        $this->admin();

        $this->record($student, $course, ['amount' => ''])->assertSessionHasErrors('amount');
        $this->record($student, $course, ['amount' => 0])->assertSessionHasErrors('amount');
        $this->record($student, $course, ['received_on' => Carbon::tomorrow()->toDateString()])
            ->assertSessionHasErrors('received_on');
        $this->record($student, $course, ['method' => 'cheque'])->assertSessionHasErrors('method');

        $this->assertSame(Payment::UNPAID, $payment->refresh()->status);
        $this->assertSame(0, AuditEntry::where('action', 'manual_payment_recorded')->count());
    }

    public function test_a_trainer_cannot_record_a_payment(): void
    {
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student('Mona Ibrahim');
        $payment = $this->requestPlace($student, $course);

        $this->actingAs(\App\Models\Trainer::factory()->create(), 'trainer');

        // The dashboard is the admin's: a trainer's session is not one the
        // admin area accepts, so the post never reaches the action.
        $this->record($student, $course)->assertRedirect(route('admin.login'));

        $this->assertSame(Payment::UNPAID, $payment->refresh()->status);
    }

    public function test_the_page_reads_the_same_words_in_arabic(): void
    {
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student('Mona Ibrahim');
        $this->requestPlace($student, $course);

        $this->admin();

        $this->withSession(['locale' => 'ar'])
            ->get(route('admin.students.showCourses', $student->id))
            ->assertOk()
            ->assertSee('تسجيل دفعة')
            ->assertSee('المبلغ المستلم')
            ->assertSee('تحويل بنكي');
    }
}
