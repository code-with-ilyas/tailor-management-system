<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * System cleanup (19 Dec): pagination 5/page, no horizontal-scroll
 * table markup, default seeding creates only Admin + Master Admin,
 * and staff:cleanup-defaults removes old demo staff safely.
 */
class SystemCleanupTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;
    private User $admin;
    private User $master;

    private const ENV_KEYS = ['ADMIN_EMAIL', 'ADMIN_PASSWORD', 'MASTER_ADMIN_EMAIL', 'MASTER_ADMIN_PASSWORD', 'SEED_DEMO_DATA'];

    /** @var array<string, string|false> */
    private array $originalEnv = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::ENV_KEYS as $key) {
            $this->originalEnv[$key] = $_SERVER[$key] ?? false;
        }
        $this->setEnv([
            'ADMIN_EMAIL' => 'bespoke@gmail.com',
            'ADMIN_PASSWORD' => 'AdminPass@123',
            'MASTER_ADMIN_EMAIL' => 'net3ilyas@gmail.com',
            'MASTER_ADMIN_PASSWORD' => 'MasterPass@123',
            'SEED_DEMO_DATA' => 'false',
        ]);

        $this->tenant = Tenant::create(['name' => 'Bespoke Tailor', 'slug' => 'bespoke-tailor', 'owner_name' => 'Owner', 'email' => 'bespoke@gmail.com', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime', 'approval_status' => 'approved']);
        $this->branch = Branch::create(['tenant_id' => $this->tenant->id, 'name' => 'Main', 'city' => 'Lahore', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs', 'whatsapp' => '03001111111']);

        $this->admin = $this->makeUser('Shop Admin', 'bespoke@gmail.com', User::ROLE_ADMIN, $this->tenant->id);
        $this->master = $this->makeUser('Master Admin', 'net3ilyas@gmail.com', User::ROLE_MASTER_ADMIN, null);
    }

    protected function tearDown(): void
    {
        foreach (self::ENV_KEYS as $key) {
            $original = $this->originalEnv[$key];
            if ($original === false) {
                unset($_SERVER[$key], $_ENV[$key]);
                putenv($key);
            } else {
                $_SERVER[$key] = $original;
                $_ENV[$key] = $original;
                putenv("{$key}={$original}");
            }
        }
        parent::tearDown();
    }

    private function setEnv(array $values): void
    {
        foreach ($values as $key => $value) {
            $_SERVER[$key] = $value;
            $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }
    }

    private function makeUser(string $name, string $email, string $role, ?int $tenantId): User
    {
        return User::withoutGlobalScopes()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
            'tenant_id' => $tenantId,
            'branch_id' => $tenantId ? $this->branch->id : null,
            'is_active' => true,
        ]);
    }

    public function test_fresh_seed_creates_only_admin_and_master(): void
    {
        // Start from a truly empty database state for this check.
        User::withoutGlobalScopes()->delete();
        Branch::withoutGlobalScopes()->delete();
        Tenant::withoutGlobalScopes()->delete();

        $this->seed(DatabaseSeeder::class);

        $users = User::withoutGlobalScopes()->orderBy('id')->get();
        $this->assertCount(2, $users, 'Fresh seed must create exactly Admin + Master Admin');
        $this->assertSame(
            ['bespoke@gmail.com', 'net3ilyas@gmail.com'],
            $users->pluck('email')->sort()->values()->all()
        );
        $this->assertSame(1, Tenant::withoutGlobalScopes()->count());
        $this->assertSame(0, Customer::withoutGlobalScopes()->count(), 'No demo customers on a fresh seed');
    }

    public function test_staff_cleanup_dry_run_lists_demo_staff_and_deletes_nothing(): void
    {
        $this->makeUser('Super Admin', 'superadmin@tailorshop.com', User::ROLE_ADMIN, $this->tenant->id);
        $this->makeUser('Store Manager', 'manager@tailor.com', User::ROLE_MANAGER, $this->tenant->id);
        $this->makeUser('Real Tailor', 'real.tailor@gmail.com', User::ROLE_TAILOR, $this->tenant->id);

        $this->artisan('staff:cleanup-defaults')
            ->expectsOutputToContain('superadmin@tailorshop.com')
            ->expectsOutputToContain('manager@tailor.com')
            ->expectsOutputToContain('Dry run only')
            ->assertExitCode(0);

        $this->assertSame(5, User::withoutGlobalScopes()->count());
    }

    public function test_staff_cleanup_force_removes_demo_staff_but_never_env_admin_or_master(): void
    {
        $this->makeUser('Super Admin', 'superadmin@tailorshop.com', User::ROLE_ADMIN, $this->tenant->id);
        $this->makeUser('Master Admin Demo', 'masteradmin@bespoketailor.com', User::ROLE_MASTER_ADMIN, null);
        $this->makeUser('Cashier', 'cashier@bespoketailor.local', User::ROLE_CASHIER, $this->tenant->id);
        $real = $this->makeUser('Real Tailor', 'real.tailor@gmail.com', User::ROLE_TAILOR, $this->tenant->id);

        $this->artisan('staff:cleanup-defaults', ['--force' => true])
            ->expectsConfirmation('Delete 3 default/demo staff account(s)? Their orders keep working (creator/assignee becomes empty).', 'yes')
            ->assertExitCode(0);

        $emails = User::withoutGlobalScopes()->pluck('email')->all();
        $this->assertContains('bespoke@gmail.com', $emails);
        $this->assertContains('net3ilyas@gmail.com', $emails);
        $this->assertContains('real.tailor@gmail.com', $emails);
        $this->assertNotContains('superadmin@tailorshop.com', $emails);
        $this->assertNotContains('masteradmin@bespoketailor.com', $emails);
        $this->assertNotContains('cashier@bespoketailor.local', $emails);
    }

    public function test_staff_cleanup_never_deletes_the_only_admin_of_a_shop(): void
    {
        // A second shop whose ONLY admin is the old demo admin account.
        $tenant2 = Tenant::create(['name' => 'Shop Two', 'slug' => 'shop-two', 'owner_name' => 'Two', 'email' => 'two@test.local', 'status' => 'active', 'shop_mode' => 'single', 'subscription_type' => 'lifetime', 'approval_status' => 'approved']);
        $branch2 = Branch::create(['tenant_id' => $tenant2->id, 'name' => 'Two Main', 'city' => 'Karachi', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs', 'whatsapp' => '03002222222']);
        $onlyAdmin = User::withoutGlobalScopes()->create([
            'name' => 'Old Admin', 'email' => 'admin@tailor.com', 'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN, 'tenant_id' => $tenant2->id, 'branch_id' => $branch2->id, 'is_active' => true,
        ]);

        $this->artisan('staff:cleanup-defaults')
            ->expectsOutputToContain('Skip: only admin of this shop')
            ->assertExitCode(0);

        $this->assertNotNull(User::withoutGlobalScopes()->find($onlyAdmin->id));
    }

    public function test_customers_list_paginates_five_per_page(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            Customer::create([
                'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
                'name' => "Customer {$i}", 'phone' => "0300000000{$i}", 'is_active' => true,
            ]);
        }

        $response = $this->actingAs($this->admin)->get(route('customers.index'));
        $response->assertOk();
        $response->assertSee('Showing');
        $response->assertViewHas('customers', fn ($p) => $p->perPage() === 5 && $p->total() === 7 && $p->count() === 5);
        $page1Names = $response->viewData('customers')->pluck('name')->all();

        $page2 = $this->actingAs($this->admin)->get(route('customers.index', ['page' => 2]));
        $page2->assertOk();
        $page2->assertViewHas('customers', fn ($p) => $p->count() === 2);
        $this->assertSame([], array_intersect($page1Names, $page2->viewData('customers')->pluck('name')->all()));
    }

    public function test_staff_list_paginates_five_and_hides_master_admin_from_tenant_admin(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            $this->makeUser("Tailor {$i}", "tailor{$i}@shop.local", User::ROLE_TAILOR, $this->tenant->id);
        }

        $response = $this->actingAs($this->admin)->get(route('staff.index'));
        $response->assertOk();
        // The staff table paginates 5/page (the payout form's staff
        // dropdown legitimately lists everyone, so assert on view data).
        $response->assertViewHas('staff', fn ($p) => $p->perPage() === 5 && $p->total() === 7 && $p->count() === 5);
        $page2 = $this->actingAs($this->admin)->get(route('staff.index', ['page' => 2]));
        $page2->assertViewHas('staff', fn ($p) => $p->count() === 2);

        // Master admin accounts are not visible to a tenant admin.
        $users = $this->actingAs($this->admin)->get(route('users.index'));
        $users->assertOk()->assertDontSee('net3ilyas@gmail.com');

        // ...but the master admin sees the full list.
        $masterView = $this->actingAs($this->master)->get(route('users.index'));
        $masterView->assertOk()->assertSee('bespoke@gmail.com');
    }

    public function test_list_tables_use_no_horizontal_scroll_markup(): void
    {
        Customer::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'name' => 'Markup Customer', 'phone' => '03009999999', 'email' => 'markup.customer@example.org', 'is_active' => true,
        ]);

        $html = $this->actingAs($this->admin)->get(route('customers.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('overflow-x-auto', $html);
        $this->assertStringContainsString('table-wrap', $html);
        $this->assertStringContainsString('col-low', $html);

        $orders = $this->actingAs($this->admin)->get(route('orders.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('overflow-x-auto', $orders);
    }
}
