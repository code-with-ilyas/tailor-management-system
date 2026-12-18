<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Design;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\BranchContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $activeBranch = BranchContext::active();
        $branchScope = function ($query) use ($activeBranch) {
            if ($activeBranch) {
                $query->where('branch_id', $activeBranch->id);
            }
        };

        $today = Carbon::today();

        // Clickable KPIs (strictly from real DB records)
        $totalTodayOrders = Order::where($branchScope)->whereDate('order_date', $today)->count();
        $todayIncome = Payment::where($branchScope)->whereDate('payment_date', $today)->sum('amount');

        $cuttingOrders = Order::where($branchScope)->where('status', Order::STATUS_CUTTING)->count();
        $tailorWorkOrders = Order::where($branchScope)->whereIn('status', [Order::STATUS_STITCHING, Order::STATUS_QUALITY_CHECK])->count();
        $readyOrders = Order::where($branchScope)->where('status', Order::STATUS_READY)->count();
        $deliveredOrders = Order::where($branchScope)->where('status', Order::STATUS_DELIVERED)->count();
        $totalOrders = Order::where($branchScope)->count();

        $pendingLateOrders = Order::where($branchScope)
            ->where(function ($q) use ($today) {
                $q->where('status', Order::STATUS_PENDING)
                  ->orWhere(function ($sub) use ($today) {
                      $sub->whereNotIn('status', [Order::STATUS_READY, Order::STATUS_DELIVERED, Order::STATUS_CANCELLED])
                          ->whereDate('delivery_date', '<', $today);
                  });
            })->count();

        $totalIncome = Payment::where($branchScope)->sum('amount');
        $totalPendingAmount = Order::where($branchScope)->where('status', '!=', Order::STATUS_CANCELLED)->sum('remaining_amount');
        $totalExpenses = Schema::hasTable('expenses')
            ? \App\Models\Expense::where($branchScope)->sum('amount')
            : 0;

        $totalCustomers = Customer::where($branchScope)->count();
        $activeDesigns = Design::where($branchScope)->where('is_active', true)->count();

        // Daily Sales Chart (last 7 days)
        $dailyLabels = [];
        $dailyTotals = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dailyLabels[] = $date->format('d M');
            $dailyTotals[] = (float) Order::where($branchScope)->whereDate('order_date', $date)->sum('total_amount');
        }

        // Monthly Sales Chart (last 6 months)
        $monthlyLabels = [];
        $monthlyTotals = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $monthlyLabels[] = $month->format('M Y');
            $monthlyTotals[] = (float) Order::where($branchScope)
                ->whereYear('order_date', $month->year)
                ->whereMonth('order_date', $month->month)
                ->sum('total_amount');
        }

        // Tailor & Cutting Master Workload Overview
        $tailorWorkload = User::whereIn('role', [User::ROLE_TAILOR, User::ROLE_CUTTING_MASTER])
            ->where('is_active', true)
            ->get()
            ->map(function (User $staff) {
                $activeSuits = Order::where(function ($q) use ($staff) {
                    $q->where('tailor_id', $staff->id)->orWhere('cutting_master_id', $staff->id);
                })->whereNotIn('status', [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED])->count();

                return (object) [
                    'id' => $staff->id,
                    'name' => $staff->name,
                    'role' => str_replace('_', ' ', $staff->role),
                    'active_suits' => $activeSuits,
                ];
            });

        // Pending / Late Alerts (Overdue Orders)
        $lateAlerts = Order::with('customer')
            ->where($branchScope)
            ->whereNotIn('status', [Order::STATUS_READY, Order::STATUS_DELIVERED, Order::STATUS_CANCELLED])
            ->whereNotNull('delivery_date')
            ->whereDate('delivery_date', '<', $today)
            ->orderBy('delivery_date')
            ->take(5)
            ->get();

        // Recent Orders & Recent Payments
        $recentOrders = Order::with('customer')->where($branchScope)->latest()->take(5)->get();
        $recentPayments = Payment::with(['order', 'customer'])->where($branchScope)->latest()->take(5)->get();

        // Low-stock alert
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
            'deliveredOrders',
            'totalOrders',
            'totalIncome',
            'totalPendingAmount',
            'totalExpenses',
            'totalCustomers',
            'activeDesigns',
            'dailyLabels',
            'dailyTotals',
            'monthlyLabels',
            'monthlyTotals',
            'tailorWorkload',
            'lateAlerts',
            'recentOrders',
            'recentPayments',
            'lowStockItems',
            'lowStockCount'
        ));
    }
}
