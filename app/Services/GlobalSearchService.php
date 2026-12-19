<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * Global admin search: one box finds customers by name / phone digits,
 * orders by Tracking ID or order number, and measurements by Card No.
 * Every group is tenant + branch scoped through the models' TenantScope
 * and filtered by the user's module permissions. Every result lands on
 * the customer's Customer Page (orders / measurements highlighted).
 */
class GlobalSearchService
{
    public function __construct(private CustomerLedgerService $ledger)
    {
    }

    /**
     * @return array{customers: Collection, orders: Collection, measurements: Collection, total: int}
     */
    public function search(User $user, string $query, int $perGroup = 6): array
    {
        $q = trim($query);

        if ($q === '') {
            return $this->emptyResult();
        }

        $customers = $user->canAccessModule('customers') ? $this->customers($user, $q, $perGroup) : collect();
        $orders = $user->canAccessModule('orders') ? $this->orders($user, $q, $perGroup) : collect();
        $measurements = $user->canAccessModule('measurements') ? $this->measurements($user, $q, $perGroup) : collect();

        return [
            'customers' => $customers,
            'orders' => $orders,
            'measurements' => $measurements,
            'total' => $customers->count() + $orders->count() + $measurements->count(),
        ];
    }

    private function emptyResult(): array
    {
        return ['customers' => collect(), 'orders' => collect(), 'measurements' => collect(), 'total' => 0];
    }

    /** Digits only, e.g. "+92 300-1234567" -> "923001234567". */
    public static function digits(?string $value): string
    {
        return preg_replace('/\D+/', '', (string) $value);
    }

    /**
     * Phone search variants so "0300…", "+92 300…" and "300…" all find
     * the same stored number.
     *
     * @return string[]
     */
    public static function phoneVariants(string $query): array
    {
        $digits = static::digits($query);
        if (strlen($digits) < 3) {
            return [];
        }

        $variants = [$digits];
        $trimmed = ltrim($digits, '0');
        if ($trimmed !== '' && $trimmed !== $digits) {
            $variants[] = $trimmed;
        }
        if (str_starts_with($digits, '92') && strlen($digits) > 2) {
            $variants[] = '0' . substr($digits, 2);
            $variants[] = substr($digits, 2);
        }
        if (str_starts_with($digits, '0')) {
            $variants[] = '92' . substr($digits, 1);
        }

        return array_values(array_unique(array_filter($variants, fn ($v) => strlen($v) >= 3)));
    }

    /** SQL expression that strips phone formatting for LIKE matching. */
    private function normalizedPhoneSql(string $column): string
    {
        $expr = $column;
        foreach ([' ', '-', '+', '(', ')', '.'] as $char) {
            $expr = "REPLACE({$expr}, '{$char}', '')";
        }

        return $expr;
    }

    private function customers(User $user, string $q, int $limit): Collection
    {
        $variants = static::phoneVariants($q);
        $phoneSql = $this->normalizedPhoneSql('phone');
        $whatsappSql = $this->normalizedPhoneSql('whatsapp_number');

        $customers = Customer::query()
            ->where(function ($query) use ($q, $variants, $phoneSql, $whatsappSql) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('city', 'like', "%{$q}%");

                foreach ($variants as $variant) {
                    $query->orWhereRaw("{$phoneSql} LIKE ?", ["%{$variant}%"])
                        ->orWhereRaw("{$whatsappSql} LIKE ?", ["%{$variant}%"]);
                }
            })
            ->orderBy('name')
            ->limit($limit)
            ->get();

        $rows = $this->ledger->rowsForCustomers($customers)->keyBy(fn ($row) => $row['customer']->id);

