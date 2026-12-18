<?php

namespace App\Http\Controllers;

use App\Models\CashClosing;
use App\Models\Expense;
use App\Models\Payment;
use App\Services\BranchContext;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $query = Expense::query();

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('expense_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('expense_date', '<=', $request->to_date);
        }

        $expenses = $query->latest('expense_date')->paginate(15)->withQueryString();
        $totalExpenses = (clone $query)->sum('amount');

        // Today Cash Closing Summary
        $today = Carbon::today()->toDateString();
        $branchId = BranchContext::active()?->id;
        $todayCashIn = Payment::where('branch_id', $branchId)->whereDate('payment_date', $today)->where('payment_method', 'cash')->sum('amount');
        $todayCashOut = Expense::where('branch_id', $branchId)->whereDate('expense_date', $today)->where('payment_method', 'cash')->sum('amount');
        $closings = CashClosing::latest('closing_date')->take(10)->get();

        return view('expenses.index', compact('expenses', 'totalExpenses', 'today', 'todayCashIn', 'todayCashOut', 'closings'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category' => 'required|string|max:60',
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
            'expense_date' => 'required|date',
            'payment_method' => 'required|string|max:30',
            'notes' => 'nullable|string|max:500',
        ]);

        $validated['branch_id'] = BranchContext::active()?->id;
        $validated['created_by'] = auth()->id();

        Expense::create($validated);

        return back()->with('success', 'Expense recorded successfully.');
    }

    public function destroy(Expense $expense)
    {
        $expense->delete();

        return back()->with('success', 'Expense deleted.');
    }

    public function storeCashClosing(Request $request)
    {
        $validated = $request->validate([
            'closing_date' => 'required|date',
            'opening_cash' => 'required|numeric|min:0',
            'actual_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        $date = $validated['closing_date'];
        $branchId = BranchContext::active()?->id;

        if (CashClosing::where('branch_id', $branchId)->whereDate('closing_date', $date)->exists()) {
            return back()->with('error', 'Cash closing for this date already exists for the active branch.');
        }

        $cashReceived = (float) Payment::where('branch_id', $branchId)->whereDate('payment_date', $date)->where('payment_method', 'cash')->sum('amount');
        $cashExpenses = (float) Expense::where('branch_id', $branchId)->whereDate('expense_date', $date)->where('payment_method', 'cash')->sum('amount');
        $expected = (float) $validated['opening_cash'] + $cashReceived - $cashExpenses;
        $difference = (float) $validated['actual_cash'] - $expected;

        CashClosing::create([
            'branch_id' => BranchContext::active()?->id,
            'closing_date' => $date,
            'opening_cash' => $validated['opening_cash'],
            'cash_received' => $cashReceived,
            'cash_expenses' => $cashExpenses,
            'expected_closing' => $expected,
            'actual_cash' => $validated['actual_cash'],
            'difference' => $difference,
            'notes' => $validated['notes'] ?? null,
            'closed_by' => auth()->id(),
        ]);

        return back()->with('success', 'Daily cash closing reconciliation saved.');
    }

    public function cashClosing()
    {
        $today = Carbon::today()->toDateString();
        $branchId = BranchContext::active()?->id;
        $todayCashIn = Payment::where('branch_id', $branchId)->whereDate('payment_date', $today)->where('payment_method', 'cash')->sum('amount');
        $todayCashOut = Expense::where('branch_id', $branchId)->whereDate('expense_date', $today)->where('payment_method', 'cash')->sum('amount');
        $closings = CashClosing::latest('closing_date')->paginate(15);

        return view('expenses.cash-closing', compact('today', 'todayCashIn', 'todayCashOut', 'closings'));
    }
}
