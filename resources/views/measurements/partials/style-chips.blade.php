{{--
    Design B style pickers (collar / cuff / pocket / daman / placket).
    Params:
      $selected  array group => value (e.g. ['collar_style' => 'ban'])
      $mode      'input' (radio chips) | 'readonly' (display chips)
--}}
@php
    $selected = $selected ?? [];
    $mode = $mode ?? 'input';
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
@endphp

@foreach(\App\Models\Measurement::STYLES as $group => $def)
    <div class="mgrp">
        <h4>{{ $def['label'] }} · {{ $def['label_ur'] }}</h4>
        <div class="mchips">
            @foreach($def['options'] as $value => [$en, $ur])
                @php $isSel = ($selected[$group] ?? null) === $value; @endphp
                @if($mode === 'input')
                    <label class="mchip-wrap" data-style-group="{{ $group }}">
                        <input type="radio" name="{{ $group }}" value="{{ $value }}" class="mchip-input" {{ $isSel ? 'checked' : '' }}>
                        <span class="mchip">
                            <svg viewBox="0 0 40 34">{!! $svgs[$group][$value] !!}</svg>
                            <span class="en">{{ $en }}</span>
                            <span class="ur">{{ $ur }}</span>
                        </span>
                    </label>
                @else
                    <span class="mchip {{ $isSel ? 'sel' : 'dim' }}">
                        <svg viewBox="0 0 40 34">{!! $svgs[$group][$value] !!}</svg>
                        <span class="en">{{ $en }}</span>
                        <span class="ur">{{ $ur }}</span>
                    </span>
                @endif
            @endforeach
        </div>
        @error($group)<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
@endforeach
