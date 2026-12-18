<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Customer;
use App\Models\Design;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Main Reports Dashboard
     */
    public function index()
    {
        // Sales Summary
        $totalOrders = Order::count();
        $totalRevenue = Order::sum('total_amount');
        $totalPaid = Payment::sum('amount');
        $totalPending = $totalRevenue - $totalPaid;

        // Today's Sales
        $todayOrders = Order::whereDate('created_at', today())->count();
        $todayRevenue = Order::whereDate('created_at', today())->sum('total_amount');

        // This Month
        $monthlyOrders = Order::whereMonth('created_at', now()->month)->count();
        $monthlyRevenue = Order::whereMonth('created_at', now()->month)->sum('total_amount');

        // This Year
        $yearlyOrders = Order::whereYear('created_at', now()->year)->count();
        $yearlyRevenue = Order::whereYear('created_at', now()->year)->sum('total_amount');

        // Order Status Distribution
        $statusCounts = Order::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get();

        // Top Selling Designs
        $topDesigns = Design::withCount('orderItems')
            ->withSum('orderItems', 'total')
            ->orderBy('order_items_count', 'desc')
            ->take(5)
            ->get();

        // Top Customers
        $topCustomers = Customer::withCount('orders')
            ->withSum('orders', 'total_amount')
            ->orderBy('orders_count', 'desc')
            ->take(5)
            ->get();

        // Recent Activities
        $recentOrders = Order::with('customer')->latest()->take(5)->get();

        return view('reports.index', compact(
            'totalOrders',
            'totalRevenue',
            'totalPaid',
            'totalPending',
            'todayOrders',
            'todayRevenue',
            'monthlyOrders',
            'monthlyRevenue',
            'yearlyOrders',
            'yearlyRevenue',
            'statusCounts',
            'topDesigns',
            'topCustomers',
            'recentOrders'
        ));
    }

    /**
     * Sales Report with Date Filter
     */
    public function sales(Request $request)
    {
        $startDate = $request->start_date ?: now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?: now()->endOfMonth()->format('Y-m-d');

        $orders = Order::with('customer')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $summary = [
            'total_orders' => Order::whereBetween('created_at', [$startDate, $endDate])->count(),
            'total_revenue' => Order::whereBetween('created_at', [$startDate, $endDate])->sum('total_amount'),
            'total_paid' => Payment::whereBetween('created_at', [$startDate, $endDate])->sum('amount'),
            'avg_order_value' => Order::whereBetween('created_at', [$startDate, $endDate])->avg('total_amount') ?? 0,
        ];

        return view('reports.sales', compact('orders', 'summary', 'startDate', 'endDate'));
    }

    /**
     * Customer Report
     */
    public function customers(Request $request)
    {
        $customers = Customer::withCount('orders')
            ->withSum('orders', 'total_amount')
            ->orderBy('orders_count', 'desc')
            ->paginate(20);

        $summary = [
            'total_customers' => Customer::count(),
            'active_customers' => Customer::where('is_active', true)->count(),
            'total_revenue' => Order::sum('total_amount'),
            'avg_per_customer' => Customer::count() > 0 ? Order::sum('total_amount') / Customer::count() : 0,
        ];

        return view('reports.customers', compact('customers', 'summary'));
    }

    /**
     * Payment Report
     */
    public function payments(Request $request)
    {
        $startDate = $request->start_date ?: now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?: now()->endOfMonth()->format('Y-m-d');

        $payments = Payment::with(['order', 'customer'])
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->orderBy('payment_date', 'desc')
            ->paginate(20);

        $summary = [
            'total_payments' => Payment::whereBetween('payment_date', [$startDate, $endDate])->count(),
            'total_amount' => Payment::whereBetween('payment_date', [$startDate, $endDate])->sum('amount'),
            'cash_amount' => Payment::whereBetween('payment_date', [$startDate, $endDate])->where('payment_method', 'cash')->sum('amount'),
            'card_amount' => Payment::whereBetween('payment_date', [$startDate, $endDate])->where('payment_method', 'card')->sum('amount'),
            'online_amount' => Payment::whereBetween('payment_date', [$startDate, $endDate])->where('payment_method', 'online')->sum('amount'),
        ];

        return view('reports.payments', compact('payments', 'summary', 'startDate', 'endDate'));
    }

    /**
     * Export Sales Report to CSV
     */
    public function exportSales(Request $request)
    {
        $startDate = $request->start_date ?: now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?: now()->endOfMonth()->format('Y-m-d');

        $orders = Order::with('customer')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'desc')
            ->get();

        $filename = 'sales-report-' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($orders) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Order #', 'Customer', 'Date', 'Total (AED)', 'Status', 'Paid (AED)', 'Due (AED)']);

            foreach ($orders as $order) {
                fputcsv($file, [
                    $order->order_number,
                    $order->customer->name,
                    $order->created_at->format('d M Y'),
                    number_format($order->total_amount, 2),
                    $order->status,
                    number_format($order->paid_amount, 2),
                    number_format($order->remaining_amount, 2),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
