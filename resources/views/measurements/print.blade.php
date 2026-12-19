<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Measurement Card Slip - {{ $measurement->customer->name ?? 'Customer' }}</title>
    <style>
        @page { size: A5 landscape; margin: 6mm; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #e8e6e0; padding: 16px; color: #141418; }
        .no-print { width: 100%; max-width: 820px; margin: 0 auto 10px; display: flex; justify-content: space-between; align-items: center; }
        .btn { padding: 8px 16px; background: #141418; color: #f0b429; border: none; border-radius: 999px; font-weight: bold; cursor: pointer; font-size: 12px; text-decoration: none; }
        .btn-light { background: #fff; color: #141418; border: 1.5px solid #141418; }
        .slip { width: 100%; max-width: 820px; margin: 0 auto; background: #fff; border: 1.5px solid #d8d2bf; border-radius: 10px; padding: 16px 20px 13px; }
        .top { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #d4a017; padding-bottom: 8px; }
        .shop h1 { font-size: 21px; font-weight: 800; }
        .shop h1 span { color: #b8860b; }
        .shop p { font-size: 10.5px; color: #8a8a96; margin-top: 2px; }
        .cno { text-align: right; font-size: 10.5px; color: #8a8a96; text-transform: uppercase; letter-spacing: .7px; }
        .cno b { display: block; font-size: 21px; color: #141418; letter-spacing: 0; }
        .meta { display: flex; gap: 22px; font-size: 12.5px; padding: 10px 0 2px; flex-wrap: wrap; }
        .meta span { color: #8a8a96; font-size: 10.5px; text-transform: uppercase; letter-spacing: .5px; display: block; }
        .meta b { font-size: 14px; }
        .main { display: grid; grid-template-columns: 1fr 300px; gap: 16px; padding-top: 12px; align-items: start; }
        h4.sec { font-size: 10px; text-transform: uppercase; letter-spacing: 1.2px; color: #b8860b; margin-bottom: 8px; }
        .tiles { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
        .tile { border: 1.8px solid #141418; border-radius: 9px; text-align: center; padding: 7px 4px 5px; }
        .tile .v { font-size: 24px; font-weight: 800; line-height: 1.05; }
        .tile .l { font-size: 9.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; margin-top: 3px; }
        .tile .l small { display: block; color: #b8860b; font-weight: 400; text-transform: none; font-size: 9.5px; }
        .more-line { font-size: 10.5px; color: #44444e; margin-top: 8px; }
        .more-line b { color: #141418; }
        .opts { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
        .opt { border: 1.3px solid #d8d2bf; border-radius: 999px; padding: 4px 11px; font-size: 10.5px; color: #777; }
        .opt.on { background: #141418; border-color: #141418; color: #f0b429; font-weight: 700; }
        .panel { border: 1.5px solid #eee9da; border-radius: 10px; padding: 10px 12px; }
        .grp { margin-bottom: 9px; }
        .grp:last-child { margin-bottom: 0; }
        .grp h5 { font-size: 9.5px; text-transform: uppercase; letter-spacing: .6px; color: #6b5d33; margin-bottom: 5px; }
        .chips { display: flex; gap: 6px; }
        .chip { flex: 1; border: 1.3px solid #e6e2d6; border-radius: 8px; padding: 5px 2px 4px; text-align: center; }
        .chip svg { width: 26px; height: 22px; }
        .chip span { display: block; font-size: 8.5px; color: #555; }
        .chip.sel { background: #141418; border-color: #141418; }
        .chip.sel svg path, .chip.sel svg rect, .chip.sel svg line { stroke: #f0b429; }
        .chip.sel svg circle { fill: #f0b429; }
        .chip.sel span { color: #f0b429; font-weight: 700; }
        .notes-line { font-size: 10.5px; color: #44444e; margin-top: 10px; border-top: 1px dashed #ddd6c2; padding-top: 7px; }
        .foot { display: flex; justify-content: space-between; align-items: center; border-top: 1px dashed #ccc; margin-top: 12px; padding-top: 9px; font-size: 10.5px; color: #666; gap: 12px; flex-wrap: wrap; }
        .foot .trk { font-size: 12px; color: #141418; }
        .foot .trk b { font-size: 14px; letter-spacing: 1px; }
        @media print {
            body { background: #fff !important; padding: 0 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .slip { border: 1.5px solid #d8d2bf; max-width: none; page-break-inside: avoid; }
        }
    </style>
</head>
<body>
@php
    $svgs = [
        'collar_style' => [
            'gol' => '<path d="M6 4 Q20 26 34 4 L34 10 Q20 30 6 10 Z" fill="none" stroke="#141418" stroke-width="2.4"/>',
            'choras' => '<path d="M7 5 L33 5 L33 15 L7 15 Z" fill="none" stroke="#141418" stroke-width="2.4"/>',
            'ban' => '<path d="M8 8 L32 8 L30 20 Q20 24 10 20 Z" fill="none" stroke="#141418" stroke-width="2.4"/>',
        ],
        'cuff_style' => [
            'gol' => '<rect x="6" y="9" width="28" height="15" rx="7" fill="none" stroke="#141418" stroke-width="2.4"/>',
            'choras' => '<rect x="6" y="9" width="28" height="15" fill="none" stroke="#141418" stroke-width="2.4"/>',
            'button' => '<rect x="6" y="9" width="28" height="15" fill="none" stroke="#141418" stroke-width="2.4"/><circle cx="20" cy="16.5" r="2.6" fill="#141418"/>',
        ],
        'pocket_style' => [
            'side' => '<path d="M10 6 L30 6 L30 22 L10 22 Z M10 22 L20 30 L30 22" fill="none" stroke="#141418" stroke-width="2.4"/>',
            'chest' => '<rect x="10" y="7" width="20" height="20" fill="none" stroke="#141418" stroke-width="2.4"/><line x1="10" y1="12" x2="30" y2="12" stroke="#141418" stroke-width="2"/>',
            'round' => '<path d="M10 6 L30 6 L30 20 Q30 29 20 29 Q10 29 10 20 Z" fill="none" stroke="#141418" stroke-width="2.4"/>',
        ],
        'daman_style' => [
            'gol' => '<path d="M8 5 L32 5 L32 20 Q20 31 8 20 Z" fill="none" stroke="#141418" stroke-width="2.4"/>',
            'choras' => '<path d="M8 5 L32 5 L32 27 L8 27 Z" fill="none" stroke="#141418" stroke-width="2.4"/>',
        ],
        'placket_style' => [
            'buttons' => '<line x1="20" y1="4" x2="20" y2="30" stroke="#141418" stroke-width="2.4"/><circle cx="20" cy="10" r="2.4" fill="#141418"/><circle cx="20" cy="17" r="2.4" fill="#141418"/><circle cx="20" cy="24" r="2.4" fill="#141418"/>',
            'hidden' => '<rect x="16" y="4" width="8" height="26" fill="none" stroke="#141418" stroke-width="2.4"/>',
            'design' => '<path d="M20 4 L26 12 L20 20 L14 12 Z" fill="none" stroke="#141418" stroke-width="2.4"/><circle cx="20" cy="25" r="2.4" fill="#141418"/>',
        ],
    ];
    $moreValues = collect(\App\Models\Measurement::MORE_FIELDS)->filter(fn ($lbl, $f) => $measurement->cardValue($f) !== null);
    $legacyBits = collect(\App\Models\Measurement::LEGACY_STYLE_GROUPS)
        ->map(fn ($allowed, $g) => array_values(array_intersect((array) (($measurement->style_options ?? [])[$g] ?? []), $allowed)))
        ->filter(fn ($v) => !empty($v));
@endphp

<div class="no-print">
    <a href="{{ request('return_to') === 'create' ? route('measurements.create') : route('measurements.index') }}" class="btn btn-light">
        ← {{ request('return_to') === 'create' ? 'Back to Create Measurement' : 'Back to Measurements' }}
    </a>
    <button type="button" class="btn" onclick="window.print()">Print Card Slip</button>
</div>

<div class="slip">
    <div class="top">
        <div class="shop">
            <h1>BESPOKE <span>TAILOR</span></h1>
            <p>Measurement Card · ناپ کارڈ · {{ $branch->name ?? 'Main Branch' }}@if(!empty($branch?->phone)) · {{ $branch->phone }}@endif</p>
        </div>
        <div class="cno">Card No.<b>{{ $measurement->id }}</b>{{ $measurement->created_at?->format('d M Y') }}</div>
    </div>

    <div class="meta">
        <div><span>Customer · نام</span><b>{{ $measurement->customer->name ?? 'N/A' }}</b></div>
        <div><span>Phone · فون</span><b>{{ $measurement->customer->phone ?? $measurement->customer->whatsapp_number ?? '—' }}</b></div>
        <div><span>Suit · قسم</span><b>{{ $measurement->name ?? 'Standard Measurements' }}</b></div>
        @if($order)
            <div><span>Order</span><b>{{ $order->order_number }}</b></div>
        @endif
    </div>

    <div class="main">
        <div>
            <h4 class="sec">Measurements (inches) · ناپ</h4>
            <div class="tiles">
                @foreach(\App\Models\Measurement::CORE_FIELDS as $field => [$roman, $urdu, $english])
                    <div class="tile">
                        <div class="v">{{ $measurement->cardValue($field) ?? '—' }}</div>
                        <div class="l">{{ $roman }}<small>{{ $urdu }}</small></div>
                    </div>
                @endforeach
            </div>

            @if($moreValues->isNotEmpty())
                <div class="more-line">
                    @foreach($moreValues as $field => $label)
                        <b>{{ $label }}:</b> {{ $measurement->cardValue($field) }}"@if(!$loop->last) · @endif
                    @endforeach
                </div>
            @endif

            <div class="opts">
                @foreach(\App\Models\Measurement::EXTRA_OPTIONS as $key => [$en, $ur])
                    <span class="opt {{ in_array($key, $measurement->extraOptions()) ? 'on' : '' }}">{{ $en }} {{ $ur }}</span>
                @endforeach
            </div>

            @if($legacyBits->isNotEmpty() || $measurement->fabric_preference)
                <div class="more-line">
                    @foreach($legacyBits as $group => $values)
                        <b>{{ ucfirst(str_replace('_', ' ', $group)) }}:</b> {{ implode(', ', $values) }}@if(!$loop->last || $measurement->fabric_preference) · @endif
                    @endforeach
                    @if($measurement->fabric_preference)<b>Fabric:</b> {{ $measurement->fabric_preference }}@endif
                </div>
            @endif

            @if($measurement->notes)
                <div class="notes-line"><b>Notes:</b> {{ $measurement->notes }}</div>
            @endif
        </div>

        <div class="panel">
            <h4 class="sec">Style · انداز</h4>
            @foreach(\App\Models\Measurement::STYLES as $group => $def)
                <div class="grp">
                    <h5>{{ $def['label'] }} · {{ $def['label_ur'] }}</h5>
                    <div class="chips">
                        @foreach($def['options'] as $value => [$en, $ur])
                            <div class="chip {{ $measurement->{$group} === $value ? 'sel' : '' }}">
                                <svg viewBox="0 0 40 34">{!! $svgs[$group][$value] !!}</svg>
                                <span>{{ $en }} {{ $ur }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="foot">
        @if($trackingDisplay)
            <div class="trk">Tracking ID: <b>{{ $trackingDisplay }}</b> · track anytime, no phone needed</div>
        @else
            <div class="trk">Card No. <b>{{ $measurement->id }}</b></div>
        @endif
        <div>Cutting Master: __________ &nbsp; Tailor: __________</div>
    </div>
</div>

@if(request()->boolean('autoprint'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() { window.print(); }, 150);
    });
    @if(request('return_to') === 'create')
    window.onafterprint = function() { window.location.href = "{{ route('measurements.create') }}"; };
    @elseif(request('return_to') === 'index')
    window.onafterprint = function() { window.location.href = "{{ route('measurements.index') }}"; };
    @endif
</script>
@endif
</body>
</html>
