<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Design;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StaffPayout;
use App\Models\User;
use App\Services\CustomerLedgerService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Reports are tenant-scoped by model global scopes, exclude cancelled
 * orders from revenue, treat date ranges as whole inclusive days, and
 * take baqaya totals from CustomerLedgerService (single source of truth).
 */
class ReportController extends Controller
{
    public function __construct(private CustomerLedgerService $ledger)
    {
    }

    public function index()
    {
        $revenueOrders = Order::where('status', '!=', Order::STATUS_CANCELLED);

        $totalOrders = (clone $revenueOrders)->count();
        $totalRevenue = (clone $revenueOrders)->sum('total_amount');
        $totalPaid = Payment::sum('amount');
        $totalPending = $this->ledger->totals(auth()->user()?->tenant_id)['outstanding'];

        $todayOrders = Order::whereDate('order_date', today())->count();
        $todayRevenue = Order::where('status', '!=', Order::STATUS_CANCELLED)
            ->whereDate('order_date', today())->sum('total_amount');

        $monthlyOrders = Order::whereYear('order_date', now()->year)
            ->whereMonth('order_date', now()->month)->count();
        $monthlyRevenue = Order::where('status', '!=', Order::STATUS_CANCELLED)
            ->whereYear('order_date', now()->year)
            ->whereMonth('order_date', now()->month)->sum('total_amount');

        $yearlyOrders = Order::whereYear('order_date', now()->year)->count();
        $yearlyRevenue = Order::where('status', '!=', Order::STATUS_CANCELLED)
            ->whereYear('order_date', now()->year)->sum('total_amount');

        $statusCounts = Order::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get();

        $topDesigns = Design::withCount('orderItems')
            ->withSum('orderItems', 'total')
            ->orderBy('order_items_count', 'desc')
            ->take(5)
            ->get();

        $topCustomers = Customer::withCount('orders')
            ->withSum('orders', 'total_amount')
            ->orderBy('orders_count', 'desc')
            ->take(5)
            ->get();

        $recentOrders = Order::with('customer')->latest()->take(5)->get();

        return view('reports.index', compact(
            'totalOrders', 'totalRevenue', 'totalPaid', 'totalPending',
            'todayOrders', 'todayRevenue', 'monthlyOrders', 'monthlyRevenue',
            'yearlyOrders', 'yearlyRevenue', 'statusCounts', 'topDesigns',
            'topCustomers', 'recentOrders'
        ));
    }

