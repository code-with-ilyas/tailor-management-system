<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Design;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\StripeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase1SecurityMoneyTest extends TestCase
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
    private Customer $customerB;
    private Design $designA;
    private Order $orderA;
    private Order $orderB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::create(['name' => 'Shop A', 'owner_name' => 'Owner A', 'email' => 'a@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime']);
        $this->tenantB = Tenant::create(['name' => 'Shop B', 'owner_name' => 'Owner B', 'email' => 'b@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime']);
        $this->branchA = Branch::create(['tenant_id' => $this->tenantA->id, 'name' => 'A Main', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs.']);
        $this->branchB = Branch::create(['tenant_id' => $this->tenantB->id, 'name' => 'B Main', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs.']);

        $this->master = User::factory()->masterAdmin()->create(['email' => 'master@test.local']);
        $this->adminA = User::factory()->create(['email' => 'admina@test.local', 'role' => 'admin', 'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id]);
        $this->adminB = User::factory()->create(['email' => 'adminb@test.local', 'role' => 'admin', 'tenant_id' => $this->tenantB->id, 'branch_id' => $this->branchB->id]);
        $this->tailorA = User::factory()->create(['email' => 'tailora@test.local', 'role' => 'tailor', 'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id]);

        $this->customerA = Customer::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'name' => 'Ali A', 'email' => 'ali@test.local', 'phone' => '03001111111', 'is_active' => true]);
        $this->customerB = Customer::create(['tenant_id' => $this->tenantB->id, 'branch_id' => $this->branchB->id, 'name' => 'Bilal B', 'email' => 'bilal@test.local', 'phone' => '03002222222', 'is_active' => true]);
        $this->designA = Design::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'name' => 'Classic Suit', 'slug' => 'classic-suit', 'category' => 'Suit', 'gender' => 'Male', 'price' => 5000, 'is_active' => true]);

        $this->orderA = $this->makeOrder($this->customerA, $this->branchA, $this->tenantA, 'ORD-00001', 5000);
        $this->orderB = $this->makeOrder($this->customerB, $this->branchB, $this->tenantB, 'ORD-00002', 7000);
    }

    private function makeOrder(Customer $customer, Branch $branch, Tenant $tenant, string $number, float $total): Order
    {
        return Order::create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id,
            'order_number' => $number, 'customer_id' => $customer->id,
            'order_date' => now()->toDateString(), 'status' => 'pending',
            'subtotal' => $total, 'total_amount' => $total,
            'paid_amount' => 0, 'remaining_amount' => $total,
        ]);
    }

    public function test_real_session_login_reaches_dashboard(): void
    {
        // Regression: the User tenant scope must not recurse through the
        // session auth provider (actingAs() alone would not catch it).
        $this->adminA->update(['password' => Hash::make('Admin@12345')]);

        $this->post('/login', ['email' => 'admina@test.local', 'password' => 'Admin@12345'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('orders.index'))->assertOk();
    }

    // ---------- Stripe forgery ----------

    public function test_stripe_success_url_without_verification_does_not_pay(): void
    {
        $this->get(route('stripe.success', $this->orderA->id))->assertRedirect();

        $this->orderA->refresh();
        $this->assertEquals('0.00', $this->orderA->paid_amount);
        $this->assertEquals(0, Payment::withoutGlobalScopes()->count());
    }

    public function test_stripe_success_with_forged_session_id_does_not_pay(): void
    {
        config(['services.stripe.secret' => 'sk_test_fake']);
        $this->app->instance(StripeGateway::class, new class extends StripeGateway {
            public function retrieveSession(string $sessionId): \Stripe\Checkout\Session
            {
                return \Stripe\Checkout\Session::constructFrom([
                    'id' => $sessionId, 'payment_status' => 'unpaid',
                    'amount_total' => 500000, 'payment_intent' => 'pi_fake',
                    'metadata' => ['order_id' => '999', 'amount_paisa' => '500000'],
                ]);
            }
        });

        $this->get(route('stripe.success', $this->orderA->id) . '?session_id=cs_fake')->assertRedirect();

        $this->assertEquals('0.00', $this->orderA->fresh()->paid_amount);
        $this->assertEquals(0, Payment::withoutGlobalScopes()->count());
    }

    public function test_verified_stripe_payment_applies_once_only(): void
    {
        config(['services.stripe.secret' => 'sk_test_fake']);
        $orderId = $this->orderA->id;
        $this->app->instance(StripeGateway::class, new class($orderId) extends StripeGateway {
            public function __construct(private int $orderId) {}
            public function retrieveSession(string $sessionId): \Stripe\Checkout\Session
            {
                return \Stripe\Checkout\Session::constructFrom([
                    'id' => $sessionId, 'payment_status' => 'paid',
                    'amount_total' => 500000, 'payment_intent' => 'pi_real_1',
                    'metadata' => ['order_id' => (string) $this->orderId, 'amount_paisa' => '500000'],
                ]);
            }
        });

        $this->get(route('stripe.success', $orderId) . '?session_id=cs_real')->assertRedirect();
        $this->get(route('stripe.success', $orderId) . '?session_id=cs_real')->assertRedirect();

        $order = $this->orderA->fresh();
        $this->assertEquals('5000.00', $order->paid_amount);
        $this->assertEquals('0.00', $order->remaining_amount);
        $this->assertEquals(1, Payment::withoutGlobalScopes()->where('transaction_id', 'pi_real_1')->count());
    }

    public function test_stripe_webhook_rejects_bad_signature(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        $this->postJson(route('stripe.webhook'), ['type' => 'checkout.session.completed'])
            ->assertStatus(400);
        $this->assertEquals(0, Payment::withoutGlobalScopes()->count());
    }

    // ---------- Role escalation ----------

    public function test_tenant_admin_cannot_create_master_admin(): void
    {
        $this->actingAs($this->adminA)->post(route('users.store'), [
            'name' => 'Evil', 'email' => 'evil@test.local', 'role' => 'master_admin',
            'branch_id' => $this->branchA->id,
            'password' => 'Password@123', 'password_confirmation' => 'Password@123',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'evil@test.local']);
    }

    public function test_tenant_admin_cannot_edit_master_admin(): void
    {
        $this->actingAs($this->adminA)->get(route('users.edit', $this->master))->assertNotFound();
        $this->actingAs($this->adminA)->delete(route('users.destroy', $this->master))->assertNotFound();
    }

    public function test_last_master_admin_cannot_be_deleted_or_demoted(): void
    {
        $this->actingAs($this->master)->delete(route('users.destroy', $this->master))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->master->id, 'role' => 'master_admin']);
    }

    public function test_tailor_cannot_access_payments_or_reports(): void
    {
        $this->actingAs($this->tailorA)->get(route('payments.index'))->assertForbidden();
        $this->actingAs($this->tailorA)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($this->tailorA)->get(route('expenses.index'))->assertForbidden();
    }

    public function test_tailor_cannot_delete_payment_but_admin_can(): void
    {
        $payment = Payment::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id,
            'order_id' => $this->orderA->id, 'customer_id' => $this->customerA->id,
            'amount' => 1000, 'payment_date' => now()->toDateString(), 'payment_method' => 'cash',
        ]);
        $this->orderA->syncPaymentTotals();

        $this->actingAs($this->tailorA)->delete(route('payments.destroy', $payment))->assertForbidden();
        $this->assertDatabaseHas('payments', ['id' => $payment->id]);

        $this->actingAs($this->adminA)->delete(route('payments.destroy', $payment))->assertRedirect();
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
        $this->assertEquals('5000.00', $this->orderA->fresh()->remaining_amount);
    }

    // ---------- Tenant isolation ----------

    public function test_cross_tenant_order_customer_and_invoice_are_404(): void
    {
        $this->actingAs($this->adminA)->get(route('orders.show', $this->orderB))->assertNotFound();
        $this->actingAs($this->adminA)->get(route('customers.show', $this->customerB))->assertNotFound();
        $this->actingAs($this->adminA)->get(route('invoices.a4', $this->orderB))->assertNotFound();
        $this->actingAs($this->adminB)->get(route('orders.show', $this->orderA))->assertNotFound();
    }

    public function test_order_list_only_shows_own_tenant(): void
    {
        $response = $this->actingAs($this->adminA)->get(route('orders.index'));
        $response->assertOk();
        $response->assertSee('ORD-00001');
        $response->assertDontSee('ORD-00002');
    }

    public function test_reports_only_include_own_tenant(): void
    {
        $response = $this->actingAs($this->adminA)->get(route('reports.sales'));
        $response->assertOk();
        $response->assertSee('ORD-00001');
        $response->assertDontSee('ORD-00002');
    }

    public function test_suspended_tenant_is_blocked(): void
    {
        $this->tenantA->update(['status' => 'suspended']);
        $this->actingAs($this->adminA)->get(route('dashboard'))->assertOk();
        $this->actingAs($this->adminA)->get(route('subscription.locked'))->assertOk();
        $this->actingAs($this->adminA)->post(route('customers.store'), [
            'name' => 'Blocked Customer',
            'phone' => '03000000000',
        ])->assertRedirect(route('subscription.locked'));
        $this->assertDatabaseMissing('customers', ['name' => 'Blocked Customer']);
    }

    // ---------- Money integrity ----------

    public function test_order_advance_creates_payment_and_ledger_agrees(): void
    {
        $response = $this->actingAs($this->adminA)->post(route('orders.store'), [
            'customer_id' => $this->customerA->id,
            'order_date' => now()->toDateString(),
            'items' => [['design_id' => $this->designA->id, 'quantity' => 2, 'unit_price' => 5000]],
            'discount' => 1000, 'tax' => 500, 'paid_amount' => 4000, 'payment_method' => 'cash',
        ]);

        $order = Order::withoutGlobalScopes()->where('customer_id', $this->customerA->id)->latest('id')->first();
        $response->assertRedirect(route('orders.show', $order));

        $this->assertEquals('9500.00', $order->total_amount);
        $this->assertEquals('4000.00', $order->paid_amount);
        $this->assertEquals('5500.00', $order->remaining_amount);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'amount' => '4000.00', 'payment_type' => 'advance']);

        // Ledger closing == sum of remaining across the customer's orders.
        $ledger = $this->actingAs($this->adminA)->get(route('customers.ledger', $this->customerA));
        $ledger->assertOk();
        $expected = Order::withoutGlobalScopes()->where('customer_id', $this->customerA->id)
            ->where('status', '!=', 'cancelled')->sum('remaining_amount');
        $ledger->assertViewHas('closingBalance', fn ($v) => abs($v - $expected) < 0.01);
    }

    public function test_negative_discount_and_excess_discount_rejected(): void
    {
        $this->actingAs($this->adminA)->post(route('orders.store'), [
            'customer_id' => $this->customerA->id, 'order_date' => now()->toDateString(),
            'items' => [['design_id' => $this->designA->id, 'quantity' => 1, 'unit_price' => 5000]],
            'discount' => -100,
        ])->assertSessionHasErrors('discount');

        $this->actingAs($this->adminA)->post(route('orders.store'), [
            'customer_id' => $this->customerA->id, 'order_date' => now()->toDateString(),
            'items' => [['design_id' => $this->designA->id, 'quantity' => 1, 'unit_price' => 5000]],
            'discount' => 999999,
        ])->assertSessionHasErrors('discount');
    }

    public function test_overpayment_becomes_advance_never_negative_remaining(): void
    {
        $this->actingAs($this->adminA)->post(route('payments.store'), [
            'order_id' => $this->orderA->id, 'amount' => 6500,
            'payment_date' => now()->toDateString(), 'payment_method' => 'cash',
        ])->assertRedirect();

        $order = $this->orderA->fresh();
        $this->assertEquals('6500.00', $order->paid_amount);
        $this->assertEquals('0.00', $order->remaining_amount);
        $this->assertEquals('1500.00', $order->advance_amount);
    }

    public function test_invoice_figures_match_order_after_partial_payment(): void
    {
        Payment::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id,
            'order_id' => $this->orderA->id, 'customer_id' => $this->customerA->id,
            'amount' => 2000, 'payment_date' => now()->toDateString(), 'payment_method' => 'cash',
        ]);
        $this->orderA->syncPaymentTotals();

        $response = $this->actingAs($this->adminA)->get(route('invoices.a4', $this->orderA));
        $response->assertOk();
        $response->assertSee('3,000'); // remaining 5000 - 2000 formatted in invoice
    }

    // ---------- Status transitions ----------

    public function test_illegal_status_jump_rejected_and_legal_flow_logs(): void
    {
        $this->actingAs($this->adminA)->post(route('orders.update-status', $this->orderA), [
            'status' => 'delivered',
        ])->assertSessionHasErrors('status');
        $this->assertEquals('pending', $this->orderA->fresh()->status);

        $this->actingAs($this->adminA)->post(route('tracking.assign', $this->orderA), [
            'status' => 'hacked_status',
        ])->assertSessionHasErrors('status');

        foreach (['confirmed', 'cutting', 'stitching', 'quality_check', 'ready', 'delivered'] as $status) {
            $this->actingAs($this->adminA)->post(route('orders.update-status', $this->orderA), [
                'status' => $status,
            ])->assertSessionHasNoErrors();
        }

        $order = $this->orderA->fresh();
        $this->assertEquals('delivered', $order->status);
        $this->assertNotNull($order->ready_date);
        $this->assertNotNull($order->delivered_date);
        $this->assertEquals(6, $order->statusLogs()->count());

        $this->actingAs($this->adminA)->post(route('orders.update-status', $order), [
            'status' => 'pending',
        ])->assertSessionHasErrors('status');
    }

    // ---------- Guest checkout & design slug ----------

    public function test_guest_checkout_does_not_overwrite_registered_customer(): void
    {
        $registered = Customer::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id,
            'name' => 'Real Name', 'email' => 'real@test.local', 'phone' => '03009999999',
            'password' => Hash::make('Secret@123'), 'is_active' => true,
        ]);

        session(['cart' => [$this->designA->id => ['id' => $this->designA->id, 'name' => 'Classic Suit', 'price' => 5000, 'quantity' => 1, 'image' => null]]]);

        $this->post(route('ecommerce.checkout.process'), [
            'name' => 'Attacker Name', 'email' => 'real@test.local', 'phone' => '03000000000',
            'payment_method' => 'cash',
        ])->assertSessionHasErrors('email');

        $registered->refresh();
        $this->assertEquals('Real Name', $registered->name);
        $this->assertEquals('03009999999', $registered->phone);
    }

    public function test_guest_checkout_creates_order_with_snapshot(): void
    {
        session(['cart' => [$this->designA->id => ['id' => $this->designA->id, 'name' => 'Classic Suit', 'price' => 5000, 'quantity' => 1, 'image' => null]]]);

        $this->post(route('ecommerce.checkout.process'), [
            'name' => 'Guest Person', 'email' => 'guest@test.local', 'phone' => '03005555555',
            'payment_method' => 'cash',
        ])->assertRedirect();

        $order = Order::withoutGlobalScopes()->where('guest_email', 'guest@test.local')->first();
        $this->assertNotNull($order);
        $this->assertEquals('Guest Person', $order->guest_name);
        $this->assertEquals('5250.00', $order->total_amount); // 5000 + 5% tax
        $this->assertEquals($this->tenantA->id, $order->tenant_id);
    }

    public function test_duplicate_design_name_is_validation_error_not_500(): void
    {
        $this->actingAs($this->adminA)->post(route('designs.store'), [
            'name' => 'Classic Suit', 'category' => 'Suit', 'gender' => 'Male', 'price' => 6000,
        ])->assertSessionHasErrors('name');

        $this->assertEquals(1, Design::withoutGlobalScopes()->where('name', 'Classic Suit')->count());
    }

    public function test_customer_can_register_login_and_open_account(): void
    {
        $this->post(route('ecommerce.register'), [
            'name' => 'New Customer', 'email' => 'new@test.local', 'phone' => '03007777777',
            'password' => 'Customer@123', 'password_confirmation' => 'Customer@123',
        ])->assertRedirect(route('storefront.account', ['tenantSlug' => $this->tenantA->slug]));

        $this->assertAuthenticated('customer');
        $this->get(route('ecommerce.profile'))->assertOk();
        $this->get(route('ecommerce.measurements'))->assertOk();
    }

    public function test_report_sales_includes_last_day_orders(): void
    {
        $order = $this->makeOrder($this->customerA, $this->branchA, $this->tenantA, 'ORD-00099', 1000);
        $order->forceFill(['created_at' => now()->endOfMonth()->setTime(23, 59)])->saveQuietly();

        $response = $this->actingAs($this->adminA)->get(route('reports.sales', [
            'start_date' => now()->startOfMonth()->format('Y-m-d'),
            'end_date' => now()->endOfMonth()->format('Y-m-d'),
        ]));
        $response->assertOk();
        $response->assertSee('ORD-00099');
    }
}
