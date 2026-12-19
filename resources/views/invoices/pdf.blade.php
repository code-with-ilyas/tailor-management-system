<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Order Slip - {{ $order->order_number }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1f2937; margin: 0; padding: 20px; }
        .header { background: #141418; color: #ffffff; padding: 18px 22px; border-bottom: 3px solid #d97706; }
        .header h1 { margin: 0; font-size: 20px; color: #fbbf24; }
        .header p { margin: 3px 0 0; font-size: 11px; color: #d1d5db; }
        .box { border: 1px solid #e5e7eb; padding: 12px; margin-top: 12px; border-radius: 6px; }
        .title { font-weight: bold; font-size: 12px; color: #141418; border-bottom: 1px solid #e5e7eb; padding-bottom: 5px; margin-bottom: 8px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #141418; color: #fbbf24; padding: 8px; text-align: left; font-size: 10px; text-transform: uppercase; }
        td { padding: 8px; border-bottom: 1px solid #e5e7eb; }
        .right { text-align: right; }
        .badge { display: inline-block; padding: 3px 8px; background: #fef3c7; color: #92400e; border-radius: 4px; font-size: 10px; margin-right: 4px; }
        .signatures { margin-top: 35px; width: 100%; }
        .signatures td { border: none; width: 50%; text-align: center; padding-top: 30px; }
        .sig-line { border-top: 1px solid #374151; width: 70%; margin: 0 auto; padding-top: 4px; font-size: 10px; }
    </style>
</head>
<body>
@php $currency = $branch->currency_symbol ?? 'PKR'; @endphp
<div class="header">
    <h1>{{ $branch->name ?? 'Bespoke Tailor' }}</h1>
    <p>{{ $branch->address ?? '' }} {{ $branch->city ? ', ' . $branch->city : '' }} | {{ $branch->phone ?? '' }}</p>
</div>

<table style="border:none; margin-top:12px;">
    <tr>
        <td style="border:none; width:72%; vertical-align:top;">
            <strong>Order #:</strong> {{ $order->order_number }}<br>
            <strong>Tracking ID:</strong> {{ $order->tracking_code }}<br>
            <strong>Customer:</strong> {{ $order->customer->name ?? 'N/A' }} ({{ $order->customer->phone ?? '' }})<br>
            <strong>Order Date:</strong> {{ $order->order_date?->format('d M Y') }} |
            <strong>Delivery Date:</strong> {{ $order->delivery_date?->format('d M Y') ?? 'TBD' }}<br>
            <strong>Status:</strong> {{ ucfirst(str_replace('_', ' ', $order->status)) }}
        </td>
        <td style="border:none; width:28%; text-align:right;">
            <img src="{{ $qrUrl }}" width="85" height="85" alt="QR">
            <div style="font-size:9px; color:#6b7280;">Scan to Track</div>
        </td>
    </tr>
</table>

<table>
    <thead>
        <tr>
            <th>Design / Item</th>
            <th>Category</th>
            <th class="right">Qty</th>
            <th class="right">Unit Price</th>
            <th class="right">Total</th>
        </tr>
    </thead>
    <tbody>
        @foreach($order->items as $item)
        <tr>
            <td>{{ $item->design_name }}@if($item->customization_notes)<div style="font-size:9px;color:#666;margin-top:2px;">{{ $item->customization_notes }}</div>@endif</td>
            <td>{{ ucfirst($item->category) }}</td>
            <td class="right">{{ $item->quantity }}</td>
            <td class="right">{{ \App\Support\Money::format($item->unit_price) }}</td>
            <td class="right">{{ \App\Support\Money::format($item->total) }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

@if($order->measurement)
<div class="box">
    <div class="title">Measurements ({{ $order->measurement->name ?? 'Standard' }})</div>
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
    <div class="title">Visual Suit Selections</div>
    @foreach($order->style_options as $k => $v)
        @if($v)<span class="badge">{{ ucfirst(str_replace('_', ' ', $k)) }}: {{ $v }}</span>@endif
    @endforeach
</div>
@endif

<div class="box" style="text-align:right;">
    <div>Total: <strong>{{ \App\Support\Money::format($order->total_amount) }}</strong></div>
    <div>Advance / Paid: <strong style="color:#059669;">{{ \App\Support\Money::format($order->paid_amount) }}</strong></div>
    <div>Remaining Balance: <strong style="color:#dc2626;">{{ \App\Support\Money::format($order->remaining_amount) }}</strong></div>
</div>

<table class="signatures">
    <tr>
        <td><div class="sig-line">Customer Signature</div></td>
        <td><div class="sig-line">Master Tailor / Authorized Signature</div></td>
    </tr>
</table>
</body>
</html>
