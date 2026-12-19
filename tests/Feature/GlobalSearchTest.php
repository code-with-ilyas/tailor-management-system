<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenantA;
    private Tenant $tenantB;
    private Branch $branchA1;
    private Branch $branchA2;
    private User $adminA;
    private Customer $ali;
    private Customer $trevor;
    private Measurement $measurement;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::create(['name' => 'Shop A', 'slug' => 'shop-a', 'owner_name' => 'Owner A', 'email' => 'a@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime', 'approval_status' => 'approved']);
        $this->tenantB = Tenant::create(['name' => 'Shop B', 'slug' => 'shop-b', 'owner_name' => 'Owner B', 'email' => 'b@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime', 'approval_status' => 'approved']);
        $this->branchA1 = Branch::create(['tenant_id' => $this->tenantA->id, 'name' => 'A Main', 'city' => 'Lahore', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs', 'whatsapp' => '03001111111']);
        $this->branchA2 = Branch::create(['tenant_id' => $this->tenantA->id, 'name' => 'A Second', 'city' => 'Lahore', 'is_main' => false, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs', 'whatsapp' => '03002222222']);
        $branchB = Branch::create(['tenant_id' => $this->tenantB->id, 'name' => 'B Main', 'city' => 'Karachi', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs', 'whatsapp' => '03003333333']);

        $this->adminA = User::factory()->create(['email' => 'admina@test.local', 'role' => 'admin', 'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA1->id]);

        $this->ali = Customer::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA1->id,
            'name' => 'Ali Raza', 'email' => 'ali@test.local',
            'phone' => '0300 1234567', 'whatsapp_number' => '0300 1234567',
            'city' => 'Lahore', 'is_active' => true,
        ]);
        // Same name in the other tenant: must never leak into A's search.
        Customer::create([
            'tenant_id' => $this->tenantB->id, 'branch_id' => $branchB->id,
            'name' => 'Ali Raza', 'email' => 'ali-b@test.local',
            'phone' => '03009998888', 'city' => 'Karachi', 'is_active' => true,
        ]);
        // Customer in tenant A's second branch (branch-scope test).
        $this->trevor = Customer::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA2->id,
            'name' => 'Trevor Hicks', 'email' => 'trevor@test.local',
            'phone' => '03005554444', 'city' => 'Lahore', 'is_active' => true,
        ]);

        $this->measurement = Measurement::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA1->id,
            'customer_id' => $this->ali->id, 'name' => 'Shalwar Kameez',
            'length' => 29.5, 'chest' => 43,
        ]);

        $this->order = Order::create([
            'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA1->id,
            'order_number' => Order::generateUniqueOrderNumber(),
            'customer_id' => $this->ali->id, 'measurement_id' => $this->measurement->id,
            'order_date' => now()->toDateString(), 'delivery_date' => now()->addDays(5)->toDateString(),
            'status' => Order::STATUS_READY, 'total_amount' => 5000, 'paid_amount' => 2000,
            'remaining_amount' => 3000, 'payment_method' => 'cash', 'created_by' => $this->adminA->id,
        ]);
    }

    private function suggest(string $q, ?User $user = null): array
    {
        $response = $this->actingAs($user ?? $this->adminA)->getJson(route('search.suggest', ['q' => $q]));
        $response->assertOk();

        return $response->json();
    }

    private function groupItems(array $data, string $key): array
    {
        foreach ($data['groups'] as $group) {
            if ($group['key'] === $key) {
                return $group['items'];
            }
        }

        return [];
    }

    public function test_name_search_finds_customer_and_links_to_customer_page(): void
    {
        $data = $this->suggest('Ali Raza');
        $customers = $this->groupItems($data, 'customers');

        $this->assertCount(1, $customers);
        $this->assertSame($this->ali->id, $customers[0]['id']);
        $this->assertStringContainsString('/customers/' . $this->ali->id . '/workspace', $customers[0]['url']);
    }

    public function test_phone_digits_variants_find_customer(): void
    {
        foreach (['03001234567', '+92 300 1234567', '3001234567', '0300-1234567'] as $variant) {
            $data = $this->suggest($variant);
            $ids = array_column($this->groupItems($data, 'customers'), 'id');
            $this->assertContains($this->ali->id, $ids, "Phone variant {$variant} should find Ali");
        }
    }

    public function test_tracking_id_opens_customer_page_with_order_highlighted(): void
    {
        foreach ([$this->order->tracking_code, strtolower(substr($this->order->tracking_code, 4))] as $needle) {
            $data = $this->suggest($needle);
            $orders = $this->groupItems($data, 'orders');
            $this->assertNotEmpty($orders, "Tracking search {$needle} should find the order");
            $this->assertSame($this->order->id, $orders[0]['id']);
            $this->assertStringContainsString('highlight_order=' . $this->order->id, $orders[0]['url']);
            $this->assertStringContainsString('/customers/' . $this->ali->id . '/workspace', $orders[0]['url']);
        }

        $this->actingAs($this->adminA)
            ->get(route('customers.workspace', ['customer' => $this->ali, 'highlight_order' => $this->order->id]))
            ->assertOk()
            ->assertSee('id="order-' . $this->order->id . '"', false)
            ->assertSee('search-highlight', false);
    }

    public function test_order_number_and_card_number_search(): void
    {
        $data = $this->suggest($this->order->order_number);
        $this->assertSame($this->order->id, $this->groupItems($data, 'orders')[0]['id'] ?? null);

        $data = $this->suggest((string) $this->measurement->id);
        $measurements = $this->groupItems($data, 'measurements');
        $this->assertNotEmpty($measurements);
        $this->assertSame($this->measurement->id, $measurements[0]['id']);
        $this->assertStringContainsString('highlight_measurement=' . $this->measurement->id, $measurements[0]['url']);

        $this->actingAs($this->adminA)
            ->get(route('customers.workspace', ['customer' => $this->ali, 'highlight_measurement' => $this->measurement->id]))
            ->assertOk()
            ->assertSee('id="measurement-' . $this->measurement->id . '"', false)
            ->assertSee('search-highlight', false);
    }

    public function test_cross_tenant_results_never_appear(): void
    {
        $data = $this->suggest('Ali Raza');
        foreach ($data['groups'] as $group) {
            foreach ($group['items'] as $item) {
                $this->assertStringNotContainsString('Karachi', $item['subtitle']);
            }
        }
        $this->assertCount(1, $this->groupItems($data, 'customers'));
    }

    public function test_branch_restricted_user_only_sees_own_branch(): void
    {
        $cashier = User::factory()->create(['email' => 'cashier@test.local', 'role' => 'cashier', 'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA1->id]);

        $data = $this->suggest('Trevor', $cashier);
        $this->assertSame(0, $data['total']);

        $data = $this->suggest('Ali', $cashier);
        $this->assertContains($this->ali->id, array_column($this->groupItems($data, 'customers'), 'id'));
    }

    public function test_empty_and_no_result_queries_are_safe(): void
    {
        $this->assertSame(0, $this->suggest('')['total']);

        $this->actingAs($this->adminA)->get(route('search.index', ['q' => 'zzz-no-match']))
            ->assertOk()
            ->assertSee('No results for "zzz-no-match"', false)
            ->assertSee('New Customer');
    }

    public function test_single_result_goes_straight_to_customer_page(): void
    {
        $this->actingAs($this->adminA)
            ->get(route('search.index', ['q' => $this->order->tracking_code]))
            ->assertRedirect(route('customers.workspace', ['customer' => $this->ali, 'highlight_order' => $this->order->id]) . '#order-' . $this->order->id);
    }

    public function test_orders_list_search_matches_tracking_id(): void
    {
        $this->actingAs($this->adminA)
            ->get(route('orders.index', ['search' => $this->order->tracking_code]))
            ->assertOk()
            ->assertSee($this->order->order_number);
    }

    public function test_topbar_has_global_search_not_orders_jump(): void
    {
        $this->actingAs($this->adminA)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Search name, phone or Tracking ID', false)
            ->assertSee('global-search', false)
            ->assertDontSee('Search order, customer, phone', false);
    }
}
