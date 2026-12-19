@extends('layouts.master')

@section('title', 'Measurement Card - ' . ($measurement->customer->name ?? 'Customer'))
@section('page_title', 'Measurement Card')
@section('page_subtitle', 'Sizes, style & print slip')

@push('styles')
    @include('measurements.partials.card-css')
@endpush

@section('content')
<div class="max-w-6xl mx-auto">
    <div class="bg-[#faf9f6] rounded-2xl shadow-sm border border-gray-100 p-6">
        <div class="mcard">
            <div class="mhead">
                <div>
                    <h2>BESPOKE <span>TAILOR</span></h2>
                    <div class="sub">{{ $activeBranch->name ?? 'Measurement Card' }} · Measurement Card · ناپ کارڈ @if($measurement->is_default)· <strong>Default Profile</strong>@endif</div>
                </div>
                <div class="cno">Card No.<b>{{ $measurement->id }}</b></div>
            </div>

            <div class="mmeta">
                <div>
                    <label>Customer Name · نام</label>
                    <div class="ro">{{ $measurement->customer->name ?? 'N/A' }}</div>
                </div>
                <div>
                    <label>Phone / WhatsApp · فون</label>
                    <div class="ro">{{ $measurement->customer->phone ?? $measurement->customer->whatsapp_number ?? '—' }}</div>
                </div>
                <div>
                    <label>Date · تاریخ</label>
                    <div class="ro">{{ $measurement->created_at?->format('d M Y') }}</div>
                </div>
                <div>
                    <label>Suit / Profile · قسم</label>
                    <div class="ro">{{ $measurement->name ?? 'Standard Measurements' }}</div>
                </div>
            </div>

            <div class="mmain">
                <div>
                    <h3 class="sec">Measurements (inches) <span>· ناپ</span></h3>
                    <div class="mtiles">
                        @foreach(\App\Models\Measurement::CORE_FIELDS as $field => [$roman, $urdu, $english])
                            <div class="mtile {{ $loop->first ? 'hot' : '' }}">
                                <div class="lbl">{{ $roman }}<small>{{ $urdu }} · {{ $english }}</small></div>
                                <div class="num"><span class="bignum">{{ $measurement->cardValue($field) ?? '—' }}</span></div>
                                <div class="unit">inches</div>
                            </div>
                        @endforeach
                    </div>

                    @if($measurement->extraOptionLabels())
                        <h3 class="sec" style="margin-top:26px">Extra Options <span>· اضافی انتخاب</span></h3>
                        <div class="mpills">
                            @foreach(\App\Models\Measurement::EXTRA_OPTIONS as $key => [$en, $ur])
                                <span class="mpill {{ in_array($key, $measurement->extraOptions()) ? 'on' : '' }}">{{ $en }}<small>{{ $ur }}</small></span>
                            @endforeach
                        </div>
                    @endif

                    @php
                        $moreValues = collect(\App\Models\Measurement::MORE_FIELDS)->filter(fn ($lbl, $f) => $measurement->cardValue($f) !== null);
                        $legacyBits = collect(\App\Models\Measurement::LEGACY_STYLE_GROUPS)
                            ->map(fn ($allowed, $g) => array_values(array_intersect((array) (($measurement->style_options ?? [])[$g] ?? []), $allowed)))
                            ->filter(fn ($v) => !empty($v));
                    @endphp

                    @if($moreValues->isNotEmpty())
                        <h3 class="sec" style="margin-top:26px">More Measurements <span>· مزید ناپ</span></h3>
                        <div class="mtiles-more">
                            @foreach($moreValues as $field => $label)
                                <div class="mtile-sm">
                                    <div class="lbl">{{ $label }}</div>
                                    <div class="bignum">{{ $measurement->cardValue($field) }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($legacyBits->isNotEmpty() || $measurement->fabric_preference || $measurement->notes)
                        <div style="margin-top:18px;" class="p-4 rounded-xl bg-amber-50 border border-amber-200/70 text-sm text-amber-900 space-y-1">
                            @foreach($legacyBits as $group => $values)
                                <p><strong>{{ ucfirst(str_replace('_', ' ', $group)) }}:</strong> {{ implode(', ', $values) }}</p>
                            @endforeach
                            @if($measurement->fabric_preference)<p><strong>Fabric Preference:</strong> {{ $measurement->fabric_preference }}</p>@endif
                            @if($measurement->notes)<p><strong>Notes:</strong> {{ $measurement->notes }}</p>@endif
                        </div>
                    @endif
                </div>

                <div class="mpanel">
                    <h3 class="sec">Style <span>· انداز</span></h3>
                    @include('measurements.partials.style-chips', [
                        'selected' => collect(array_keys(\App\Models\Measurement::STYLES))->mapWithKeys(fn ($g) => [$g => $measurement->{$g}])->all(),
                        'mode' => 'readonly',
                    ])
                </div>
            </div>

            <div class="mfoot">
                <a href="{{ route('measurements.index') }}" class="mbtn mbtn-order">Back to List</a>
                <a href="{{ route('customers.workspace', $measurement->customer) }}" class="mbtn mbtn-order">Customer Page</a>
                <span style="flex:1"></span>
                <a href="{{ route('orders.create', ['customer_id' => $measurement->customer_id, 'measurement_id' => $measurement->id]) }}" class="mbtn mbtn-order">Copy to New Order</a>
                <a href="{{ route('measurements.edit', ['measurement' => $measurement, 'return_to' => 'workspace']) }}" class="mbtn mbtn-order">Edit</a>
                <a href="{{ route('measurements.print', $measurement) }}" class="mbtn mbtn-print">Print Card Slip</a>
            </div>
        </div>
    </div>
</div>
@endsection
