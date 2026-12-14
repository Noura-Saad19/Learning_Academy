<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Services\AuditLog;
use App\Services\Payments\IssueInvoice;
use App\Support\InvoicePdf;
use Illuminate\Http\Request;

/**
 * The invoices the academy has issued, and the two things done with one: read
 * it, and download it as a PDF.
 *
 * An invoice is issued from the payment it was taken for, so there is no form
 * here to fill in: everything the paper states is already on the payment and on
 * the academy's settings, and the row is written once. Nothing on this screen
 * edits an invoice, because an invoice that can be edited is not a record.
 */
class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Student::class);

        return view('invoices.index', [
            'invoices' => Invoice::orderByDesc('year')->orderByDesc('sequence')->paginate(20),
        ]);
    }

    public function show($id)
    {
        $this->authorize('viewAny', Student::class);

        return view('invoices.show', ['invoice' => Invoice::findOrFail($id)]);
    }

    public function pdf($id)
    {
        $this->authorize('viewAny', Student::class);

        $invoice = Invoice::findOrFail($id);

        return response(InvoicePdf::render($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.InvoicePdf::filename($invoice).'"',
        ]);
    }

    /**
     * Issue the invoice for one student's place on one course.
     *
     * The payment decides whether there is anything to invoice: an unpaid
     * request has no money to state, and a payment that already has an invoice
     * gets no second one.
     */
    public function issue($id, $c_id, IssueInvoice $invoices)
    {
        $student = Student::findOrFail($id);
        $this->authorize('recordPayment', $student);

        $course = Course::findOrFail($c_id);

        $payment = Payment::where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->latest('id')
            ->first();

        if ($payment === null) {
            return back()->with('error', __('invoices.admin.not_paid'));
        }

        $result = $invoices->handle($payment, auth('admin')->user());

        if ($result['outcome'] === IssueInvoice::ISSUED) {
            app(AuditLog::class)->record('invoice_issued', 'student', $student->getKey(), $student->name, [
                'invoice' => ['old' => null, 'new' => $result['invoice']->number],
                'total' => ['old' => null, 'new' => $result['invoice']->totalLabel()],
            ]);
        }

        $key = $result['outcome'] === IssueInvoice::ISSUED ? 'issued' : $result['outcome'];

        return back()->with(
            $result['outcome'] === IssueInvoice::ISSUED ? 'status' : 'error',
            __('invoices.admin.'.$key, ['number' => optional($result['invoice'])->number ?? ''])
        );
    }
}
