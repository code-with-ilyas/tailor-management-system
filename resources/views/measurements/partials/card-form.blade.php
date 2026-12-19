{{--
    Design B measurement-card form body (shared by create + edit).
    Params: $customers, $measurement (null on create)
--}}
@php
    $m = $measurement ?? null;
    $selStyles = [];
    foreach (array_keys(\App\Models\Measurement::STYLES) as $g) {
        $selStyles[$g] = old($g, $m?->{$g});
    }
    $selExtras = old('style_options.extra_options', $m?->extraOptions() ?? []);
    $legacy = (array) old('style_options', $m?->style_options ?? []);
    $selectedCustomerId = old('customer_id', $m?->customer_id ?? request('customer_id'));
    $selectedCustomer = $customers->firstWhere('id', (int) $selectedCustomerId);
    $suitProfiles = collect($suitProfiles ?? []);
    $selectedSuit = old('name', $m?->name);
    if (!$m && $selectedSuit === null && $suitProfiles->isEmpty()) {
        $selectedSuit = \App\Http\Controllers\MeasurementController::NEW_SUIT_PROFILE;
    }
    $addingSuit = $selectedSuit === \App\Http\Controllers\MeasurementController::NEW_SUIT_PROFILE;
    $selectedSuitKey = $addingSuit ? null : mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $selectedSuit)) ?? '');
@endphp

