<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Customer;
use App\Models\Design;
use App\Models\Measurement;
use App\Models\Payment;
use App\Models\User;
use App\Services\BranchContext;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['customer', 'items', 'tailor', 'cuttingMaster']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $search));
            $trackingNeedle = str_starts_with($clean, 'TRK') ? substr($clean, 3) : $clean;
            $phoneVariants = \App\Services\GlobalSearchService::phoneVariants($search);
            $query->where(function ($q) use ($search, $clean, $trackingNeedle, $phoneVariants) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('tracking_code', 'like', "%{$search}%");
                if ($trackingNeedle !== '') {
                    $q->orWhereRaw("REPLACE(UPPER(tracking_code), '-', '') LIKE ?", ['%' . $trackingNeedle . '%'])
                      ->orWhereRaw("REPLACE(UPPER(order_number), '-', '') LIKE ?", ['%' . $clean . '%']);
                }
                $q->orWhereHas('customer', function ($cq) use ($search, $phoneVariants) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%")
                         ->orWhere('whatsapp_number', 'like', "%{$search}%");
                      foreach ($phoneVariants as $variant) {
                          $cq->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '(', ''), ')', ''), '.', '') LIKE ?", ["%{$variant}%"])
                             ->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(whatsapp_number, ' ', ''), '-', ''), '+', ''), '(', ''), ')', ''), '.', '') LIKE ?", ["%{$variant}%"]);
                      }
                  })
                  ->orWhereHas('tailor', fn ($tq) => $tq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_status')) {
            if ($request->payment_status === 'paid') {
                $query->where('remaining_amount', '<=', 0);
            } elseif ($request->payment_status === 'partial') {
                $query->where('paid_amount', '>', 0)->where('remaining_amount', '>', 0);
            } elseif ($request->payment_status === 'unpaid') {
                $query->where('paid_amount', '<=', 0)->where('remaining_amount', '>', 0);
            }
        }

        if ($request->boolean('late')) {
            $query->whereNotIn('status', [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED])
                  ->whereDate('delivery_date', '<', now()->toDateString());
        }

        if ($request->filled('from_date')) {
            $query->whereDate('order_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('order_date', '<=', $request->to_date);
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        if ($request->ajax() || $request->boolean('ajax')) {
            return view('orders._results', compact('orders'));
        }

        // One grouped query for the stat cards instead of a COUNT per status.
        $statusCounts = Order::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('orders.index', compact('orders', 'statusCounts'));
    }

    public function create(Request $request)
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $designs = Design::where('is_active', true)->orderBy('name')->get();
        $inventoryItems = \App\Models\InventoryItem::orderBy('name')->get();

        $selectedMeasurement = null;
        $selectedCustomer = null;
        $customerMeasurements = collect();

        if ($request->filled('measurement_id')) {
            $selectedMeasurement = Measurement::with('customer')->find($request->integer('measurement_id'));
            if ($selectedMeasurement) {
                $selectedCustomer = $selectedMeasurement->customer;
                if ($request->filled('customer_id') && (int) $request->customer_id !== (int) $selectedMeasurement->customer_id) {
                    $selectedMeasurement = null;
                    $selectedCustomer = Customer::find($request->integer('customer_id'));
                }
            }
        } elseif ($request->filled('customer_id')) {
            $selectedCustomer = Customer::find($request->integer('customer_id'));
        }

        if ($selectedCustomer) {
            $customerMeasurements = Measurement::where('customer_id', $selectedCustomer->id)
                ->orderByDesc('is_default')->latest()->get();
        }

        $legacyStyles = is_array($selectedMeasurement?->style_options) ? $selectedMeasurement->style_options : [];
        $selectedStyles = array_merge(
            array_filter($legacyStyles, fn ($v) => is_string($v)),
            $selectedMeasurement?->orderStylePrefill() ?? []
        );
        $measurementStyleSummary = $selectedMeasurement?->styleSummary() ?? '';
        $prefillNotes = collect([
            $selectedMeasurement?->fabric_preference ? 'Fabric preference: ' . $selectedMeasurement->fabric_preference : null,
            $selectedMeasurement?->notes,
        ])->filter()->implode("\n");

        return view('orders.create', compact('customers', 'designs', 'inventoryItems', 'selectedCustomer', 'selectedMeasurement', 'customerMeasurements', 'selectedStyles', 'prefillNotes', 'measurementStyleSummary'));
    }

    public function store(Request $request)
    {
        $tenant = \App\Models\Tenant::find(auth()->user()?->tenant_id);
        if ($tenant && !$tenant->canCreateOrder()) {
            return back()->withInput()->with('error', 'Monthly order limit reached for your plan. Please upgrade to create more orders.');
        }

        $validated = $this->validateOrder($request);
        if (!empty($validated['measurement_id'])) {
            $measurement = Measurement::find($validated['measurement_id']);
            if (!$measurement || (int) $measurement->customer_id !== (int) $validated['customer_id']) {
                throw ValidationException::withMessages(['measurement_id' => 'Selected measurement does not belong to this customer.']);
            }

            // Carry the measurement-card style summary onto the first item.
            $summary = $measurement->styleSummary();
            if ($summary !== '' && !empty($validated['items'][0])) {
                $existingNotes = trim((string) ($validated['items'][0]['customization_notes'] ?? ''));
                if (!str_contains($existingNotes, $summary)) {
                    $validated['items'][0]['customization_notes'] = $existingNotes === ''
                        ? $summary
                        : $summary . "\n" . $existingNotes;
                }
            }
        }
        $totals = $this->computeTotals($validated, $request);

        if (!\App\Support\FormToken::consume($request, 'order-create')) {
            return back()->withInput()->with('error', 'This order form was already submitted. Please check the orders list before creating another order.');
        }

        $order = DB::transaction(function () use ($request, $validated, $totals) {
            $order = Order::create([
                'branch_id' => BranchContext::active()?->id,
                'order_number' => Order::generateUniqueOrderNumber(),
                'customer_id' => $validated['customer_id'],
                'measurement_id' => $validated['measurement_id'] ?? null,
                'cutting_master_id' => $validated['cutting_master_id'] ?? null,
                'tailor_id' => $validated['tailor_id'] ?? null,
                'order_date' => $validated['order_date'],
                'delivery_date' => $validated['delivery_date'] ?? null,
                'status' => Order::STATUS_PENDING,
                'subtotal' => $totals['subtotal'],
                'discount' => $totals['discount'],
                'tax' => $totals['tax'],
                'urgent_charges' => $totals['urgent_charges'],
                'extra_charges' => $totals['extra_charges'],
                'is_urgent' => $request->boolean('is_urgent'),
                'total_amount' => $totals['total'],
                'paid_amount' => '0.00',
                'remaining_amount' => $totals['total'],
                'notes' => $validated['notes'] ?? null,
                'style_options' => $request->input('style_options', []),
                'delivery_address' => $validated['delivery_address'] ?? null,
                'payment_method' => $validated['payment_method'] ?? 'cash',
                'created_by' => auth()->id(),
            ]);

            $this->syncItems($order, $validated['items']);

            $order->statusLogs()->create([
                'tenant_id' => $order->tenant_id,
                'status' => Order::STATUS_PENDING,
                'notes' => 'Order created',
                'changed_by' => auth()->id(),
            ]);

            // Advance paid at creation is a real Payment row, so the order,
            // the customer ledger and reports always agree.
            $advancePaisa = Money::toPaisa($validated['paid_amount'] ?? 0);
            if ($advancePaisa > 0) {
                Payment::create([
                    'tenant_id' => $order->tenant_id,
                    'branch_id' => $order->branch_id,
                    'order_id' => $order->id,
                    'customer_id' => $order->customer_id,
                    'amount' => Money::fromPaisa($advancePaisa),
                    'payment_date' => $validated['order_date'],
                    'payment_method' => $validated['payment_method'] ?? 'cash',
                    'payment_type' => 'advance',
                    'notes' => 'Advance paid at order creation',
                    'created_by' => auth()->id(),
                ]);
                $order->syncPaymentTotals();
            }

            return $order;
        });

        \App\Models\ActivityLog::record('create', 'orders', "Order {$order->order_number} created (" . Money::format($order->total_amount) . ").");

        return redirect()->route('orders.show', $order)
            ->with('success', 'Order created successfully! Order #: ' . $order->order_number);
    }

    public function show(Order $order)
    {
        $order->load(['customer', 'measurement', 'items.design', 'items.inventoryItem', 'payments', 'statusLogs.changer']);
        $order->whatsappReadyUrl = \App\Services\NotificationService::whatsappLink(
            $order->customer?->whatsapp_number ?: $order->customer?->phone,
            "Assalam-o-Alaikum {$order->customer?->name}, your order {$order->order_number} is READY for pickup. Remaining amount: " . Money::format($order->remaining_amount) . '. Thank you!'
        );
        return view('orders.show', compact('order'));
    }

    public function edit(Order $order)
    {
        if (in_array($order->status, [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED], true)) {
            return redirect()->route('orders.index')
                ->with('error', 'Cannot edit delivered or cancelled orders!');
        }

        $customers = Customer::where('is_active', true)->get();
        $designs = Design::where('is_active', true)->get();
        $inventoryItems = \App\Models\InventoryItem::orderBy('name')->get();
        $order->load('items');
        return view('orders.edit', compact('order', 'customers', 'designs', 'inventoryItems'));
    }

    public function update(Request $request, Order $order)
    {
        if (in_array($order->status, [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED], true)) {
            return back()->with('error', 'Cannot update delivered or cancelled orders!');
        }

        $validated = $this->validateOrder($request);
        $totals = $this->computeTotals($validated, $request);

        DB::transaction(function () use ($request, $order, $validated, $totals) {
            $order->update([
                'customer_id' => $validated['customer_id'],
                'measurement_id' => $validated['measurement_id'] ?? null,
                'cutting_master_id' => $validated['cutting_master_id'] ?? $order->cutting_master_id,
                'tailor_id' => $validated['tailor_id'] ?? $order->tailor_id,
                'order_date' => $validated['order_date'],
                'delivery_date' => $validated['delivery_date'] ?? null,
                'subtotal' => $totals['subtotal'],
                'discount' => $totals['discount'],
                'tax' => $totals['tax'],
                'urgent_charges' => $totals['urgent_charges'],
                'extra_charges' => $totals['extra_charges'],
                'is_urgent' => $request->boolean('is_urgent'),
                'total_amount' => $totals['total'],
                'notes' => $validated['notes'] ?? null,
                'style_options' => $request->input('style_options', $order->style_options ?? []),
                'delivery_address' => $validated['delivery_address'] ?? null,
                'payment_method' => $validated['payment_method'] ?? $order->payment_method,
            ]);

            $this->syncItems($order, $validated['items'], replace: true);

            // If fabric was already issued, re-issue against the new items
            // (blocks the whole update if stock is now insufficient).
            \App\Services\StockService::resyncForOrder($order->refresh());

            // Paid/remaining always re-derive from Payment rows.
            $order->syncPaymentTotals();
        });

        \App\Models\ActivityLog::record('update', 'orders', "Order {$order->order_number} updated.");

        return redirect()->route('orders.show', $order)
            ->with('success', 'Order updated successfully!');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(Order::getStatuses())),
            'notes' => 'nullable|string|max:500',
        ]);

        $order->transitionTo($request->status, $request->notes);

        return redirect()->route('orders.show', $order)
            ->with('success', 'Order status updated to: ' . ucfirst(str_replace('_', ' ', $request->status)));
    }

    public function destroy(Order $order)
    {
        if ($order->status != Order::STATUS_PENDING) {
            return back()->with('error', 'Cannot delete orders that are not pending!');
        }

        $order->delete();

        return redirect()->route('orders.index')
            ->with('success', 'Order deleted successfully!');
    }

    private function validateOrder(Request $request): array
    {
        $validated = $request->validate([
            'customer_id' => 'required|integer',
            'measurement_id' => 'nullable|integer',
            'cutting_master_id' => 'nullable|integer',
            'tailor_id' => 'nullable|integer',
            'order_date' => 'required|date',
            'delivery_date' => 'nullable|date|after_or_equal:order_date',
            'items' => 'required|array|min:1',
            'items.*.design_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1|max:1000',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.customization_notes' => 'nullable|string|max:1000',
            'items.*.inventory_item_id' => 'nullable|integer',
            'items.*.fabric_quantity' => 'nullable|numeric|min:0|max:10000',
            'discount' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'urgent_charges' => 'nullable|numeric|min:0',
            'extra_charges' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|in:cash,card,online,bank',
            'notes' => 'nullable|string|max:1000',
            'delivery_address' => 'nullable|string|max:500',
        ]);

        // Tenant-scoped existence (global scopes make foreign IDs invisible).
        if (!Customer::where('id', $validated['customer_id'])->exists()) {
            throw ValidationException::withMessages(['customer_id' => 'The selected customer is not available.']);
        }

        $designIds = collect($validated['items'])->pluck('design_id')->unique();
        if (Design::whereIn('id', $designIds)->count() !== $designIds->count()) {
            throw ValidationException::withMessages(['items' => 'One or more selected designs are not available.']);
        }

        $inventoryIds = collect($validated['items'])->pluck('inventory_item_id')->filter()->unique();
        if ($inventoryIds->isNotEmpty()
            && \App\Models\InventoryItem::whereIn('id', $inventoryIds)->count() !== $inventoryIds->count()) {
            throw ValidationException::withMessages(['items' => 'One or more selected fabric items are not available.']);
        }

        if (!empty($validated['measurement_id'])) {
            $owns = Measurement::where('id', $validated['measurement_id'])
                ->where('customer_id', $validated['customer_id'])->exists();
            if (!$owns) {
                throw ValidationException::withMessages(['measurement_id' => 'The selected measurement does not belong to this customer.']);
            }
        }

        foreach (['cutting_master_id' => User::ROLE_CUTTING_MASTER, 'tailor_id' => User::ROLE_TAILOR] as $field => $role) {
            if (!empty($validated[$field])) {
                $ok = User::where('id', $validated[$field])->where('role', $role)->exists();
                if (!$ok) {
                    throw ValidationException::withMessages([$field => 'The selected staff member is not available for this role.']);
                }
            }
        }

        return $validated;
    }

    /** Paisa-exact totals; discount can never push the bill below zero. */
    private function computeTotals(array $validated, Request $request): array
    {
        $subtotalPaisa = 0;
        foreach ($validated['items'] as $item) {
            $subtotalPaisa += Money::toPaisa(Money::lineTotal((int) $item['quantity'], $item['unit_price']));
        }

        $discountPaisa = Money::toPaisa($validated['discount'] ?? 0);
        $taxPaisa = Money::toPaisa($validated['tax'] ?? 0);
        $urgentPaisa = $request->boolean('is_urgent') ? Money::toPaisa($validated['urgent_charges'] ?? 0) : 0;
        $extraPaisa = Money::toPaisa($validated['extra_charges'] ?? 0);

        $grossPaisa = $subtotalPaisa + $taxPaisa + $urgentPaisa + $extraPaisa;
        if ($discountPaisa > $grossPaisa) {
            throw ValidationException::withMessages([
                'discount' => 'Discount cannot exceed the order subtotal and charges.',
            ]);
        }

        return [
            'subtotal' => Money::fromPaisa($subtotalPaisa),
            'discount' => Money::fromPaisa($discountPaisa),
            'tax' => Money::fromPaisa($taxPaisa),
            'urgent_charges' => Money::fromPaisa($urgentPaisa),
            'extra_charges' => Money::fromPaisa($extraPaisa),
            'total' => Money::fromPaisa($grossPaisa - $discountPaisa),
        ];
    }

    private function syncItems(Order $order, array $items, bool $replace = false): void
    {
        if ($replace) {
            $order->items()->delete();
        }

        foreach ($items as $item) {
            $design = Design::findOrFail($item['design_id']);
            $order->items()->create([
                'tenant_id' => $order->tenant_id,
                'design_id' => $design->id,
                'design_name' => $design->name,
                'category' => $design->category,
                'quantity' => (int) $item['quantity'],
                'unit_price' => Money::fromPaisa(Money::toPaisa($item['unit_price'])),
                'total' => Money::lineTotal((int) $item['quantity'], $item['unit_price']),
                'customization_notes' => $item['customization_notes'] ?? null,
                'inventory_item_id' => $item['inventory_item_id'] ?? null,
                'fabric_quantity' => $item['fabric_quantity'] ?? null,
            ]);
        }
    }
}
