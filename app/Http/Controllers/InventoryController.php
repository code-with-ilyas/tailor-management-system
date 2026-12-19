<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Services\BranchContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $items = InventoryItem::with('supplier')
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = trim($request->search);
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->when($request->boolean('low_stock'), fn ($q) => $q->whereColumn('quantity', '<=', 'min_stock_alert'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $lowStockCount = InventoryItem::whereColumn('quantity', '<=', 'min_stock_alert')->count();
        $suppliers = Supplier::orderBy('name')->get();
        $recentTransactions = StockTransaction::with(['item', 'supplier'])->latest()->take(10)->get();
        $categories = InventoryItem::query()->select('category')->distinct()->orderBy('category')->pluck('category');

        if ($request->ajax() || $request->boolean('ajax')) {
            return view('inventory._results', compact('items', 'lowStockCount', 'suppliers', 'categories'));
        }

        return view('inventory.index', compact('items', 'lowStockCount', 'suppliers', 'recentTransactions', 'categories'));
    }

    public function storeItem(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:60',
            'category' => 'required|string|max:50',
            'unit' => 'required|string|max:30',
            'quantity' => 'required|numeric|min:0',
            'min_stock_alert' => 'required|numeric|min:0',
            'cost_price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'supplier_id' => 'nullable|exists:suppliers,id',
        ]);

        $validated['branch_id'] = BranchContext::active()?->id;
        $validated['sale_price'] = $validated['sale_price'] ?? 0;

        InventoryItem::create($validated);
        \App\Models\ActivityLog::record('create', 'inventory', "Inventory item {$validated['name']} added.");

        return back()->with('success', 'Inventory item added.');
    }

    public function updateItem(Request $request, InventoryItem $item)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:60',
            'category' => 'required|string|max:50',
            'unit' => 'required|string|max:30',
            'min_stock_alert' => 'required|numeric|min:0',
            'cost_price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'supplier_id' => 'nullable|exists:suppliers,id',
        ]);
        $validated['sale_price'] = $validated['sale_price'] ?? 0;
        $item->update($validated);
        \App\Models\ActivityLog::record('update', 'inventory', "Inventory item {$item->name} updated.");

        return back()->with('success', 'Inventory item updated.');
    }

    public function destroyItem(InventoryItem $item)
    {
        if ($item->transactions()->exists() || \App\Models\OrderItem::where('inventory_item_id', $item->id)->exists()) {
            return back()->with('error', 'This item has stock history or order usage and cannot be deleted.');
        }
        $name = $item->name;
        $item->delete();
        \App\Models\ActivityLog::record('delete', 'inventory', "Inventory item {$name} deleted.");

        return back()->with('success', 'Inventory item deleted.');
    }

    public function adjustStock(Request $request, InventoryItem $item)
    {
        $validated = $request->validate([
            'type' => 'required|in:in,out',
            'quantity' => 'required|numeric|min:0.01',
            'unit_cost' => 'nullable|numeric|min:0',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'notes' => 'nullable|string|max:255',
        ]);

        try {
            DB::transaction(function () use ($item, $validated) {
            $locked = InventoryItem::lockForUpdate()->findOrFail($item->id);

            if ($validated['type'] === 'out' && $locked->quantity < $validated['quantity']) {
                throw new \RuntimeException('Insufficient stock available for ' . $locked->name);
            }

            if ($validated['type'] === 'in') {
                $locked->increment('quantity', $validated['quantity']);
            } else {
                $locked->decrement('quantity', $validated['quantity']);
            }

            $unitCost = $validated['unit_cost'] ?? $locked->cost_price;
            $supplierId = $validated['supplier_id'] ?? $locked->supplier_id;
            $totalCost = round($unitCost * $validated['quantity'], 2);

            StockTransaction::create([
                'branch_id' => BranchContext::active()?->id,
                'inventory_item_id' => $locked->id,
                'supplier_id' => $supplierId,
                'type' => $validated['type'],
                'quantity' => $validated['quantity'],
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'transaction_date' => now()->toDateString(),
                'notes' => $validated['notes'] ?? ($validated['type'] === 'in' ? 'Stock purchase' : 'Stock issued'),
                'created_by' => auth()->id(),
            ]);

            // Purchases increase what we owe the supplier; balance is
            // always purchases − payments, recomputed exactly.
            if ($validated['type'] === 'in' && $supplierId) {
                Supplier::find($supplierId)?->syncBalance();
            }
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        \App\Models\ActivityLog::record('stock', 'inventory', "Stock {$validated['type']} {$validated['quantity']} {$item->unit} for {$item->name}.");

        return back()->with('success', 'Stock updated successfully.');
    }

    public function storeSupplier(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
        ]);

        $validated['branch_id'] = BranchContext::active()?->id;
        Supplier::create($validated);

        return back()->with('success', 'Supplier added successfully.');
    }

    public function suppliers()
    {
        $suppliers = Supplier::withCount('items')
            ->with(['payments' => fn ($q) => $q->with('creator')->take(5)])
            ->latest()->paginate(15);

        return view('inventory.suppliers', compact('suppliers'));
    }

    /** Record a payment to a supplier; balance = purchases − payments. */
    public function paySupplier(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|in:cash,bank,online,cheque',
            'paid_at' => 'required|date',
            'notes' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($supplier, $validated) {
            \App\Models\SupplierPayment::create([
                'tenant_id' => $supplier->tenant_id,
                'branch_id' => $supplier->branch_id ?: BranchContext::active()?->id,
                'supplier_id' => $supplier->id,
                'amount' => \App\Support\Money::fromPaisa(\App\Support\Money::toPaisa($validated['amount'])),
                'method' => $validated['method'],
                'paid_at' => $validated['paid_at'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $supplier->syncBalance();
        });

        \App\Models\ActivityLog::record('payment', 'inventory', "Paid " . \App\Support\Money::format($validated['amount']) . " to supplier {$supplier->name}.");

        return back()->with('success', 'Supplier payment recorded. Remaining balance: ' . \App\Support\Money::format($supplier->fresh()->balance) . '.');
    }

    public function deleteSupplierPayment(\App\Models\SupplierPayment $payment)
    {
        $supplier = $payment->supplier;

        DB::transaction(function () use ($payment, $supplier) {
            $payment->delete();
            $supplier?->syncBalance();
        });

        \App\Models\ActivityLog::record('delete', 'inventory', "Deleted supplier payment of " . \App\Support\Money::format($payment->amount) . " for {$supplier?->name}.");

        return back()->with('success', 'Supplier payment deleted and balance updated.');
    }
}
