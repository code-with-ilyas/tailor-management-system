@php
    $sel = $selectedStyles ?? [];
    $garments = ['Shirt', 'Trouser', 'Waistcoat', 'Shalwar Kameez', 'Other'];
    $fits = ['Classic Fit', 'Slim Fit', 'Regular Fit'];
    $colors = [
        'White' => '#ffffff',
        'Black' => '#111827',
        'Navy Blue' => '#1e3a8a',
        'Sky Blue' => '#60a5fa',
        'Maroon' => '#7f1d1d',
        'Grey' => '#9ca3af',
        'Beige' => '#e7d3b0',
        'Olive' => '#4d5d2b',
        'Other' => 'linear-gradient(135deg,#f59e0b,#141418)',
    ];
    $collars = ['Classic', 'Spread', 'Button Down', 'Mandarin'];
    $cuffs = ['Button', 'French', 'Dual'];
    $pockets = ['No Pocket', 'With Flap', 'With Logo'];
    $buttons = [
        'White' => '#f9fafb',
        'Black' => '#111827',
        'Pearl Button' => '#fef3c7',
        'Metal Button' => '#d97706',
    ];
    $fabrics = [
        'Cotton' => '#93c5fd',
        'Linen' => '#e7d3b0',
        'Wash n Wear' => '#1e3a8a',
        'Oxford' => '#bfdbfe',
    ];
@endphp

