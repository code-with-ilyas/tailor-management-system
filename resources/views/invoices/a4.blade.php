<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>A4 Order Slip - {{ $order->order_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 12px; color: #1f2937; padding: 20px; background: #f3f4f6; }
        .container { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #e5e7eb; padding: 24px; }
        .header { background: #141418; color: #fff; padding: 18px 22px; display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #d97706; }
        .header h1 { color: #fbbf24; font-size: 22px; }
        .grid { display: flex; justify-content: space-between; gap: 20px; margin-top: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th { background: #141418; color: #fbbf24; padding: 9px; text-align: left; font-size: 11px; text-transform: uppercase; }
        td { padding: 9px; border-bottom: 1px solid #e5e7eb; }
        .box { border: 1px solid #e5e7eb; padding: 12px; margin-top: 14px; border-radius: 6px; }
        .badge { display: inline-block; padding: 3px 8px; background: #fef3c7; color: #92400e; border-radius: 4px; font-size: 11px; margin: 2px; }
        .no-print { text-align: right; max-width: 820px; margin: 0 auto 12px; }
        .btn { padding: 8px 14px; background: #141418; color: #fbbf24; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; text-decoration: none; font-size: 12px; }
        #print-done-bar { display: none; max-width: 820px; margin: 0 auto 12px; background: #141418; color: #f9fafb; border: 1px solid rgba(245,158,11,.4); border-radius: 10px; padding: 12px 14px; font-family: Arial, sans-serif; font-size: 13px; text-align: center; }
        #print-done-bar a { color: #fbbf24; font-weight: bold; }
        @media print { .no-print, #print-done-bar { display: none !important; } body { background: #fff; padding: 0; } .container { border: none; } }
    </style>
</head>
<body>
@php $currency = $branch->currency_symbol ?? 'PKR'; @endphp
<div class="no-print">
    <a href="{{ route('orders.show', $order) }}" class="btn">Back to Order</a>
    <a href="{{ route('invoices.pdf', $order) }}" class="btn">Download PDF</a>
    <button onclick="window.print()" class="btn">Print A4 Slip</button>
</div>
<div id="print-done-bar">
    Print finished. <a href="{{ route('orders.show', $order) }}">Back to Order</a> — or close this tab.
</div>

<div class="container">
    <div class="header">
        <div>
            <h1>{{ $branch->name ?? 'Bespoke Tailor' }}</h1>
            <p style="font-size:11px; color:#d1d5db;">{{ $branch->address ?? '' }} {{ $branch->city ? ', ' . $branch->city : '' }} | {{ $branch->phone ?? '' }}</p>
        </div>
        <div style="text-align:right;">
            <strong style="color:#fbbf24; font-size:16px;">{{ $order->order_number }}</strong>
            <div style="font-size:11px; color:#d1d5db;">Tracking ID: <strong style="color:#fff;">{{ $order->tracking_code }}</strong></div>
            <div style="font-size:11px; color:#d1d5db;">Status: {{ ucfirst(str_replace('_', ' ', $order->status)) }}</div>
        </div>
    </div>

    <div class="grid">
        <div>
            <strong>Customer:</strong> {{ $order->customer->name ?? 'N/A' }}<br>
            <strong>Phone:</strong> {{ $order->customer->phone ?? '' }}<br>
            <strong>Order Date:</strong> {{ $order->order_date?->format('d M Y') }}<br>
            <strong>Delivery Date:</strong> {{ $order->delivery_date?->format('d M Y') ?? 'TBD' }}
        </div>
        <div style="text-align:center;">
            <img src="{{ $qrUrl }}" width="90" height="90" alt="Track QR">
            <div style="font-size:10px; color:#6b7280;">Scan to Track Order</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Design / Item</th>
                <th>Category</th>
                <th style="text-align:right;">Qty</th>
                <th style="text-align:right;">Unit Price</th>
                <th style="text-align:right;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
            <tr>
                <td>{{ $item->design_name }}@if($item->customization_notes)<div style="font-size:9px;color:#666;margin-top:2px;">{{ $item->customization_notes }}</div>@endif</td>
                <td>{{ ucfirst($item->category) }}</td>
                <td style="text-align:right;">{{ $item->quantity }}</td>
                <td style="text-align:right;">{{ \App\Support\Money::format($item->unit_price) }}</td>
                <td style="text-align:right;">{{ \App\Support\Money::format($item->total) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if($order->measurement)
    <div class="box">
        <strong>Measurements ({{ $order->measurement->name ?? 'Standard' }}):</strong><br>
        Length: {{ $order->measurement->length ?? '-' }}" |
        Chest: {{ $order->measurement->chest ?? '-' }}" |
        Waist: {{ $order->measurement->waist ?? '-' }}" |
        Shoulders: {{ $order->measurement->shoulders ?? '-' }}" |
        Sleeves: {{ $order->measurement->sleeves ?? '-' }}" |
        Collar: {{ $order->measurement->collar ?? '-' }}" |
        Shalwar: {{ $order->measurement->shalwar_length ?? '-' }}" |
        Bottom: {{ $order->measurement->bottom ?? '-' }}"
        @if($order->measurement->styleSummary() !== '')
        <div style="margin-top:4px;"><strong>Style:</strong> {{ $order->measurement->styleSummary() }}</div>
        @endif
    </div>
    @endif

    @if(!empty($order->style_options))
    <div class="box">
        <strong>Visual Suit Selections:</strong><br>
        @foreach($order->style_options as $k => $v)
            @if($v)<span class="badge">{{ ucfirst(str_replace('_', ' ', $k)) }}: {{ $v }}</span>@endif
        @endforeach
    </div>
    @endif

    <div class="box" style="text-align:right;">
        @if(\App\Support\Money::toPaisa($order->discount ?? 0) > 0 || \App\Support\Money::toPaisa($order->tax ?? 0) > 0)
        <div>Subtotal: <strong>{{ \App\Support\Money::format($order->subtotal) }}</strong></div>
        @endif
        @if(\App\Support\Money::toPaisa($order->discount ?? 0) > 0)
        <div>Discount: <strong style="color:#059669;">- {{ \App\Support\Money::format($order->discount) }}</strong></div>
        @endif
        @if(\App\Support\Money::toPaisa($order->tax ?? 0) > 0)
        <div>Tax: <strong>+ {{ \App\Support\Money::format($order->tax) }}</strong></div>
        @endif
        <div>Total Amount: <strong>{{ \App\Support\Money::format($order->total_amount) }}</strong></div>
        <div>Advance / Paid: <strong style="color:#059669;">{{ \App\Support\Money::format($order->paid_amount) }}</strong></div>
        <div>Remaining Balance: <strong style="color:#dc2626;">{{ \App\Support\Money::format($order->remaining_amount) }}</strong></div>
    </div>

    <div class="grid" style="margin-top:45px;">
        <div style="width:45%; border-top:1px solid #374151; text-align:center; padding-top:5px;">Customer Signature</div>
        <div style="width:45%; border-top:1px solid #374151; text-align:center; padding-top:5px;">Master Tailor / Authorized Signature</div>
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
