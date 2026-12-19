<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CustomerController extends Controller
{
    /**
     * Display a listing of customers.
     */
    public function index(Request $request)
    {
        $query = Customer::query();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('whatsapp_number', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $customers = $query->withCount('orders')->latest()->paginate(15)->withQueryString();

        if ($request->ajax() || $request->boolean('ajax')) {
            return view('customers._results', compact('customers'));
        }

        return view('customers.index', compact('customers'));
    }

    /**
     * Show the form for creating a new customer.
     */
    public function create()
    {
        $branches = \App\Models\Branch::active()->get();
        return view('customers.create', compact('branches'));
    }

    /**
     * Store a newly created customer in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['nullable', 'email', \Illuminate\Validation\Rule::unique('customers', 'email')->where(fn ($q) => $q->where('tenant_id', auth()->user()->tenant_id))],
            'phone' => 'required|string|max:20',
            'whatsapp_number' => 'nullable|string|max:20',
            'branch_id' => 'nullable|integer',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'opening_balance' => 'nullable|numeric',
            'notes' => 'nullable|string|max:1000',
        ]);

        $openingBalance = $this->openingBalanceForStore($request);

        $customer = Customer::create([
            'branch_id' => $request->branch_id ?: \App\Services\BranchContext::active()?->id,
            'opening_balance' => $openingBalance,
            'notes' => $request->notes,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'whatsapp_number' => $request->whatsapp_number,
            'address' => $request->address,
            'city' => $request->city,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('customers.index')
            ->with('success', 'Customer created successfully!');
    }

    /**
     * Display the specified customer.
     */
    public function show(Customer $customer)
    {
        $customer->load(['orders', 'measurements', 'payments']);
        return view('customers.show', compact('customer'));
    }

    public function ledger(Customer $customer)
    {
        $customer->load(['orders' => fn ($q) => $q->orderBy('order_date'), 'payments' => fn ($q) => $q->orderBy('payment_date')]);

        $entries = collect();
        if ((float) $customer->opening_balance != 0) {
            $entries->push((object) [
                'date' => $customer->created_at,
                'type' => 'Opening Balance',
                'ref' => '-',
                'notes' => 'Opening balance',
                'debit' => (float) $customer->opening_balance > 0 ? (float) $customer->opening_balance : 0,
                'credit' => (float) $customer->opening_balance < 0 ? abs((float) $customer->opening_balance) : 0,
            ]);
        }

        foreach ($customer->orders->where('status', '!=', \App\Models\Order::STATUS_CANCELLED) as $order) {
            $entries->push((object) [
                'date' => $order->order_date ?? $order->created_at,
                'type' => 'Order Billed',
                'ref' => $order->order_number,
                'notes' => ucfirst(str_replace('_', ' ', $order->status)),
                'debit' => (float) $order->total_amount,
                'credit' => 0,
            ]);
        }

        foreach ($customer->payments as $payment) {
            $entries->push((object) [
                'date' => $payment->payment_date ?? $payment->created_at,
                'type' => ucfirst($payment->payment_type ?? 'payment') . ' (' . ucfirst($payment->payment_method) . ')',
                'ref' => $payment->order?->order_number ?? ($payment->reference_no ?? '-'),
                'notes' => $payment->notes ?? '-',
                'debit' => 0,
                'credit' => (float) $payment->amount,
            ]);
        }

        $entries = $entries->sortBy('date')->values();
        $running = 0;
        foreach ($entries as $entry) {
            $running += $entry->debit - $entry->credit;
            $entry->balance = $running;
        }

        $totalDebit = $entries->sum('debit');
        $totalCredit = $entries->sum('credit');
        $closingBalance = $totalDebit - $totalCredit;

        return view('customers.ledger', compact('customer', 'entries', 'totalDebit', 'totalCredit', 'closingBalance'));
    }

    public function measurementsJson(Customer $customer)
    {
        return response()->json(
            $customer->measurements()->orderByDesc('is_default')->latest()->get()
        );
    }

    /**
     * Show the form for editing the specified customer.
     */
    public function edit(Customer $customer)
    {
        $branches = \App\Models\Branch::active()->get();
        return view('customers.edit', compact('customer', 'branches'));
    }

    /**
     * Update the specified customer in storage.
     */
    public function update(Request $request, Customer $customer)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['nullable', 'email', \Illuminate\Validation\Rule::unique('customers', 'email')->where(fn ($q) => $q->where('tenant_id', auth()->user()->tenant_id))->ignore($customer->id)],
            'phone' => 'required|string|max:20',
            'whatsapp_number' => 'nullable|string|max:20',
            'branch_id' => 'nullable|integer',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'opening_balance' => 'nullable|numeric',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($request->filled('branch_id') && !\App\Models\Branch::where('id', $request->branch_id)->exists()) {
            return back()->withErrors(['branch_id' => 'The selected branch is not available.'])->withInput();
        }

        $openingBalance = $this->openingBalanceForUpdate($request, $customer);

        $customer->update([
            'branch_id' => $request->branch_id ?: $customer->branch_id,
            'opening_balance' => $openingBalance,
            'notes' => $request->notes ?? $customer->notes,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'whatsapp_number' => $request->whatsapp_number,
            'address' => $request->address,
            'city' => $request->city,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('customers.index')
            ->with('success', 'Customer updated successfully!');
    }

    private function canManageOpeningBalance(): bool
    {
        return auth()->user()?->hasRole(['master_admin', 'admin']) ?? false;
    }

    private function openingBalanceForStore(Request $request): string
    {
        $value = $request->input('opening_balance', 0);
        if (!$this->canManageOpeningBalance() && \App\Support\Money::toPaisa($value ?: 0) !== 0) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'opening_balance' => 'Only an admin can set a customer opening balance.',
            ]);
        }

        return \App\Support\Money::fromPaisa(\App\Support\Money::toPaisa($value ?: 0));
    }

    private function openingBalanceForUpdate(Request $request, Customer $customer): string
    {
        if (!$request->has('opening_balance')) {
            return (string) $customer->opening_balance;
        }

        $value = $request->input('opening_balance', 0);
        if (!$this->canManageOpeningBalance()
            && \App\Support\Money::toPaisa($value ?: 0) !== \App\Support\Money::toPaisa($customer->opening_balance)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'opening_balance' => 'Only an admin can change a customer opening balance.',
            ]);
        }

        return \App\Support\Money::fromPaisa(\App\Support\Money::toPaisa($value ?: 0));
    }

    /**
     * Remove the specified customer from storage.
     */
    public function destroy(Customer $customer)
    {
        if ($customer->orders()->count() > 0) {
            return redirect()->route('customers.index')
                ->with('error', 'Cannot delete customer with existing orders!');
        }

        if ($customer->payments()->count() > 0) {
            return redirect()->route('customers.index')
                ->with('error', 'Cannot delete customer with payment history!');
        }

        if ($customer->measurements()->count() > 0) {
            return redirect()->route('customers.index')
                ->with('error', 'Cannot delete customer with saved measurements. Delete the measurements first if this customer was created by mistake.');
        }

        if (\App\Support\Money::toPaisa($customer->opening_balance ?? 0) !== 0) {
            return redirect()->route('customers.index')
                ->with('error', 'Cannot delete customer with an opening balance. Set the opening balance to zero first.');
        }

        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Customer deleted successfully!');
    }
}