        return $customers->map(function (Customer $customer) use ($user, $rows) {
            $outstanding = $rows->get($customer->id)['outstanding_paisa'] ?? 0;

            return [
                'type' => 'customer',
                'id' => $customer->id,
                'title' => $customer->name,
                'subtitle' => trim(($customer->phone ?? '') . ($customer->city ? ' · ' . $customer->city : '')),
                'meta' => $outstanding > 0 ? 'Baqaya ' . Money::format(Money::fromPaisa($outstanding)) : 'No baqaya',
                'url' => route('customers.workspace', $customer),
            ];
        });
    }

    private function orders(User $user, string $q, int $limit): Collection
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $q));
        $trackingNeedle = str_starts_with($clean, 'TRK') ? substr($clean, 3) : $clean;
        $variants = static::phoneVariants($q);
        $phoneSql = $this->normalizedPhoneSql('phone');

        $orders = Order::query()
            ->with('customer')
            ->where(function ($query) use ($q, $clean, $trackingNeedle, $variants, $phoneSql) {
                $query->where('order_number', 'like', "%{$q}%")
                    ->orWhere('tracking_code', 'like', "%{$q}%");

                if ($trackingNeedle !== '') {
                    $query->orWhereRaw("REPLACE(UPPER(tracking_code), '-', '') LIKE ?", ['%' . $trackingNeedle . '%'])
                        ->orWhereRaw("REPLACE(UPPER(order_number), '-', '') LIKE ?", ['%' . $clean . '%']);
                }

                $query->orWhereHas('customer', function ($cq) use ($q, $variants, $phoneSql) {
                    $cq->where('name', 'like', "%{$q}%");
                    foreach ($variants as $variant) {
                        $cq->orWhereRaw("{$phoneSql} LIKE ?", ["%{$variant}%"]);
                    }
                });
            })
            ->latest('order_date')
            ->latest('id')
            ->limit($limit)
            ->get();

        $canCustomerPage = $user->canAccessModule('customers');

        return $orders->filter(fn (Order $order) => $order->customer !== null)
            ->map(function (Order $order) use ($canCustomerPage) {
                $url = $canCustomerPage
                    ? route('customers.workspace', ['customer' => $order->customer_id, 'highlight_order' => $order->id]) . '#order-' . $order->id
                    : route('orders.show', $order);

                return [
                    'type' => 'order',
                    'id' => $order->id,
                    'title' => $order->tracking_code ?: $order->order_number,
                    'subtitle' => $order->order_number . ' · ' . ($order->customer?->name ?? ''),
                    'meta' => ucfirst(str_replace('_', ' ', $order->status)),
                    'status_badge' => $order->status_badge,
                    'url' => $url,
                ];
            })->values();
    }

    private function measurements(User $user, string $q, int $limit): Collection
    {
        $cardNo = null;
        if (preg_match('/\d+/', $q, $m)) {
            $cardNo = (int) $m[0];
        }

        $measurements = Measurement::query()
            ->with('customer')
            ->where(function ($query) use ($q, $cardNo) {
                $query->where('name', 'like', "%{$q}%");
                if ($cardNo) {
                    $query->orWhere('id', $cardNo);
                }
                $query->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$q}%"));
            })
            ->latest()
            ->limit($limit)
            ->get();

        $canCustomerPage = $user->canAccessModule('customers');

        return $measurements->filter(fn (Measurement $measurement) => $measurement->customer !== null)
            ->map(function (Measurement $measurement) use ($canCustomerPage) {
                $url = $canCustomerPage
                    ? route('customers.workspace', ['customer' => $measurement->customer_id, 'highlight_measurement' => $measurement->id]) . '#measurement-' . $measurement->id
                    : route('measurements.show', $measurement);

                return [
                    'type' => 'measurement',
                    'id' => $measurement->id,
                    'title' => 'Card No. ' . $measurement->id,
                    'subtitle' => ($measurement->customer?->name ?? '') . ($measurement->name ? ' · ' . $measurement->name : ''),
                    'meta' => $measurement->created_at?->format('d M Y') ?? '',
                    'url' => $url,
                ];
            })->values();
    }
}
