<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Design;
use App\Models\InventoryItem;
use App\Models\Measurement;
use App\Models\NotificationLog;
use App\Models\OnlineBooking;
use App\Models\Order;
use App\Models\Plan;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BackupService;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class Phase2WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;
    private User $master;
    private User $admin;
    private Customer $customer;
    private Design $design;
    private InventoryItem $fabric;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Shop A', 'owner_name' => 'Owner A', 'email' => 'a@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime']);
        $this->branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'A Main', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs.']);
        $this->master = User::factory()->masterAdmin()->create(['email' => 'master@test.local']);
        $this->admin = User::factory()->create(['email' => 'admina@test.local', 'role' => 'admin', 'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);
        $this->customer = Customer::create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Ali A', 'email' => 'ali@test.local', 'phone' => '03001111111', 'whatsapp_number' => '03001111111', 'is_active' => true]);
        $this->design = Design::create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Shalwar Kameez Classic', 'slug' => 'sk-classic', 'category' => 'Shalwar Kameez', 'gender' => 'Male', 'price' => 4500, 'is_active' => true]);
        $this->fabric = InventoryItem::create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Cotton Fabric', 'category' => 'fabric', 'unit' => 'meters', 'quantity' => 20, 'min_stock_alert' => 5, 'cost_price' => 300, 'sale_price' => 0]);
    }

    private function makeOrder(float $total = 4500, string $number = 'ORD-00001'): Order
    {
        return Order::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'order_number' => $number, 'customer_id' => $this->customer->id,
            'order_date' => now()->toDateString(), 'status' => Order::STATUS_PENDING,
            'subtotal' => $total, 'total_amount' => $total, 'paid_amount' => 0,
            'remaining_amount' => $total, 'created_by' => $this->admin->id,
        ]);
    }

    // ------------------------------------------------------------ notifications

    public function test_whatsapp_ready_message_is_queued_with_link_not_faked_sent(): void
    {
        Mail::fake();
        $order = $this->makeOrder();
        $order->transitionTo(Order::STATUS_CUTTING);
        $order->transitionTo(Order::STATUS_STITCHING);
        $order->transitionTo(Order::STATUS_QUALITY_CHECK);
        $order->transitionTo(Order::STATUS_READY);

        $log = NotificationLog::where('order_id', $order->id)->where('event_type', 'order_ready')->where('channel', 'whatsapp')->first();
        $this->assertNotNull($log);
        $this->assertSame('queued', $log->status); // honest: not sent until staff/API sends
        $this->assertStringContainsString('wa.me/923001111111', $log->action_url);
        $this->assertStringContainsString('READY', $log->message);
        $this->assertStringContainsString('4,500', $log->message);

        // Staff mark sent -> sent + timestamp
        $this->actingAs($this->admin)->post(route('notifications.mark-sent', $log))->assertRedirect();
        $this->assertSame('sent', $log->fresh()->status);
        $this->assertNotNull($log->fresh()->sent_at);

        // Email went through the mailer
        $emailLog = NotificationLog::where('order_id', $order->id)->where('channel', 'email')->first();
        $this->assertSame('sent', $emailLog->status);
    }

    public function test_payment_received_notification_and_phone_normalization(): void
    {
        Mail::fake();
        $this->assertSame('923001111111', NotificationService::normalizePhone('0300 1111111'));
        $this->assertSame('923001111111', NotificationService::normalizePhone('+92 300 1111111'));
        $this->assertNull(NotificationService::normalizePhone('123'));

        $order = $this->makeOrder();
        $this->actingAs($this->admin)->post(route('payments.store'), [
            'order_id' => $order->id, 'amount' => 2000, 'payment_date' => now()->toDateString(), 'payment_method' => 'cash',
        ])->assertRedirect();

        $log = NotificationLog::where('event_type', 'payment_received')->where('channel', 'whatsapp')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('2,000', $log->message);
        $this->assertStringContainsString('2,500', $log->message); // remaining
    }

    // ------------------------------------------------------------ stock

    public function test_stock_consumes_at_cutting_blocks_shortage_and_returns_on_cancel(): void
    {
        $order = $this->makeOrder();
        $order->items()->create([
            'tenant_id' => $this->tenant->id, 'design_id' => $this->design->id,
            'design_name' => $this->design->name, 'category' => 'Shalwar Kameez',
            'quantity' => 2, 'unit_price' => 4500, 'total' => 9000,
            'inventory_item_id' => $this->fabric->id, 'fabric_quantity' => 2.5,
        ]);

        $order->transitionTo(Order::STATUS_CUTTING);
        $this->assertEquals(15.0, (float) $this->fabric->fresh()->quantity); // 20 - 5
        $this->assertNotNull($order->fresh()->stock_consumed_at);
        $this->assertSame(1, StockTransaction::where('order_id', $order->id)->where('type', 'out')->count());

        // Idempotent: cutting again does not double-deduct
        $order->transitionTo(Order::STATUS_STITCHING);
        $order->transitionTo(Order::STATUS_CUTTING);
        $this->assertEquals(15.0, (float) $this->fabric->fresh()->quantity);

        // Cancel returns fabric
        $order->transitionTo(Order::STATUS_CANCELLED);
        $this->assertEquals(20.0, (float) $this->fabric->fresh()->quantity);
        $this->assertNull($order->fresh()->stock_consumed_at);

        // Shortage blocks cutting
        $order2 = $this->makeOrder(4500, 'ORD-00002');
        $order2->items()->create([
            'tenant_id' => $this->tenant->id, 'design_id' => $this->design->id,
            'design_name' => $this->design->name, 'category' => 'Shalwar Kameez',
            'quantity' => 10, 'unit_price' => 4500, 'total' => 45000,
            'inventory_item_id' => $this->fabric->id, 'fabric_quantity' => 3, // needs 30 > 20
        ]);
        try {
            $order2->transitionTo(Order::STATUS_CUTTING);
            $this->fail('Expected ValidationException for insufficient stock');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertStringContainsString('Insufficient stock', $e->errors()['stock'][0]);
        }
        $this->assertSame(Order::STATUS_PENDING, $order2->fresh()->status);
        $this->assertEquals(20.0, (float) $this->fabric->fresh()->quantity);
    }

    public function test_stock_in_purchase_updates_supplier_balance(): void
    {
        $supplier = Supplier::create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Fabric House', 'balance' => 0, 'is_active' => true]);

        $this->actingAs($this->admin)->post(route('inventory.adjust', $this->fabric), [
            'type' => 'in', 'quantity' => 10, 'unit_cost' => 320, 'supplier_id' => $supplier->id,
        ])->assertRedirect();

        $this->assertEquals(30.0, (float) $this->fabric->fresh()->quantity);
        $this->assertEquals(3200.0, (float) $supplier->fresh()->balance);
    }

    // ------------------------------------------------------------ bookings

    public function test_booking_conversion_uses_suit_type_design_price_and_measurement(): void
    {
        Mail::fake();
        Design::create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Royal Sherwani', 'slug' => 'royal-sherwani', 'category' => 'Sherwani', 'gender' => 'Male', 'price' => 18000, 'is_active' => true]);

        $booking = OnlineBooking::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'booking_code' => 'BK-00001', 'customer_name' => 'New Guy', 'phone' => '03219999999',
            'suit_type' => 'Sherwani', 'measurements' => ['chest' => 40, 'waist' => 34, 'bad' => 'abc'],
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)->post(route('bookings.confirm', $booking))->assertRedirect();
        $this->assertSame('confirmed', $booking->fresh()->status);

        $this->actingAs($this->admin)->post(route('bookings.approve', $booking), ['quantity' => 1])->assertRedirect();
        $booking->refresh();
        $this->assertSame('converted', $booking->status);
        $order = $booking->convertedOrder;
        $this->assertNotNull($order);
        $this->assertEquals(18000.0, (float) $order->total_amount); // Sherwani price, not first design
        $this->assertNotNull($order->measurement_id);
        $this->assertEquals(40.0, (float) $order->measurement->chest);

        $log = NotificationLog::where('booking_id', $booking->id)->where('event_type', 'booking_confirmed')->first();
        $this->assertNotNull($log);
        $this->assertSame('queued', $log->status);
    }

    // ------------------------------------------------------------ tracking

    public function test_public_tracking_by_tracking_id_only(): void
    {
        $order = $this->makeOrder();
        $this->assertNotEmpty($order->tracking_code);

        // Order number alone no longer works (no phone, no number lookup)
        $this->post(route('ecommerce.track-order.submit'), [
            'tracking_code' => 'ORD-00001',
        ])->assertSessionHas('error');
        $this->get(route('ecommerce.track-order'))->assertOk()->assertDontSee('Remaining Due');

        // Wrong tracking ID -> generic not found, no order data leaked
        $this->post(route('ecommerce.track-order.submit'), [
            'tracking_code' => 'TRK-XXXX9999',
        ])->assertSessionHas('error');

        // Correct tracking ID (no phone needed) -> details shown
        $this->post(route('ecommerce.track-order.submit'), [
            'tracking_code' => $order->tracking_code,
        ])->assertOk()->assertSee('ORD-00001')->assertSee('Remaining Due');

        // Lowercase without prefix also works
        $this->post(route('ecommerce.track-order.submit'), [
            'tracking_code' => strtolower(str_replace('TRK-', '', $order->tracking_code)),
        ])->assertOk()->assertSee('ORD-00001');
    }

    // ------------------------------------------------------------ plans

    public function test_plan_limits_are_enforced(): void
    {
        $starter = Plan::where('slug', 'starter')->firstOrFail();
        $this->tenant->update(['plan_id' => $starter->id, 'shop_mode' => 'multiple']);

        // Ecommerce feature off on Starter -> public shop blocked (as guest, checked first)
        $this->get(route('ecommerce.home'))->assertStatus(403);

        // Branch limit 1 (one exists)
        $this->actingAs($this->master)->post(route('branches.store'), [
            'name' => 'Second Branch', 'currency' => 'PKR', 'currency_symbol' => 'Rs.', 'tenant_id' => $this->tenant->id,
        ])->assertSessionHas('error');
        $this->assertSame(1, Branch::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->count());

        // Advanced reports off
        $this->actingAs($this->admin)->get(route('reports.sales.export'))->assertRedirect(route('dashboard'));

        // User limit 3 (admin + master? tenant users: admin only here; add 2 more then block)
        User::factory()->create(['email' => 'u2@test.local', 'role' => 'tailor', 'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);
        User::factory()->create(['email' => 'u3@test.local', 'role' => 'tailor', 'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);
        $this->actingAs($this->admin)->post(route('users.store'), [
            'name' => 'Fourth', 'email' => 'u4@test.local', 'password' => 'password123',
            'password_confirmation' => 'password123', 'role' => 'tailor', 'branch_id' => $this->branch->id,
        ])->assertSessionHas('error');
        $this->assertDatabaseMissing('users', ['email' => 'u4@test.local']);

        // Monthly order limit
        $starter->update(['monthly_order_limit' => 1]);
        $this->makeOrder();
        $this->actingAs($this->admin)->post(route('orders.store'), [
            'customer_id' => $this->customer->id, 'order_date' => now()->toDateString(),
            'items' => [['design_id' => $this->design->id, 'quantity' => 1, 'unit_price' => 4500]],
        ])->assertSessionHas('error');
    }

    // ------------------------------------------------------------ measurements

    public function test_measurement_numeric_validation(): void
    {
        $this->actingAs($this->admin)->post(route('measurements.store'), [
            'customer_id' => $this->customer->id, 'name' => 'Test', 'chest' => -5,
        ])->assertSessionHasErrors('chest');

        $this->actingAs($this->admin)->post(route('measurements.store'), [
            'customer_id' => $this->customer->id, 'name' => 'Test', 'chest' => 'abc',
        ])->assertSessionHasErrors('chest');

        $this->actingAs($this->admin)->post(route('measurements.store'), [
            'customer_id' => $this->customer->id, 'name' => 'Test', 'chest' => 999,
        ])->assertSessionHasErrors('chest');

        $this->actingAs($this->admin)->post(route('measurements.store'), [
            'customer_id' => $this->customer->id, 'name' => 'Test', 'chest' => 40.5, 'waist' => 34,
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, Measurement::count());
    }

    // ------------------------------------------------------------ backup

    public function test_backup_restore_round_trip_without_password_hashes(): void
    {
        $order = $this->makeOrder();
        $filename = BackupService::create();

        $raw = file_get_contents(BackupService::pathFor($filename));
        $this->assertStringNotContainsString('$2y$', $raw); // no bcrypt hashes exported
        $this->assertStringContainsString('ORD-00001', $raw);

        // Wipe business data, restore, verify it returns
        Order::withoutGlobalScopes()->delete();
        Customer::withoutGlobalScopes()->delete();
        $this->assertSame(0, Order::withoutGlobalScopes()->count());

        $counts = BackupService::restore($filename);
        $this->assertSame(1, $counts['orders']);
        $this->assertSame(1, Order::withoutGlobalScopes()->count());
        $this->assertNotNull(Customer::withoutGlobalScopes()->where('phone', '03001111111')->first());

        // Retention: newest 7 kept
        for ($i = 0; $i < 9; $i++) {
            BackupService::create();
        }
        $this->assertLessThanOrEqual(7, count(BackupService::list()));

        // Safe export has no credentials
        $export = BackupService::safeExport();
        $this->assertArrayNotHasKey('password', $export['tables']['users'][0]);
    }

    // ------------------------------------------------------------ activity + QR

    public function test_activity_log_records_key_actions(): void
    {
        $this->actingAs($this->admin)->post(route('orders.store'), [
            'customer_id' => $this->customer->id, 'order_date' => now()->toDateString(),
            'items' => [['design_id' => $this->design->id, 'quantity' => 1, 'unit_price' => 4500]],
        ])->assertRedirect();

        $this->assertTrue(ActivityLog::where('module', 'orders')->where('action', 'create')->exists());

        $this->actingAs($this->admin)->get(route('activity.index'))->assertOk()->assertSee('Activity Log');
    }

    public function test_invoice_qr_is_local_svg_not_external(): void
    {
        $order = $this->makeOrder();
        $response = $this->actingAs($this->admin)->get(route('invoices.a4', $order));
        $response->assertOk();
        $response->assertDontSee('api.qrserver.com');
        $response->assertSee('data:image/svg+xml', false);
    }

    public function test_pages_render_with_local_assets(): void
    {
        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()->assertDontSee('cdn.tailwindcss.com');
        $this->get(route('home'))->assertOk()->assertDontSee('cdn.tailwindcss.com');
    }
}
