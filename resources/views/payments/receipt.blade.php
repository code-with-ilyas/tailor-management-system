<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt {{ $payment->receipt_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Courier New', monospace; font-size: 11px; margin: 0 auto; padding: 8px; background: #f3f4f6; }
        .receipt { width: 80mm; margin: 0 auto; background: #fff; padding: 12px; border: 1px solid #e5e7eb; }
        .receipt.w58 { width: 58mm; font-size: 10px; }
        .center { text-align: center; }
        .divider { border-top: 1px dashed #000; margin: 6px 0; }
        .row { display: flex; justify-content: space-between; margin-bottom: 2px; gap: 8px; }
        .big { font-size: 15px; font-weight: bold; }
        .no-print { text-align: center; margin-bottom: 10px; }
        .btn { padding: 6px 12px; background: #141418; color: #fbbf24; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; margin: 0 3px; text-decoration: none; display: inline-block; }
        #print-done-bar { display: none; max-width: 420px; margin: 0 auto 10px; background: #141418; color: #f9fafb; border: 1px solid rgba(245,158,11,.4); border-radius: 10px; padding: 12px 14px; font-family: Arial, sans-serif; font-size: 13px; text-align: center; }
        #print-done-bar a { color: #fbbf24; font-weight: bold; }
        @media print { .no-print, #print-done-bar { display: none !important; } body { background: #fff; padding: 0; } .receipt { border: none; } }
    </style>
</head>
<body>
<div class="no-print">
    <button class="btn" onclick="document.getElementById('receiptBox').classList.remove('w58')">80mm</button>
    <button class="btn" onclick="document.getElementById('receiptBox').classList.add('w58')">58mm</button>
    <button class="btn" onclick="window.print()">Print Receipt</button>
    <a class="btn" href="{{ route('payments.show', $payment) }}">Back to Payment</a>
</div>
<div id="print-done-bar">
    Print finished. <a href="{{ route('payments.show', $payment) }}">Back to Payment</a> — or close this tab.
</div>

<div id="receiptBox" class="receipt">
    <div class="center">
        <h2 style="font-size:15px;">{{ $branch->name ?? 'Bespoke Tailor' }}</h2>
        <p style="font-size:10px;">{{ $branch->address ?? '' }}{{ $branch->city ? ', ' . $branch->city : '' }}</p>
        <p style="font-size:10px;">{{ $branch->phone ?? '' }}</p>
        <p class="big" style="margin-top:4px;">PAYMENT RECEIPT</p>
    </div>
    <div class="divider"></div>
    <div class="row"><span>Receipt #:</span><strong>{{ $payment->receipt_number }}</strong></div>
    <div class="row"><span>Date:</span><span>{{ $payment->payment_date?->format('d M Y') }}</span></div>
    <div class="row"><span>Order #:</span><strong>{{ $payment->order?->order_number ?? '—' }}</strong></div>
    <div class="row"><span>Customer:</span><strong>{{ $payment->customer?->name ?? '—' }}</strong></div>
    <div class="row"><span>Phone:</span><span>{{ $payment->customer?->phone ?? '' }}</span></div>
    <div class="divider"></div>
    <div class="row"><span>Method:</span><span>{{ ucfirst($payment->payment_method ?? 'cash') }}</span></div>
    @if($payment->transaction_id)
    <div class="row"><span>Txn ID:</span><span>{{ $payment->transaction_id }}</span></div>
    @endif
    <div class="row"><span>Received:</span><strong class="big">{{ \App\Support\Money::format($payment->amount) }}</strong></div>
    @if($payment->order)
    <div class="divider"></div>
    <div class="row"><span>Order Total:</span><span>{{ \App\Support\Money::format($payment->order->total_amount) }}</span></div>
    <div class="row"><span>Total Paid:</span><span>{{ \App\Support\Money::format($payment->order->paid_amount) }}</span></div>
    <div class="row"><span>Balance Due:</span><strong>{{ \App\Support\Money::format($payment->order->remaining_amount) }}</strong></div>
    @endif
    <div class="divider"></div>
    <p class="center" style="font-size:10px;">Thank you for your payment.</p>
    <p class="center" style="font-size:10px;">Received by: {{ $payment->creator?->name ?? 'Shop' }}</p>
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
