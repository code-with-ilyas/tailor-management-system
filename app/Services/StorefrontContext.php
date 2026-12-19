<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Design;
use App\Models\ShopSetting;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class StorefrontContext
{
    public static function resolve(Request $request, ?string $slug = null): ?Tenant
    {
        $tenant = null;

        if ($slug) {
            $tenant = Tenant::where('slug', $slug)->first();
            if (!$tenant) {
                abort(404, 'Shop not found.');
            }
        } elseif ($request->filled('client')) {
            $tenant = Tenant::where('slug', $request->query('client'))->first();
        } elseif (session('active_tenant_slug')) {
            $tenant = Tenant::where('slug', session('active_tenant_slug'))->first();
        }

        if (!$tenant) {
            $mainBranch = Branch::withoutGlobalScopes()
                ->where('is_active', true)
                ->whereNotNull('tenant_id')
                ->orderByDesc('is_main')
                ->orderBy('display_order')
                ->orderBy('id')
                ->first();
            $tenant = $mainBranch?->tenant ?: Tenant::orderBy('id')->first();
        }

        if (!$tenant) {
            return null;
        }

        $branch = null;
        $branchKey = $request->query('branch');
        if ($branchKey) {
            $branch = Branch::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->where(function ($q) use ($branchKey) {
                    $q->where('slug', $branchKey)->orWhere('id', $branchKey);
                })
                ->first();
        }

        if (!$branch && session('active_branch_id')) {
            $branch = Branch::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('id', session('active_branch_id'))
                ->where('is_active', true)
                ->first();
        }

        $branch ??= Branch::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderByDesc('is_main')
            ->orderBy('display_order')
            ->orderBy('id')
            ->first();

        TenantContext::setResolvedTenant($tenant);
        BranchContext::setResolvedBranch($branch);
        $request->attributes->set('storefront_tenant', $tenant);
        $request->attributes->set('storefront_branch', $branch);

        return $tenant;
    }

    public static function tenant(): ?Tenant
    {
        $tenant = request()?->attributes->get('storefront_tenant');
        if ($tenant instanceof Tenant) {
            return $tenant;
        }

        return TenantContext::active() ?? BranchContext::active()?->tenant;
    }

    public static function branch(): ?Branch
    {
        $branch = request()?->attributes->get('storefront_branch');
        if ($branch instanceof Branch) {
            return $branch;
        }

        $tenant = static::tenant();
        $active = BranchContext::active();
        if ($active && (!$tenant || (int) $active->tenant_id === (int) $tenant->id)) {
            return $active;
        }

        return $tenant?->branches()->where('is_active', true)->orderByDesc('is_main')->orderBy('id')->first();
    }

    public static function designsQuery(): Builder
    {
        $tenant = static::tenant();

        return Design::withoutGlobalScopes()
            ->where('is_active', true)
            ->when($tenant, fn ($q) => $q->where('tenant_id', $tenant->id));
    }

    public static function cartKey(): string
    {
        return 'cart_' . (static::tenant()?->id ?: 'default');
    }

    public static function cart(): array
    {
        $key = static::cartKey();
        $cart = session()->get($key);

        if ($cart === null && session()->has('cart')) {
            // Migrate a legacy cart only when every design belongs to this shop.
            $legacy = session()->get('cart', []);
            $tenantId = static::tenant()?->id;
            $valid = collect($legacy)->every(function ($item) use ($tenantId) {
                return Design::withoutGlobalScopes()
                    ->where('id', $item['id'] ?? null)
                    ->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId))
                    ->exists();
            });
            $cart = $valid ? $legacy : [];
            session()->put($key, $cart);
            session()->forget('cart');
        }

        return is_array($cart) ? $cart : [];
    }

    public static function putCart(array $cart): void
    {
        session()->put(static::cartKey(), $cart);
    }

    public static function forgetCart(): void
    {
        session()->forget(static::cartKey());
    }

    /**
     * Rebuild the cart from the database on every read. Session prices are
     * never trusted: design, name, image and price all come from this
     * tenant's current catalogue, and foreign/inactive designs drop out.
     */
    public static function validatedCart(): array
    {
        $validated = [];

        foreach (static::cart() as $item) {
            $designId = (int) ($item['id'] ?? 0);
            if ($designId <= 0) {
                continue;
            }

            $design = static::designsQuery()->where('id', $designId)->first();
            if (!$design) {
                continue;
            }

            $quantity = max(1, min(50, (int) ($item['quantity'] ?? 1)));
            $validated[$design->id] = [
                'id' => $design->id,
                'tenant_id' => $design->tenant_id,
                'branch_id' => $design->branch_id,
                'name' => $design->name,
                'price' => \App\Support\Money::fromPaisa(\App\Support\Money::toPaisa($design->price)),
                'quantity' => $quantity,
                'image' => $design->image,
                'design' => $design,
            ];
        }

        static::putCart(collect($validated)->map(fn ($item) => collect($item)->except('design')->all())->all());

        return $validated;
    }

    /** Cart money in integer paisa: subtotal + 5% tax + this shop's delivery fee. */
    public static function cartTotals(?array $validatedCart = null): array
    {
        $validatedCart ??= static::validatedCart();
        $subtotalPaisa = 0;

        foreach ($validatedCart as $item) {
            $subtotalPaisa += \App\Support\Money::toPaisa(
                \App\Support\Money::lineTotal((int) $item['quantity'], $item['price'])
            );
        }

        $taxPaisa = (int) round($subtotalPaisa * 0.05);
        $deliveryFeePaisa = $validatedCart ? static::deliveryFeePaisa() : 0;

        return [
            'subtotal_paisa' => $subtotalPaisa,
            'tax_paisa' => $taxPaisa,
            'delivery_fee_paisa' => $deliveryFeePaisa,
            'total_paisa' => $subtotalPaisa + $taxPaisa + $deliveryFeePaisa,
            'subtotal' => \App\Support\Money::fromPaisa($subtotalPaisa),
            'tax' => \App\Support\Money::fromPaisa($taxPaisa),
            'delivery_fee' => \App\Support\Money::fromPaisa($deliveryFeePaisa),
            'total' => \App\Support\Money::fromPaisa($subtotalPaisa + $taxPaisa + $deliveryFeePaisa),
        ];
    }

    /** The signed-in storefront customer, only when they belong to this shop. */
    public static function customer(): ?\App\Models\Customer
    {
        $customer = auth()->guard('customer')->user();
        if (!$customer instanceof \App\Models\Customer || !$customer->is_active) {
            return null;
        }

        $tenant = static::tenant();
        if ($tenant && (int) $customer->tenant_id !== (int) $tenant->id) {
            return null;
        }

        return $customer;
    }

    public static function orderSuccessUrl(\App\Models\Order $order): string
    {
        $slug = $order->tenant?->slug
            ?: \App\Models\Tenant::find($order->tenant_id)?->slug;

        if ($slug) {
            return route('storefront.order-success', ['tenantSlug' => $slug, 'order' => $order->id]);
        }

        return route('ecommerce.order-success', $order->id);
    }

    public static function trackOrderUrl(?\App\Models\Order $order = null): string
    {
        $slug = $order
            ? ($order->tenant?->slug ?: \App\Models\Tenant::find($order->tenant_id)?->slug)
            : static::tenant()?->slug;
        $params = $order ? ['order_number' => $order->order_number] : [];

        if ($slug) {
            return route('storefront.track-order', array_merge(['tenantSlug' => $slug], $params));
        }

        return route('ecommerce.track-order', $params);
    }

    public static function setting(string $key, $default = null)
    {
        $branch = static::branch();
        if ($branch) {
            $value = ShopSetting::withoutGlobalScopes()
                ->where('tenant_id', $branch->tenant_id)
                ->where('branch_id', $branch->id)
                ->where('key', $key)
                ->value('value');
            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        $tenant = static::tenant();
        if ($tenant) {
            $mainBranch = $tenant->branches()->where('is_active', true)->orderByDesc('is_main')->orderBy('id')->first();
            if ($mainBranch && (!$branch || $mainBranch->id !== $branch->id)) {
                $value = ShopSetting::withoutGlobalScopes()
                    ->where('tenant_id', $tenant->id)
                    ->where('branch_id', $mainBranch->id)
                    ->where('key', $key)
                    ->value('value');
                if ($value !== null && $value !== '') {
                    return $value;
                }
            }
        }

        $global = ShopSetting::withoutGlobalScopes()
            ->whereNull('branch_id')
            ->where('key', $key)
            ->value('value');
        if ($global !== null && $global !== '') {
            return $global;
        }

        return $default;
    }

    public static function deliveryFeePaisa(): int
    {
        return max(\App\Support\Money::toPaisa(static::setting('delivery_fee', 0)), 0);
    }

    public static function whatsappNumber(): ?string
    {
        $branch = static::branch();

        return static::setting('whatsapp_number')
            ?: $branch?->whatsapp
            ?: $branch?->phone
            ?: static::tenant()?->phone;
    }
}
