<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Design;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenantA;
    private Tenant $tenantB;
    private Branch $branchA;
    private Branch $branchB;
    private User $adminA;
    private User $adminB;
    private Customer $customerA;
    private Customer $customerB;
    private Design $designA;
    private Measurement $measurementA;
    private Order $orderA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::create(['name' => 'Shop A', 'slug' => 'shop-a', 'owner_name' => 'Owner A', 'email' => 'a@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime', 'approval_status' => 'approved']);
        $this->tenantB = Tenant::create(['name' => 'Shop B', 'slug' => 'shop-b', 'owner_name' => 'Owner B', 'email' => 'b@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime', 'approval_status' => 'approved']);
        $this->branchA = Branch::create(['tenant_id' => $this->tenantA->id, 'name' => 'A Main', 'city' => 'Lahore', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs', 'whatsapp' => '03001111111']);
        $this->branchB = Branch::create(['tenant_id' => $this->tenantB->id, 'name' => 'B Main', 'city' => 'Karachi', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs', 'whatsapp' => '03002222222']);

        $this->adminA = User::factory()->create(['email' => 'admina@test.local', 'role' => 'admin', 'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id]);
        $this->adminB = User::factory()->create(['email' => 'adminb@test.local', 'role' => 'admin', 'tenant_id' => $this->tenantB->id, 'branch_id' => $this->branchB->id]);

        $this->customerA = Customer::create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'name' => 'Ali Raza',
            'email' => 'ali@test.local',
            'phone' => '03001234567',
            'whatsapp_number' => '03001234567',
            'address' => 'House 12, Model Town',
            'city' => 'Lahore',
            'notes' => 'Prefers slim fitting',
            'opening_balance' => 1500,
            'is_active' => true,
        ]);
        $this->customerB = Customer::create([
            'tenant_id' => $this->tenantB->id,
            'branch_id' => $this->branchB->id,
            'name' => 'Bilal Khan',
            'email' => 'bilal@test.local',
            'phone' => '03007654321',
            'whatsapp_number' => '03007654321',
            'is_active' => true,
        ]);

        $this->designA = Design::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'name' => 'Shalwar Kameez Classic', 'slug' => 'sk-classic-a', 'category' => 'Shalwar Kameez', 'gender' => 'Male', 'price' => 5000, 'is_active' => true]);

        $this->measurementA = Measurement::create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'customer_id' => $this->customerA->id,
            'name' => 'Shalwar Kameez',
            'is_default' => true,
            'length' => 29.5,
            'sleeves' => 24,
            'shoulders' => 17.5,
            'neck' => 15.5,
            'chest' => 43,
            'hip' => 22,
            'shalwar_length' => 40,
            'bottom' => 18,
            'collar_style' => 'ban',
            'cuff_style' => 'choras',
            'pocket_style' => 'side',
            'daman_style' => 'gol',
            'placket_style' => 'buttons',
            'style_options' => ['extra_options' => ['double_silai']],
            'fabric_preference' => 'Cotton',
            'notes' => 'Slim fitting',
        ]);

        $this->orderA = Order::create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'order_number' => Order::generateUniqueOrderNumber(),
            'customer_id' => $this->customerA->id,
            'measurement_id' => $this->measurementA->id,
            'order_date' => now()->toDateString(),
            'delivery_date' => now()->addDays(5)->toDateString(),
            'status' => Order::STATUS_READY,
            'total_amount' => 5000,
            'paid_amount' => 2000,
            'remaining_amount' => 3000,
            'payment_method' => 'cash',
            'created_by' => $this->adminA->id,
        ]);
        OrderItem::create([
            'tenant_id' => $this->tenantA->id,
            'order_id' => $this->orderA->id,
            'design_id' => $this->designA->id,
            'design_name' => $this->designA->name,
            'category' => $this->designA->category,
            'quantity' => 1,
            'unit_price' => 5000,
            'total' => 5000,
        ]);
        Payment::create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'customer_id' => $this->customerA->id,
            'order_id' => $this->orderA->id,
            'payment_date' => now()->toDateString(),
            'amount' => 2000,
            'payment_method' => 'cash',
            'payment_type' => 'advance',
            'created_by' => $this->adminA->id,
        ]);
    }

    private function workspaceUpdatePayload(array $overrides = []): array
    {
        return array_merge([
            'return_to' => 'workspace',
            'name' => 'Ali Raza Updated',
            'phone' => '03009998888',
            'whatsapp_number' => '03009998888',
            'email' => 'ali.updated@test.local',
            'city' => 'Islamabad',
            'branch_id' => $this->branchA->id,
            'address' => 'Street 4, F-7',
            'opening_balance' => 2500,
            'notes' => 'Updated fitting note',
            'is_active' => '1',
        ], $overrides);
    }

    private function measurementPayload(array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $this->customerA->id,
            'name' => 'Shalwar Kameez',
            'return_to' => 'workspace',
            'length' => 30,
            'sleeves' => 24.5,
            'shoulders' => 18,
            'neck' => 15.5,
            'chest' => 44,
            'hip' => 22.5,
            'shalwar_length' => 40,
            'bottom' => 18,
            'collar_style' => 'gol',
            'cuff_style' => 'button',
            'pocket_style' => 'chest',
            'daman_style' => 'choras',
            'placket_style' => 'hidden',
            'style_options' => ['extra_options' => ['cufflink']],
        ], $overrides);
    }

    public function test_workspace_renders_customer_measurements_orders_and_no_sidebar(): void
    {
        $response = $this->actingAs($this->adminA)
            ->get(route('customers.workspace', $this->customerA))
            ->assertOk()
            ->assertSee('Customer Page')
            ->assertSee('Ali Raza')
            ->assertSee('03001234567')
            ->assertSee('ali@test.local')
            ->assertSee('House 12, Model Town')
            ->assertSee('Prefers slim fitting')
            ->assertSee('Opening Balance')
            ->assertSee('Shalwar Kameez')
            ->assertSee('Card No. ' . $this->measurementA->id)
            ->assertSee('29.5')
            ->assertSee('Collar: Ban')
            ->assertSee($this->orderA->order_number)
            ->assertSee($this->orderA->tracking_code)
            ->assertSee('Ready')
            ->assertSee('Shalwar Kameez Classic')
            ->assertSee('Back to Customers')
            ->assertDontSee('id="admin-sidebar"', false)
            ->assertDontSee('id="sidebar-backdrop"', false)
            ->assertDontSee('id="mobile-menu-btn"', false);

        $html = html_entity_decode($response->getContent(), ENT_QUOTES, 'UTF-8');
        $this->assertStringContainsString(route('measurements.create', ['customer_id' => $this->customerA->id, 'return_to' => 'workspace']), $html);
        $this->assertStringContainsString(route('measurements.edit', ['measurement' => $this->measurementA, 'return_to' => 'workspace']), $html);
        $this->assertStringContainsString(route('orders.show', $this->orderA), $html);
    }

    public function test_customer_show_and_edit_redirect_to_workspace(): void
    {
        $this->actingAs($this->adminA)
            ->get(route('customers.show', $this->customerA))
            ->assertRedirect(route('customers.workspace', $this->customerA));

        $this->actingAs($this->adminA)
            ->get(route('customers.edit', $this->customerA))
            ->assertRedirect(route('customers.workspace', ['customer' => $this->customerA, 'edit' => 1]));
    }

    public function test_workspace_update_saves_customer_fields_and_returns_to_workspace(): void
    {
        $this->actingAs($this->adminA)
            ->put(route('customers.update', $this->customerA), $this->workspaceUpdatePayload())
            ->assertRedirect(route('customers.workspace', $this->customerA))
            ->assertSessionHas('success');

        $this->customerA->refresh();
        $this->assertSame('Ali Raza Updated', $this->customerA->name);
        $this->assertSame('03009998888', $this->customerA->phone);
        $this->assertSame('ali.updated@test.local', $this->customerA->email);
        $this->assertSame('Street 4, F-7', $this->customerA->address);
        $this->assertSame('Updated fitting note', $this->customerA->notes);
        $this->assertSame(2500, (int) $this->customerA->opening_balance);
        $this->assertTrue($this->customerA->is_active);

        $this->actingAs($this->adminA)
            ->put(route('customers.update', $this->customerA), $this->workspaceUpdatePayload([
                'notes' => '',
                'is_active' => '0',
            ]))
            ->assertRedirect(route('customers.workspace', $this->customerA));

        $this->customerA->refresh();
        $this->assertNull($this->customerA->notes);
        $this->assertFalse($this->customerA->is_active);
    }

    public function test_workspace_update_validates_email_phone_and_required_fields(): void
    {
        $other = Customer::create([
            'tenant_id' => $this->tenantA->id,
            'branch_id' => $this->branchA->id,
            'name' => 'Other Customer',
            'email' => 'other@test.local',
            'phone' => '03001112222',
            'is_active' => true,
        ]);

        $this->actingAs($this->adminA)
            ->put(route('customers.update', $this->customerA), $this->workspaceUpdatePayload(['email' => $other->email]))
            ->assertSessionHasErrors('email');

        $this->actingAs($this->adminA)
            ->put(route('customers.update', $this->customerA), $this->workspaceUpdatePayload(['phone' => '']))
            ->assertSessionHasErrors('phone');

        $this->actingAs($this->adminA)
            ->put(route('customers.update', $this->customerA), $this->workspaceUpdatePayload(['phone' => str_repeat('3', 21)]))
            ->assertSessionHasErrors('phone');

        $this->actingAs($this->adminA)
            ->put(route('customers.update', $this->customerA), $this->workspaceUpdatePayload(['name' => '']))
            ->assertSessionHasErrors('name');

        $this->customerA->refresh();
        $this->assertSame('Ali Raza', $this->customerA->name);
        $this->assertSame('ali@test.local', $this->customerA->email);
    }

    public function test_new_measurement_from_workspace_returns_to_workspace(): void
    {
        $this->actingAs($this->adminA)
            ->get(route('measurements.create', ['customer_id' => $this->customerA->id, 'return_to' => 'workspace']))
            ->assertOk()
            ->assertSee('Back to Customer Page')
            ->assertSee('Customer Page kholen')
            ->assertSee(route('customers.workspace', $this->customerA), false)
            ->assertDontSee('id="admin-sidebar"', false);

        $this->actingAs($this->adminA)
            ->post(route('measurements.store'), $this->measurementPayload())
            ->assertRedirect(route('customers.workspace', $this->customerA))
            ->assertSessionHas('success');

        $measurement = Measurement::latest('id')->firstOrFail();
        $this->assertSame($this->customerA->id, $measurement->customer_id);
        $this->assertSame('30', $measurement->cardValue('length'));

        $this->actingAs($this->adminA)
            ->get(route('customers.workspace', $this->customerA))
            ->assertOk()
            ->assertSee('Card No. ' . $measurement->id);
    }

    public function test_measurement_edit_and_print_from_workspace_return_to_workspace(): void
    {
        $this->actingAs($this->adminA)
            ->get(route('measurements.edit', ['measurement' => $this->measurementA, 'return_to' => 'workspace']))
            ->assertOk()
            ->assertSee('Back to Customer Page')
            ->assertSee('name="return_to" value="workspace"', false)
            ->assertDontSee('id="admin-sidebar"', false);

        $this->actingAs($this->adminA)
            ->put(route('measurements.update', $this->measurementA), $this->measurementPayload(['length' => 31]))
            ->assertRedirect(route('customers.workspace', $this->customerA));

        $this->assertSame('31', $this->measurementA->fresh()->cardValue('length'));

        $this->actingAs($this->adminA)
            ->post(route('measurements.store'), $this->measurementPayload(['save_and_print' => 1]))
            ->assertRedirectContains('/measurements/')
            ->assertRedirectContains('return_to=workspace');

        $printed = Measurement::latest('id')->firstOrFail();
        $this->actingAs($this->adminA)
            ->get(route('measurements.print', ['measurement' => $printed, 'autoprint' => 1, 'return_to' => 'workspace']))
            ->assertOk()
            ->assertSee('Back to Customer Page')
            ->assertSee(route('customers.workspace', $this->customerA), false);
    }

    public function test_customer_list_search_links_to_workspace(): void
    {
        $this->actingAs($this->adminA)
            ->get(route('customers.index', ['search' => 'Ali Raza']))
            ->assertOk()
            ->assertSee(route('customers.workspace', $this->customerA), false)
            ->assertSee('Customer Page kholen');

        $this->actingAs($this->adminA)
            ->get(route('customers.index', ['search' => '03001234567', 'ajax' => 1]))
            ->assertOk()
            ->assertSee(route('customers.workspace', $this->customerA), false);
    }

    public function test_cross_tenant_customer_workspace_and_updates_are_blocked(): void
    {
        $this->actingAs($this->adminB)
            ->get(route('customers.workspace', $this->customerA))
            ->assertNotFound();

        $this->actingAs($this->adminB)
            ->get(route('customers.show', $this->customerA))
            ->assertNotFound();

        $this->actingAs($this->adminB)
            ->put(route('customers.update', $this->customerA), $this->workspaceUpdatePayload())
            ->assertNotFound();

        $this->actingAs($this->adminB)
            ->post(route('measurements.store'), $this->measurementPayload())
            ->assertNotFound();

        $this->assertSame('Ali Raza', $this->customerA->fresh()->name);
        $this->assertSame(1, Measurement::withoutGlobalScopes()->where('customer_id', $this->customerA->id)->count());
    }
}
