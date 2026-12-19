<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Design;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\BranchContext;
use App\Services\CustomerLedgerService;
use App\Services\NotificationService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(CustomerLedgerService $ledger)
    {
        $user = auth()->user();
        $activeBranch = BranchContext::active();
        $tenantId = $user?->tenant_id ?: $activeBranch?->tenant_id;
        $branchId = $activeBranch && (!$tenantId || (int) $activeBranch->tenant_id === (int) $tenantId)
            ? $activeBranch->id
            : null;

        $branchScope = function ($query) use ($branchId) {
            if ($branchId) {
                $query->where('branch_id', $branchId);
            }
        };

        $today = Carbon::today();

        $totalTodayOrders = Order::where($branchScope)->whereDate('order_date', $today)->count();
        $todayIncome = $this->sumMoney(
            Payment::where($branchScope)->whereDate('payment_date', $today)->pluck('amount')
        );

        $cuttingOrders = Order::where($branchScope)->where('status', Order::STATUS_CUTTING)->count();
        $tailorWorkOrders = Order::where($branchScope)->whereIn('status', [Order::STATUS_STITCHING, Order::STATUS_QUALITY_CHECK])->count();
        $readyOrders = Order::where($branchScope)->where('status', Order::STATUS_READY)->count();
        $deliveredOrders = Order::where($branchScope)->where('status', Order::STATUS_DELIVERED)->count();
        $totalOrders = Order::where($branchScope)->count();

        $overdueQuery = Order::where($branchScope)
            ->whereNotIn('status', [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED])
            ->whereNotNull('delivery_date')
            ->whereDate('delivery_date', '<', $today);
        $overdueDeliveriesCount = (clone $overdueQuery)->count();
        $pendingLateOrders = $overdueDeliveriesCount;

        $totalIncome = $this->sumMoney(Payment::where($branchScope)->pluck('amount'));
        $totalExpenses = Schema::hasTable('expenses')
            ? $this->sumMoney(\App\Models\Expense::where($branchScope)->pluck('amount'))
            : '0.00';

        $ledgerTotals = $ledger->totals($tenantId ? (int) $tenantId : null, $branchId ? (int) $branchId : null);
        $totalBaqaya = $ledgerTotals['outstanding'];
        $totalPendingAmount = $totalBaqaya;
        $baqayaAgingLabels = ['Current', '31-60 Days', '61-90 Days', 'Over 90 Days'];
        $baqayaAgingTotals = collect(['current', 'days_31_60', 'days_61_90', 'over_90'])
            ->map(fn ($key) => ($ledgerTotals['aging_paisa'][$key] ?? 0) / 100)
            ->all();

        $thisMonthSales = $this->sumMoney(
            Order::where($branchScope)
                ->where('status', '!=', Order::STATUS_CANCELLED)
                ->whereYear('order_date', $today->year)
                ->whereMonth('order_date', $today->month)
                ->pluck('total_amount')
        );
        $thisMonthOrders = Order::where($branchScope)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereYear('order_date', $today->year)
            ->whereMonth('order_date', $today->month)
            ->count();

        $totalCustomers = Customer::where($branchScope)->count();
        $activeDesigns = Design::where($branchScope)->where('is_active', true)->count();

        [$sales7Labels, $sales7Totals, $sales30Labels, $sales30Totals] = $this->salesSeries($branchScope, $today);
        $dailyLabels = $sales7Labels;
        $dailyTotals = $sales7Totals;

        $monthlyLabels = [];
        $monthlyTotals = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $monthlyLabels[] = $month->format('M Y');
            $monthlyTotals[] = Money::toPaisa($this->sumMoney(
                Order::where($branchScope)
                    ->where('status', '!=', Order::STATUS_CANCELLED)
                    ->whereYear('order_date', $month->year)
                    ->whereMonth('order_date', $month->month)
                    ->pluck('total_amount')
            )) / 100;
        }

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

        $tailorWorkload = User::whereIn('role', [User::ROLE_TAILOR, User::ROLE_CUTTING_MASTER])
            ->where('is_active', true)
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->get()
            ->map(function (User $staff) use ($branchScope) {
                $activeSuits = Order::where($branchScope)
                    ->where(function ($q) use ($staff) {
                        $q->where('tailor_id', $staff->id)->orWhere('cutting_master_id', $staff->id);
                    })
                    ->whereNotIn('status', [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED])
                    ->count();

                return (object) [
                    'id' => $staff->id,
                    'name' => $staff->name,
                    'role' => str_replace('_', ' ', $staff->role),
                    'active_suits' => $activeSuits,
                ];
            });

        $lateAlerts = (clone $overdueQuery)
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

        $lowStockItems = Schema::hasTable('inventory_items')
            ? \App\Models\InventoryItem::where($branchScope)
                ->whereColumn('quantity', '<=', 'min_stock_alert')
                ->orderBy('quantity')->take(5)->get()
            : collect();
        $lowStockCount = Schema::hasTable('inventory_items')
            ? \App\Models\InventoryItem::where($branchScope)->whereColumn('quantity', '<=', 'min_stock_alert')->count()
            : 0;

        return view('dashboard', compact(
            'activeBranch',
            'totalTodayOrders',
            'todayIncome',
            'cuttingOrders',
            'tailorWorkOrders',
            'readyOrders',
            'pendingLateOrders',
            'overdueDeliveriesCount',
            'deliveredOrders',
            'totalOrders',
            'totalIncome',
            'totalPendingAmount',
            'totalBaqaya',
            'ledgerTotals',
            'baqayaAgingLabels',
            'baqayaAgingTotals',
            'thisMonthSales',
            'thisMonthOrders',
            'totalExpenses',
            'totalCustomers',
            'activeDesigns',
            'dailyLabels',
            'dailyTotals',
            'sales7Labels',
            'sales7Totals',
            'sales30Labels',
            'sales30Totals',
            'monthlyLabels',
            'monthlyTotals',
            'statusLabels',
            'statusTotals',
            'tailorWorkload',
            'lateAlerts',
            'overdueDeliveries',
            'recentOrders',
            'recentPayments',
            'lowStockItems',
            'lowStockCount'
        ));
    }

    private function sumMoney($amounts): string
    {
        $paisa = 0;
        foreach ($amounts as $amount) {
            $paisa += Money::toPaisa($amount);
        }

        return Money::fromPaisa($paisa);
    }

    private function salesSeries(callable $branchScope, Carbon $today): array
    {
        $start = $today->copy()->subDays(29);
        $rows = Order::where($branchScope)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->whereDate('order_date', '>=', $start)
            ->whereDate('order_date', '<=', $today)
            ->get(['order_date', 'total_amount']);

        $byDay = [];
        foreach ($rows as $order) {
            $key = Carbon::parse($order->order_date)->format('Y-m-d');
            $byDay[$key] = ($byDay[$key] ?? 0) + Money::toPaisa($order->total_amount);
        }

        $labels30 = [];
        $totals30 = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i);
            $labels30[] = $date->format('d M');
            $totals30[] = ($byDay[$date->format('Y-m-d')] ?? 0) / 100;
        }

        return [
            array_slice($labels30, -7),
            array_slice($totals30, -7),
            $labels30,
            $totals30,
        ];
    }
}
