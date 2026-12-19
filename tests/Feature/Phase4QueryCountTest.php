<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Design;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Phase 4 performance ceilings: dashboard and orders list must stay within
 * a fixed query budget no matter how many customers/orders exist.
 * (Before Phase 4 the dashboard ran 100+ queries with 30 customers
 * because the ledger loaded orders+payments per customer.)
 */
class Phase4QueryCountTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Tenant $tenant;
    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $plan = Plan::updateOrCreate(
            ['slug' => 'pro'],
            ['name' => 'Pro', 'price' => 5000, 'branch_limit' => 0, 'user_limit' => 0, 'monthly_order_limit' => 0, 'features' => [], 'is_active' => true]
        );
        $this->tenant = Tenant::create([
            'name' => 'Perf Shop',
            'slug' => 'perf-shop',
            'owner_name' => 'Perf Owner',
            'email' => 'owner@perf.local',
            'plan_id' => $plan->id,
            'status' => 'active',
            'approval_status' => 'approved',
            'shop_mode' => 'multiple',
            'subscription_type' => 'lifetime',
            'subscription_status' => 'active',
            'subscription_ends_at' => now()->addDays(30)->toDateString(),
        ]);
        $this->branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'Main', 'code' => 'MAIN', 'is_main' => true, 'is_active' => true]);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@perf.local', 'password' => Hash::make('password'), 'role' => 'admin', 'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'is_active' => true]);

        $design = Design::create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Classic SK', 'slug' => 'classic-sk', 'category' => 'Shalwar Kameez', 'gender' => 'Male', 'price' => 5000, 'is_active' => true]);

        // 30 customers × 2 orders × 1-2 payments: the shape that used to
        // explode the dashboard into 100+ queries.
        for ($i = 1; $i <= 30; $i++) {
            $customer = Customer::create([
                'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
                'name' => "Customer {$i}", 'phone' => '0300' . str_pad((string) $i, 7, '0', STR_PAD_LEFT),
                'opening_balance' => $i % 5 === 0 ? 2000 : 0,
            ]);
            for ($k = 0; $k < 2; $k++) {
                $order = Order::create([
                    'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'customer_id' => $customer->id,
                    'order_number' => sprintf('ORD-P%03d-%d', $i, $k + 1),
                    'status' => ['pending', 'stitching', 'ready', 'delivered'][($i + $k) % 4],
                    'order_date' => now()->subDays($i % 20)->toDateString(),
                    'delivery_date' => now()->addDays(5)->toDateString(),
                    'subtotal' => 10000, 'discount' => 0, 'tax' => 0, 'total_amount' => 10000,
                    'paid_amount' => 0, 'remaining_amount' => 10000,
                ]);
                OrderItem::create([
                    'tenant_id' => $this->tenant->id,
                    'order_id' => $order->id,
                    'design_id' => $design->id,
                    'design_name' => $design->name,
                    'category' => $design->category,
                    'quantity' => 2,
                    'unit_price' => 5000,
                    'total' => 10000,
                ]);
                Payment::create([
                    'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'order_id' => $order->id, 'customer_id' => $customer->id,
                    'amount' => 4000, 'payment_date' => now()->subDays($i % 10)->toDateString(), 'payment_method' => 'cash', 'created_by' => $this->admin->id,
                ]);
                $order->syncPaymentTotals();
            }
        }
    }

    private function countQueries(callable $fn): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $fn();
        $log = DB::getQueryLog();
        $count = count($log);
        DB::disableQueryLog();

        if (env('PERF_DEBUG')) {
            $groups = collect($log)
                ->groupBy(fn ($entry) => preg_replace('/\s+/', ' ', $entry['query']))
                ->map(fn ($entries) => $entries->count())
                ->sortDesc()
                ->take(15);
            foreach ($groups as $sql => $times) {
                fwrite(STDERR, "\n[perf-sql] {$times}x {$sql}");
            }
            fwrite(STDERR, "\n");
        }

        return $count;
    }

    public function test_dashboard_query_budget(): void
    {
        $count = $this->countQueries(function () {
            $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();
        });

        fwrite(STDERR, "\n[perf] dashboard queries: {$count}\n");
        $this->assertLessThanOrEqual(35, $count, "Dashboard ran {$count} queries (budget 35)");
    }

    public function test_orders_list_query_budget(): void
    {
        $count = $this->countQueries(function () {
            $this->actingAs($this->admin)->get(route('orders.index'))->assertOk();
        });

        fwrite(STDERR, "\n[perf] orders list queries: {$count}\n");
        $this->assertLessThanOrEqual(20, $count, "Orders list ran {$count} queries (budget 20)");
    }

    public function test_customers_list_query_budget(): void
    {
        $count = $this->countQueries(function () {
            $this->actingAs($this->admin)->get(route('customers.index'))->assertOk();
        });

        fwrite(STDERR, "\n[perf] customers list queries: {$count}\n");
        $this->assertLessThanOrEqual(20, $count, "Customers list ran {$count} queries (budget 20)");
    }
}
