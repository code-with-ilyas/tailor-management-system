<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\Expense;
use App\Models\Payment;
use App\Services\BranchContext;
use App\Support\Money;
use Illuminate\Database\QueryException;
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
        $branches = $this->allowedBranches();
        $selectedBranch = $this->resolveBranch($request, false);
        $branchId = $selectedBranch?->id;
        $todayCashIn = Payment::where('branch_id', $branchId)->whereDate('payment_date', $today)->where('payment_method', 'cash')->sum('amount');
        $todayCashOut = Expense::where('branch_id', $branchId)->whereDate('expense_date', $today)->where('payment_method', 'cash')->sum('amount');
        $closings = CashClosing::with('branch')->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->latest('closing_date')->take(10)->get();

        return view('expenses.index', compact('expenses', 'totalExpenses', 'today', 'todayCashIn', 'todayCashOut', 'closings', 'branches', 'selectedBranch'));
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
            'branch_id' => 'nullable|integer',
            'closing_date' => 'required|date',
            'opening_cash' => 'required|numeric|min:0',
            'actual_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        $date = Carbon::parse($validated['closing_date'])->toDateString();
        $branch = $this->resolveBranch($request, true);
        $branchId = $branch->id;

        if (CashClosing::where('branch_id', $branchId)->whereDate('closing_date', $date)->exists()) {
            return back()->withInput()->with('error', "Cash closing for {$branch->name} on " . Carbon::parse($date)->format('d M Y') . ' already exists. One closing per branch per day is allowed.');
        }

        $cashReceivedPaisa = Money::toPaisa(Payment::where('branch_id', $branchId)->whereDate('payment_date', $date)->where('payment_method', 'cash')->sum('amount'));
        $cashExpensesPaisa = Money::toPaisa(Expense::where('branch_id', $branchId)->whereDate('expense_date', $date)->where('payment_method', 'cash')->sum('amount'));
        $openingPaisa = Money::toPaisa($validated['opening_cash']);
        $actualPaisa = Money::toPaisa($validated['actual_cash']);
        $expectedPaisa = $openingPaisa + $cashReceivedPaisa - $cashExpensesPaisa;
        $differencePaisa = $actualPaisa - $expectedPaisa;

        try {
            CashClosing::create([
                'branch_id' => $branchId,
                'closing_date' => $date,
                'opening_cash' => Money::fromPaisa($openingPaisa),
                'cash_received' => Money::fromPaisa($cashReceivedPaisa),
                'cash_expenses' => Money::fromPaisa($cashExpensesPaisa),
                'expected_closing' => Money::fromPaisa($expectedPaisa),
                'actual_cash' => Money::fromPaisa($actualPaisa),
                'difference' => Money::fromPaisa($differencePaisa),
                'notes' => $validated['notes'] ?? null,
                'closed_by' => auth()->id(),
            ]);
        } catch (QueryException) {
            return back()->withInput()->with('error', "Cash closing for {$branch->name} on " . Carbon::parse($date)->format('d M Y') . ' already exists. One closing per branch per day is allowed.');
        }

        return back()->with('success', 'Daily cash closing reconciliation saved for ' . $branch->name . '. Variance: ' . Money::format(Money::fromPaisa($differencePaisa)) . '.');
    }

    public function cashClosing(Request $request)
    {
        $today = Carbon::today()->toDateString();
        $closingDate = $request->filled('closing_date') ? Carbon::parse($request->closing_date)->toDateString() : $today;
        $branches = $this->allowedBranches();
        $selectedBranch = $this->resolveBranch($request, false);
        $branchId = $selectedBranch?->id;

        $todayCashIn = Payment::where('branch_id', $branchId)->whereDate('payment_date', $closingDate)->where('payment_method', 'cash')->sum('amount');
        $todayCashOut = Expense::where('branch_id', $branchId)->whereDate('expense_date', $closingDate)->where('payment_method', 'cash')->sum('amount');
        $netCash = Money::fromPaisa(Money::toPaisa($todayCashIn) - Money::toPaisa($todayCashOut));
        $alreadyClosed = $branchId ? CashClosing::where('branch_id', $branchId)->whereDate('closing_date', $closingDate)->exists() : false;

        $closings = CashClosing::with('branch')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest('closing_date')
            ->paginate(15)
            ->withQueryString();

        return view('expenses.cash-closing', compact('today', 'closingDate', 'todayCashIn', 'todayCashOut', 'netCash', 'closings', 'branches', 'selectedBranch', 'alreadyClosed'));
    }

    private function allowedBranches()
    {
        $user = auth()->user();
        $query = Branch::active()->orderByDesc('is_main')->orderBy('display_order')->orderBy('name');

        if ($user && $user->branch_id && !$user->isAdmin() && !$user->isMasterAdmin()) {
            $query->where('id', $user->branch_id);
        }

        return $query->get();
    }

    private function resolveBranch(Request $request, bool $required): ?Branch
    {
        $branches = $this->allowedBranches();

        if ($request->filled('branch_id')) {
            $branch = $branches->firstWhere('id', (int) $request->branch_id);
            if (!$branch) {
                abort(403, 'You cannot close cash for this branch.');
            }
            return $branch;
        }

        $active = BranchContext::active();
        $branch = $active ? $branches->firstWhere('id', $active->id) : null;
        $branch ??= $branches->first();

        if ($required && !$branch) {
            abort(422, 'No active branch is available for cash closing.');
        }

        return $branch;
    }
}
