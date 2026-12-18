@php
    $selectedStyles = $selectedStyles ?? [];
    $groups = [
        'collar_style' => [
            'label' => 'Suit / Collar Style',
            'options' => [
                'Collar' => 'fa-shirt',
                'Ban' => 'fa-user-tie',
                'Shirt' => 'fa-tshirt',
                'Sherwani' => 'fa-crown',
                'Round' => 'fa-circle-notch',
                'V-neck' => 'fa-chevron-down',
            ],
        ],
        'pocket_style' => [
            'label' => 'Pocket Style',
            'options' => [
                'Side Pocket' => 'fa-columns',
                'Chest Pocket' => 'fa-square',
                'Flap' => 'fa-folder',
            ],
        ],
        'cuff_style' => [
            'label' => 'Cuff Style',
            'options' => [
                'Simple Cuff' => 'fa-minus',
                'Double Hidden Cuff' => 'fa-layer-group',
            ],
        ],
        'button_border' => [
            'label' => 'Buttons & Border',
            'options' => [
                'Button' => 'fa-dot-circle',
                'Fancy Button' => 'fa-gem',
                'Covered Button' => 'fa-circle',
                'Click Select' => 'fa-mouse-pointer',
                'Gold Border' => 'fa-award',
            ],
        ],
    ];
@endphp

<div class="bg-[#141418] text-white rounded-2xl p-6 border border-amber-500/30 space-y-6">
    <div class="flex items-center justify-between border-b border-white/10 pb-3">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-widest text-amber-400">Interactive Style Builder</span>
            <h3 class="text-lg font-bold text-white">Visual Suit Select</h3>
        </div>
        <span class="text-xs text-gray-400">Click cards to select options for tailor slip</span>
    </div>

    @foreach($groups as $groupKey => $group)
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-300 mb-3">{{ $group['label'] }}</p>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3">
                @foreach($group['options'] as $optionLabel => $icon)
                    @php
                        $isChecked = ($selectedStyles[$groupKey] ?? '') === $optionLabel;
                    @endphp
                    <label class="cursor-pointer group">
                        <input type="radio"
                               name="style_options[{{ $groupKey }}]"
                               value="{{ $optionLabel }}"
                               {{ $isChecked ? 'checked' : '' }}
                               class="sr-only peer">
                        <div class="rounded-xl p-3 text-center border border-white/10 bg-[#1d1d24] peer-checked:border-amber-400 peer-checked:bg-amber-500/15 peer-checked:ring-2 peer-checked:ring-amber-400/40 hover:border-amber-500/50 transition">
                            <div class="w-9 h-9 mx-auto rounded-lg bg-white/5 text-amber-400 flex items-center justify-center mb-2">
                                <i class="fas {{ $icon }}"></i>
                            </div>
                            <span class="block text-xs font-semibold text-gray-200">{{ $optionLabel }}</span>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
