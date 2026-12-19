<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\CashClosing;
use App\Models\Customer;
use App\Models\Design;
use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\Measurement;
use App\Models\NewsletterSubscriber;
use App\Models\OnlineBooking;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\SiteSetting;
use App\Models\StaffPayout;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CommissionService;
use App\Services\CustomerLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3SaasDailyTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenantA;
    private Tenant $tenantB;
    private Branch $branchA;
    private Branch $branchB;
    private User $master;
    private User $adminA;
    private User $adminB;
    private User $tailorA;
    private Customer $customerA;
    private Design $designA;
    private Design $designB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::create(['name' => 'Shop A', 'slug' => 'shop-a', 'owner_name' => 'Owner A', 'email' => 'a@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime', 'approval_status' => 'approved']);
        $this->tenantB = Tenant::create(['name' => 'Shop B', 'slug' => 'shop-b', 'owner_name' => 'Owner B', 'email' => 'b@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime', 'approval_status' => 'approved']);
        $this->branchA = Branch::create(['tenant_id' => $this->tenantA->id, 'name' => 'A Main', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs', 'whatsapp' => '03001111111']);
        $this->branchB = Branch::create(['tenant_id' => $this->tenantB->id, 'name' => 'B Main', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs', 'whatsapp' => '03002222222']);

        $this->master = User::factory()->masterAdmin()->create(['email' => 'master@test.local']);
        $this->adminA = User::factory()->create(['email' => 'admina@test.local', 'role' => 'admin', 'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id]);
        $this->adminB = User::factory()->create(['email' => 'adminb@test.local', 'role' => 'admin', 'tenant_id' => $this->tenantB->id, 'branch_id' => $this->branchB->id]);
        $this->tailorA = User::factory()->create(['name' => 'Tailor A', 'email' => 'tailora@test.local', 'role' => 'tailor', 'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'commission_rate' => 10]);

        $this->customerA = Customer::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'name' => 'Ali A', 'email' => 'ali@test.local', 'phone' => '03001111111', 'whatsapp_number' => '03001111111', 'is_active' => true]);
        $this->designA = Design::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'name' => 'Alpha Suit', 'slug' => 'alpha-suit', 'category' => 'Suit', 'gender' => 'Male', 'price' => 5000, 'is_active' => true]);
        $this->designB = Design::create(['tenant_id' => $this->tenantB->id, 'branch_id' => $this->branchB->id, 'name' => 'Beta Suit', 'slug' => 'beta-suit', 'category' => 'Suit', 'gender' => 'Male', 'price' => 7000, 'is_active' => true]);
    }

    private function makeOrder(Customer $customer, Branch $branch, Tenant $tenant, string $number, float $total, array $extra = []): Order
    {
        return Order::create(array_merge([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id,
            'order_number' => $number, 'customer_id' => $customer->id,
            'order_date' => now()->toDateString(), 'status' => Order::STATUS_PENDING,
            'subtotal' => $total, 'total_amount' => $total,
            'paid_amount' => 0, 'remaining_amount' => $total,
        ], $extra));
    }

    // ------------------------------------------------------------ onboarding

    public function test_shop_registration_creates_tenant_branch_admin_trial_and_starter_data(): void
    {
        $this->get(route('shop.register'))->assertOk()->assertSee('Start');

        $this->post(route('shop.register.store'), [
            'shop_name' => 'New Style Tailors',
            'owner_name' => 'New Owner',
            'email' => 'newshop@test.local',
            'phone' => '03003333333',
            'whatsapp' => '03003333333',
            'branch_name' => 'Main Branch',
            'city' => 'Lahore',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ])->assertRedirect(route('dashboard'));

        $tenant = Tenant::where('email', 'newshop@test.local')->first();
        $this->assertNotNull($tenant);
        $this->assertSame('trial', $tenant->lifecycleState());
        $this->assertTrue($tenant->trial_ends_at->isSameDay(now()->addDays(14)));
        $this->assertSame('starter', $tenant->plan?->slug);

        $branch = Branch::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('is_main', true)->first();
        $this->assertNotNull($branch);

        $admin = User::withoutGlobalScopes()->where('email', 'newshop@test.local')->first();
        $this->assertSame('admin', $admin->role);
        $this->assertSame($tenant->id, $admin->tenant_id);

        $this->assertGreaterThanOrEqual(6, Design::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count());
        $this->assertDatabaseHas('shop_settings', ['branch_id' => $branch->id, 'key' => 'delivery_fee']);
        $this->assertDatabaseHas('site_settings', ['tenant_id' => $tenant->id, 'key' => 'brand_name']);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('subscription.index'))->assertOk()->assertSee('Free Trial');

        // A second shop registration must also succeed (unique branch code).
        $this->post('/logout');
        $this->post(route('shop.register.store'), [
            'shop_name' => 'Second Style Tailors',
            'owner_name' => 'Second Owner',
            'email' => 'secondshop@test.local',
            'phone' => '03003333334',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ])->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('tenants', ['email' => 'secondshop@test.local']);
    }

    public function test_pending_registration_waits_for_master_approval_then_trial_starts(): void
    {
        SiteSetting::setValue('shop_registration_auto_approve', '0', null, 'platform', 'boolean');

        $this->post(route('shop.register.store'), [
            'shop_name' => 'Pending Tailors',
            'owner_name' => 'Pending Owner',
            'email' => 'pending@test.local',
            'phone' => '03004444444',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ])->assertRedirect(route('subscription.locked'));

        $tenant = Tenant::where('email', 'pending@test.local')->first();
        $this->assertSame('pending_approval', $tenant->lifecycleState());

        $this->actingAs($this->master)
            ->post(route('admin.tenants.approve', $tenant))
            ->assertRedirect();

        $tenant->refresh();
        $this->assertSame('trial', $tenant->lifecycleState());
        $this->assertTrue($tenant->trial_ends_at->isSameDay(now()->addDays(14)));
    }

    public function test_master_extends_trial_changes_plan_and_records_manual_payment(): void
    {
        $plan = Plan::firstOrCreate(['slug' => 'growth'], ['name' => 'Growth', 'price' => 4500, 'billing_days' => 30, 'branch_limit' => 3, 'user_limit' => 10, 'monthly_order_limit' => 500, 'features' => []]);
        $plan->update(['billing_days' => 30]);
        $this->tenantA->update([
            'subscription_type' => 'expiring',
            'trial_ends_at' => now()->addDays(2)->toDateString(),
            'subscription_ends_at' => now()->addDays(2)->toDateString(),
        ]);

        $this->actingAs($this->master)
            ->post(route('admin.tenants.extend-trial', $this->tenantA), ['days' => 7])
            ->assertRedirect();
        $this->assertTrue($this->tenantA->fresh()->trial_ends_at->isSameDay(now()->addDays(9)));

        $this->actingAs($this->master)
            ->post(route('admin.tenants.plan', $this->tenantA), ['plan_id' => $plan->id])
            ->assertRedirect();
        $this->assertSame($plan->id, $this->tenantA->fresh()->plan_id);

        $this->actingAs($this->master)
            ->post(route('admin.tenants.record-payment', $this->tenantA), [
                'plan_id' => $plan->id,
                'amount' => 4500,
                'payment_method' => 'bank',
                'paid_at' => now()->toDateString(),
                'reference' => 'BANK-123',
            ])->assertRedirect();

        $tenant = $this->tenantA->fresh();
        $this->assertSame('active', $tenant->lifecycleState());
        // Paid period stacks after the remaining trial (ends +9, start +10, 30 days -> +39).
        $this->assertTrue($tenant->subscription_ends_at->isSameDay(now()->addDays(39)));
        $this->assertDatabaseHas('subscription_payments', ['tenant_id' => $tenant->id, 'reference' => 'BANK-123', 'payment_method' => 'bank']);
        $this->assertSame(1, SubscriptionPayment::where('tenant_id', $tenant->id)->count());
    }

    public function test_past_due_grace_allows_work_but_expired_beyond_grace_is_read_only(): void
    {
        $this->tenantA->update([
            'subscription_type' => 'expiring',
            'trial_ends_at' => null,
            'subscription_ends_at' => now()->subDay()->toDateString(),
            'grace_days' => 7,
        ]);
        $this->assertSame('past_due', $this->tenantA->fresh()->lifecycleState());

        $this->actingAs($this->adminA)->get(route('dashboard'))->assertOk()->assertSee('Grace period ends');
        $this->actingAs($this->adminA)->post(route('customers.store'), [
            'name' => 'Grace Customer', 'phone' => '03005555555',
        ])->assertRedirect(route('customers.index'));
        $this->assertDatabaseHas('customers', ['name' => 'Grace Customer']);

        $this->tenantA->update(['subscription_ends_at' => now()->subDays(10)->toDateString()]);
        $this->assertSame('suspended', $this->tenantA->fresh()->lifecycleState());

        $this->actingAs($this->adminA)->get(route('dashboard'))->assertOk();
        $this->adminA->unsetRelation('tenant');
        $this->actingAs($this->adminA)->get(route('subscription.locked'))->assertOk()->assertSee('read-only', false);
        $this->actingAs($this->adminA)->post(route('customers.store'), [
            'name' => 'Blocked Customer', 'phone' => '03006666666',
        ])->assertRedirect(route('subscription.locked'));
        $this->assertDatabaseMissing('customers', ['name' => 'Blocked Customer']);
    }

    // ------------------------------------------------------------ storefront

    public function test_storefront_slug_isolates_designs_and_foreign_design_is_not_found(): void
    {
        $this->get(route('storefront.shop', ['tenantSlug' => 'shop-a']))
            ->assertOk()->assertSee('Alpha Suit')->assertDontSee('Beta Suit');

        $this->get(route('storefront.design', ['tenantSlug' => 'shop-a', 'slug' => 'beta-suit']))
            ->assertNotFound();

        $this->post(route('storefront.cart.add', ['tenantSlug' => 'shop-a']), [
            'design_id' => $this->designB->id, 'quantity' => 1,
        ])->assertNotFound();
        $this->assertSame([], session('cart_' . $this->tenantA->id, []));
    }

    public function test_guest_checkout_uses_database_price_and_tenant_delivery_fee(): void
    {
        \App\Models\ShopSetting::setValue('delivery_fee', '250', $this->branchA->id, 'storefront', 'text');

        // Tampered session cart: price 1 instead of the real Rs 5,000.
        $this->withSession([
            'cart_' . $this->tenantA->id => [[
                'id' => $this->designA->id, 'name' => 'Fake', 'price' => 1, 'quantity' => 2,
            ]],
        ])->post(route('storefront.checkout.process', ['tenantSlug' => 'shop-a']), [
            'name' => 'Guest Buyer', 'email' => 'guest@test.local', 'phone' => '03007777777',
            'address' => 'Street 1', 'city' => 'Lahore', 'payment_method' => 'cash',
        ])->assertRedirect();

        $order = Order::withoutGlobalScopes()->where('tenant_id', $this->tenantA->id)->latest('id')->first();
        $this->assertNotNull($order);
        // 2 x 5000 = 10000, tax 5% = 500, delivery 250 -> 10750
        $this->assertSame('10750.00', $order->total_amount);
        $this->assertSame('250.00', $order->delivery_fee);
        $this->assertSame($this->tenantA->id, $order->customer->tenant_id);
    }

    public function test_same_customer_email_can_register_at_two_shops(): void
    {
        foreach (['shop-a', 'shop-b'] as $slug) {
            $this->post(route('storefront.register', ['tenantSlug' => $slug]), [
                'name' => 'Shared Person', 'email' => 'shared@test.local',
                'phone' => '03008888888', 'password' => 'Password@123', 'password_confirmation' => 'Password@123',
            ])->assertRedirect(route('storefront.account', ['tenantSlug' => $slug]));
            $this->post(route('storefront.logout', ['tenantSlug' => $slug]));
        }

        $this->assertSame(2, Customer::withoutGlobalScopes()->where('email', 'shared@test.local')->count());
    }

    // ------------------------------------------------------------ live search

    public function test_live_search_endpoints_return_filtered_partials(): void
    {
        Customer::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'name' => 'Zebra Khan', 'phone' => '03009999999', 'is_active' => true]);
        $order = $this->makeOrder($this->customerA, $this->branchA, $this->tenantA, 'ORD-SEARCH-1', 5000);
        Payment::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'order_id' => $order->id, 'customer_id' => $this->customerA->id, 'amount' => 1500, 'payment_date' => now()->toDateString(), 'payment_method' => 'bank', 'transaction_id' => 'TXN-777', 'created_by' => $this->adminA->id]);
        Measurement::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'customer_id' => $this->customerA->id, 'name' => 'Wedding Fit', 'chest' => 40]);
        InventoryItem::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'name' => 'Zebra Fabric', 'sku' => 'ZF-1', 'category' => 'fabric', 'unit' => 'meters', 'quantity' => 10, 'min_stock_alert' => 2, 'cost_price' => 300, 'sale_price' => 500]);
        OnlineBooking::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'booking_code' => 'BK-ZEBRA', 'customer_name' => 'Zebra Khan', 'phone' => '03009999999', 'suit_type' => 'Sherwani', 'status' => 'pending']);

        $ajax = ['X-Requested-With' => 'XMLHttpRequest'];

        $this->actingAs($this->adminA)->get(route('customers.index', ['search' => 'Zebra']), $ajax)
            ->assertOk()->assertSee('Zebra Khan')->assertDontSee('Ali A');
        $this->actingAs($this->adminA)->get(route('orders.index', ['search' => 'ORD-SEARCH']), $ajax)
            ->assertOk()->assertSee('ORD-SEARCH-1');
        $this->actingAs($this->adminA)->get(route('measurements.index', ['search' => 'Wedding']), $ajax)
            ->assertOk()->assertSee('Wedding Fit');
        $this->actingAs($this->adminA)->get(route('payments.index', ['search' => 'TXN-777']), $ajax)
            ->assertOk()->assertSee('TXN-777');
        $this->actingAs($this->adminA)->get(route('inventory.index', ['search' => 'Zebra']), $ajax)
            ->assertOk()->assertSee('Zebra Fabric');
        $this->actingAs($this->adminA)->get(route('designs.index', ['search' => 'Alpha']), $ajax)
            ->assertOk()->assertSee('Alpha Suit')->assertDontSee('Beta Suit');
        $this->actingAs($this->adminA)->get(route('staff.index', ['search' => 'Tailor A']), $ajax)
            ->assertOk()->assertSee('Tailor A');
        $this->actingAs($this->adminA)->get(route('bookings.index', ['search' => 'BK-ZEBRA']), $ajax)
            ->assertOk()->assertSee('BK-ZEBRA');

        // Partial responses must not contain the full page layout.
        $this->actingAs($this->adminA)->get(route('customers.index', ['search' => 'Zebra']), $ajax)
            ->assertDontSee('data-live-search', false);
    }

    public function test_live_search_pagination_is_preserved(): void
    {
        for ($i = 1; $i <= 17; $i++) {
            Customer::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'name' => "Paged Customer {$i}", 'phone' => '030100000' . $i, 'is_active' => true]);
        }

        $response = $this->actingAs($this->adminA)->get(
            route('customers.index', ['search' => 'Paged Customer']),
            ['X-Requested-With' => 'XMLHttpRequest']
        )->assertOk();

        $response->assertSee('page=2', false);
        $this->actingAs($this->adminA)->get(
            route('customers.index', ['search' => 'Paged Customer', 'page' => 2]),
            ['X-Requested-With' => 'XMLHttpRequest']
        )->assertOk()->assertSee('Paged Customer');
    }

    // ------------------------------------------------------------ dashboard

    public function test_dashboard_shows_ledger_baqaya_month_sales_and_overdue_whatsapp(): void
    {
        $this->customerA->update(['opening_balance' => 3000]);
        $order = $this->makeOrder($this->customerA, $this->branchA, $this->tenantA, 'ORD-OVERDUE', 5000, [
            'status' => Order::STATUS_READY,
            'delivery_date' => now()->subDays(3)->toDateString(),
        ]);

        $response = $this->actingAs($this->adminA)->get(route('dashboard'))->assertOk();
        $response->assertSee('Rs 8,000'); // 3000 opening + 5000 order
        $response->assertSee('Rs 5,000'); // this month sales
        $response->assertSee('ORD-OVERDUE');
        $response->assertSee('wa.me/923001111111', false);
        $response->assertSee('salesChart', false);
        $response->assertSee('statusChart', false);
        $response->assertSee('agingChart', false);
    }

    // ------------------------------------------------------------ daily use

    public function test_measurement_copy_prefills_order_and_rejects_mismatched_measurement(): void
    {
        $measurement = Measurement::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id,
            'customer_id' => $this->customerA->id, 'name' => 'Copy Fit', 'chest' => 40,
            'style_options' => ['collar_style' => 'Ban'],
        ]);
        $other = Customer::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'name' => 'Other Customer', 'phone' => '03011111111', 'is_active' => true]);

        $this->actingAs($this->adminA)->get(route('orders.create', [
            'customer_id' => $this->customerA->id, 'measurement_id' => $measurement->id,
        ]))->assertOk()
            ->assertSee('Copied from measurement')
            ->assertSee('Copy Fit');

        $this->actingAs($this->adminA)->post(route('orders.store'), [
            'customer_id' => $other->id,
            'measurement_id' => $measurement->id,
            'order_date' => now()->toDateString(),
            'items' => [['design_id' => $this->designA->id, 'quantity' => 1, 'unit_price' => 5000]],
        ])->assertSessionHasErrors('measurement_id');
    }

    public function test_delivery_creates_commission_once_and_payout_can_be_paid_with_slip(): void
    {
        $order = $this->makeOrder($this->customerA, $this->branchA, $this->tenantA, 'ORD-COMM', 10000, [
            'tailor_id' => $this->tailorA->id,
        ]);
        $order->items()->create([
            'tenant_id' => $this->tenantA->id, 'design_id' => $this->designA->id,
            'design_name' => $this->designA->name, 'category' => 'Suit',
            'quantity' => 2, 'unit_price' => 5000, 'total' => 10000,
        ]);

        foreach ([Order::STATUS_CUTTING, Order::STATUS_STITCHING, Order::STATUS_QUALITY_CHECK, Order::STATUS_READY, Order::STATUS_DELIVERED] as $status) {
            $order->transitionTo($status);
        }

        $payout = StaffPayout::where('order_id', $order->id)->where('user_id', $this->tailorA->id)->first();
        $this->assertNotNull($payout);
        $this->assertSame(StaffPayout::STATUS_PENDING, $payout->status);
        $this->assertSame('1000.00', $payout->amount); // 10% of 10,000
        $this->assertSame(2, $payout->suits_completed);

        // Idempotent: running the service again creates nothing new.
        app(CommissionService::class)->applyForDeliveredOrder($order->fresh());
        $this->assertSame(1, StaffPayout::where('order_id', $order->id)->count());

        $this->actingAs($this->adminA)->post(route('staff.payouts.mark-paid', $payout))->assertRedirect();
        $this->assertSame(StaffPayout::STATUS_PAID, $payout->fresh()->status);
        $this->assertNotNull($payout->fresh()->paid_at);

        $this->actingAs($this->adminA)->get(route('staff.payouts.slip', $payout))
            ->assertOk()->assertSee('Tailor A')->assertSee('Rs 1,000');

        // Commission rate is editable per staff member.
        $this->actingAs($this->adminA)->post(route('staff.commission.update', $this->tailorA), ['commission_rate' => 12.5])
            ->assertRedirect();
        $this->assertSame(12.5, (float) $this->tailorA->fresh()->commission_rate);
    }

    public function test_cash_closing_math_duplicate_guard_and_branch_scope(): void
    {
        $order = $this->makeOrder($this->customerA, $this->branchA, $this->tenantA, 'ORD-CASH', 5000);
        Payment::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'order_id' => $order->id, 'customer_id' => $this->customerA->id, 'amount' => 5000, 'payment_date' => now()->toDateString(), 'payment_method' => 'cash', 'created_by' => $this->adminA->id]);
        Expense::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'category' => 'supplies', 'title' => 'Thread', 'amount' => 1000, 'expense_date' => now()->toDateString(), 'payment_method' => 'cash', 'created_by' => $this->adminA->id]);

        $payload = [
            'branch_id' => $this->branchA->id,
            'closing_date' => now()->toDateString(),
            'opening_cash' => 500,
            'actual_cash' => 4400,
        ];

        $this->actingAs($this->adminA)->post(route('expenses.cash-closing'), $payload)->assertRedirect();

        $closing = CashClosing::where('branch_id', $this->branchA->id)->first();
        $this->assertSame('4500.00', $closing->expected_closing); // 500 + 5000 - 1000
        $this->assertSame('-100.00', $closing->difference);

        $this->actingAs($this->adminA)->post(route('expenses.cash-closing'), $payload)
            ->assertSessionHas('error');
        $this->assertSame(1, CashClosing::where('branch_id', $this->branchA->id)->count());

        // Another branch of the same tenant can close the same day.
        $branchA2 = Branch::create(['tenant_id' => $this->tenantA->id, 'name' => 'A Second', 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs']);
        $payload['branch_id'] = $branchA2->id;
        $payload['actual_cash'] = 500;
        $this->actingAs($this->adminA)->post(route('expenses.cash-closing'), $payload)->assertRedirect();
        $this->assertSame(1, CashClosing::where('branch_id', $branchA2->id)->count());

        // A foreign tenant branch is refused.
        $payload['branch_id'] = $this->branchB->id;
        $this->actingAs($this->adminA)->post(route('expenses.cash-closing'), $payload)->assertForbidden();
    }

    public function test_opening_balance_is_admin_only_and_flows_into_ledger_and_outstanding(): void
    {
        $this->actingAs($this->adminA)->post(route('customers.store'), [
            'name' => 'Opening Customer', 'phone' => '03012222222', 'opening_balance' => 3000,
        ])->assertRedirect(route('customers.index'));

        $customer = Customer::where('name', 'Opening Customer')->first();
        $this->assertSame(3000, (int) $customer->opening_balance);
        $this->assertSame('3000.00', app(CustomerLedgerService::class)->balance($customer));

        $this->actingAs($this->adminA)->get(route('customers.ledger', $customer))
            ->assertOk()->assertSee('Opening Balance')->assertSee('Rs 3,000');

        $this->actingAs($this->adminA)->get(route('reports.outstanding'))
            ->assertOk()->assertSee('Opening Customer')->assertSee('Rs 3,000');

        // Non-admin staff cannot set or change an opening balance.
        $managerA = User::factory()->create(['email' => 'managera@test.local', 'role' => 'manager', 'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id]);
        $this->actingAs($managerA)->post(route('customers.store'), [
            'name' => 'Sneaky Customer', 'phone' => '03013333333', 'opening_balance' => 9999,
        ])->assertSessionHasErrors('opening_balance');
        $this->assertDatabaseMissing('customers', ['name' => 'Sneaky Customer']);

        $this->actingAs($managerA)->put(route('customers.update', $customer), [
            'name' => 'Opening Customer', 'phone' => '03012222222', 'opening_balance' => 1,
        ])->assertSessionHasErrors('opening_balance');
        $this->assertSame(3000, (int) $customer->fresh()->opening_balance);
    }

    public function test_subscribe_stores_tenant_scoped_subscriber_with_admin_list_and_export(): void
    {
        $this->post(route('storefront.subscribe', ['tenantSlug' => 'shop-a']), ['email' => 'Fan@Test.local'])
            ->assertRedirect();

        $subscriber = NewsletterSubscriber::withoutGlobalScopes()->where('email', 'fan@test.local')->first();
        $this->assertNotNull($subscriber);
        $this->assertSame($this->tenantA->id, $subscriber->tenant_id);

        $this->actingAs($this->adminA)->get(route('subscribers.index'))
            ->assertOk()->assertSee('fan@test.local');
        $this->actingAs($this->adminB)->get(route('subscribers.index'))
            ->assertOk()->assertDontSee('fan@test.local');

        $csv = $this->actingAs($this->adminA)->get(route('subscribers.export'))->assertOk();
        $this->assertStringContainsString('fan@test.local', $csv->streamedContent());
    }

    // ------------------------------------------------------------ reports

    public function test_report_totals_match_ledger_and_csv_exports(): void
    {
        $this->customerA->update(['opening_balance' => 3000]);
        $order = $this->makeOrder($this->customerA, $this->branchA, $this->tenantA, 'ORD-REP', 5000);
        Payment::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'order_id' => $order->id, 'customer_id' => $this->customerA->id, 'amount' => 2000, 'payment_date' => now()->toDateString(), 'payment_method' => 'cash', 'created_by' => $this->adminA->id]);
        $order->syncPaymentTotals();

        $ledger = app(CustomerLedgerService::class);
        $this->assertSame('6000.00', $ledger->totals($this->tenantA->id)['outstanding']); // 3000 + 5000 - 2000

        $this->actingAs($this->adminA)->get(route('reports.outstanding'))
            ->assertOk()->assertSee('Rs 6,000');
        $outCsv = $this->actingAs($this->adminA)->get(route('reports.outstanding.export'))->assertOk();
        $this->assertStringContainsString('6000.00', $outCsv->streamedContent());

        $this->actingAs($this->adminA)->get(route('reports.sales'))
            ->assertOk()->assertSee('Rs 5,000');
        $salesCsv = $this->actingAs($this->adminA)->get(route('reports.sales.export'))->assertOk();
        $this->assertStringContainsString('ORD-REP', $salesCsv->streamedContent());
        $this->assertStringContainsString('5000.00', $salesCsv->streamedContent());

        $payCsv = $this->actingAs($this->adminA)->get(route('reports.payments.export'))->assertOk();
        $this->assertStringContainsString('2000.00', $payCsv->streamedContent());

        // Branch filter excludes other-branch data.
        $this->actingAs($this->adminA)->get(route('reports.sales', ['branch_id' => $this->branchB->id]))
            ->assertForbidden();
    }

    public function test_staff_and_inventory_reports(): void
    {
        $order = $this->makeOrder($this->customerA, $this->branchA, $this->tenantA, 'ORD-STAFFREP', 10000, [
            'tailor_id' => $this->tailorA->id,
            'status' => Order::STATUS_DELIVERED,
            'delivered_date' => now()->toDateString(),
        ]);
        $order->items()->create([
            'tenant_id' => $this->tenantA->id, 'design_id' => $this->designA->id,
            'design_name' => $this->designA->name, 'category' => 'Suit',
            'quantity' => 3, 'unit_price' => 5000, 'total' => 15000,
        ]);
        StaffPayout::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id,
            'user_id' => $this->tailorA->id, 'order_id' => $order->id,
            'payout_type' => 'commission', 'status' => StaffPayout::STATUS_PENDING,
            'suits_completed' => 3, 'amount' => 1000, 'commission_rate' => 10,
            'commission_base' => 10000, 'payout_date' => now()->toDateString(),
        ]);
        InventoryItem::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'name' => 'Valuation Fabric', 'category' => 'fabric', 'unit' => 'meters', 'quantity' => 20, 'min_stock_alert' => 25, 'cost_price' => 300, 'sale_price' => 500]);

        $this->actingAs($this->adminA)->get(route('reports.staff'))
            ->assertOk()->assertSee('Tailor A')->assertSee('Rs 1,000');

        $this->actingAs($this->adminA)->get(route('reports.inventory'))
            ->assertOk()->assertSee('Valuation Fabric')->assertSee('Rs 6,000')->assertSee('Rs 10,000');

        $invCsv = $this->actingAs($this->adminA)->get(route('reports.inventory.export'))->assertOk();
        $this->assertStringContainsString('6000.00', $invCsv->streamedContent());
    }

    // ------------------------------------------------------------ shop settings

    public function test_shop_settings_are_tenant_scoped_and_delivery_fee_reaches_checkout(): void
    {
        $this->actingAs($this->adminA)->post(route('settings.shop.update'), [
            'branch_id' => $this->branchB->id,
            'branch_name' => 'Hacked Branch',
        ])->assertNotFound();
        $this->assertSame('B Main', $this->branchB->fresh()->name);

        $this->actingAs($this->adminA)->post(route('settings.shop.update'), [
            'branch_id' => $this->branchA->id,
            'branch_name' => 'A Main',
            'delivery_fee' => 400,
            'brand_name' => 'Alpha Tailors',
        ])->assertRedirect();

        $this->assertSame('Alpha Tailors', SiteSetting::getValue('brand_name', null, $this->tenantA->id));
        $this->assertSame('400.00', (string) \App\Models\ShopSetting::getValue('delivery_fee', null, $this->branchA->id));

        $this->withSession([
            'cart_' . $this->tenantA->id => [['id' => $this->designA->id, 'quantity' => 1]],
        ])->get(route('storefront.checkout', ['tenantSlug' => 'shop-a']))
            ->assertOk()->assertSee('Rs 400');
    }
}