    public function sales(Request $request)
    {
        [$start, $end, $startDate, $endDate] = $this->range($request);
        $branch = $this->selectedBranch($request);
        $branches = $this->allowedBranches();

        $orders = $this->salesQuery($start, $end, $branch?->id)
            ->with(['customer', 'branch'])
            ->orderByDesc('order_date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        $summary = $this->salesSummary($start, $end, $branch?->id);

        return view('reports.sales', compact('orders', 'summary', 'startDate', 'endDate', 'branches', 'branch'));
    }

    public function payments(Request $request)
    {
        [$start, $end, $startDate, $endDate] = $this->range($request);
        $branch = $this->selectedBranch($request);
        $branches = $this->allowedBranches();

        $payments = $this->paymentsQuery($start, $end, $branch?->id)
            ->with(['order', 'customer', 'branch'])
            ->orderByDesc('payment_date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        $summary = $this->paymentsSummary($start, $end, $branch?->id);

        return view('reports.payments', compact('payments', 'summary', 'startDate', 'endDate', 'branches', 'branch'));
    }

    public function outstanding(Request $request)
    {
        $branch = $this->selectedBranch($request);
        $branches = $this->allowedBranches();
        $rows = $this->outstandingRows($branch?->id, $request->input('search'));
        $totals = $this->ledger->totals(auth()->user()?->tenant_id, $branch?->id);

        $perPage = 20;
        $page = max((int) $request->input('page', 1), 1);
        $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('reports.outstanding', [
            'rows' => $paginated,
            'totals' => $totals,
            'branches' => $branches,
            'branch' => $branch,
            'search' => $request->input('search'),
        ]);
    }

    public function staff(Request $request)
    {
        [$start, $end, $startDate, $endDate] = $this->range($request);
        $branch = $this->selectedBranch($request);
        $branches = $this->allowedBranches();
        $rows = $this->staffRows($start, $end, $branch?->id);

        $summary = [
            'completed_orders' => $rows->sum('completed_orders'),
            'suits' => $rows->sum('suits'),
            'commission_earned' => Money::fromPaisa($rows->sum('commission_earned_paisa')),
            'commission_paid' => Money::fromPaisa($rows->sum('commission_paid_paisa')),
            'commission_pending' => Money::fromPaisa($rows->sum('commission_pending_paisa')),
        ];

        return view('reports.staff', compact('rows', 'summary', 'startDate', 'endDate', 'branches', 'branch'));
    }

    public function inventory(Request $request)
    {
        $branch = $this->selectedBranch($request);
        $branches = $this->allowedBranches();
        $items = $this->inventoryRows($branch?->id, $request->boolean('low_stock'));

        $summary = [
            'items' => $items->count(),
            'low_stock' => $items->where('is_low_stock', true)->count(),
            'cost_value' => Money::fromPaisa($items->sum('cost_value_paisa')),
            'sale_value' => Money::fromPaisa($items->sum('sale_value_paisa')),
        ];

        $perPage = 25;
        $page = max((int) $request->input('page', 1), 1);
        $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('reports.inventory', [
            'items' => $paginated,
            'summary' => $summary,
            'branches' => $branches,
            'branch' => $branch,
        ]);
    }

    public function customers(Request $request)
    {
        $branch = $this->selectedBranch($request);
        $branches = $this->allowedBranches();

        $customers = Customer::withCount('orders')
            ->withSum('orders', 'total_amount')
            ->when($branch, fn ($q) => $q->where('branch_id', $branch->id))
            ->orderBy('orders_count', 'desc')
            ->paginate(20)->withQueryString();

        $revenue = Order::where('status', '!=', Order::STATUS_CANCELLED)
            ->when($branch, fn ($q) => $q->where('branch_id', $branch->id))
            ->sum('total_amount');
        $customerCount = Customer::when($branch, fn ($q) => $q->where('branch_id', $branch->id))->count();

        $summary = [
            'total_customers' => $customerCount,
            'active_customers' => Customer::where('is_active', true)->when($branch, fn ($q) => $q->where('branch_id', $branch->id))->count(),
            'total_revenue' => $revenue,
            'avg_per_customer' => $customerCount > 0 ? $revenue / $customerCount : 0,
        ];

        return view('reports.customers', compact('customers', 'summary', 'branches', 'branch'));
    }

    public function exportSales(Request $request)
    {
        [$start, $end] = $this->range($request);
        $branch = $this->selectedBranch($request);
        $orders = $this->salesQuery($start, $end, $branch?->id)->with(['customer', 'branch'])->orderByDesc('order_date')->get();
        $summary = $this->salesSummary($start, $end, $branch?->id);

        return $this->csv('sales-report-' . date('Y-m-d') . '.csv', function ($file) use ($orders, $summary) {
            fputcsv($file, ['Order #', 'Customer', 'Branch', 'Date', 'Status', 'Total (Rs)', 'Paid (Rs)', 'Due (Rs)']);
            foreach ($orders as $order) {
                fputcsv($file, [
                    $order->order_number,
                    $order->customer?->name ?? $order->guest_name ?? '-',
                    $order->branch?->name ?? '-',
                    Carbon::parse($order->order_date ?: $order->created_at)->format('d M Y'),
                    $order->status,
                    number_format((float) $order->total_amount, 2, '.', ''),
                    number_format((float) $order->paid_amount, 2, '.', ''),
                    number_format((float) $order->remaining_amount, 2, '.', ''),
                ]);
            }
            fputcsv($file, []);
            fputcsv($file, ['TOTAL REVENUE (non-cancelled)', '', '', '', '', number_format((float) $summary['total_revenue'], 2, '.', ''), number_format((float) $summary['total_paid'], 2, '.', ''), number_format((float) $summary['total_due'], 2, '.', '')]);
        });
    }

    public function exportPayments(Request $request)
    {
        [$start, $end] = $this->range($request);
        $branch = $this->selectedBranch($request);
        $payments = $this->paymentsQuery($start, $end, $branch?->id)->with(['order', 'customer', 'branch'])->orderByDesc('payment_date')->get();
        $summary = $this->paymentsSummary($start, $end, $branch?->id);

        return $this->csv('payments-report-' . date('Y-m-d') . '.csv', function ($file) use ($payments, $summary) {
            fputcsv($file, ['Date', 'Customer', 'Order #', 'Branch', 'Method', 'Transaction', 'Amount (Rs)']);
            foreach ($payments as $payment) {
                fputcsv($file, [
                    $payment->payment_date?->format('d M Y'),
                    $payment->customer?->name ?? '-',
                    $payment->order?->order_number ?? '-',
                    $payment->branch?->name ?? '-',
                    $payment->payment_method,
                    $payment->transaction_id ?? '-',
                    number_format((float) $payment->amount, 2, '.', ''),
                ]);
            }
            fputcsv($file, []);
            fputcsv($file, ['TOTAL', '', '', '', '', '', number_format((float) $summary['total_amount'], 2, '.', '')]);
        });
    }

    public function exportOutstanding(Request $request)
    {
        $branch = $this->selectedBranch($request);
        $rows = $this->outstandingRows($branch?->id, $request->input('search'));
        $totals = $this->ledger->totals(auth()->user()?->tenant_id, $branch?->id);

        return $this->csv('outstanding-report-' . date('Y-m-d') . '.csv', function ($file) use ($rows, $totals) {
            fputcsv($file, ['Customer', 'Phone', 'Opening (Rs)', 'Billed (Rs)', 'Paid (Rs)', 'Outstanding (Rs)', 'Current (Rs)', '31-60 Days (Rs)', '61-90 Days (Rs)', 'Over 90 Days (Rs)']);
            foreach ($rows as $row) {
                fputcsv($file, [
                    $row['customer']->name,
                    $row['customer']->phone ?? '-',
                    number_format((float) $row['opening'], 2, '.', ''),
                    number_format((float) $row['billed'], 2, '.', ''),
                    number_format((float) $row['paid'], 2, '.', ''),
                    number_format((float) $row['outstanding'], 2, '.', ''),
                    number_format((float) $row['aging']['current'], 2, '.', ''),
                    number_format((float) $row['aging']['days_31_60'], 2, '.', ''),
                    number_format((float) $row['aging']['days_61_90'], 2, '.', ''),
                    number_format((float) $row['aging']['over_90'], 2, '.', ''),
                ]);
            }
            fputcsv($file, []);
            fputcsv($file, ['TOTAL OUTSTANDING', '', '', '', '', number_format((float) $totals['outstanding'], 2, '.', ''), number_format((float) $totals['aging']['current'], 2, '.', ''), number_format((float) $totals['aging']['days_31_60'], 2, '.', ''), number_format((float) $totals['aging']['days_61_90'], 2, '.', ''), number_format((float) $totals['aging']['over_90'], 2, '.', '')]);
        });
    }

    public function exportStaff(Request $request)
    {
        [$start, $end] = $this->range($request);
        $branch = $this->selectedBranch($request);
        $rows = $this->staffRows($start, $end, $branch?->id);

        return $this->csv('staff-report-' . date('Y-m-d') . '.csv', function ($file) use ($rows) {
            fputcsv($file, ['Staff', 'Role', 'Orders Completed', 'Suits', 'Commission Earned (Rs)', 'Commission Paid (Rs)', 'Commission Pending (Rs)']);
            foreach ($rows as $row) {
                fputcsv($file, [
                    $row['user']->name,
                    str_replace('_', ' ', $row['user']->role),
                    $row['completed_orders'],
                    $row['suits'],
                    number_format((float) $row['commission_earned'], 2, '.', ''),
                    number_format((float) $row['commission_paid'], 2, '.', ''),
                    number_format((float) $row['commission_pending'], 2, '.', ''),
                ]);
            }
        });
    }

    public function exportInventory(Request $request)
    {
        $branch = $this->selectedBranch($request);
        $items = $this->inventoryRows($branch?->id, $request->boolean('low_stock'));

        return $this->csv('inventory-report-' . date('Y-m-d') . '.csv', function ($file) use ($items) {
            fputcsv($file, ['Item', 'SKU', 'Category', 'Branch', 'Quantity', 'Unit', 'Cost Price (Rs)', 'Cost Value (Rs)', 'Sale Price (Rs)', 'Sale Value (Rs)', 'Low Stock']);
            foreach ($items as $row) {
                $item = $row['item'];
                fputcsv($file, [
                    $item->name,
                    $item->sku ?? '-',
                    $item->category,
                    $item->branch?->name ?? '-',
                    $item->quantity,
                    $item->unit,
                    number_format((float) $item->cost_price, 2, '.', ''),
                    number_format((float) $row['cost_value'], 2, '.', ''),
                    number_format((float) $item->sale_price, 2, '.', ''),
                    number_format((float) $row['sale_value'], 2, '.', ''),
                    $row['is_low_stock'] ? 'Yes' : 'No',
                ]);
            }
            fputcsv($file, []);
            fputcsv($file, ['TOTAL VALUE', '', '', '', '', '', '', number_format((float) Money::fromPaisa($items->sum('cost_value_paisa')), 2, '.', ''), '', number_format((float) Money::fromPaisa($items->sum('sale_value_paisa')), 2, '.', ''), '']);
        });
    }

    private function salesQuery(Carbon $start, Carbon $end, ?int $branchId)
    {
        return Order::query()
            ->whereBetween('order_date', [$start->toDateString(), $end->toDateString()])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
    }

    private function salesSummary(Carbon $start, Carbon $end, ?int $branchId): array
    {
        $revenue = $this->salesQuery($start, $end, $branchId)->where('status', '!=', Order::STATUS_CANCELLED);
        $revenueCount = (clone $revenue)->count();
        $totalRevenue = (clone $revenue)->sum('total_amount');

        return [
            'total_orders' => $this->salesQuery($start, $end, $branchId)->count(),
            'revenue_orders' => $revenueCount,
            'total_revenue' => $totalRevenue,
            'total_paid' => $this->paymentsQuery($start, $end, $branchId)->sum('amount'),
            'total_due' => (clone $revenue)->sum('remaining_amount'),
            'avg_order_value' => $revenueCount > 0 ? $totalRevenue / $revenueCount : 0,
        ];
    }

    private function paymentsQuery(Carbon $start, Carbon $end, ?int $branchId)
    {
        return Payment::query()
            ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
    }

    private function paymentsSummary(Carbon $start, Carbon $end, ?int $branchId): array
    {
        $base = $this->paymentsQuery($start, $end, $branchId);

        return [
            'total_payments' => (clone $base)->count(),
            'total_amount' => (clone $base)->sum('amount'),
            'cash_amount' => (clone $base)->where('payment_method', 'cash')->sum('amount'),
            'bank_amount' => (clone $base)->where('payment_method', 'bank')->sum('amount'),
            'card_amount' => (clone $base)->where('payment_method', 'card')->sum('amount'),
            'online_amount' => (clone $base)->where('payment_method', 'online')->sum('amount'),
        ];
    }

    private function outstandingRows(?int $branchId, ?string $search)
    {
        $rows = $this->ledger->rows(auth()->user()?->tenant_id, $branchId, $search, true);

        return $rows->sortByDesc('outstanding_paisa')->values();
    }

    private function staffRows(Carbon $start, Carbon $end, ?int $branchId)
    {
        $staff = User::whereIn('role', [
            User::ROLE_MANAGER, User::ROLE_RECEPTIONIST, User::ROLE_CUTTING_MASTER,
            User::ROLE_TAILOR, User::ROLE_ACCOUNTANT, User::ROLE_CASHIER,
        ])->when($branchId, fn ($q) => $q->where(fn ($inner) => $inner->where('branch_id', $branchId)->orWhereNull('branch_id')))
            ->orderBy('name')->get();

        return $staff->map(function (User $user) use ($start, $end, $branchId) {
            $orders = Order::with('items')
                ->where('status', Order::STATUS_DELIVERED)
                ->whereBetween('delivered_date', [$start->toDateString(), $end->toDateString()])
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->where(fn ($q) => $q->where('tailor_id', $user->id)->orWhere('cutting_master_id', $user->id))
                ->get();

            $earnedPaisa = Money::toPaisa(StaffPayout::where('user_id', $user->id)
                ->where('payout_type', 'commission')
                ->whereBetween('payout_date', [$start->toDateString(), $end->toDateString()])
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->sum('amount'));

            $paidPaisa = Money::toPaisa(StaffPayout::where('user_id', $user->id)
                ->where('payout_type', 'commission')
                ->where('status', StaffPayout::STATUS_PAID)
                ->whereBetween('paid_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->sum('amount'));

            $pendingPaisa = Money::toPaisa(StaffPayout::where('user_id', $user->id)
                ->where('payout_type', 'commission')
                ->where('status', StaffPayout::STATUS_PENDING)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->sum('amount'));

            return [
                'user' => $user,
                'completed_orders' => $orders->count(),
                'suits' => (int) $orders->sum(fn ($order) => $order->items->sum('quantity')),
                'commission_earned_paisa' => $earnedPaisa,
                'commission_paid_paisa' => $paidPaisa,
                'commission_pending_paisa' => $pendingPaisa,
                'commission_earned' => Money::fromPaisa($earnedPaisa),
                'commission_paid' => Money::fromPaisa($paidPaisa),
                'commission_pending' => Money::fromPaisa($pendingPaisa),
            ];
        })->values();
    }

    private function inventoryRows(?int $branchId, bool $lowStockOnly)
    {
        return InventoryItem::with(['supplier', 'branch'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($lowStockOnly, fn ($q) => $q->whereColumn('quantity', '<=', 'min_stock_alert'))
            ->orderBy('category')->orderBy('name')
            ->get()
            ->map(function (InventoryItem $item) {
                $costValuePaisa = (int) round((float) $item->quantity * Money::toPaisa($item->cost_price));
                $saleValuePaisa = (int) round((float) $item->quantity * Money::toPaisa($item->sale_price));

                return [
                    'item' => $item,
                    'cost_value_paisa' => $costValuePaisa,
                    'sale_value_paisa' => $saleValuePaisa,
                    'cost_value' => Money::fromPaisa($costValuePaisa),
                    'sale_value' => Money::fromPaisa($saleValuePaisa),
                    'is_low_stock' => (float) $item->quantity <= (float) $item->min_stock_alert,
                ];
            })->values();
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

    private function selectedBranch(Request $request): ?Branch
    {
        if (!$request->filled('branch_id')) {
            $user = auth()->user();
            if ($user && $user->branch_id && !$user->isAdmin() && !$user->isMasterAdmin()) {
                return $this->allowedBranches()->first();
            }
            return null;
        }

        $branch = $this->allowedBranches()->firstWhere('id', (int) $request->branch_id);
        if (!$branch) {
            abort(403, 'You cannot view reports for this branch.');
        }

        return $branch;
    }

    private function csv(string $filename, callable $writer)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($writer) {
            $file = fopen('php://output', 'w');
            $writer($file);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /** Whole-day inclusive range: [start 00:00:00, end 23:59:59]. */
    private function range(Request $request): array
    {
        $startDate = $request->start_date ?: now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?: now()->endOfMonth()->format('Y-m-d');

        return [
            Carbon::parse($startDate)->startOfDay(),
            Carbon::parse($endDate)->endOfDay(),
            $startDate,
            $endDate,
        ];
    }
}
