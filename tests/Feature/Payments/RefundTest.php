<?php

namespace Tests\Feature\Payments;

use App\Models\Payment;
use App\Models\PaymentRefund;
use App\Models\Student;
use App\Notifications\PaymentRefunded;
use App\Services\Payments\RecordRefund;
use App\Support\RevenueReport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/**
 * Money the academy gave back, and what it holds until it does.
 *
 * A student who paid cannot be rejected or removed while the academy still has
 * their money: the decision is held, the block says why, and recording the
 * refund is what lets it through. Recording it moves the money out of collected
 * and into refunded, gives the refund its own document number, and tells the
 * student once.
 */
class RefundTest extends PaymentScenario
{
    private function paid(): array
    {
        $student = $this->student();
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $payment = $this->requestPlace($student, $course);

        $this->post($this->simulateUrl($payment))->assertRedirect();
        $this->assertSame(Payment::PAID, $payment->fresh()->status);

        return [$student, $course, $payment->fresh()];
    }

    public function test_a_paid_student_cannot_be_rejected_until_the_money_is_given_back(): void
    {
        Mail::fake();

        [$student, $course] = $this->paid();

        $this->admin();

        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
            'rejection_reason' => \App\Models\RejectionReason::OTHER,
            'rejection_reason_other' => 'No places left this term',
        ])->assertSessionHasErrors('payment');

        // nothing changed: the request is still waiting and the money is still theirs
        $this->assertSame('pending', $this->requestStatus($student, $course));
        $this->assertSame(Payment::PAID, Payment::where('student_id', $student->id)->first()->status);
    }

    public function test_a_paid_student_cannot_be_removed_until_the_money_is_given_back(): void
    {
        Mail::fake();

        [$student, $course] = $this->paid();
        $this->admin();

        $this->post(route('admin.students.removeCourse', [$student->id, $course->id]))
            ->assertSessionHasErrors('payment');

        $this->assertSame('pending', $this->requestStatus($student, $course));
    }

    public function test_recording_the_refund_lets_the_decision_through_and_moves_the_money(): void
    {
        Mail::fake();
        Notification::fake();

        [$student, $course, $payment] = $this->paid();
        $admin = $this->admin();

        $this->post(route('admin.students.refundCourse', [$student->id, $course->id]), [
            'amount' => 1500,
            'method' => PaymentRefund::CASH,
            'reference' => 'receipt 41',
            'note' => 'Student asked to leave before the first lesson.',
        ])->assertSessionHasNoErrors();

        $refund = PaymentRefund::firstOrFail();

        // the document number, and the money state behind it
        $this->assertSame('RF-'.now()->format('Y').'-0001', $refund->number);
        $this->assertSame(150000, (int) $refund->amount);
        $this->assertSame(PaymentRefund::CASH, $refund->method);
        $this->assertSame((string) $admin->username, $refund->recorded_by_name);
        $this->assertSame(Payment::REFUNDED, $payment->fresh()->status);

        // the student heard it once
        Notification::assertSentTo($student, PaymentRefunded::class, 1);

        // the report keeps the two figures apart: the money was taken, and it
        // went back, so nothing is left collected for this period
        $report = new RevenueReport(Carbon::now()->subDay(), Carbon::now()->addDay());
        $totals = $report->totals();

        $this->assertSame(150000, (int) $totals['collected']);
        $this->assertSame(150000, (int) $totals['refunded']);
        $this->assertSame(0, (int) $totals['net']);

        // and the rejection that was held now goes through
        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
            'rejection_reason' => \App\Models\RejectionReason::OTHER,
            'rejection_reason_other' => 'No places left this term',
        ])->assertSessionHasNoErrors();

        $this->assertSame('reject', $this->requestStatus($student, $course));
    }

    public function test_the_students_course_row_offers_the_refund_control_only_where_there_is_money_to_give_back(): void
    {
        Mail::fake();

        [$student, $course] = $this->paid();
        $this->admin();

        $this->get(route('admin.students.showCourses', $student->id))
            ->assertOk()
            ->assertSee(__('payments.refunds.button'))
            ->assertSee(route('admin.students.refundCourse', [$student->id, $course->id]));

        // an unpaid request has nothing to give back, so no control
        $other = $this->student('Other Student', 'other@example.com');
        $this->requestPlace($other, $this->course(['name' => 'Another Course']));

        $this->get(route('admin.students.showCourses', $other->id))
            ->assertOk()
            ->assertDontSee(__('payments.refunds.button'));
    }

    public function test_the_refund_document_downloads_as_a_pdf_with_the_academy_on_it(): void
    {
        Mail::fake();
        Notification::fake();

        [$student, $course] = $this->paid();
        $this->admin();

        $this->post(route('admin.students.refundCourse', [$student->id, $course->id]), [
            'amount' => 1500,
            'method' => PaymentRefund::BANK,
            'reference' => 'TRX-99881',
            'note' => 'Returned to the account it came from.',
        ])->assertSessionHasNoErrors();

        $refund = PaymentRefund::firstOrFail();

        $response = $this->get(route('admin.refunds.document', $refund->id))->assertOk();

        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('refund-'.$refund->number.'.pdf', (string) $response->headers->get('content-disposition'));

        $pdf = $response->streamedContent();

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(2000, strlen($pdf));

        // the row is what the paper is drawn from
        $this->assertSame('RF-'.now()->format('Y').'-0001', $refund->number);
        $this->assertSame('TRX-99881', $refund->reference);

        // and the paper says words, not translation keys: the page it is drawn
        // from carries the academy's own details and the refund's facts
        $paper = view('payments.refund-document', [
            'refund' => $refund->fresh(['payment']),
            'academy' => \App\Support\Academy::settings(),
        ])->render();

        $this->assertStringContainsString(\App\Support\Academy::name(), $paper);
        $this->assertStringContainsString(__('payments.refunds.document.heading'), $paper);
        $this->assertStringContainsString($refund->number, $paper);
        $this->assertStringContainsString('TRX-99881', $paper);
        $this->assertStringNotContainsString('payments.refunds.document', $paper);
        // no tax line, because the academy has no tax registration to print
        $this->assertStringNotContainsString('VAT', $paper);
        $this->assertStringNotContainsString('Tax', $paper);

        // and the row now offers the document instead of the form
        $this->get(route('admin.students.showCourses', $student->id))
            ->assertOk()
            ->assertSee(route('admin.refunds.document', $refund->id))
            ->assertDontSee(__('payments.refunds.button'));
    }

    public function test_the_document_is_drawn_in_the_language_of_the_page_it_was_asked_for_from(): void
    {
        Mail::fake();
        Notification::fake();

        [$student, $course] = $this->paid();
        $this->admin();

        $this->post(route('admin.students.refundCourse', [$student->id, $course->id]), [
            'amount' => 1500,
            'method' => PaymentRefund::BANK,
            'reference' => 'TRX-99881',
        ])->assertSessionHasNoErrors();

        $refund = PaymentRefund::firstOrFail();

        // English interface: an English paper, reading left to right
        $english = view('payments.refund-document', [
            'refund' => $refund->fresh(['payment']),
            'academy' => \App\Support\Academy::settings(),
        ])->render();

        $this->assertStringContainsString('dir="ltr"', $english);
        $this->assertStringContainsString('Refund of a course fee', $english);

        // Arabic interface: the same refund, on an Arabic paper, right to left.
        // The locale middleware sets the application's language from the admin's
        // session on every request, so that is what a request in Arabic looks like.
        $this->withSession(['locale' => 'ar']);
        app()->setLocale('ar');

        $arabic = view('payments.refund-document', [
            'refund' => $refund->fresh(['payment']),
            'academy' => \App\Support\Academy::settings(),
        ])->render();

        $this->assertStringContainsString('dir="rtl"', $arabic);
        $this->assertStringContainsString(__('payments.refunds.document.heading'), $arabic);
        $this->assertStringNotContainsString('Refund of a course fee', $arabic);
        // and it is still the same facts on both
        $this->assertStringContainsString($refund->number, $arabic);
        $this->assertStringContainsString('TRX-99881', $arabic);

        // the download follows the page too, not a fixed language
        $this->get(route('admin.refunds.document', $refund->id))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_a_payment_that_was_never_taken_has_nothing_to_give_back(): void
    {
        Mail::fake();

        $student = $this->student();
        $course = $this->course(['price' => 1500]);
        $payment = $this->requestPlace($student, $course);

        $outcome = app(RecordRefund::class)->handle($payment, 1500, PaymentRefund::CASH);

        $this->assertSame(RecordRefund::NOT_PAID, $outcome['outcome']);
        $this->assertSame(0, PaymentRefund::count());
        $this->assertSame(Payment::UNPAID, $payment->fresh()->status);
    }

    public function test_one_payment_is_refunded_once(): void
    {
        Mail::fake();
        Notification::fake();

        [, , $payment] = $this->paid();

        $first = app(RecordRefund::class)->handle($payment, 1500, PaymentRefund::BANK);
        $second = app(RecordRefund::class)->handle($payment->fresh(), 1500, PaymentRefund::BANK);

        $this->assertSame(RecordRefund::RECORDED, $first['outcome']);
        $this->assertSame(RecordRefund::ALREADY, $second['outcome']);
        $this->assertSame(1, PaymentRefund::count());
    }
}
