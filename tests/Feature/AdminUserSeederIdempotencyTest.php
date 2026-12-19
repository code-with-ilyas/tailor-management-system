<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression guard for the 2026-12-19 Laragon blocker:
 * `php artisan db:seed --class=AdminUserSeeder` threw
 * UniqueConstraintViolationException (duplicate 'bespoke-tailor' for
 * tenants_slug_unique) after ADMIN_EMAIL was changed in .env.
 *
 * The seeder keyed the tenant by email, so a new email inserted a
 * second tenant with the same slug. It now matches by slug /
 * role+tenant and updates in place.
 */
class AdminUserSeederIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string|false> */
    private array $originalEnv = [];

    private const ENV_KEYS = [
        'ADMIN_EMAIL', 'ADMIN_PASSWORD',
        'MASTER_ADMIN_EMAIL', 'MASTER_ADMIN_PASSWORD',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::ENV_KEYS as $key) {
            $this->originalEnv[$key] = $_SERVER[$key] ?? false;
        }

        $this->setEnv([
            'ADMIN_EMAIL' => 'admin@test.local',
            'ADMIN_PASSWORD' => 'AdminPass@123',
            'MASTER_ADMIN_EMAIL' => 'master@test.local',
            'MASTER_ADMIN_PASSWORD' => 'MasterPass@123',
        ]);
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

    private function seedAdmins(): void
    {
        $this->artisan('db:seed', ['--class' => AdminUserSeeder::class])
            ->assertExitCode(0);
    }

    private function shopAdmin(): User
    {
        return User::withoutGlobalScopes()
            ->where('role', User::ROLE_ADMIN)
            ->sole();
    }

    private function masterAdmin(): User
    {
        return User::withoutGlobalScopes()
            ->where('role', User::ROLE_MASTER_ADMIN)
            ->sole();
    }

    public function test_seeding_twice_succeeds_without_duplicates(): void
    {
        $this->seedAdmins();
        $this->seedAdmins();

        $this->assertSame(1, Tenant::withoutGlobalScopes()->where('slug', 'bespoke-tailor')->count());
        $this->assertSame(1, Tenant::withoutGlobalScopes()->count());
        $this->assertSame(2, User::withoutGlobalScopes()->count());

        $tenant = Tenant::withoutGlobalScopes()->sole();
        $this->assertSame('admin@test.local', $tenant->email);
        $this->assertSame('pro', Plan::find($tenant->plan_id)?->slug);
        $this->assertSame(
            array_fill_keys(array_keys(Plan::FEATURES), true),
            $tenant->features
        );

        $admin = $this->shopAdmin();
        $this->assertSame('admin@test.local', $admin->email);
        $this->assertSame($tenant->id, $admin->tenant_id);
        $this->assertNotNull($admin->branch_id);

        $this->assertSame('master@test.local', $this->masterAdmin()->email);
    }

    public function test_reseeding_with_changed_emails_updates_the_same_accounts_and_login_works(): void
    {
        $this->seedAdmins();
        $adminId = $this->shopAdmin()->id;
        $masterId = $this->masterAdmin()->id;
        $tenantId = Tenant::withoutGlobalScopes()->sole()->id;

        // The exact Laragon scenario: emails changed in .env, seeder re-run.
        $this->setEnv([
            'ADMIN_EMAIL' => 'bespoke@gmail.com',
            'ADMIN_PASSWORD' => 'NewAdminPass@123',
            'MASTER_ADMIN_EMAIL' => 'boss@test.local',
            'MASTER_ADMIN_PASSWORD' => 'NewMasterPass@123',
        ]);
        $this->seedAdmins();

        // Same rows updated in place — no duplicates, no crash.
        $this->assertSame(1, Tenant::withoutGlobalScopes()->count());
        $this->assertSame(2, User::withoutGlobalScopes()->count());

        $tenant = Tenant::withoutGlobalScopes()->sole();
        $this->assertSame($tenantId, $tenant->id);
        $this->assertSame('bespoke@gmail.com', $tenant->email);

        $admin = $this->shopAdmin();
        $this->assertSame($adminId, $admin->id);
        $this->assertSame('bespoke@gmail.com', $admin->email);

        $master = $this->masterAdmin();
        $this->assertSame($masterId, $master->id);
        $this->assertSame('boss@test.local', $master->email);

        // Login works with the new shop-admin email + password...
        $this->post('/login', [
            'email' => 'bespoke@gmail.com',
            'password' => 'NewAdminPass@123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->post('/logout');

        // ...and with the new master-admin email.
        $this->post('/login', [
            'email' => 'boss@test.local',
            'password' => 'NewMasterPass@123',
        ]);
        $this->assertAuthenticatedAs($master);
        $this->post('/logout');

        // The old admin email no longer logs in.
        $this->post('/login', [
            'email' => 'admin@test.local',
            'password' => 'NewAdminPass@123',
        ]);
        $this->assertGuest();
    }

    public function test_reseeding_when_env_email_belongs_to_another_user_does_not_crash(): void
    {
        $this->seedAdmins();
        $tenant = Tenant::withoutGlobalScopes()->sole();

        $tailor = User::factory()->create([
            'email' => 'taken@test.local',
            'role' => User::ROLE_TAILOR,
            'tenant_id' => $tenant->id,
        ]);

        // ADMIN_EMAIL now points at the tailor's email: the seeder must
        // keep the admin's existing login email instead of crashing on
        // users_email_unique or hijacking the tailor account.
        $this->setEnv(['ADMIN_EMAIL' => 'taken@test.local']);
        $this->seedAdmins();

        $admin = $this->shopAdmin();
        $this->assertSame('admin@test.local', $admin->email);
        $this->assertSame(User::ROLE_TAILOR, $tailor->fresh()->role);

        $this->post('/login', [
            'email' => 'admin@test.local',
            'password' => 'AdminPass@123',
        ]);
        $this->assertAuthenticatedAs($admin);
    }
}
