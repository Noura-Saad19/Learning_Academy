@extends('admin.layout')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('invoices.admin.show_title', ['number' => $invoice->number]) }}</h1>
            <p class="page-sub">{{ $invoice->issuedOnLabel() }} · {{ $invoice->student_name }} · {{ $invoice->course_name }}</p>
        </div>
        <div>
            <a class="btn btn-primary" href="{{ route('admin.invoices.pdf', $invoice->id) }}">{{ __('invoices.admin.download') }}</a>
            <a class="btn btn-info" href="{{ route('admin.invoices.index') }}">{{ __('invoices.admin.back') }}</a>
        </div>
    </div>

    <div class="panel">
        <table class="table">
            <tbody>
            <tr>
                <th scope="row">{{ __('invoices.admin.number') }}</th>
                <td>{{ $invoice->number }}</td>
            </tr>
            <tr>
                <th scope="row">{{ __('invoices.admin.status') }}</th>
                <td>{{ __('invoices.admin.statuses.'.$invoice->status) }}</td>
            </tr>
            <tr>
                <th scope="row">{{ __('invoices.document.course_fee') }}</th>
                <td>{{ $invoice->subtotalLabel() }}</td>
            </tr>
            @if ($invoice->discount > 0)
                <tr>
                    <th scope="row">{{ __('invoices.document.discount') }}</th>
                    <td>- {{ $invoice->discountLabel() }}@if ($invoice->discount_code) ({{ $invoice->discount_code }})@endif</td>
                </tr>
            @endif
            @if ($invoice->hasTaxLine())
                <tr>
                    <th scope="row">{{ __('invoices.document.tax_line', ['rate' => rtrim(rtrim(number_format($invoice->tax_rate, 2), '0'), '.')]) }}</th>
                    <td>{{ $invoice->taxLabel() }}</td>
                </tr>
            @endif
            <tr>
                <th scope="row">{{ __('invoices.document.total') }}</th>
                <td>{{ $invoice->totalLabel() }}</td>
            </tr>
            @if ($invoice->academy_tax_number)
                <tr>
                    <th scope="row">{{ __('invoices.document.tax_number') }}</th>
                    <td>{{ $invoice->academy_tax_number }}</td>
                </tr>
            @endif
            <tr>
                <th scope="row">{{ __('invoices.document.paid_with') }}</th>
                <td>{{ $invoice->paymentLabel() }}@if ($invoice->received_by) · {{ $invoice->received_by }}@endif</td>
            </tr>
            </tbody>
        </table>

        @unless ($invoice->hasTaxLine())
            {{-- Said on the page rather than only in a note to her: the line is
                 off because the academy has not given its tax number yet. --}}
            <p class="form-hint">{{ __('invoices.admin.tax_off') }}</p>
        @endunless
    </div>
@endsection
