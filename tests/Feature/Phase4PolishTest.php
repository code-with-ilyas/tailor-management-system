<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Design;
use App\Models\InventoryItem;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StaffPayout;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DashboardCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 4 final-polish guarantees: delete guards, double-submit tokens,
 * supplier payments, receipts, payout deletion, health + error pages,
 * subscription scheduler events and dashboard cache invalidation.
 */
class Phase4PolishTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;
    private User $admin;
    private User $tailor;
    private Customer $customer;
    private Design $design;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Shop A', 'slug' => 'shop-a', 'owner_name' => 'Owner A', 'email' => 'a@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime', 'approval_status' => 'approved']);
        $this->branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'A Main', 'code' => 'MAIN', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs', 'whatsapp' => '03001111111']);
        $this->admin = User::factory()->create(['email' => 'admina@test.local', 'role' => 'admin', 'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);
        $this->tailor = User::factory()->create(['name' => 'Tailor A', 'email' => 'tailora@test.local', 'role' => 'tailor', 'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);
        $this->customer = Customer::create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Ali A', 'email' => 'ali@test.local', 'phone' => '03001111111', 'whatsapp_number' => '03001111111', 'is_active' => true]);
        $this->design = Design::create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Alpha Suit', 'slug' => 'alpha-suit', 'category' => 'Suit', 'gender' => 'Male', 'price' => 5000, 'is_active' => true]);
    }

    private function makeOrder(string $number = 'ORD-00001', float $total = 10000): Order
    {
        return Order::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'order_number' => $number, 'customer_id' => $this->customer->id,
            'order_date' => now()->toDateString(), 'status' => Order::STATUS_PENDING,
            'subtotal' => $total, 'total_amount' => $total,
            'paid_amount' => 0, 'remaining_amount' => $total,
        ]);
    }

    // ------------------------------------------------------------ health & errors

    public function test_health_route_reports_ok(): void
    {
        $this->get('/up')->assertOk()->assertJson(['status' => 'ok', 'database' => 'ok']);
        $this->get('/health')->assertOk()->assertJson(['status' => 'ok']);
    }

    public function test_unknown_page_shows_branded_404(): void
    {
        $this->get('/no-such-page-here')->assertNotFound()->assertSee('Page Not Found')->assertSee('Bespoke Tailor');
    }

    // ------------------------------------------------------------ delete guards

    public function test_branch_with_orders_cannot_be_deleted_but_empty_branch_can(): void
    {
        $this->makeOrder();

        $this->actingAs($this->admin)
            ->delete(route('branches.destroy', $this->branch))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNotNull(Branch::withoutGlobalScopes()->find($this->branch->id));

        $empty = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'Empty', 'code' => 'EMP', 'is_active' => true]);
        $this->actingAs($this->admin)
            ->delete(route('branches.destroy', $empty))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertNull(Branch::withoutGlobalScopes()->find($empty->id));
    }

    public function test_shop_admin_manages_only_own_branches(): void
    {
        $otherTenant = Tenant::create(['name' => 'Shop B', 'slug' => 'shop-b', 'owner_name' => 'Owner B', 'email' => 'b@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime', 'approval_status' => 'approved']);
        $otherBranch = Branch::create(['tenant_id' => $otherTenant->id, 'name' => 'B Main', 'code' => 'BMAIN', 'is_main' => true, 'is_active' => true]);

        // Foreign branch is invisible (404), never deletable.
        $this->actingAs($this->admin)
            ->delete(route('branches.destroy', $otherBranch))
            ->assertNotFound();
        $this->assertNotNull(Branch::withoutGlobalScopes()->find($otherBranch->id));

        // Creating a branch with a forged tenant_id still lands in own shop.
        $this->actingAs($this->admin)->post(route('branches.store'), [
            'name' => 'Second Branch',
            'code' => 'SEC',
            'currency' => 'PKR',
            'currency_symbol' => 'Rs',
            'tenant_id' => $otherTenant->id,
            'is_active' => 1,
        ])->assertRedirect(route('branches.index'));

        $created = Branch::withoutGlobalScopes()->where('code', 'SEC')->first();
        $this->assertNotNull($created);
        $this->assertSame($this->tenant->id, $created->tenant_id);
    }

    public function test_customer_with_measurements_or_opening_balance_cannot_be_deleted(): void
    {
        Measurement::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'customer_id' => $this->customer->id, 'name' => 'Default', 'chest' => 40,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('customers.destroy', $this->customer))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNotNull(Customer::withoutGlobalScopes()->find($this->customer->id));

        $withBalance = Customer::create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Balance Wala', 'phone' => '03002222222', 'opening_balance' => 1500, 'is_active' => true]);
        $this->actingAs($this->admin)
            ->delete(route('customers.destroy', $withBalance))
            ->assertSessionHas('error');
        $this->assertNotNull(Customer::withoutGlobalScopes()->find($withBalance->id));

        $clean = Customer::create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Clean', 'phone' => '03003333333', 'is_active' => true]);
        $this->actingAs($this->admin)
            ->delete(route('customers.destroy', $clean))
            ->assertSessionHas('success');
        $this->assertNull(Customer::withoutGlobalScopes()->find($clean->id));
    }

    // ------------------------------------------------------------ double-submit

    public function test_payment_form_token_replay_creates_only_one_payment(): void
    {
        $order = $this->makeOrder();
        $payload = [
            'order_id' => $order->id,
            'amount' => 4000,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'form_token' => 'one-time-token-123',
        ];

        $this->actingAs($this->admin)
            ->withSession(['form_token.payment-create' => ['one-time-token-123']])
            ->post(route('payments.store'), $payload)
            ->assertRedirect(route('orders.show', $order));

        // Browser replay (refresh / back-button) resends the same token.
        $this->actingAs($this->admin)
            ->post(route('payments.store'), $payload)
            ->assertSessionHas('error');

        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
        $this->assertSame('4000.00', (string) $order->fresh()->paid_amount);
    }

    // ------------------------------------------------------------ supplier payments

    public function test_supplier_payment_reduces_balance_and_delete_restores_it(): void
    {
        $supplier = Supplier::create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Fabric House', 'is_active' => true]);
        $item = InventoryItem::create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Cotton', 'category' => 'fabric', 'unit' => 'meters', 'quantity' => 50, 'min_stock_alert' => 5, 'cost_price' => 200, 'sale_price' => 0, 'supplier_id' => $supplier->id]);
        StockTransaction::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'inventory_item_id' => $item->id, 'supplier_id' => $supplier->id,
            'type' => 'in', 'quantity' => 50, 'unit_cost' => 200, 'total_cost' => 10000,
            'transaction_date' => now()->toDateString(),
            'created_by' => $this->admin->id,
        ]);
        $supplier->syncBalance();
        $this->assertSame(1000000, $supplier->fresh()->owedPaisa());

        $this->actingAs($this->admin)->post(route('inventory.suppliers.pay', $supplier), [
            'amount' => 6000,
            'method' => 'bank',
            'paid_at' => now()->toDateString(),
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(400000, $supplier->fresh()->owedPaisa());
        $this->assertSame('4000.00', (string) $supplier->fresh()->balance);

        $payment = SupplierPayment::firstOrFail();
        $this->actingAs($this->admin)
            ->delete(route('inventory.supplier-payments.destroy', $payment))
            ->assertSessionHas('success');
        $this->assertSame(1000000, $supplier->fresh()->owedPaisa());
    }

    // ------------------------------------------------------------ receipts & payouts

    public function test_payment_receipt_shows_receipt_number(): void
    {
        $order = $this->makeOrder();
        $payment = Payment::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'order_id' => $order->id, 'customer_id' => $this->customer->id,
            'amount' => 4000, 'payment_date' => now()->toDateString(),
            'payment_method' => 'cash', 'created_by' => $this->admin->id,
        ]);

        $this->assertSame('RCV-' . str_pad((string) $payment->id, 4, '0', STR_PAD_LEFT), $payment->receipt_number);

        $this->actingAs($this->admin)
            ->get(route('payments.receipt', $payment))
            ->assertOk()
            ->assertSee($payment->receipt_number)
            ->assertSee('Rs 4,000');
    }

    public function test_pending_payout_can_be_deleted_but_paid_cannot(): void
    {
        $pending = StaffPayout::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'user_id' => $this->tailor->id, 'payout_type' => 'commission',
            'status' => StaffPayout::STATUS_PENDING, 'amount' => 500,
            'payout_date' => now()->toDateString(), 'created_by' => $this->admin->id,
        ]);
        $paid = StaffPayout::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'user_id' => $this->tailor->id, 'payout_type' => 'commission',
            'status' => StaffPayout::STATUS_PAID, 'amount' => 700,
            'payout_date' => now()->toDateString(), 'paid_at' => now(), 'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('staff.payouts.destroy', $paid))
            ->assertSessionHas('error');
        $this->assertNotNull(StaffPayout::withoutGlobalScopes()->find($paid->id));

        $this->actingAs($this->admin)
            ->delete(route('staff.payouts.destroy', $pending))
            ->assertSessionHas('success');
        $this->assertNull(StaffPayout::withoutGlobalScopes()->find($pending->id));
        $this->assertTrue(ActivityLog::where('module', 'staff')->where('action', 'delete')->exists());
    }

    // ------------------------------------------------------------ scheduler & cache

    public function test_subscription_check_logs_trial_ending_once_per_day(): void
    {
        $trialTenant = Tenant::create([
            'name' => 'Trial Shop', 'slug' => 'trial-shop', 'owner_name' => 'Trial Owner',
            'email' => 'trial@test.local', 'status' => 'active', 'shop_mode' => 'single',
            'subscription_type' => 'expiring', 'approval_status' => 'approved',
            'trial_ends_at' => now()->addDays(3)->toDateString(),
        ]);

        $this->artisan('subscriptions:check')->assertSuccessful();
        $this->artisan('subscriptions:check')->assertSuccessful();

        $this->assertSame(1, ActivityLog::withoutGlobalScopes()
            ->where('tenant_id', $trialTenant->id)
            ->where('module', 'subscription')
            ->where('action', 'trial_ending')
            ->count());
    }

    public function test_dashboard_cache_invalidates_on_payment_write(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();
        $versionBefore = DashboardCache::version($this->tenant->id);

        Payment::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'order_id' => $order->id, 'customer_id' => $this->customer->id,
            'amount' => 7000, 'payment_date' => now()->toDateString(),
            'payment_method' => 'cash', 'created_by' => $this->admin->id,
        ]);

        $this->assertGreaterThan($versionBefore, DashboardCache::version($this->tenant->id));

        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rs 7,000');
    }
}
