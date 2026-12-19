<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\BranchContext;
use App\Services\StorefrontContext;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceController extends Controller
{
    protected function loadOrderData(Order $order): array
    {
        $order->load(['customer', 'items.design', 'payments', 'measurement', 'branch', 'cuttingMaster', 'tailor']);
        $branch = $order->branch ?? BranchContext::active();
        $trackUrl = StorefrontContext::trackOrderUrl($order);
        // QR is generated locally (SVG data URI) — no third-party service.
        $qrSvg = \App\Services\QrCodeService::svgDataUri($trackUrl);
        $qrUrl = $qrSvg;

        return compact('order', 'branch', 'trackUrl', 'qrUrl', 'qrSvg');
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