<div class="mcard">
    @if($returnToWorkspace ?? false)
        <input type="hidden" name="return_to" value="workspace">
    @endif
    <div class="mhead">
        <div>
            <h2>BESPOKE <span>TAILOR</span></h2>
            <div class="sub">{{ $activeBranch->name ?? 'Measurement Card' }} · Measurement Card · ناپ کارڈ</div>
        </div>
        <div class="cno">Card No.<b>{{ $m?->id ?? 'New' }}</b></div>
    </div>

    <div class="mmeta">
        <div>
            <label>Customer Name · نام *</label>
            <input type="text" id="customerSearchInput" placeholder="Search customer name / phone..." class="mb-1" style="font-size:13px; font-weight:400;">
            <select name="customer_id" id="customerSelect" required data-workspace-base="{{ url('/customers') }}">
                <option value="">-- Select Customer --</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}"
                        data-phone="{{ $customer->phone ?? $customer->whatsapp_number ?? '' }}"
                        data-search="{{ strtolower($customer->name . ' ' . $customer->phone . ' ' . $customer->whatsapp_number) }}"
                        {{ (int) $selectedCustomerId === $customer->id ? 'selected' : '' }}>
                        {{ $customer->name }} — {{ $customer->phone ?? 'No phone' }}
                    </option>
                @endforeach
            </select>
            <a id="customerPageLink" href="{{ $selectedCustomer ? route('customers.workspace', $selectedCustomer) : '#' }}" class="{{ $selectedCustomer ? 'inline-flex' : 'hidden' }} items-center gap-2 mt-2 px-3 py-2 rounded-lg bg-[#141418] text-amber-400 text-xs font-extrabold hover:bg-gray-900 transition">
                <i class="fas fa-id-card"></i> Customer Page kholen
            </a>
            @error('customer_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label>Phone / WhatsApp · فون</label>
            <input type="text" id="customerPhoneDisplay" readonly value="{{ $selectedCustomer?->phone ?? $selectedCustomer?->whatsapp_number ?? '' }}" placeholder="—">
        </div>
        <div>
            <label>Date · تاریخ</label>
            <div class="ro">{{ ($m?->created_at ?? now())->format('d M Y') }}</div>
        </div>
        <div>
            <label>Suit / Profile · قسم *</label>
            <select name="name" id="suitProfileSelect" required>
                <option value="">-- Select Suit Profile --</option>
                @foreach($suitProfiles as $suitProfile)
                    <option value="{{ $suitProfile }}" {{ !$addingSuit && $selectedSuitKey === mb_strtolower($suitProfile) ? 'selected' : '' }}>{{ $suitProfile }}</option>
                @endforeach
                <option value="{{ \App\Http\Controllers\MeasurementController::NEW_SUIT_PROFILE }}" {{ $addingSuit ? 'selected' : '' }}>+ Naya Suit Profile add karen</option>
            </select>
            <div id="newSuitProfileWrap" class="{{ $addingSuit ? '' : 'hidden' }}" style="margin-top:8px;">
                <input type="text" name="new_suit_profile" id="newSuitProfileInput" value="{{ old('new_suit_profile') }}" maxlength="255" placeholder="Naya suit profile likhen" {{ $addingSuit ? 'required' : 'disabled' }}>
                <p class="suit-help">Save karne par ye suit system mein add ho jayega aur agli dafa dropdown mein ayega.</p>
                @error('new_suit_profile')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            @if($suitProfiles->isEmpty())
                <p class="suit-help">System mein abhi koi suit profile nahi hai — pehla suit yahin add karen.</p>
            @endif
            @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="mmain">
        <div>
            <h3 class="sec">Measurements (inches) <span>· ناپ — tap + / − or type</span></h3>
            <div class="mtiles">
                @foreach(\App\Models\Measurement::CORE_FIELDS as $field => [$roman, $urdu, $english])
                    <div class="mtile {{ $loop->first ? 'hot' : '' }} {{ $errors->has($field) ? 'err' : '' }}">
                        <div class="lbl">{{ $roman }}<small>{{ $urdu }} · {{ $english }}</small></div>
                        <div class="num">
                            <button type="button" class="step" data-step="-0.5" aria-label="Decrease {{ $roman }}">−</button>
                            <input type="number" step="0.1" min="0" inputmode="decimal" name="{{ $field }}"
                                   value="{{ old($field, $m?->cardValue($field)) }}" placeholder="0">
                            <button type="button" class="step" data-step="0.5" aria-label="Increase {{ $roman }}">+</button>
                        </div>
                        <div class="unit">inches</div>
                        @error($field)<div class="ferr">{{ $message }}</div>@enderror
                    </div>
                @endforeach
            </div>

            <h3 class="sec" style="margin-top:26px">Extra Options <span>· اضافی انتخاب</span></h3>
            <div class="mpills">
                @foreach(\App\Models\Measurement::EXTRA_OPTIONS as $key => [$en, $ur])
                    <label class="mpill-wrap">
                        <input type="checkbox" name="style_options[extra_options][]" value="{{ $key }}" class="mpill-input"
                               {{ in_array($key, (array) $selExtras) ? 'checked' : '' }}>
                        <span class="mpill">{{ $en }}<small>{{ $ur }}</small></span>
                    </label>
                @endforeach
            </div>
            @error('style_options.extra_options.*')<p class="text-red-500 text-xs mt-2">{{ $message }}</p>@enderror

            <details class="mmore" {{ $errors->hasAny(array_keys(\App\Models\Measurement::MORE_FIELDS)) ? 'open' : '' }}>
                <summary>More Measurements <span>· مزید ناپ</span></summary>
                <div class="mtiles-more" style="margin-top:14px;">
                    @foreach(\App\Models\Measurement::MORE_FIELDS as $field => $label)
                        <div class="mtile-sm">
                            <div class="lbl">{{ $label }}</div>
                            <input type="number" step="0.1" min="0" inputmode="decimal" name="{{ $field }}"
                                   value="{{ old($field, $m?->cardValue($field)) }}" placeholder="0">
                            @error($field)<div class="ferr" style="font-size:10px;color:#dc2626;">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>

                <div class="mlegacy">
                    @foreach(\App\Models\Measurement::LEGACY_STYLE_GROUPS as $group => $allowed)
                        <div>
                            <label>{{ ucfirst(str_replace('_', ' ', $group)) }}</label>
                            <select name="style_options[{{ $group }}][]">
                                <option value="">—</option>
                                @foreach($allowed as $opt)
                                    <option value="{{ $opt }}" {{ in_array($opt, (array) ($legacy[$group] ?? [])) ? 'selected' : '' }}>{{ $opt }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                    <div>
                        <label>Fabric Preference</label>
                        <input type="text" name="fabric_preference" value="{{ old('fabric_preference', $m?->fabric_preference) }}"
                               style="width:100%;border:1.5px solid #e6e2d6;border-radius:10px;padding:8px;font-size:13px;" placeholder="e.g. Cotton, Wash n Wear">
                    </div>
                </div>
            </details>

            <div style="margin-top:18px;">
                <label style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#b8860b;display:block;margin-bottom:4px;">Special Instructions · ہدایات</label>
                <textarea name="notes" rows="2" placeholder="Any special stitching or fitting notes..."
                          style="width:100%;border:1.5px solid #e6e2d6;border-radius:12px;padding:10px;font-size:14px;">{{ old('notes', $m?->notes) }}</textarea>
            </div>
        </div>

        <div class="mpanel">
            <h3 class="sec">Style <span>· انداز</span></h3>
            @include('measurements.partials.style-chips', ['selected' => $selStyles, 'mode' => 'input'])
            <p style="font-size:11px;color:#a8a294;margin-top:10px;">Tap a style to select · دوبارہ ٹیپ سے ختم</p>
        </div>
    </div>

    <div class="mfoot">
        <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
            <input type="checkbox" name="is_default" value="1" {{ old('is_default', $m?->is_default) ? 'checked' : '' }} class="rounded border-gray-300 text-amber-600">
            <span>Set as default measurement</span>
        </label>
        <span style="flex:1"></span>
        <a href="{{ $formBackUrl ?? route('measurements.index') }}" class="mbtn mbtn-order">{{ $formBackLabel ?? 'Back to List' }}</a>
        <button type="submit" name="save_and_print" value="1" class="mbtn mbtn-print">Save &amp; Print Card Slip</button>
        <button type="submit" class="mbtn mbtn-save">{{ $m ? 'Save Changes' : 'Save Measurement' }}</button>
    </div>
</div>

<script>
    (function () {
        // Customer search filter + phone display
        var search = document.getElementById('customerSearchInput');
        var select = document.getElementById('customerSelect');
        var phone = document.getElementById('customerPhoneDisplay');
        var customerPageLink = document.getElementById('customerPageLink');
        function syncPhone() {
            if (!select || !phone) return;
            var opt = select.options[select.selectedIndex];
            phone.value = opt ? (opt.dataset.phone || '') : '';
        }
        function syncCustomerPageLink() {
            if (!select || !customerPageLink) return;
            if (select.value) {
                customerPageLink.href = select.dataset.workspaceBase + '/' + encodeURIComponent(select.value) + '/workspace';
                customerPageLink.classList.remove('hidden');
                customerPageLink.classList.add('inline-flex');
            } else {
                customerPageLink.href = '#';
                customerPageLink.classList.add('hidden');
                customerPageLink.classList.remove('inline-flex');
            }
        }
        if (select) {
            select.addEventListener('change', syncCustomerPageLink);
            syncCustomerPageLink();
        }
        if (search && select) {
            search.addEventListener('input', function () {
                var q = this.value.toLowerCase().trim();
                Array.from(select.options).forEach(function (opt, idx) {
                    if (idx === 0) return;
                    var hay = opt.dataset.search || opt.textContent.toLowerCase();
                    opt.style.display = hay.includes(q) ? '' : 'none';
                });
            });
            select.addEventListener('change', syncPhone);
            syncPhone();
        }

        // Suit Profile: reveal the inline add-new input only for the add option.
        var suitSelect = document.getElementById('suitProfileSelect');
        var newSuitWrap = document.getElementById('newSuitProfileWrap');
        var newSuitInput = document.getElementById('newSuitProfileInput');
        function syncSuitProfile(focusNew) {
            if (!suitSelect || !newSuitWrap || !newSuitInput) return;
            var adding = suitSelect.value === '{{ \App\Http\Controllers\MeasurementController::NEW_SUIT_PROFILE }}';
            newSuitWrap.classList.toggle('hidden', !adding);
            newSuitInput.disabled = !adding;
            newSuitInput.required = adding;
            if (adding && focusNew) newSuitInput.focus();
        }
        if (suitSelect) {
            suitSelect.addEventListener('change', function () { syncSuitProfile(true); });
            syncSuitProfile(false);
        }

        // Tile steppers
        document.querySelectorAll('.mtile .step').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = btn.parentElement.querySelector('input');
                var v = parseFloat(input.value) || 0;
                v = Math.max(0, Math.round((v + parseFloat(btn.dataset.step)) * 10) / 10);
                input.value = (Math.round(v * 2) / 2).toString().replace(/\.0$/, '');
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });

        // Style chips: tap selected chip again to clear.
        // Ignore the bubbled input click (target === input) so it can't
        // immediately uncheck what the label click just selected.
        document.querySelectorAll('.mchip-wrap').forEach(function (wrap) {
            wrap.addEventListener('click', function (e) {
                var input = wrap.querySelector('.mchip-input');
                if (!input || e.target === input) return;
                if (input.checked) {
                    e.preventDefault();
                    input.checked = false;
                }
            });
        });
    })();
</script>
