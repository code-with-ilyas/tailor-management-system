<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Measurement;
use App\Services\BranchContext;
use Illuminate\Http\Request;

class MeasurementController extends Controller
{
    /** Sensible inch ranges per field (decimal allowed). */
    public const RANGES = [
        'chest' => [20, 70], 'waist' => [18, 70], 'hip' => [20, 70],
        'length' => [20, 60], 'shoulders' => [10, 30], 'sleeves' => [15, 35],
        'armhole' => [10, 30], 'neck' => [10, 25], 'collar' => [10, 25],
        'bicep' => [6, 25], 'wrist' => [4, 15], 'inseam' => [15, 45],
        'outseam' => [25, 55], 'shalwar_length' => [25, 55], 'bottom' => [4, 20],
        'pant_length' => [25, 55], 'thigh' => [12, 40], 'knee' => [8, 25],
    ];

    public static function measurementRules(): array
    {
        $rules = [];
        foreach (self::RANGES as $field => [$min, $max]) {
            $rules[$field] = "nullable|numeric|min:{$min}|max:{$max}";
        }

        return $rules;
    }

    /** Keep only valid numeric measurements within range (booking import). */
    public static function sanitizeMeasurements(array $data): array
    {
        $clean = [];
        foreach (self::RANGES as $field => [$min, $max]) {
            $value = $data[$field] ?? null;
            if ($value !== null && $value !== '' && is_numeric($value)) {
                $float = (float) $value;
                if ($float >= $min && $float <= $max) {
                    $clean[$field] = $float;
                }
            }
        }

        return $clean;
    }

    private function validateMeasurement(Request $request): array
    {
        return $request->validate(array_merge([
            'customer_id' => 'required|integer',
            'name' => 'nullable|string|max:255',
            'fabric_preference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'style_options' => 'nullable|array',
        ], self::measurementRules()), [], collect(self::RANGES)->mapWithKeys(fn ($r, $f) => [$f => ucfirst(str_replace('_', ' ', $f)) . ' (inches)'])->all());
    }

    public function index(Request $request)
    {
        $measurements = Measurement::with('customer')
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = trim($request->search);
                $q->where('name', 'like', "%{$s}%")
                  ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")->orWhere('whatsapp_number', 'like', "%{$s}%"));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        if ($request->ajax() || $request->boolean('ajax')) {
            return view('measurements._results', compact('measurements'));
        }

        return view('measurements.index', compact('measurements'));
    }

    public function create()
    {
        $customers = Customer::orderBy('name')->get();
        return view('measurements.create', compact('customers'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateMeasurement($request);
        $customer = Customer::findOrFail($request->customer_id);

        if ($request->has('is_default')) {
            Measurement::where('customer_id', $request->customer_id)->update(['is_default' => false]);
        }

        $measurement = Measurement::create(array_merge(
            collect($validated)->only(array_keys(self::RANGES))->all(),
            [
                'branch_id' => BranchContext::active()?->id,
                'customer_id' => $request->customer_id,
                'name' => $request->name ?? 'Standard Measurements',
                'is_default' => $request->has('is_default'),
                'fabric_preference' => $request->fabric_preference,
                'style_options' => $request->input('style_options', []),
                'notes' => $request->notes,
            ]
        ));

        if ($request->boolean('save_and_print')) {
            return redirect()->route('measurements.print', ['measurement' => $measurement->id, 'autoprint' => 1, 'return_to' => 'create']);
        }

        return redirect()->route('measurements.create')
            ->with('success', 'Measurements saved successfully! You can add another or print from the list.');
    }

    public function show(Measurement $measurement)
    {
        $measurement->load('customer');
        return view('measurements.show', compact('measurement'));
    }

    public function printSlip(Measurement $measurement)
    {
        $measurement->load(['customer', 'branch']);
        $branch = $measurement->branch ?? BranchContext::active();

        return view('measurements.print', compact('measurement', 'branch'));
    }

    public function edit(Measurement $measurement)
    {
        $customers = Customer::orderBy('name')->get();
        return view('measurements.edit', compact('measurement', 'customers'));
    }

    public function update(Request $request, Measurement $measurement)
    {
        $validated = $this->validateMeasurement($request);
        $customer = Customer::findOrFail($request->customer_id);

        if ($request->has('is_default')) {
            Measurement::where('customer_id', $request->customer_id)
                ->where('id', '!=', $measurement->id)
                ->update(['is_default' => false]);
        }

        $measurement->update(array_merge(
            collect($validated)->only(array_keys(self::RANGES))->all(),
            [
                'customer_id' => $request->customer_id,
                'name' => $request->name ?? 'Standard Measurements',
                'is_default' => $request->has('is_default'),
                'fabric_preference' => $request->fabric_preference,
                'style_options' => $request->input('style_options', []),
                'notes' => $request->notes,
            ]
        ));

        if ($request->boolean('save_and_print')) {
            return redirect()->route('measurements.print', ['measurement' => $measurement->id, 'autoprint' => 1]);
        }

        return redirect()->route('measurements.index')
            ->with('success', 'Measurements updated successfully!');
    }

    public function destroy(Measurement $measurement)
    {
        if ($measurement->orders()->count() > 0) {
            return redirect()->route('measurements.index')
                ->with('error', 'Cannot delete measurements used in orders!');
        }

        $measurement->delete();

        return redirect()->route('measurements.index')
            ->with('success', 'Measurements deleted successfully!');
    }
}
