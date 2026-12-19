<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Design;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionFunction;
use Tests\TestCase;

/**
 * Regression guard for the 2026-12-19 Laragon error:
 * "Call to undefined function storefront_route()".
 *
 * Phase 3 added app/helpers.php and registered it in composer.json
 * autoload.files. A `git pull` alone does not refresh Composer's
 * generated autoloader, so a machine that skips `composer install`
 * (or `composer dump-autoload`) after pulling has the helper file on
 * disk but never loaded. These tests fail loudly in that state and
 * prove the key storefront pages render with the helper available.
 */
class StorefrontHelperRegressionTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private Branch $branch;
    private Design $design;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Helper Shop', 'slug' => 'helper-shop', 'owner_name' => 'Owner',
            'email' => 'helper@test.local', 'status' => 'active', 'shop_mode' => 'multiple',
            'subscription_type' => 'lifetime', 'approval_status' => 'approved',
        ]);
        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Helper Main', 'is_main' => true,
            'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs',
            'whatsapp' => '03001111111',
        ]);
        $this->design = Design::create([
            'tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id,
            'name' => 'Helper Suit', 'slug' => 'helper-suit', 'category' => 'Suit',
            'gender' => 'Male', 'price' => 5000, 'is_active' => true,
        ]);
    }

    public function test_storefront_route_helper_is_loaded_via_composer_autoload(): void
    {
        $this->assertTrue(
            function_exists('storefront_route'),
            'storefront_route() is not loaded. Run: composer dump-autoload (a git pull does not refresh the autoloader).'
        );

        // The function must come from this app's helper file, not a stub.
        $file = str_replace('\\', '/', (new ReflectionFunction('storefront_route'))->getFileName());
        $this->assertStringEndsWith('app/helpers.php', $file);

        // composer.json must keep the files entry that loads the helper.
        $composer = json_decode(file_get_contents(base_path('composer.json')), true);
        $this->assertContains('app/helpers.php', $composer['autoload']['files'] ?? []);

        // The generated autoloader must actually reference the helper.
        // This is the exact stale-autoload state behind the Laragon error:
        // composer.json changed on pull, vendor/composer/* did not.
        $autoloadFiles = base_path('vendor/composer/autoload_files.php');
        $this->assertFileExists($autoloadFiles, 'Composer autoloader is missing. Run: composer install');
        $this->assertStringContainsString(
            "/app/helpers.php'",
            file_get_contents($autoloadFiles),
            'vendor/composer/autoload_files.php does not load app/helpers.php. Run: composer dump-autoload'
        );
    }

    /**
     * Phase 3's only autoload change was the helpers.php files entry; its
     * new classes are plain PSR-4 under the unchanged App\ mapping. They
     * resolve without a dump on a normal autoloader, but an optimized /
     * authoritative classmap (composer dump-autoload -o) only finds them
     * after regeneration — same fix as the helper: composer dump-autoload.
     */
    public function test_phase3_classes_are_autoloadable(): void
    {
        $classes = [
            \App\Http\Controllers\NewsletterSubscriberController::class,
            \App\Http\Controllers\ShopRegistrationController::class,
            \App\Http\Controllers\SubscriptionController::class,
            \App\Http\Middleware\ResolveStorefrontTenant::class,
            \App\Models\NewsletterSubscriber::class,
            \App\Models\SubscriptionPayment::class,
            \App\Services\CommissionService::class,
            \App\Services\CustomerLedgerService::class,
            \App\Services\StorefrontContext::class,
            \App\Services\SubscriptionService::class,
            \App\Services\TenantOnboardingService::class,
        ];

        foreach ($classes as $class) {
            $this->assertTrue(
                class_exists($class),
                "{$class} is not autoloadable. Run: composer dump-autoload"
            );
        }
    }

    public function test_storefront_route_generates_slug_and_fallback_urls(): void
    {
        // Inside a tenant shop, links stay under /shop/{slug}/...
        session(['active_tenant_slug' => 'helper-shop']);
        $this->assertStringContainsString('/shop/helper-shop/shop', storefront_route('shop'));
        $this->assertStringContainsString('/shop/helper-shop/cart', storefront_route('cart'));
        $this->assertStringContainsString(
            '/shop/helper-shop/design/helper-suit',
            storefront_route('design', 'helper-suit')
        );

        // Outside any shop context, the legacy /ecommerce URLs are the fallback.
        session()->forget('active_tenant_slug');
        $this->assertStringContainsString('/ecommerce/shop', storefront_route('shop'));
    }

    public function test_key_storefront_pages_render(): void
    {
        $slug = ['tenantSlug' => 'helper-shop'];

        // Public pages whose layouts call storefront_route() directly
        // (header/footer partials, staff login page).
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();

        // Tenant storefront pages.
        $this->get(route('storefront.home', $slug))->assertOk();
        $this->get(route('storefront.shop', $slug))->assertOk()->assertSee('Helper Suit');
        $this->get(route('storefront.design', $slug + ['slug' => 'helper-suit']))
            ->assertOk()->assertSee('Helper Suit');
        $this->get(route('storefront.cart', $slug))->assertOk();
        $this->get(route('storefront.track-order', $slug))->assertOk();
        $this->get(route('storefront.login', $slug))->assertOk();
        $this->get(route('storefront.register', $slug))->assertOk();
        $this->get(route('storefront.booking.public', $slug))->assertOk();

        // Checkout with an empty cart redirects back to the cart through
        // storefront_route(), keeping the tenant slug in the URL.
        $this->get(route('storefront.checkout', $slug))
            ->assertRedirect(route('storefront.cart', $slug));

        // Legacy /ecommerce alias renders too.
        $this->get(route('ecommerce.shop'))->assertOk();
    }

    /**
     * Slug routes carry two parameters ({tenantSlug} + one more). Scalar
     * controller arguments receive values positionally, so design detail
     * and cart removal must read their parameter by name — otherwise the
     * design page 404s and cart removal silently does nothing.
     */
    public function test_slug_route_parameters_reach_design_and_cart_remove(): void
    {
        $slug = ['tenantSlug' => 'helper-shop'];

        // Own design renders on the slug route (not just the legacy alias).
        $this->get(route('storefront.design', $slug + ['slug' => 'helper-suit']))
            ->assertOk()->assertSee('Helper Suit');
        $this->get(route('ecommerce.design', ['slug' => 'helper-suit']))
            ->assertOk()->assertSee('Helper Suit');

        // Add then remove through the slug routes; the cart must end empty.
        $this->post(route('storefront.cart.add', $slug), [
            'design_id' => $this->design->id, 'quantity' => 1,
        ])->assertRedirect(route('storefront.cart', $slug));
        $this->assertCount(1, session('cart_' . $this->tenant->id, []));

        $this->delete(route('storefront.cart.remove', $slug + ['designId' => $this->design->id]))
            ->assertRedirect(route('storefront.cart', $slug));
        $this->assertSame([], session('cart_' . $this->tenant->id, []));
    }

    public function test_guest_checkout_lands_on_rendered_order_success_page(): void
    {
        $slug = ['tenantSlug' => 'helper-shop'];

        $response = $this->withSession([
            'cart_' . $this->tenant->id => [[
                'id' => $this->design->id, 'name' => 'Helper Suit',
                'price' => 5000, 'quantity' => 1,
            ]],
        ])->post(route('storefront.checkout.process', $slug), [
            'name' => 'Guest Buyer', 'email' => 'guest@test.local', 'phone' => '03007777777',
            'address' => 'Street 1', 'city' => 'Lahore', 'payment_method' => 'cash',
        ]);

        $response->assertRedirect();
        $successUrl = $response->headers->get('Location');
        $this->assertStringContainsString('/shop/helper-shop/order-success/', $successUrl);

        // The confirmation page renders for the guest session that placed
        // the order, on both the slug route and the legacy alias.
        $this->get($successUrl)->assertOk();

        $orderId = (int) basename(parse_url($successUrl, PHP_URL_PATH));
        $this->get(route('ecommerce.order-success', ['order' => $orderId]))->assertOk();
    }
}
