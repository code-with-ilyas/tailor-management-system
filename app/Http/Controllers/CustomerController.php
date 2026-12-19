<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Services\CustomerLedgerService;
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
        return redirect()->route('customers.workspace', $customer);
    }

    /**
     * Full-width editable Customer Page: details, measurements and orders.
     */
    public function workspace(Request $request, Customer $customer)
    {
        $highlightOrderId = $request->integer('highlight_order') ?: null;
        $highlightMeasurementId = $request->integer('highlight_measurement') ?: null;

        $customer->load([
            'branch',
            'measurements' => fn ($q) => $q->orderByDesc('is_default')->latest(),
            'orders' => fn ($q) => $q->with('items')->latest('order_date')->latest('id')->limit(10),
        ]);

        // A highlighted order outside the recent 10 must still be shown.
        if ($highlightOrderId && !$customer->orders->contains('id', $highlightOrderId)) {
            $highlighted = $customer->orders()->with('items')->whereKey($highlightOrderId)->first();
            if ($highlighted) {
                $customer->setRelation('orders', collect([$highlighted])->concat($customer->orders));
            } else {
                $highlightOrderId = null;
            }
        }
        if ($highlightMeasurementId && !$customer->measurements->contains('id', $highlightMeasurementId)) {
            $highlightMeasurementId = null;
        }

        $ledger = app(CustomerLedgerService::class)->row($customer);
        $stats = [
            'orders_count' => $customer->orders()->count(),
            'measurements_count' => $customer->measurements()->count(),
            'total_spent' => $customer->orders()->where('status', '!=', Order::STATUS_CANCELLED)->sum('total_amount'),
            'billed' => $ledger['billed'],
            'paid' => $ledger['paid'],
            'ledger_balance' => $ledger['balance'],
            'pending_balance' => $ledger['outstanding'],
            'advance_balance' => $ledger['advance'],
        ];
        $branches = Branch::active()->get();
        $hideSidebar = true;
        $backUrl = route('customers.index');
        $backLabel = 'Back to Customers';

        return view('customers.workspace', compact('customer', 'ledger', 'stats', 'branches', 'hideSidebar', 'backUrl', 'backLabel', 'highlightOrderId', 'highlightMeasurementId'));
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
        return redirect()->route('customers.workspace', ['customer' => $customer, 'edit' => 1]);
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
            'branch_id' => $request->exists('branch_id') ? ($request->branch_id ?: null) : $customer->branch_id,
            'opening_balance' => $openingBalance,
            'notes' => $request->exists('notes') ? $request->notes : $customer->notes,
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'whatsapp_number' => $request->whatsapp_number,
            'address' => $request->address,
            'city' => $request->city,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $customer->is_active,
        ]);

        if ($request->input('return_to') === 'workspace') {
            return redirect()->route('customers.workspace', $customer)
                ->with('success', 'Customer updated successfully!');
        }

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