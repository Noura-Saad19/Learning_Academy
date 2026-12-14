{{--
    The refund document. Printed from App\Support\RefundDocument, which is the
    only thing that draws it, so every copy of a document reads the same.

    The academy's details come from its own settings row. There is no tax line
    because the academy has no tax registration number in its settings, and a
    document must not print a number nobody gave it.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('payments.refunds.document.title') }} {{ $refund->number }}</title>
    <style>
        body { font-family: sans-serif; color: #1f2933; font-size: 11pt; }
        h1 { font-size: 18pt; margin: 0 0 4px; }
        .muted { color: #616e7c; }
        .head { border-bottom: 2px solid #1f2933; padding-bottom: 10px; margin-bottom: 18px; }
        .head table { width: 100%; border-collapse: collapse; }
        .head td { vertical-align: top; }
        .doc-number { font-size: 13pt; font-weight: bold; }
        table.lines { width: 100%; border-collapse: collapse; margin: 14px 0; }
        table.lines th, table.lines td { text-align: start; padding: 7px 6px; border-bottom: 1px solid #dfe3e8; }
        table.lines th { width: 38%; color: #616e7c; font-weight: normal; }
        .total { font-size: 13pt; font-weight: bold; }
        .foot { margin-top: 26px; font-size: 9pt; color: #616e7c; }
    </style>
</head>
<body>
    <div class="head">
        <table>
            <tr>
                <td>
                    <h1>{{ $academy->name }}</h1>
                    <div class="muted">
                        {{ trim($academy->address.' '.$academy->city) }}<br>
                        {{ $academy->phone }} · {{ $academy->email }}
                    </div>
                </td>
                <td style="text-align: end;">
                    <div class="doc-number">{{ $refund->number }}</div>
                    <div class="muted">{{ __('payments.refunds.document.number_label') }}</div>
                    <div>{{ $refund->refunded_at->translatedFormat('d M Y') }}</div>
                </td>
            </tr>
        </table>
    </div>

    <h2 style="font-size: 14pt; margin: 0 0 6px;">{{ __('payments.refunds.document.heading') }}</h2>
    <p class="muted">{{ __('payments.refunds.document.intro') }}</p>

    <table class="lines">
        <tr>
            <th>{{ __('payments.refunds.document.student') }}</th>
            <td>{{ $refund->student_name }}</td>
        </tr>
        <tr>
            <th>{{ __('payments.refunds.document.course') }}</th>
            <td>{{ $refund->course_name }}</td>
        </tr>
        <tr>
            <th>{{ __('payments.refunds.document.paid') }}</th>
            <td>{{ $refund->payment ? $refund->payment->formattedAmount() : '—' }}</td>
        </tr>
        <tr>
            <th>{{ __('payments.refunds.document.returned') }}</th>
            <td class="total">{{ $refund->formattedAmount() }}</td>
        </tr>
        <tr>
            <th>{{ __('payments.refunds.document.method') }}</th>
            <td>{{ $refund->methodLabel() }}</td>
        </tr>
        @if (filled($refund->reference))
            <tr>
                <th>{{ __('payments.refunds.document.reference') }}</th>
                <td>{{ $refund->reference }}</td>
            </tr>
        @endif
        <tr>
            <th>{{ __('payments.refunds.document.recorded_by') }}</th>
            <td>{{ $refund->recorded_by_name ?: '—' }}</td>
        </tr>
        <tr>
            <th>{{ __('payments.refunds.document.reverses') }}</th>
            <td>{{ $refund->payment ? __('payments.refunds.document.payment_row', ['id' => $refund->payment->id]) : '—' }}</td>
        </tr>
        @if (filled($refund->note))
            <tr>
                <th>{{ __('payments.refunds.document.note') }}</th>
                <td>{{ $refund->note }}</td>
            </tr>
        @endif
    </table>

    @php($foot = explode('|', __('payments.refunds.document.foot', ['academy' => $academy->name])))
    {{-- Two lines rather than one: a full stop between the academy's Latin name
         and the Arabic words around it is reordered by a right-to-left page, and
         a document that reads badly is a document that looks careless. The
         English sentence has no separator and stays one line. --}}
    <p class="foot">
        @foreach ($foot as $line)
            <span style="display: block;">{{ $line }}</span>
        @endforeach
    </p>
</body>
</html>
