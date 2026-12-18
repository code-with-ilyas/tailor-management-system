<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Design;
use App\Models\Order;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Reports run on tenant-scoped models, exclude cancelled orders from
 * revenue, and treat date ranges as whole days (inclusive end date).
 */
class ReportController extends Controller
{
    public function index()
    {
        $revenueOrders = Order::where('status', '!=', Order::STATUS_CANCELLED);

        $totalOrders = (clone $revenueOrders)->count();
        $totalRevenue = (clone $revenueOrders)->sum('total_amount');
        $totalPaid = Payment::sum('amount');
        $totalPending = (clone $revenueOrders)->sum('remaining_amount');

        $todayOrders = Order::whereDate('created_at', today())->count();
        $todayRevenue = Order::where('status', '!=', Order::STATUS_CANCELLED)
            ->whereDate('created_at', today())->sum('total_amount');

        $monthlyOrders = Order::whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)->count();
        $monthlyRevenue = Order::where('status', '!=', Order::STATUS_CANCELLED)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)->sum('total_amount');

        $yearlyOrders = Order::whereYear('created_at', now()->year)->count();
        $yearlyRevenue = Order::where('status', '!=', Order::STATUS_CANCELLED)
            ->whereYear('created_at', now()->year)->sum('total_amount');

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

        $orders = Order::with('customer')
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at', 'desc')
            ->paginate(20)->withQueryString();

        $revenue = Order::where('status', '!=', Order::STATUS_CANCELLED)
            ->whereBetween('created_at', [$start, $end]);

        $summary = [
            'total_orders' => Order::whereBetween('created_at', [$start, $end])->count(),
            'total_revenue' => (clone $revenue)->sum('total_amount'),
            'total_paid' => Payment::whereBetween('created_at', [$start, $end])->sum('amount'),
            'avg_order_value' => (clone $revenue)->avg('total_amount') ?? 0,
        ];

        return view('reports.sales', compact('orders', 'summary', 'startDate', 'endDate'));
    }

    public function customers(Request $request)
    {
        $customers = Customer::withCount('orders')
            ->withSum('orders', 'total_amount')
            ->orderBy('orders_count', 'desc')
            ->paginate(20);

        $revenue = Order::where('status', '!=', Order::STATUS_CANCELLED)->sum('total_amount');
        $customerCount = Customer::count();

        $summary = [
            'total_customers' => $customerCount,
            'active_customers' => Customer::where('is_active', true)->count(),
            'total_revenue' => $revenue,
            'avg_per_customer' => $customerCount > 0 ? $revenue / $customerCount : 0,
        ];

        return view('reports.customers', compact('customers', 'summary'));
    }

    public function payments(Request $request)
    {
        [$start, $end, $startDate, $endDate] = $this->range($request);

        $payments = Payment::with(['order', 'customer'])
            ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('payment_date', 'desc')
            ->paginate(20)->withQueryString();

        $base = Payment::whereBetween('payment_date', [$start->toDateString(), $end->toDateString()]);
        $summary = [
            'total_payments' => (clone $base)->count(),
            'total_amount' => (clone $base)->sum('amount'),
            'cash_amount' => (clone $base)->where('payment_method', 'cash')->sum('amount'),
            'card_amount' => (clone $base)->where('payment_method', 'card')->sum('amount'),
            'online_amount' => (clone $base)->where('payment_method', 'online')->sum('amount'),
        ];

        return view('reports.payments', compact('payments', 'summary', 'startDate', 'endDate'));
    }

    public function exportSales(Request $request)
    {
        [$start, $end] = $this->range($request);

        $orders = Order::with('customer')
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at', 'desc')
            ->get();

        $filename = 'sales-report-' . date('Y-m-d') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($orders) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Order #', 'Customer', 'Date', 'Total (PKR)', 'Status', 'Paid (PKR)', 'Due (PKR)']);
            foreach ($orders as $order) {
                fputcsv($file, [
                    $order->order_number,
                    $order->customer?->name ?? $order->guest_name ?? '-',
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
