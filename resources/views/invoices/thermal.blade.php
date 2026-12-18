<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Thermal Receipt - {{ $order->order_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Courier New', monospace; font-size: 11px; margin: 0 auto; padding: 8px; background: #f3f4f6; }
        .receipt { width: 80mm; margin: 0 auto; background: #fff; padding: 10px; border: 1px solid #e5e7eb; }
        .receipt.w58 { width: 58mm; font-size: 10px; }
        .center { text-align: center; }
        .divider { border-top: 1px dashed #000; margin: 6px 0; }
        .row { display: flex; justify-content: space-between; margin-bottom: 2px; }
        .no-print { text-align: center; margin-bottom: 10px; }
        .btn { padding: 6px 12px; background: #141418; color: #fbbf24; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; margin: 0 3px; }
        @media print { .no-print { display: none; } body { background: #fff; padding: 0; } .receipt { border: none; } }
    </style>
</head>
<body>
@php $currency = $branch->currency_symbol ?? 'PKR'; @endphp
<div class="no-print">
    <button class="btn" onclick="document.getElementById('receiptBox').classList.remove('w58')">80mm</button>
    <button class="btn" onclick="document.getElementById('receiptBox').classList.add('w58')">58mm</button>
    <button class="btn" onclick="window.print()">Print Receipt</button>
</div>

<div id="receiptBox" class="receipt">
    <div class="center">
        <h2 style="font-size:15px;">{{ $branch->name ?? 'Bespoke Tailor' }}</h2>
        <p style="font-size:10px;">{{ $branch->address ?? '' }} {{ $branch->city ? ', ' . $branch->city : '' }}</p>
        <p style="font-size:10px;">{{ $branch->phone ?? '' }}</p>
    </div>
    <div class="divider"></div>
    <div class="row"><span>Order #:</span><strong>{{ $order->order_number }}</strong></div>
    <div class="row"><span>Date:</span><span>{{ $order->order_date?->format('d M Y') }}</span></div>
    <div class="row"><span>Delivery:</span><span>{{ $order->delivery_date?->format('d M Y') ?? 'TBD' }}</span></div>
    <div class="row"><span>Customer:</span><strong>{{ $order->customer->name ?? 'N/A' }}</strong></div>
    <div class="row"><span>Phone:</span><span>{{ $order->customer->phone ?? '' }}</span></div>
    <div class="divider"></div>

    @foreach($order->items as $item)
        <div class="row">
            <span>{{ $item->design_name }} × {{ $item->quantity }}</span>
            <span>{{ $currency }} {{ number_format($item->total, 0) }}</span>
        </div>
    @endforeach

    @if(!empty($order->style_options))
    <div class="divider"></div>
    <div style="font-size:10px;">
        <strong>Style:</strong>
        @foreach($order->style_options as $k => $v)
            @if($v) {{ $v }} | @endif
        @endforeach
    </div>
    @endif

    @if($order->measurement)
    <div class="divider"></div>
    <div style="font-size:10px;">
        <strong>Measurements:</strong>
        L:{{ $order->measurement->length ?? '-' }} C:{{ $order->measurement->chest ?? '-' }} W:{{ $order->measurement->waist ?? '-' }} Sh:{{ $order->measurement->shoulders ?? '-' }} Sl:{{ $order->measurement->sleeves ?? '-' }} Col:{{ $order->measurement->collar ?? '-' }}
    </div>
    @endif

    <div class="divider"></div>
    <div class="row"><strong>Total:</strong><strong>{{ $currency }} {{ number_format($order->total_amount, 0) }}</strong></div>
    <div class="row"><span>Advance/Paid:</span><span>{{ $currency }} {{ number_format($order->paid_amount, 0) }}</span></div>
    <div class="row"><strong>Balance Due:</strong><strong>{{ $currency }} {{ number_format($order->remaining_amount, 0) }}</strong></div>

    <div class="divider"></div>
    <div class="center" style="margin-top:6px;">
        <img src="{{ $qrUrl }}" width="90" height="90" alt="Track QR">
        <p style="font-size:9px; margin-top:3px;">Scan QR to Track Order</p>
    </div>
</div>
</body>
</html>
