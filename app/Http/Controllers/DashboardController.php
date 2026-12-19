<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Design;
use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\BranchContext;
use App\Services\CustomerLedgerService;
use App\Services\DashboardCache;
use App\Services\NotificationService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function index(CustomerLedgerService $ledger)
    {
        $user = auth()->user();
        $activeBranch = BranchContext::active();
        $tenantId = $user?->tenant_id ?: $activeBranch?->tenant_id;
        $branchId = $activeBranch && (!$tenantId || (int) $activeBranch->tenant_id === (int) $tenantId)
            ? (int) $activeBranch->id
            : null;
        $tenantId = $tenantId !== null ? (int) $tenantId : null;

        $today = Carbon::today();

        // Aggregates: SQL-computed, cached 60s per tenant+branch and
        // invalidated immediately on writes (see DashboardCache).
        $agg = Cache::remember(
            DashboardCache::key($tenantId, $branchId, $today->toDateString()),
            60,
            fn () => $this->aggregates($ledger, $tenantId, $branchId, $today)
        );

        $branchScope = function ($query) use ($branchId) {
            if ($branchId) {
                $query->where('branch_id', $branchId);
            }
        };

        // Fresh lists (small, indexed) — never cached.
        $lateAlerts = Order::where($branchScope)
            ->whereNotIn('status', [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED])
            ->whereNotNull('delivery_date')
            ->whereDate('delivery_date', '<', $today)
            ->with(['customer', 'branch'])
            ->orderBy('delivery_date')
            ->take(8)
            ->get()
            ->map(function (Order $order) use ($today) {
                $customerName = $order->customer?->name ?: ($order->guest_name ?: 'Customer');
                $phone = $order->customer?->whatsapp_number ?: ($order->customer?->phone ?: $order->guest_phone);
                $shopName = $order->branch?->name ?: 'our shop';
                $message = $order->status === Order::STATUS_READY
                    ? "Assalam-o-Alaikum {$customerName}, your order {$order->order_number} is READY for pickup at {$shopName}. Remaining amount: " . Money::format($order->remaining_amount) . '. Thank you!'
                    : "Assalam-o-Alaikum {$customerName}, this is an update about your order {$order->order_number} at {$shopName}. Its delivery date was " . $order->delivery_date?->format('d M Y') . '. We are working on it and will update you shortly. Sorry for the delay.';

                $order->setAttribute('whatsapp_url', NotificationService::whatsappLink($phone, $message));
                $order->setAttribute('days_overdue', $order->delivery_date ? $order->delivery_date->diffInDays($today) : 0);

                return $order;
            });
        $overdueDeliveries = $lateAlerts;

        $recentOrders = Order::with('customer')->where($branchScope)->latest()->take(5)->get();
        $recentPayments = Payment::with(['order', 'customer'])->where($branchScope)->latest()->take(5)->get();

        $lowStockItems = InventoryItem::where($branchScope)
            ->whereColumn('quantity', '<=', 'min_stock_alert')
            ->orderBy('quantity')->take(5)->get();

        $tailorWorkload = collect($agg['tailorWorkload'])->map(fn ($row) => (object) $row);

        return view('dashboard', array_merge($agg, [
            'activeBranch' => $activeBranch,
            'tailorWorkload' => $tailorWorkload,
            'lateAlerts' => $lateAlerts,
            'overdueDeliveries' => $overdueDeliveries,
            'recentOrders' => $recentOrders,
            'recentPayments' => $recentPayments,
            'lowStockItems' => $lowStockItems,
        ]));
    }

    /**
     * All dashboard numbers in a fixed handful of SQL aggregate queries,
     * independent of how many customers/orders exist.
     *
     * @return array<string,mixed>
     */
    private function aggregates(CustomerLedgerService $ledger, ?int $tenantId, ?int $branchId, Carbon $today): array
    {
        $branchScope = function ($query) use ($branchId) {
            if ($branchId) {
                $query->where('branch_id', $branchId);
            }
        };

        $todayStr = $today->toDateString();
        $monthStart = $today->copy()->startOfMonth()->toDateString();
        $monthEnd = $today->copy()->endOfMonth()->toDateString();

        // Status counts in one grouped query.
        $statusCounts = Order::where($branchScope)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $statusLabels = [];
        $statusTotals = [];
        foreach (Order::getStatuses() as $status => $label) {
            $statusLabels[] = $label;
            $statusTotals[] = (int) ($statusCounts[$status] ?? 0);
        }

        // Today / overdue / this-month in one conditional aggregate.
        $orderAgg = Order::where($branchScope)->selectRaw(
            'SUM(CASE WHEN DATE(order_date) = ? THEN 1 ELSE 0 END) as today_count, '
            . 'SUM(CASE WHEN status NOT IN (?, ?) AND delivery_date IS NOT NULL AND DATE(delivery_date) < ? THEN 1 ELSE 0 END) as overdue_count, '
            . 'SUM(CASE WHEN status != ? AND DATE(order_date) BETWEEN ? AND ? THEN total_amount ELSE 0 END) as month_sales, '
            . 'SUM(CASE WHEN status != ? AND DATE(order_date) BETWEEN ? AND ? THEN 1 ELSE 0 END) as month_count',
            [$todayStr, Order::STATUS_DELIVERED, Order::STATUS_CANCELLED, $todayStr, Order::STATUS_CANCELLED, $monthStart, $monthEnd, Order::STATUS_CANCELLED, $monthStart, $monthEnd]
        )->first();

        // Income totals in one aggregate.
        $paymentAgg = Payment::where($branchScope)->selectRaw(
            'COALESCE(SUM(amount), 0) as total_income, '
            . 'COALESCE(SUM(CASE WHEN DATE(payment_date) = ? THEN amount ELSE 0 END), 0) as today_income',
            [$todayStr]
        )->first();

        $totalExpenses = Money::fromPaisa(Money::toPaisa(Expense::where($branchScope)->sum('amount')));

        // Daily sales for the last 6 months in one grouped query;
        // the 7-day, 30-day and monthly series all derive from it.
        $seriesStart = $today->copy()->subMonths(5)->startOfMonth();
        $dailyRows = Order::where($branchScope)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereDate('order_date', '>=', $seriesStart)
            ->whereDate('order_date', '<=', $today)
            ->selectRaw('DATE(order_date) as day, SUM(total_amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $labels30 = [];
        $totals30 = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i);
            $labels30[] = $date->format('d M');
            $totals30[] = Money::toPaisa($dailyRows[$date->format('Y-m-d')] ?? 0) / 100;
        }

        $monthlyLabels = [];
        $monthlyTotals = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = $today->copy()->subMonths($i);
            $monthlyLabels[] = $month->format('M Y');
            $paisa = 0;
            foreach ($dailyRows as $day => $total) {
                if (str_starts_with((string) $day, $month->format('Y-m'))) {
                    $paisa += Money::toPaisa($total);
                }
            }
            $monthlyTotals[] = $paisa / 100;
        }

        // Baqaya from the ledger (batched: customers + orders + payments).
        $ledgerTotals = $ledger->totals($tenantId, $branchId);
        $totalBaqaya = $ledgerTotals['outstanding'];

        // Tailor workload: staff list + one active-orders scan.
        $staff = User::whereIn('role', [User::ROLE_TAILOR, User::ROLE_CUTTING_MASTER])
            ->where('is_active', true)
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->get(['id', 'name', 'role']);

        $activeByStaff = [];
        if ($staff->isNotEmpty()) {
            $staffIds = $staff->pluck('id')->all();
            Order::where($branchScope)
                ->where(function ($q) use ($staffIds) {
                    $q->whereIn('tailor_id', $staffIds)->orWhereIn('cutting_master_id', $staffIds);
                })
                ->whereNotIn('status', [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED])
                ->get(['tailor_id', 'cutting_master_id'])
                ->each(function ($order) use (&$activeByStaff) {
                    foreach (array_unique(array_filter([$order->tailor_id, $order->cutting_master_id])) as $staffId) {
                        $activeByStaff[$staffId] = ($activeByStaff[$staffId] ?? 0) + 1;
                    }
                });
        }

        $tailorWorkload = $staff->map(fn (User $member) => [
            'id' => $member->id,
            'name' => $member->name,
            'role' => str_replace('_', ' ', $member->role),
            'active_suits' => $activeByStaff[$member->id] ?? 0,
        ])->all();

        $overdueCount = (int) ($orderAgg->overdue_count ?? 0);

        return [
            'totalTodayOrders' => (int) ($orderAgg->today_count ?? 0),
            'todayIncome' => Money::fromPaisa(Money::toPaisa($paymentAgg->today_income ?? 0)),
            'cuttingOrders' => (int) ($statusCounts[Order::STATUS_CUTTING] ?? 0),
            'tailorWorkOrders' => (int) ($statusCounts[Order::STATUS_STITCHING] ?? 0) + (int) ($statusCounts[Order::STATUS_QUALITY_CHECK] ?? 0),
            'readyOrders' => (int) ($statusCounts[Order::STATUS_READY] ?? 0),
            'deliveredOrders' => (int) ($statusCounts[Order::STATUS_DELIVERED] ?? 0),
            'totalOrders' => (int) $statusCounts->sum(),
            'overdueDeliveriesCount' => $overdueCount,
            'pendingLateOrders' => $overdueCount,
            'totalIncome' => Money::fromPaisa(Money::toPaisa($paymentAgg->total_income ?? 0)),
            'totalExpenses' => $totalExpenses,
            'totalPendingAmount' => $totalBaqaya,
            'totalBaqaya' => $totalBaqaya,
            'ledgerTotals' => $ledgerTotals,
            'baqayaAgingLabels' => ['Current', '31-60 Days', '61-90 Days', 'Over 90 Days'],
            'baqayaAgingTotals' => collect(['current', 'days_31_60', 'days_61_90', 'over_90'])
                ->map(fn ($key) => ($ledgerTotals['aging_paisa'][$key] ?? 0) / 100)
                ->all(),
            'thisMonthSales' => Money::fromPaisa(Money::toPaisa($orderAgg->month_sales ?? 0)),
            'thisMonthOrders' => (int) ($orderAgg->month_count ?? 0),
            'totalCustomers' => Customer::where($branchScope)->count(),
            'activeDesigns' => Design::where($branchScope)->where('is_active', true)->count(),
            'dailyLabels' => array_slice($labels30, -7),
            'dailyTotals' => array_slice($totals30, -7),
            'sales7Labels' => array_slice($labels30, -7),
            'sales7Totals' => array_slice($totals30, -7),
            'sales30Labels' => $labels30,
            'sales30Totals' => $totals30,
            'monthlyLabels' => $monthlyLabels,
            'monthlyTotals' => $monthlyTotals,
            'statusLabels' => $statusLabels,
            'statusTotals' => $statusTotals,
            'tailorWorkload' => $tailorWorkload,
            'lowStockCount' => InventoryItem::where($branchScope)->whereColumn('quantity', '<=', 'min_stock_alert')->count(),
        ];
    }
}
