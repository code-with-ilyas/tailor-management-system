<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Tenant;
use Database\Seeders\CustomerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoCleanupTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;
    private Customer $demo;
    private Customer $demoPlusOne;
    private Customer $real;
    private Order $demoOrder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create(['name' => 'Shop A', 'slug' => 'shop-a', 'owner_name' => 'Owner A', 'email' => 'a@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime', 'approval_status' => 'approved']);
        $this->branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'A Main', 'city' => 'Lahore', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs', 'whatsapp' => '03001111111']);

        // Seeder-known demo customer (example.com email).
        $this->demo = Customer::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'name' => 'Ahmed Khan', 'email' => 'ahmed@example.com', 'phone' => '0501234561', 'is_active' => true,
        ]);
        // +1 demo pattern customer.
        $this->demoPlusOne = Customer::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'name' => 'Trevor Hicks', 'email' => 'trevor@test.local', 'phone' => '+1 (246) 735-4345', 'is_active' => true,
        ]);
        // Real customer: same name as a demo one, but PK phone + real email.
        $this->real = Customer::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'name' => 'Ahmed Khan', 'email' => 'ahmed.real@gmail.com', 'phone' => '03001234567', 'is_active' => true,
        ]);

        $measurement = Measurement::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'customer_id' => $this->demo->id, 'name' => 'Shalwar Kameez', 'length' => 30,
        ]);
        $this->demoOrder = Order::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'order_number' => Order::generateUniqueOrderNumber(),
            'customer_id' => $this->demo->id, 'measurement_id' => $measurement->id,
            'order_date' => now()->toDateString(), 'status' => Order::STATUS_DELIVERED,
            'total_amount' => 450, 'paid_amount' => 450, 'remaining_amount' => 0, 'payment_method' => 'cash',
        ]);
        $design = \App\Models\Design::create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'name' => 'Custom Suit', 'slug' => 'custom-suit-demo', 'category' => 'Shalwar Kameez', 'gender' => 'Male', 'price' => 450, 'is_active' => true]);
        OrderItem::create([
            'tenant_id' => $this->tenant->id, 'order_id' => $this->demoOrder->id, 'design_id' => $design->id,
            'design_name' => 'Custom Suit', 'category' => 'Shalwar Kameez', 'quantity' => 1, 'unit_price' => 450, 'total' => 450,
        ]);
        Payment::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'order_id' => $this->demoOrder->id, 'customer_id' => $this->demo->id,
            'amount' => 450, 'payment_method' => 'cash', 'payment_date' => now()->toDateString(),
        ]);
    }

    public function test_dry_run_lists_demo_customers_and_deletes_nothing(): void
    {
        $this->artisan('demo:cleanup')
            ->expectsOutputToContain('Ahmed Khan')
            ->expectsOutputToContain('Trevor Hicks')
            ->expectsOutputToContain('Dry run only')
            ->assertExitCode(0);

        $this->assertDatabaseHas('customers', ['id' => $this->demo->id]);
        $this->assertDatabaseHas('customers', ['id' => $this->demoPlusOne->id]);
        $this->assertDatabaseHas('customers', ['id' => $this->real->id]);
        $this->assertDatabaseHas('orders', ['id' => $this->demoOrder->id]);
    }

    public function test_force_deletes_demo_customers_with_children_and_keeps_real(): void
    {
        $this->artisan('demo:cleanup', ['--force' => true])
            ->expectsConfirmation('Delete 2 demo customer(s) and all their measurements, orders and payments?', 'yes')
            ->expectsOutputToContain('Deleted 2 demo customer(s)')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('customers', ['id' => $this->demo->id]);
        $this->assertDatabaseMissing('customers', ['id' => $this->demoPlusOne->id]);
        $this->assertDatabaseMissing('orders', ['id' => $this->demoOrder->id]);
        $this->assertDatabaseMissing('measurements', ['customer_id' => $this->demo->id]);
        $this->assertDatabaseMissing('payments', ['customer_id' => $this->demo->id]);
        $this->assertDatabaseMissing('order_items', ['order_id' => $this->demoOrder->id]);

        // Real customer with the same name is untouched.
        $this->assertDatabaseHas('customers', ['id' => $this->real->id, 'phone' => '03001234567']);
    }

    public function test_force_cancelled_by_confirmation_deletes_nothing(): void
    {
        $this->artisan('demo:cleanup', ['--force' => true])
            ->expectsConfirmation('Delete 2 demo customer(s) and all their measurements, orders and payments?', 'no')
            ->assertExitCode(0);

        $this->assertDatabaseHas('customers', ['id' => $this->demo->id]);
    }

    public function test_tenant_option_scopes_cleanup(): void
    {
        $other = Tenant::create(['name' => 'Shop B', 'slug' => 'shop-b', 'owner_name' => 'Owner B', 'email' => 'b@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime', 'approval_status' => 'approved']);
        $otherBranch = Branch::create(['tenant_id' => $other->id, 'name' => 'B Main', 'city' => 'Karachi', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs', 'whatsapp' => '03002222222']);
        $otherDemo = Customer::create([
            'tenant_id' => $other->id, 'branch_id' => $otherBranch->id,
            'name' => 'Fatima Ali', 'email' => 'fatima@example.com', 'phone' => '0501234562', 'is_active' => true,
        ]);

        $this->artisan('demo:cleanup', ['--tenant' => 'shop-b', '--force' => true])
            ->expectsConfirmation('Delete 1 demo customer(s) and all their measurements, orders and payments?', 'yes')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('customers', ['id' => $otherDemo->id]);
        $this->assertDatabaseHas('customers', ['id' => $this->demo->id]);
    }

    public function test_demo_seeders_are_blocked_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        (new CustomerSeeder())->run();

        $this->assertDatabaseMissing('customers', ['email' => 'ahmed@example.com', 'phone' => '0501234561', 'name' => 'Ahmed Khan', 'tenant_id' => null]);
        // Only the 3 setUp customers exist (no new demo rows were seeded).
        $this->assertSame(3, Customer::withoutGlobalScopes()->count());
    }
}
