<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackingIdOnlyTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;
    private User $admin;
    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Shop A', 'owner_name' => 'Owner A', 'email' => 'a@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime']);
        $this->branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'A Main', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs.']);
        $this->admin = User::factory()->create(['email' => 'admina@test.local', 'role' => 'admin', 'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id]);
        $this->customer = Customer::create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Ali A', 'email' => 'ali@test.local', 'phone' => '03001111111', 'whatsapp_number' => '03001111111', 'is_active' => true]);
    }

    private function makeOrder(string $number = 'ORD-00001'): Order
    {
        return Order::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'order_number' => $number, 'customer_id' => $this->customer->id,
            'order_date' => now()->toDateString(), 'status' => Order::STATUS_PENDING,
            'subtotal' => 4500, 'total_amount' => 4500, 'paid_amount' => 0,
            'remaining_amount' => 4500, 'created_by' => $this->admin->id,
        ]);
    }

    public function test_new_orders_get_unique_unguessable_tracking_codes(): void
    {
        $a = $this->makeOrder('ORD-00001');
        $b = $this->makeOrder('ORD-00002');

        $this->assertMatchesRegularExpression('/^TRK-[A-Z2-9]{8}$/', $a->tracking_code);
        $this->assertNotSame($a->tracking_code, $b->tracking_code);
    }

    public function test_tracking_page_asks_for_tracking_id_not_phone(): void
    {
        $this->get(route('ecommerce.track-order'))
            ->assertOk()
            ->assertSee('Tracking ID')
            ->assertDontSee('Your phone number')
            ->assertDontSee('name="phone"', false);
    }

    public function test_tracking_lookup_is_throttled(): void
    {
        $order = $this->makeOrder();

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('ecommerce.track-order.submit'), ['tracking_code' => 'TRK-XXXX9999']);
        }

        // 11th attempt within the minute is rate-limited
        $this->post(route('ecommerce.track-order.submit'), ['tracking_code' => $order->tracking_code])
            ->assertStatus(429);
    }

    public function test_invoice_prints_show_tracking_id(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->admin)
            ->get(route('invoices.a4', $order))
            ->assertOk()
            ->assertSee('Tracking ID')
            ->assertSee($order->tracking_code);

        $this->actingAs($this->admin)
            ->get(route('invoices.thermal', $order))
            ->assertOk()
            ->assertSee($order->tracking_code);
    }

    public function test_normalize_tracking_code_variants(): void
    {
        $this->assertSame('TRK-7K9X2P4M', Order::normalizeTrackingCode('TRK-7K9X2P4M'));
        $this->assertSame('TRK-7K9X2P4M', Order::normalizeTrackingCode('7k9x2p4m'));
        $this->assertSame('TRK-7K9X2P4M', Order::normalizeTrackingCode(' trk 7K9X2P4M '));
        $this->assertNull(Order::normalizeTrackingCode(''));
        $this->assertNull(Order::normalizeTrackingCode(null));
    }
}
