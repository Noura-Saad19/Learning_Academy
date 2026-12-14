{{--
    The invoice itself.

    Every word here comes from the invoice row, not from the settings, the
    student or the course: the row was filled when the invoice was issued, so a
    later price change or a new address cannot rewrite a document that has
    already been handed out. The styling is inline and plain because mPDF reads
    a small subset of CSS - plain boxes and tables, no flexbox, no grid.
--}}
@php
    $rtl = app()->getLocale() === 'ar';
@endphp
<style>
    body { font-family: sans-serif; color: #1f2430; font-size: 10pt; }
    .head { border-bottom: 2px solid #2f6fd0; padding-bottom: 6mm; }
    .academy { font-size: 15pt; font-weight: bold; color: #16325c; }
    .muted { color: #5a6478; font-size: 9pt; }
    .doc-title { font-size: 18pt; font-weight: bold; color: #16325c; text-align: {{ $rtl ? 'left' : 'right' }}; }
    .doc-number { font-size: 11pt; text-align: {{ $rtl ? 'left' : 'right' }}; }
    .meta { margin-top: 6mm; }
    .meta td { padding: 1mm 0; vertical-align: top; }
    .meta .label { color: #5a6478; width: 32mm; }
    table.lines { width: 100%; margin-top: 8mm; border-collapse: collapse; }
    table.lines th { background: #eef2fb; color: #16325c; text-align: {{ $rtl ? 'right' : 'left' }}; padding: 2mm; font-size: 9pt; }
    table.lines td { padding: 2mm; border-bottom: 1px solid #e3e7ef; }
    table.lines td.amount, table.lines th.amount { text-align: {{ $rtl ? 'left' : 'right' }}; }
    table.totals { width: 70mm; margin-top: 4mm; margin-{{ $rtl ? 'right' : 'left' }}: auto; border-collapse: collapse; }
    table.totals td { padding: 1.5mm 0; }
    table.totals td.amount { text-align: {{ $rtl ? 'left' : 'right' }}; }
    table.totals tr.grand td { border-top: 1px solid #16325c; font-weight: bold; font-size: 11pt; }
    .status { margin-top: 6mm; padding: 2mm 3mm; border: 1px solid #c9d7ef; background: #f7f9fd; font-size: 9pt; }
    .foot { position: absolute; bottom: 0; left: 0; right: 0; color: #5a6478; font-size: 8pt; text-align: center; }
</style>

<div class="head">
    <table style="width: 100%;">
        <tr>
            <td>
                @if ($logoSrc)
                    <img src="{{ $logoSrc }}" style="height: 16mm;" alt="">
                @endif
                <div class="academy">{{ $invoice->academy_name }}</div>
                @if ($invoice->academy_address)
                    <div class="muted">{{ $invoice->academy_address }}</div>
                @endif
                @if ($invoice->academy_phone)
                    <div class="muted">{{ $invoice->academy_phone }}</div>
                @endif
                @if ($invoice->academy_email)
                    <div class="muted">{{ $invoice->academy_email }}</div>
                @endif
                @if ($invoice->academy_tax_number)
                    {{-- The number is digits and hyphens, and an Arabic page would
                         reorder them: it is printed left to right inside whatever
                         direction the page runs. --}}
                    <div class="muted">{{ __('invoices.document.tax_number') }}: <span dir="ltr">{{ $invoice->academy_tax_number }}</span></div>
                @endif
            </td>
            <td style="width: 70mm;">
                <div class="doc-title">{{ __('invoices.document.title') }}</div>
                <div class="doc-number">{{ $invoice->number }}</div>
                <div class="doc-number muted">{{ __('invoices.document.issued_on') }}: {{ $invoice->issuedOnLabel() }}</div>
            </td>
        </tr>
    </table>
</div>

<table class="meta" style="width: 100%;">
    <tr>
        <td class="label">{{ __('invoices.document.student') }}</td>
        <td>{{ $invoice->student_name }}</td>
    </tr>
    @if ($invoice->student_email)
        <tr>
            <td class="label">{{ __('invoices.document.student_email') }}</td>
            <td>{{ $invoice->student_email }}</td>
        </tr>
    @endif
    <tr>
        <td class="label">{{ __('invoices.document.course') }}</td>
        <td>{{ $invoice->course_name }}@if ($invoice->course_trainer) - {{ $invoice->course_trainer }}@endif</td>
    </tr>
    <tr>
        <td class="label">{{ __('invoices.document.paid_with') }}</td>
        <td>
            {{ $invoice->paymentLabel() }}
            @if ($invoice->received_by)
                - {{ __('invoices.document.received_by') }}: {{ $invoice->received_by }}
            @endif
        </td>
    </tr>
</table>

<table class="lines">
    <thead>
    <tr>
        <th>{{ __('invoices.document.description') }}</th>
        <th class="amount">{{ __('invoices.document.amount') }}</th>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td>{{ __('invoices.document.course_fee') }}</td>
        <td class="amount">{{ $invoice->subtotalLabel() }}</td>
    </tr>
    @if ($invoice->discount > 0)
        <tr>
            <td>
                {{ __('invoices.document.discount') }}
                @if ($invoice->discount_code)
                    ({{ $invoice->discount_code }})
                @endif
            </td>
            <td class="amount">- {{ $invoice->discountLabel() }}</td>
        </tr>
    @endif
    </tbody>
</table>

<table class="totals">
    @if ($invoice->hasTaxLine())
        <tr>
            <td>{{ __('invoices.document.tax_line', ['rate' => rtrim(rtrim(number_format($invoice->tax_rate, 2), '0'), '.')]) }}</td>
            <td class="amount">{{ $invoice->taxLabel() }}</td>
        </tr>
    @endif
    <tr class="grand">
        <td>{{ __('invoices.document.total') }}</td>
        <td class="amount">{{ $invoice->totalLabel() }}</td>
    </tr>
</table>

@if (! $invoice->isIssued())
    <div class="status">
        @if ($invoice->status === \App\Models\Invoice::REFUNDED)
            {{ __('invoices.document.refunded_note', ['date' => $invoice->refunded_on ? $invoice->refunded_on->translatedFormat('d F Y') : '']) }}
        @else
            {{ __('invoices.document.void_note') }}
        @endif
    </div>
@endif

<div class="foot">{{ __('invoices.document.footer', ['number' => $invoice->number]) }}</div>
