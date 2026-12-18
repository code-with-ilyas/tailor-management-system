<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>A4 Half-Page Tailor Slip - {{ $measurement->customer->name ?? 'Customer' }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @page { size: A4 portrait; margin: 8mm; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 10px; color: #0f172a; background: #e5e7eb; padding: 10px; }
        .no-print { width: 100%; max-width: 190mm; margin: 0 auto 8px; text-align: right; }
        .btn { padding: 7px 14px; background: #0f172a; color: #fbbf24; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 11px; }

        /* Printer-Safe A4 Half-Page Container */
        .half-a4 {
            width: 100%;
            max-width: 190mm;
            min-height: 132mm;
            margin: 0 auto;
            background: #ffffff;
            border: 1.5px solid #0f172a;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .top-banner {
            background: linear-gradient(90deg, #0b1630 0%, #162447 70%, #d97706 100%);
            color: #fff;
            padding: 6px 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #f59e0b;
        }
        .brand-title { font-size: 17px; font-weight: 800; color: #fde68a; letter-spacing: 0.5px; }
        .slip-badge { background: #fbbf24; color: #0f172a; padding: 3px 10px; border-radius: 4px; font-weight: 800; font-size: 11px; }

        .body-grid { padding: 6px 10px; display: grid; grid-template-columns: 1fr 1.15fr; gap: 8px; flex: 1; }
        .pill { display: inline-block; background: #0f172a; color: #fbbf24; padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: bold; margin-bottom: 4px; }
        .box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 5px 7px; margin-bottom: 5px; }

        .info-line { display: flex; justify-content: space-between; border-bottom: 1px dotted #94a3b8; padding: 2px 0; font-size: 9.5px; }
        .size-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 3px; }
        .size-row { display: flex; justify-content: space-between; border: 1px solid #cbd5e1; border-radius: 4px; padding: 2px 5px; font-size: 9px; }

        .opt-row { display: flex; flex-wrap: wrap; gap: 4px; }
        .opt-chip { border: 1px solid #cbd5e1; border-radius: 4px; padding: 2px 5px; font-size: 8.5px; display: inline-flex; align-items: center; gap: 3px; }
        .opt-chip.active { border-color: #d97706; background: #fef3c7; font-weight: bold; color: #0f172a; }

        .bottom-bar { padding: 5px 10px; display: grid; grid-template-columns: 1.2fr 0.9fr 1fr; gap: 8px; border-top: 1px solid #e2e8f0; align-items: center; }
        .thank-you { background: linear-gradient(135deg, #f59e0b, #fbbf24); color: #0f172a; text-align: center; padding: 5px; border-radius: 6px; font-weight: 800; font-size: 11px; }
        .sig-box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 4px 7px; font-size: 8.5px; }

        @media print {
            body { background: #fff !important; padding: 0 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .half-a4 { border: 1.5px solid #0f172a; page-break-inside: avoid; }
        }
    </style>
</head>
<body>
@php $sel = $measurement->style_options ?? []; @endphp
<div class="no-print" style="display:flex; justify-content:space-between; align-items:center;">
    <a href="{{ request('return_to') === 'create' ? route('measurements.create') : route('measurements.index') }}" class="btn" style="text-decoration:none; background:#fff; color:#0f172a; border:1px solid #cbd5e1;">
        <i class="fas fa-arrow-left"></i> {{ request('return_to') === 'create' ? 'Back to Create Measurement' : 'Back to Measurements' }}
    </a>
    <button type="button" class="btn" onclick="window.print()"><i class="fas fa-print"></i> Print A4 Half-Page Slip</button>
</div>

<div class="half-a4">
    <!-- Top Banner -->
    <div class="top-banner">
        <div>
            <div class="brand-title"><i class="fas fa-cut"></i> {{ $branch->name ?? 'Bespoke Tailor' }}</div>
            <div style="font-size:8.5px; color:#e2e8f0;">{{ $branch->tagline ?? 'Stitching with Perfection' }} • {{ $branch->phone ?? '' }}</div>
        </div>
        <div class="slip-badge">ORDER / TAILOR SLIP</div>
    </div>

    <!-- Main 2-Column Body -->
    <div class="body-grid">
        <!-- Left Column: Customer Info + Diagram + Sizes -->
        <div>
            <div class="box">
                <span class="pill"><i class="fas fa-user"></i> Customer Information</span>
                <div class="info-line"><span>Customer Name:</span><strong>{{ $measurement->customer->name ?? 'N/A' }}</strong></div>
                <div class="info-line"><span>Phone Number:</span><strong>{{ $measurement->customer->phone ?? '-' }}</strong></div>
                <div class="info-line"><span>Profile / Date:</span><strong>{{ $measurement->name ?? 'Standard' }} ({{ now()->format('d M Y') }})</strong></div>
            </div>

            <div class="box">
                <span class="pill"><i class="fas fa-ruler-combined"></i> Measurement Details (Inches)</span>
                <div style="display:flex; gap:6px; align-items:center;">
                    <svg viewBox="0 0 90 105" style="width:66px; height:78px; flex-shrink:0;" fill="none">
                        <path d="M30 10 L12 22 L17 44 L26 38 L26 94 L64 94 L64 38 L73 44 L78 22 L60 10 L50 16 L40 16 Z" fill="#dbeafe" stroke="#1e3a8a" stroke-width="1.8"/>
                        <line x1="26" y1="42" x2="64" y2="42" stroke="#b45309" stroke-dasharray="2 2"/>
                        <line x1="26" y1="68" x2="64" y2="68" stroke="#b45309" stroke-dasharray="2 2"/>
                    </svg>
                    <div class="size-grid" style="flex:1;">
                        @foreach([
                            'Chest' => $measurement->chest,
                            'Waist' => $measurement->waist,
                            'Shoulder' => $measurement->shoulders,
                            'Sleeve' => $measurement->sleeves,
                            'Length' => $measurement->length,
                            'Neck/Col' => $measurement->collar ?? $measurement->neck,
                            'Shalwar' => $measurement->shalwar_length,
                            'Bottom' => $measurement->bottom,
                        ] as $lbl => $val)
                            <div class="size-row"><span>{{ $lbl }}:</span><strong>{{ $val ?? '-' }}"</strong></div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Garment, Style, Color, Collar, Cuff, Pocket, Buttons, Fabric -->
        <div>
            <div class="box">
                <span class="pill"><i class="fas fa-tshirt"></i> Garment &amp; Style / Color</span>
                <div class="opt-row" style="margin-bottom:3px;">
                    @foreach(['Shirt', 'Trouser', 'Waistcoat', 'Shalwar Kameez', 'Other'] as $g)
                        @php $isOn = in_array($g, (array)($sel['garment'] ?? [])); @endphp
                        <span class="opt-chip {{ $isOn ? 'active' : '' }}">
                            <i class="far {{ $isOn ? 'fa-check-square' : 'fa-square' }}"></i> {{ $g }}
                        </span>
                    @endforeach
                </div>
                <div class="opt-row">
                    @foreach(['Classic Fit', 'Slim Fit', 'Regular Fit'] as $f)
                        @php $isOn = in_array($f, (array)($sel['fit'] ?? [])); @endphp
                        <span class="opt-chip {{ $isOn ? 'active' : '' }}">
                            <i class="far {{ $isOn ? 'fa-check-square' : 'fa-square' }}"></i> {{ $f }}
                        </span>
                    @endforeach
                    @if(!empty($sel['color']))
                        <span class="opt-chip active">Color: {{ is_array($sel['color']) ? implode(', ', $sel['color']) : $sel['color'] }}</span>
                    @endif
                </div>
            </div>

            <div class="box">
                <span class="pill"><i class="fas fa-user-tie"></i> Collar &amp; Cuff Style</span>
                <div class="opt-row" style="margin-bottom:3px;">
                    @foreach(['Classic', 'Spread', 'Button Down', 'Mandarin'] as $col)
                        @php $isOn = in_array($col, (array)($sel['collar_style'] ?? [])); @endphp
                        <span class="opt-chip {{ $isOn ? 'active' : '' }}">
                            <i class="far {{ $isOn ? 'fa-check-square' : 'fa-square' }}"></i> {{ $col }}
                        </span>
                    @endforeach
                </div>
                <div class="opt-row">
                    @foreach(['Button', 'French', 'Dual'] as $cuff)
                        @php $isOn = in_array($cuff, (array)($sel['cuff_style'] ?? [])); @endphp
                        <span class="opt-chip {{ $isOn ? 'active' : '' }}">
                            <i class="far {{ $isOn ? 'fa-check-square' : 'fa-square' }}"></i> {{ $cuff }} Cuff
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="box">
                <span class="pill"><i class="fas fa-columns"></i> Pocket, Buttons &amp; Fabric</span>
                <div class="opt-row" style="margin-bottom:3px;">
                    @foreach(['No Pocket', 'With Flap', 'With Logo'] as $pkt)
                        @php $isOn = in_array($pkt, (array)($sel['pocket_style'] ?? [])); @endphp
                        <span class="opt-chip {{ $isOn ? 'active' : '' }}">
                            <i class="far {{ $isOn ? 'fa-check-square' : 'fa-square' }}"></i> {{ $pkt }}
                        </span>
                    @endforeach
                </div>
                <div class="opt-row">
                    @foreach(['White', 'Black', 'Pearl Button', 'Metal Button'] as $btn)
                        @php $isOn = in_array($btn, (array)($sel['button_style'] ?? [])); @endphp
                        <span class="opt-chip {{ $isOn ? 'active' : '' }}">{{ $btn }}</span>
                    @endforeach
                    @foreach(['Cotton', 'Linen', 'Wash n Wear', 'Oxford'] as $fab)
                        @php $isOn = in_array($fab, (array)($sel['fabric_type'] ?? [])); @endphp
                        <span class="opt-chip {{ $isOn ? 'active' : '' }}">{{ $fab }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Row: Special Instructions + Thank You + Signatures -->
    <div class="bottom-bar">
        <div class="sig-box" style="min-height:36px;">
            <strong>Special Instructions:</strong> {{ $measurement->notes ?: '_____________________________' }}
        </div>
        <div class="thank-you">
            <i class="fas fa-crown"></i> Thank You!<br>
            <span style="font-size:8px; font-weight:normal;">Your Satisfaction is Our Priority</span>
        </div>
        <div class="sig-box">
            <div>Customer Signature: ____________</div>
            <div style="margin-top:4px;">Tailor Signature: ______________</div>
        </div>
    </div>
</div>
@if(request()->boolean('autoprint'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
            window.print();
        }, 150);
    });
    @if(request('return_to') === 'create')
    window.onafterprint = function() {
        window.location.href = "{{ route('measurements.create') }}";
    };
    @elseif(request('return_to') === 'index')
    window.onafterprint = function() {
        window.location.href = "{{ route('measurements.index') }}";
    };
    @endif
</script>
@endif
</body>
</html>
