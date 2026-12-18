<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\BranchContext;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceController extends Controller
{
    protected function loadOrderData(Order $order): array
    {
        $order->load(['customer', 'items.design', 'payments', 'measurement', 'branch', 'cuttingMaster', 'tailor']);
        $branch = $order->branch ?? BranchContext::active();
        $trackUrl = route('ecommerce.track-order', ['order_number' => $order->order_number]);
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=140x140&data=' . urlencode($trackUrl);

        return compact('order', 'branch', 'trackUrl', 'qrUrl');
    }

    public function printA4(Order $order)
    {
        return view('invoices.a4', $this->loadOrderData($order));
    }

    public function printThermal(Order $order)
    {
        return view('invoices.thermal', $this->loadOrderData($order));
    }

    public function downloadPDF(Order $order)
    {
        $pdf = Pdf::loadView('invoices.pdf', $this->loadOrderData($order));

        return $pdf->download('invoice-' . $order->order_number . '.pdf');
    }
}
