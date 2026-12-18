<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Measurement;
use App\Services\BranchContext;
use Illuminate\Http\Request;

class MeasurementController extends Controller
{
    public function index(Request $request)
    {
        $measurements = Measurement::with('customer')
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = trim($request->search);
                $q->where('name', 'like', "%{$s}%")
                  ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('measurements.index', compact('measurements'));
    }

    public function create()
    {
        $customers = Customer::orderBy('name')->get();
        return view('measurements.create', compact('customers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|integer',
            'name' => 'nullable|string|max:255',
        ]);
        $customer = Customer::findOrFail($request->customer_id);

        if ($request->has('is_default')) {
            Measurement::where('customer_id', $request->customer_id)->update(['is_default' => false]);
        }

        $measurement = Measurement::create([
            'branch_id' => BranchContext::active()?->id,
            'customer_id' => $request->customer_id,
            'name' => $request->name ?? 'Standard Measurements',
            'is_default' => $request->has('is_default'),
            'chest' => $request->chest,
            'waist' => $request->waist,
            'hip' => $request->hip,
            'length' => $request->length,
            'shoulders' => $request->shoulders,
            'sleeves' => $request->sleeves,
            'armhole' => $request->armhole,
            'neck' => $request->neck,
            'collar' => $request->collar,
            'bicep' => $request->bicep,
            'wrist' => $request->wrist,
            'inseam' => $request->inseam,
            'outseam' => $request->outseam,
            'shalwar_length' => $request->shalwar_length,
            'bottom' => $request->bottom,
            'pant_length' => $request->pant_length,
            'thigh' => $request->thigh,
            'knee' => $request->knee,
            'fabric_preference' => $request->fabric_preference,
            'style_options' => $request->input('style_options', []),
            'notes' => $request->notes,
        ]);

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
        $request->validate([
            'customer_id' => 'required|integer',
            'name' => 'nullable|string|max:255',
        ]);
        $customer = Customer::findOrFail($request->customer_id);

        if ($request->has('is_default')) {
            Measurement::where('customer_id', $request->customer_id)
                ->where('id', '!=', $measurement->id)
                ->update(['is_default' => false]);
        }

        $measurement->update([
            'customer_id' => $request->customer_id,
            'name' => $request->name ?? 'Standard Measurements',
            'is_default' => $request->has('is_default'),
            'chest' => $request->chest,
            'waist' => $request->waist,
            'hip' => $request->hip,
            'length' => $request->length,
            'shoulders' => $request->shoulders,
            'sleeves' => $request->sleeves,
            'armhole' => $request->armhole,
            'neck' => $request->neck,
            'collar' => $request->collar,
            'bicep' => $request->bicep,
            'wrist' => $request->wrist,
            'inseam' => $request->inseam,
            'outseam' => $request->outseam,
            'shalwar_length' => $request->shalwar_length,
            'bottom' => $request->bottom,
            'pant_length' => $request->pant_length,
            'thigh' => $request->thigh,
            'knee' => $request->knee,
            'fabric_preference' => $request->fabric_preference,
            'style_options' => $request->input('style_options', []),
            'notes' => $request->notes,
        ]);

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