<div class="space-y-5">

    <!-- Garment Selection + Style/Design + Color Choice -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 space-y-4">
            <!-- Garment Selection (Checkboxes) -->
            <div class="p-4 rounded-2xl border border-gray-200 bg-white">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#141418] text-amber-400 text-xs font-bold mb-3">
                    <i class="fas fa-tshirt"></i> Garment Selection
                </div>
                <div class="flex flex-wrap gap-3">
                    @foreach($garments as $g)
                        @php $isGChecked = in_array($g, (array)($sel['garment'] ?? [])); @endphp
                        <label class="cursor-pointer inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-gray-200 hover:border-amber-500 text-xs font-semibold text-gray-800 bg-[#f8f8fa]">
                            <input type="checkbox" name="style_options[garment][]" value="{{ $g }}" {{ $isGChecked ? 'checked' : '' }}
                                class="w-4 h-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                            <span>{{ $g }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Style / Design (Checkboxes) -->
            <div class="p-4 rounded-2xl border border-gray-200 bg-white">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#141418] text-amber-400 text-xs font-bold mb-3">
                    <i class="fas fa-user-tie"></i> Style / Design
                </div>
                <div class="grid grid-cols-3 gap-3">
                    @foreach($fits as $fit)
                        <label class="cursor-pointer p-3 rounded-xl border border-gray-200 hover:border-amber-500 text-center block bg-[#f8f8fa]">
                            <svg viewBox="0 0 64 64" class="w-12 h-12 mx-auto mb-1.5 text-slate-700" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 10 L10 18 L14 30 L20 26 L20 54 L44 54 L44 26 L50 30 L54 18 L42 10 L36 15 L28 15 Z" fill="#dbeafe" stroke="#1e3a8a"/>
                                <line x1="32" y1="15" x2="32" y2="54" stroke="#1e3a8a" stroke-dasharray="2 2"/>
                            </svg>
                            <span class="block text-xs font-bold text-gray-800 mb-1.5">{{ $fit }}</span>
                            <input type="checkbox" name="style_options[fit][]" value="{{ $fit }}" {{ in_array($fit, (array)($sel['fit'] ?? [])) ? 'checked' : '' }}
                                class="w-4 h-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Color Choice (Checkboxes) -->
        <div class="lg:col-span-5 p-4 rounded-2xl border border-gray-200 bg-white">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#141418] text-amber-400 text-xs font-bold mb-3">
                <i class="fas fa-palette"></i> Color Choice
            </div>
            <div class="grid grid-cols-3 gap-2.5">
                @foreach($colors as $cName => $cHex)
                    <label class="cursor-pointer p-2 rounded-xl border border-gray-200 hover:border-amber-500 text-center block bg-[#f8f8fa]">
                        <div class="w-8 h-8 rounded-lg mx-auto border border-gray-300 shadow-inner mb-1" style="background: {{ $cHex }}"></div>
                        <span class="block text-[11px] font-semibold text-gray-700 mb-1">{{ $cName }}</span>
                        <input type="checkbox" name="style_options[color][]" value="{{ $cName }}" {{ in_array($cName, (array)($sel['color'] ?? [])) ? 'checked' : '' }}
                            class="w-4 h-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Collar Style & Cuff Style -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 p-4 rounded-2xl border border-gray-200 bg-white">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#141418] text-amber-400 text-xs font-bold mb-3">
                <i class="fas fa-shirt"></i> Collar Style
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach($collars as $col)
                    <label class="cursor-pointer p-3 rounded-xl border border-gray-200 hover:border-amber-500 text-center block bg-[#f8f8fa]">
                        <svg viewBox="0 0 64 48" class="w-12 h-9 mx-auto mb-1" fill="none">
                            <path d="M12 10 L26 10 L32 24 L38 10 L52 10 L46 38 L18 38 Z" fill="#bfdbfe" stroke="#1e3a8a" stroke-width="2"/>
                            <path d="M22 10 L32 22 L42 10" stroke="#1e3a8a" stroke-width="2"/>
                        </svg>
                        <span class="block text-xs font-bold text-gray-800 mb-1.5">{{ $col }}</span>
                        <input type="checkbox" name="style_options[collar_style][]" value="{{ $col }}" {{ in_array($col, (array)($sel['collar_style'] ?? [])) ? 'checked' : '' }}
                            class="w-4 h-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                    </label>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-5 p-4 rounded-2xl border border-gray-200 bg-white">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#141418] text-amber-400 text-xs font-bold mb-3">
                <i class="fas fa-hand-paper"></i> Cuff Style
            </div>
            <div class="grid grid-cols-3 gap-3">
                @foreach($cuffs as $cuff)
                    <label class="cursor-pointer p-3 rounded-xl border border-gray-200 hover:border-amber-500 text-center block bg-[#f8f8fa]">
                        <svg viewBox="0 0 64 48" class="w-11 h-9 mx-auto mb-1" fill="none">
                            <rect x="14" y="10" width="36" height="28" rx="4" fill="#bfdbfe" stroke="#1e3a8a" stroke-width="2"/>
                            <circle cx="32" cy="24" r="3" fill="#1e3a8a"/>
                        </svg>
                        <span class="block text-xs font-bold text-gray-800 mb-1.5">{{ $cuff }}</span>
                        <input type="checkbox" name="style_options[cuff_style][]" value="{{ $cuff }}" {{ in_array($cuff, (array)($sel['cuff_style'] ?? [])) ? 'checked' : '' }}
                            class="w-4 h-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Pocket Option, Buttons, Fabric Type -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="p-4 rounded-2xl border border-gray-200 bg-white">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#141418] text-amber-400 text-xs font-bold mb-3">
                <i class="fas fa-columns"></i> Pocket Option
            </div>
            <div class="grid grid-cols-3 gap-2">
                @foreach($pockets as $pkt)
                    <label class="cursor-pointer p-2.5 rounded-xl border border-gray-200 hover:border-amber-500 text-center block bg-[#f8f8fa]">
                        <svg viewBox="0 0 48 48" class="w-9 h-9 mx-auto mb-1" fill="none">
                            <path d="M12 12 H36 V34 L24 40 L12 34 Z" fill="#dbeafe" stroke="#1e3a8a" stroke-width="2"/>
                            @if($pkt === 'With Flap')
                                <path d="M12 12 H36 L24 22 Z" fill="#93c5fd" stroke="#1e3a8a" stroke-width="2"/>
                            @elseif($pkt === 'With Logo')
                                <circle cx="24" cy="25" r="4" fill="#d97706"/>
                            @endif
                        </svg>
                        <span class="block text-[11px] font-bold text-gray-800 mb-1">{{ $pkt }}</span>
                        <input type="checkbox" name="style_options[pocket_style][]" value="{{ $pkt }}" {{ in_array($pkt, (array)($sel['pocket_style'] ?? [])) ? 'checked' : '' }}
                            class="w-4 h-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                    </label>
                @endforeach
            </div>
        </div>

        <div class="p-4 rounded-2xl border border-gray-200 bg-white">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#141418] text-amber-400 text-xs font-bold mb-3">
                <i class="fas fa-dot-circle"></i> Buttons
            </div>
            <div class="grid grid-cols-4 gap-2">
                @foreach($buttons as $btnName => $btnHex)
                    <label class="cursor-pointer p-2 rounded-xl border border-gray-200 hover:border-amber-500 text-center block bg-[#f8f8fa]">
                        <div class="w-8 h-8 rounded-full mx-auto border-2 border-gray-300 shadow flex items-center justify-center mb-1" style="background: {{ $btnHex }}">
                            <span class="text-[8px] text-gray-500">••</span>
                        </div>
                        <span class="block text-[10px] font-bold text-gray-800 leading-tight mb-1">{{ $btnName }}</span>
                        <input type="checkbox" name="style_options[button_style][]" value="{{ $btnName }}" {{ in_array($btnName, (array)($sel['button_style'] ?? [])) ? 'checked' : '' }}
                            class="w-4 h-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                    </label>
                @endforeach
            </div>
        </div>

        <div class="p-4 rounded-2xl border border-gray-200 bg-white">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#141418] text-amber-400 text-xs font-bold mb-3">
                <i class="fas fa-swatchbook"></i> Fabric Type
            </div>
            <div class="grid grid-cols-4 gap-2">
                @foreach($fabrics as $fabName => $fabHex)
                    <label class="cursor-pointer p-2 rounded-xl border border-gray-200 hover:border-amber-500 text-center block bg-[#f8f8fa]">
                        <div class="w-8 h-8 rounded-lg mx-auto border border-gray-300 mb-1" style="background: {{ $fabHex }}"></div>
                        <span class="block text-[10px] font-bold text-gray-800 leading-tight mb-1">{{ $fabName }}</span>
                        <input type="checkbox" name="style_options[fabric_type][]" value="{{ $fabName }}" {{ in_array($fabName, (array)($sel['fabric_type'] ?? [])) ? 'checked' : '' }}
                            class="w-4 h-4 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                    </label>
                @endforeach
            </div>
        </div>
    </div>

</div>
