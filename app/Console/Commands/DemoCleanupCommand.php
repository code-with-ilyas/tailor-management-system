<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Safe demo-data cleanup.
 *
 * Default run is a DRY RUN: it only lists demo candidates and deletes
 * nothing. `--force` asks for confirmation, then deletes those customers
 * with their measurements, orders, items, payments and invoices in one
 * transaction.
 *
 * A customer is a demo candidate only when a demo marker matches:
 *  - email on an example domain (example.com / .org / .net), or
 *  - email/phone exactly matching the project's demo seeders, or
 *  - a +1 (non-PK demo) phone number.
 * Real customers (PK numbers, real emails, not in the seeders) are never
 * touched.
 */
class DemoCleanupCommand extends Command
{
    protected $signature = 'demo:cleanup
        {--force : Actually delete after confirmation (default is a dry-run list)}
        {--tenant= : Limit to one tenant (slug or id)}';

    protected $description = 'List (dry-run) or delete demo customers and their data';

    public function handle(): int
    {
        $tenant = null;
        if ($this->option('tenant')) {
            $tenant = Tenant::withoutGlobalScopes()
                ->where('slug', $this->option('tenant'))
                ->orWhere('id', $this->option('tenant'))
                ->first();
            if (!$tenant) {
                $this->error('Tenant not found: ' . $this->option('tenant'));

                return self::FAILURE;
            }
        }

        $candidates = $this->candidates($tenant?->id);

        if ($candidates->isEmpty()) {
            $this->info('No demo customers found. Nothing to clean.');

            return self::SUCCESS;
        }

        $rows = $candidates->map(fn (Customer $customer) => [
            $customer->id,
            $customer->name,
            $customer->phone,
            $customer->email ?: '-',
            $customer->tenant?->slug ?? $customer->tenant_id,
            $customer->measurements()->withoutGlobalScopes()->count(),
            $customer->orders()->withoutGlobalScopes()->count(),
            $customer->payments()->withoutGlobalScopes()->count(),
        ])->all();

        $this->table(['ID', 'Customer', 'Phone', 'Email', 'Tenant', 'Measurements', 'Orders', 'Payments'], $rows);
        $this->line('Demo candidates: ' . $candidates->count());

        if (!$this->option('force')) {
            $this->warn('Dry run only — nothing was deleted. Run with --force to delete these demo customers.');

            return self::SUCCESS;
        }

        if (!$this->confirm('Delete ' . $candidates->count() . ' demo customer(s) and all their measurements, orders and payments?')) {
            $this->info('Cancelled — nothing was deleted.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($candidates) {
            foreach ($candidates as $customer) {
                $this->deleteCustomerData($customer);
            }
        });

        $this->info('Deleted ' . $candidates->count() . ' demo customer(s) with their data.');

        return self::SUCCESS;
    }

    /** @return \Illuminate\Support\Collection<int, Customer> */
    public function candidates(?int $tenantId = null)
    {
        $seederPairs = $this->seederDemoIdentities();

        return Customer::withoutGlobalScopes()
            ->with('tenant')
            ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
            ->orderBy('id')
            ->get()
            ->filter(fn (Customer $customer) => $this->isDemo($customer, $seederPairs))
            ->values();
    }

    private function isDemo(Customer $customer, array $seederPairs): bool
    {
        $email = strtolower(trim((string) $customer->email));
        $phone = trim((string) $customer->phone);
        $digits = preg_replace('/\D+/', '', $phone);
        $name = strtolower(trim((string) $customer->name));

        if ($email !== '' && preg_match('/@example\.(com|org|net)$/', $email)) {
            return true;
        }
        foreach ($seederPairs as $pair) {
            if ($email !== '' && $email === $pair['email']) {
                return true;
            }
            // Name + phone must match together: a real customer who only
            // shares a demo name (or only a number) is never a candidate.
            if ($name === $pair['name'] && $digits !== '' && $digits === $pair['phone']) {
                return true;
            }
        }
        // Non-PK demo pattern: +1 numbers (e.g. +1 (246) 735-4345).
        if (str_starts_with($phone, '+1') && strlen($digits) === 11) {
            return true;
        }

        return false;
    }

    /**
     * Demo customer identities known to the project's CustomerSeeder
     * (read from the seeder file so the list stays in sync), with
     * built-in fallbacks.
     *
     * @return array<int, array{name: string, email: string, phone: string}>
     */
    private function seederDemoIdentities(): array
    {
        $pairs = [
            ['name' => 'ahmed khan', 'email' => 'ahmed@example.com', 'phone' => '0501234561'],
            ['name' => 'fatima ali', 'email' => 'fatima@example.com', 'phone' => '0501234562'],
            ['name' => 'omar hassan', 'email' => 'omar@example.com', 'phone' => '0501234563'],
            ['name' => 'sara mahmood', 'email' => 'sara@example.com', 'phone' => '0501234564'],
            ['name' => 'yusuf ibrahim', 'email' => 'yusuf@example.com', 'phone' => '0501234565'],
        ];

        $file = database_path('seeders/CustomerSeeder.php');
        if (is_file($file)) {
            $contents = (string) file_get_contents($file);
            if (preg_match_all("/'name'\\s*=>\\s*'([^']+)'\\s*,\\s*'email'\\s*=>\\s*'([^']+)'\\s*,\\s*'phone'\\s*=>\\s*'([^']+)'/", $contents, $m, PREG_SET_ORDER)) {
                foreach ($m as $match) {
                    $pairs[] = [
                        'name' => strtolower(trim($match[1])),
                        'email' => strtolower(trim($match[2])),
                        'phone' => preg_replace('/\D+/', '', $match[3]),
                    ];
                }
            }
        }

        return array_values(array_unique($pairs, SORT_REGULAR));
    }

    private function deleteCustomerData(Customer $customer): void
    {
        $orderIds = DB::table('orders')->where('customer_id', $customer->id)->pluck('id');

        if (Schema::hasTable('payments')) {
            DB::table('payments')->where('customer_id', $customer->id)
                ->orWhereIn('order_id', $orderIds)->delete();
        }
        if (Schema::hasTable('invoices')) {
            $invoiceQuery = DB::table('invoices');
            if (Schema::hasColumn('invoices', 'customer_id')) {
                $invoiceQuery->where('customer_id', $customer->id);
            }
            if (Schema::hasColumn('invoices', 'order_id')) {
                $invoiceQuery->orWhereIn('order_id', $orderIds);
            }
            $invoiceQuery->delete();
        }
        foreach (['order_items', 'order_status_logs', 'notification_logs', 'stock_transactions'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'order_id')) {
                DB::table($table)->whereIn('order_id', $orderIds)->delete();
            }
        }
        if (Schema::hasTable('online_bookings') && Schema::hasColumn('online_bookings', 'customer_id')) {
            DB::table('online_bookings')->where('customer_id', $customer->id)->delete();
        }

        DB::table('orders')->where('customer_id', $customer->id)->delete();
        DB::table('measurements')->where('customer_id', $customer->id)->delete();
        DB::table('customers')->where('id', $customer->id)->delete();
    }
}
