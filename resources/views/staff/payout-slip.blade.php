<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payout Slip - {{ $payout->user->name ?? 'Staff' }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #141418; margin: 0; background: #f3f4f6; }
        .sheet { max-width: 720px; margin: 24px auto; background: #fff; border: 1px solid #e5e7eb; padding: 32px; }
        .brand { display: flex; justify-content: space-between; border-bottom: 3px solid #c9a227; padding-bottom: 16px; margin-bottom: 24px; }
        .brand h1 { margin: 0; font-size: 24px; }
        .brand p { margin: 4px 0 0; color: #6b7280; font-size: 13px; }
        .status { align-self: flex-start; padding: 6px 12px; border-radius: 999px; font-weight: 700; font-size: 12px; }
        .paid { background: #d1fae5; color: #065f46; }
        .pending { background: #fef3c7; color: #92400e; }
        table { width: 100%; border-collapse: collapse; margin: 18px 0; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 10px 8px; text-align: left; font-size: 14px; }
        th { width: 38%; color: #6b7280; font-weight: 600; }
        .amount { text-align: center; background: #141418; color: #f5c542; border-radius: 12px; padding: 18px; margin: 24px 0; }
        .amount small { display: block; color: #d1d5db; letter-spacing: .12em; text-transform: uppercase; font-size: 11px; }
        .amount strong { display: block; font-size: 32px; margin-top: 6px; }
        .sign { display: flex; justify-content: space-between; margin-top: 42px; font-size: 13px; color: #4b5563; }
        .sign div { width: 42%; border-top: 1px solid #9ca3af; padding-top: 8px; }
        .print { text-align: center; margin: 18px; }
        button, .btn-link { background: #141418; color: #f5c542; border: 0; border-radius: 10px; padding: 10px 18px; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-block; font-size: 13px; margin: 0 3px; }
        #print-done-bar { display: none; max-width: 720px; margin: 12px auto; background: #141418; color: #f9fafb; border: 1px solid rgba(245,158,11,.4); border-radius: 10px; padding: 12px 14px; font-size: 13px; text-align: center; }
        #print-done-bar a { color: #f5c542; font-weight: bold; }
        @media print { body { background: #fff; } .sheet { margin: 0; border: 0; } .print, #print-done-bar { display: none !important; } }
    </style>
</head>
<body>
<div class="print">
    <button onclick="window.print()">Print Payout Slip</button>
    <a class="btn-link" href="{{ route('staff.payouts') }}">Back to Payouts</a>
</div>
<div id="print-done-bar">
    Print finished. <a href="{{ route('staff.payouts') }}">Back to Payouts</a> — or close this tab.
</div>
<div class="sheet">
    <div class="brand">
        <div>
            <h1>{{ $payout->branch?->name ?? 'Bespoke Tailor' }}</h1>
            <p>Staff Payout Slip</p>
        </div>
        <span class="status {{ $payout->status === 'paid' ? 'paid' : 'pending' }}">{{ strtoupper($payout->status) }}</span>
    </div>

    <table>
        <tr><th>Staff Member</th><td>{{ $payout->user->name ?? '-' }}</td></tr>
        <tr><th>Role</th><td>{{ ucfirst(str_replace('_', ' ', $payout->user->role ?? '-')) }}</td></tr>
        <tr><th>Payout Type</th><td>{{ ucfirst($payout->payout_type) }}</td></tr>
        <tr><th>Order</th><td>{{ $payout->order?->order_number ?? '-' }}@if($payout->order?->customer) — {{ $payout->order->customer->name }}@endif</td></tr>
        <tr><th>Suits Completed</th><td>{{ $payout->suits_completed }}</td></tr>
        @if($payout->commission_rate)
        <tr><th>Commission</th><td>{{ \App\Support\Money::percent($payout->commission_rate) }} of {{ \App\Support\Money::format($payout->commission_base ?? 0) }}</td></tr>
        @endif
        <tr><th>Payout Date</th><td>{{ $payout->payout_date?->format('d M Y') ?? '-' }}</td></tr>
        <tr><th>Paid On</th><td>{{ $payout->paid_at?->format('d M Y') ?? 'Not paid yet' }}</td></tr>
        <tr><th>Recorded By</th><td>{{ $payout->creator->name ?? '-' }}</td></tr>
        @if($payout->notes)
        <tr><th>Notes</th><td>{{ $payout->notes }}</td></tr>
        @endif
    </table>

    <div class="amount">
        <small>Amount</small>
        <strong>{{ \App\Support\Money::format($payout->amount) }}</strong>
    </div>

    <div class="sign">
        <div>Staff Signature</div>
        <div>Authorized Signature</div>
    </div>
</div>
<script>
(function() {
    var params = new URLSearchParams(window.location.search);
    if (params.get('print') === '1') {
        window.addEventListener('load', function() { setTimeout(function() { window.print(); }, 250); });
    }
    window.onafterprint = function() {
        if (window.opener) { window.close(); return; }
        var bar = document.getElementById('print-done-bar');
        if (bar) bar.style.display = 'block';
    };
})();
</script>
</body>
</html>
