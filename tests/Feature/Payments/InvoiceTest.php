<?php

namespace Tests\Feature\Payments;

use App\Models\AuditEntry;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * The invoice: the paper the academy keeps for money it took.
 *
 * These tests hold the three promises an invoice has to keep. It states what
 * was charged on the day it was issued, and nothing written later changes it.
 * Its number runs without a gap per year. And the tax line is off until the
 * academy has a tax number to put on it.
 */
class InvoiceTest extends PaymentScenario
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    /**
     * A paid request, the way money actually arrives: a request, then the desk
     * records it.
     */
    private function paidRequest(string $name = 'Mona Ibrahim', string $email = 'mona@example.com', int $price = 1500): array
    {
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => $price]);
        $student = $this->student($name, $email);
        $this->requestPlace($student, $course);

        $this->admin();
        $this->post(route('admin.students.recordPayment', [$student->id, $course->id]), [
            'amount' => $price,
            'method' => 'cash',
            'received_on' => '2026-12-10',
            'reference' => 'receipt-17',
        ])->assertSessionHasNoErrors();

        return [$student, $course];
    }

    public function test_issuing_an_invoice_states_the_money_and_how_it_was_paid(): void
    {
        [$student, $course] = $this->paidRequest();

        $this->post(route('admin.students.issueInvoice', [$student->id, $course->id]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $invoice = Invoice::firstOrFail();

        $this->assertSame('INV-'.Carbon::now()->year.'-0001', $invoice->number);
        $this->assertSame(Invoice::ISSUED, $invoice->status);
        $this->assertSame(150000, $invoice->subtotal);
        $this->assertSame(0, $invoice->discount);
        $this->assertSame(150000, $invoice->total);
        $this->assertSame('EGP', $invoice->currency);
        $this->assertSame(Payment::SOURCE_MANUAL, $invoice->payment_source);
        $this->assertSame('cash', $invoice->payment_method);
        $this->assertSame('receipt-17', $invoice->payment_reference);
        $this->assertNotNull($invoice->received_by);
        $this->assertSame('Mona Ibrahim', $invoice->student_name);
        $this->assertSame('Laravel From Scratch', $invoice->course_name);
        // The tax line is off: the academy has given no tax number.
        $this->assertSame(0, $invoice->tax_amount);
        $this->assertFalse($invoice->hasTaxLine());
    }

    public function test_the_invoice_keeps_the_price_and_the_name_it_was_issued_with(): void
    {
        [$student, $course] = $this->paidRequest();

        $this->post(route('admin.students.issueInvoice', [$student->id, $course->id]));

        $invoice = Invoice::firstOrFail();

        // The world moves on: the course is repriced and the student changes
        // their name. The invoice that was already handed out does not move.
        $course->update(['price' => 2400, 'name' => 'Laravel From Scratch, 2027 edition']);
        $student->update(['name' => 'Mona Ibrahim Fathy']);

        $invoice->refresh();

        $this->assertSame(150000, $invoice->subtotal);
        $this->assertSame('Laravel From Scratch', $invoice->course_name);
        $this->assertSame('Mona Ibrahim', $invoice->student_name);
    }

    public function test_numbers_run_without_a_gap_within_a_year(): void
    {
        [$first, $firstCourse] = $this->paidRequest('Mona Ibrahim', 'mona@example.com');
        [$second, $secondCourse] = $this->paidRequest('Omar Adel', 'omar@example.com');

        // Two invoices issued back to back on the same day: 0001 then 0002,
        // with no number spent and none skipped in between.
        $this->post(route('admin.students.issueInvoice', [$first->id, $firstCourse->id]))
            ->assertSessionHasNoErrors();
        $this->post(route('admin.students.issueInvoice', [$second->id, $secondCourse->id]))
            ->assertSessionHasNoErrors();

        $numbers = Invoice::orderBy('sequence')->pluck('number')->all();

        $this->assertSame([
            'INV-'.Carbon::now()->year.'-0001',
            'INV-'.Carbon::now()->year.'-0002',
        ], $numbers);
        $this->assertSame([1, 2], Invoice::orderBy('sequence')->pluck('sequence')->all());
    }

    public function test_a_payment_that_already_has_an_invoice_gets_no_second_one(): void
    {
        [$student, $course] = $this->paidRequest();

        $this->post(route('admin.students.issueInvoice', [$student->id, $course->id]));
        $this->post(route('admin.students.issueInvoice', [$student->id, $course->id]))
            ->assertSessionHas('error');

        $this->assertSame(1, Invoice::count());
    }

    public function test_an_unpaid_request_has_nothing_to_invoice(): void
    {
        $course = $this->course(['name' => 'Laravel From Scratch', 'price' => 1500]);
        $student = $this->student('Mona Ibrahim');
        $this->requestPlace($student, $course);

        $this->admin();

        $this->post(route('admin.students.issueInvoice', [$student->id, $course->id]))
            ->assertSessionHas('error');

        $this->assertSame(0, Invoice::count());
    }

    public function test_the_tax_line_appears_once_the_academy_gives_its_number_and_rate(): void
    {
        $settings = Setting::first();
        $settings->forceFill(['tax_number' => '123-456-789', 'tax_rate' => 14]);
        $settings->save();

        [$student, $course] = $this->paidRequest();

        $this->post(route('admin.students.issueInvoice', [$student->id, $course->id]));

        $invoice = Invoice::firstOrFail();

        $this->assertTrue($invoice->hasTaxLine());
        // 1,500.00 is the total the student paid, and 14% of it is tax inside
        // that total: the invoice never asks for a penny more.
        $this->assertSame(150000, $invoice->total);
        $this->assertSame((int) round(150000 * 14 / 114), $invoice->tax_amount);
        $this->assertSame('123-456-789', $invoice->academy_tax_number);

        $this->get(route('admin.invoices.show', $invoice->id))
            ->assertOk()
            ->assertSee('Of which tax (14%)')
            ->assertSee('123-456-789');
    }

    public function test_the_invoice_page_and_the_pdf_carry_its_words(): void
    {
        [$student, $course] = $this->paidRequest();

        $this->post(route('admin.students.issueInvoice', [$student->id, $course->id]));

        $invoice = Invoice::firstOrFail();

        $this->get(route('admin.invoices.index'))
            ->assertOk()
            ->assertSee($invoice->number)
            ->assertSee('Mona Ibrahim')
            ->assertSee('1,500.00 EGP');

        $this->get(route('admin.invoices.show', $invoice->id))
            ->assertOk()
            ->assertSee($invoice->number)
            ->assertSee('Cash')
            ->assertSee('receipt-17');

        $pdf = $this->get(route('admin.invoices.pdf', $invoice->id));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_issuing_an_invoice_is_recorded_in_the_audit_log(): void
    {
        [$student, $course] = $this->paidRequest();

        $this->post(route('admin.students.issueInvoice', [$student->id, $course->id]));

        $entry = AuditEntry::where('action', 'invoice_issued')->first();

        $this->assertNotNull($entry);
        $this->assertSame($student->id, (int) $entry->subject_id);
        $this->assertSame(Invoice::firstOrFail()->number, $entry->changes['invoice']['new']);
    }

    public function test_a_cancelled_invoice_keeps_its_number(): void
    {
        [$student, $course] = $this->paidRequest();
        $this->post(route('admin.students.issueInvoice', [$student->id, $course->id]));

        $invoice = Invoice::firstOrFail();
        $invoice->forceFill(['status' => Invoice::VOID, 'voided_on' => now()->toDateString()])->save();

        $this->assertSame(1, Invoice::count());
        $this->assertSame('INV-'.Carbon::now()->year.'-0001', Invoice::first()->number);
    }

    public function test_the_students_row_offers_the_invoice_once_there_is_one(): void
    {
        [$student, $course] = $this->paidRequest();

        $this->get(route('admin.students.showCourses', $student->id))
            ->assertOk()
            ->assertSee('Issue an invoice');

        $this->post(route('admin.students.issueInvoice', [$student->id, $course->id]));

        $this->get(route('admin.students.showCourses', $student->id))
            ->assertOk()
            ->assertSee(Invoice::firstOrFail()->number)
            ->assertDontSee('Issue an invoice');
    }

    public function test_the_invoice_reads_the_same_words_in_arabic(): void
    {
        [$student, $course] = $this->paidRequest();

        $this->post(route('admin.students.issueInvoice', [$student->id, $course->id]));
        $invoice = Invoice::firstOrFail();

        $this->withSession(['locale' => 'ar'])
            ->get(route('admin.invoices.show', $invoice->id))
            ->assertOk()
            ->assertSee('فاتورة')
            ->assertSee('نقدًا');
    }
}
