@php
    $sym = ['EUR' => '€', 'GBP' => '£'];
    $money = fn ($v, $c) => ($sym[$c] ?? $c.' ').number_format((float) $v, 2);
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Statement {{ $period->format('F Y') }}</title>
    <style>
        body { font-family: DejaVu Sans, Helvetica, Arial, sans-serif; color: #334155; font-size: 12px; margin: 20px; }
        .header { border-bottom: 2px solid #0ea5e9; padding-bottom: 12px; margin-bottom: 20px; }
        h1 { font-size: 22px; margin: 0; color: #0f172a; }
        .sub { font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; font-size: 10px; text-transform: uppercase; color: #94a3b8; border-bottom: 1px solid #e2e8f0; padding: 6px 4px; }
        td { padding: 6px 4px; border-bottom: 1px solid #f1f5f9; }
        .r { text-align: right; }
        .totals { margin-top: 20px; }
        .totals td { font-weight: bold; border: none; }
        .note { margin-top: 30px; font-size: 10px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Earnings statement: {{ $period->format('F Y') }}</h1>
        <div class="sub">{{ $user->name }} · SoftProjects · generated {{ now()->format('d M Y') }}</div>
    </div>

    @if($lines->isEmpty())
        <p>No accruals for this month.</p>
    @else
        <table>
            <thead><tr><th>For</th><th>Type</th><th>Status</th><th class="r">Amount</th></tr></thead>
            <tbody>
                @foreach($lines as $l)
                    <tr>
                        <td>{{ $l->website?->name ?: $l->website?->url ?: $l->project?->name ?: ($l->note ?: '—') }}</td>
                        <td>{{ \App\Models\Accrual::KINDS[$l->kind] ?? $l->kind }}</td>
                        <td>{{ \App\Models\Accrual::STATUSES[$l->status] ?? $l->status }}</td>
                        <td class="r">{{ $money($l->amount, $l->currency) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            @foreach($totals as $cur => $by)
                <tr><td>Total {{ $cur }}</td><td class="r">{{ $money(array_sum($by), $cur) }}</td></tr>
                <tr><td>of which due</td><td class="r">{{ $money($by['accrued'] ?? 0, $cur) }}</td></tr>
                <tr><td>of which marked as paid</td><td class="r">{{ $money($by['paid'] ?? 0, $cur) }}</td></tr>
            @endforeach
        </table>
    @endif

    <p class="note">This statement is a record of accruals under the agreed terms. Payments are settled outside the panel.</p>
</body>
</html>
