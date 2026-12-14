@extends('admin.layout')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ __('invoices.admin.title') }}</h1>
            <p class="page-sub">{{ __('invoices.admin.intro') }}</p>
        </div>
    </div>

    @if ($invoices->isEmpty())
        <div class="panel">
            <div class="empty-state">
                <strong>{{ __('invoices.admin.none') }}</strong>
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-stack">
                <thead>
                <tr>
                    <th scope="col">{{ __('invoices.admin.number') }}</th>
                    <th scope="col">{{ __('invoices.admin.issued_on') }}</th>
                    <th scope="col">{{ __('invoices.admin.student') }}</th>
                    <th scope="col">{{ __('invoices.admin.course') }}</th>
                    <th scope="col">{{ __('invoices.admin.total') }}</th>
                    <th scope="col">{{ __('invoices.admin.status') }}</th>
                    <th scope="col" class="text-end">{{ __('common.actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($invoices as $invoice)
                    <tr>
                        <td>{{ $invoice->number }}</td>
                        <td class="cell-muted">{{ $invoice->issuedOnLabel() }}</td>
                        <td>{{ $invoice->student_name }}</td>
                        <td>{{ $invoice->course_name }}</td>
                        <td class="cell-muted">{{ $invoice->totalLabel() }}</td>
                        <td>
                            <span class="academy-status academy-status--{{ $invoice->status }}">{{ __('invoices.admin.statuses.'.$invoice->status) }}</span>
                        </td>
                        <td class="actions-cell text-end">
                            <div class="action-group">
                                <a class="academy-table-action" href="{{ route('admin.invoices.show', $invoice->id) }}">{{ __('invoices.admin.open') }}</a>
                                <a class="academy-table-action" href="{{ route('admin.invoices.pdf', $invoice->id) }}">{{ __('invoices.admin.download') }}</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        {{ $invoices->links() }}
    @endif
@endsection
