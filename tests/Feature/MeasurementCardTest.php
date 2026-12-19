<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Design;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeasurementCardTest extends TestCase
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

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = Tenant::create(['name' => 'Shop A', 'slug' => 'shop-a', 'owner_name' => 'Owner A', 'email' => 'a@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime', 'approval_status' => 'approved']);
        $this->tenantB = Tenant::create(['name' => 'Shop B', 'slug' => 'shop-b', 'owner_name' => 'Owner B', 'email' => 'b@test.local', 'status' => 'active', 'shop_mode' => 'multiple', 'subscription_type' => 'lifetime', 'approval_status' => 'approved']);
        $this->branchA = Branch::create(['tenant_id' => $this->tenantA->id, 'name' => 'A Main', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs', 'whatsapp' => '03001111111']);
        $this->branchB = Branch::create(['tenant_id' => $this->tenantB->id, 'name' => 'B Main', 'is_main' => true, 'is_active' => true, 'currency' => 'PKR', 'currency_symbol' => 'Rs', 'whatsapp' => '03002222222']);

        $this->adminA = User::factory()->create(['email' => 'admina@test.local', 'role' => 'admin', 'tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id]);
        $this->adminB = User::factory()->create(['email' => 'adminb@test.local', 'role' => 'admin', 'tenant_id' => $this->tenantB->id, 'branch_id' => $this->branchB->id]);

        $this->customerA = Customer::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'name' => 'Ali Raza', 'email' => 'ali@test.local', 'phone' => '03001234567', 'whatsapp_number' => '03001234567', 'is_active' => true]);
        $this->customerB = Customer::create(['tenant_id' => $this->tenantB->id, 'branch_id' => $this->branchB->id, 'name' => 'Bilal Khan', 'email' => 'bilal@test.local', 'phone' => '03007654321', 'whatsapp_number' => '03007654321', 'is_active' => true]);
        $this->designA = Design::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'name' => 'Alpha Suit', 'slug' => 'alpha-suit', 'category' => 'Suit', 'gender' => 'Male', 'price' => 5000, 'is_active' => true]);
    }

    private function cardPayload(array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $this->customerA->id,
            'name' => 'Shalwar Kameez',
            'length' => 29.5,
            'sleeves' => 24,
            'shoulders' => 17.5,
            'neck' => 15.5,
            'chest' => 43,
            'hip' => 22,
            'shalwar_length' => 40,
            'bottom' => 18,
            'waist' => 34,
            'collar_style' => 'ban',
            'cuff_style' => 'choras',
            'pocket_style' => 'side',
            'daman_style' => 'gol',
            'placket_style' => 'buttons',
            'style_options' => [
                'extra_options' => ['double_silai', 'cufflink'],
                'garment' => ['Shalwar Kameez'],
                'color' => ['White'],
            ],
        ], $overrides);
    }

    private function makeCardMeasurement(array $overrides = []): Measurement
    {
        $this->actingAs($this->adminA)
            ->post(route('measurements.store'), $this->cardPayload($overrides))
            ->assertSessionHasNoErrors();

        return Measurement::latest('id')->firstOrFail();
    }

    private function makeMeasurementRecord(string $name, bool $tenantB = false): Measurement
    {
        return Measurement::create([
            'tenant_id' => $tenantB ? $this->tenantB->id : $this->tenantA->id,
            'branch_id' => $tenantB ? $this->branchB->id : $this->branchA->id,
            'customer_id' => $tenantB ? $this->customerB->id : $this->customerA->id,
            'name' => $name,
            'length' => 29.5,
            'chest' => 43,
        ]);
    }

    /** @return array<int, array{value: string, label: string, selected: bool}> */
    private function suitProfileOptions(string $html): array
    {
        $this->assertMatchesRegularExpression('/<select[^>]*name="name"[^>]*id="suitProfileSelect"[^>]*>(.*?)<\/select>/s', $html);
        preg_match('/<select[^>]*name="name"[^>]*id="suitProfileSelect"[^>]*>(.*?)<\/select>/s', $html, $selectMatch);
        preg_match_all('/<option\s+value="([^"]*)"([^>]*)>(.*?)<\/option>/s', $selectMatch[1], $optionMatches, PREG_SET_ORDER);

        return array_map(fn (array $option) => [
            'value' => html_entity_decode($option[1], ENT_QUOTES, 'UTF-8'),
            'label' => trim(html_entity_decode(strip_tags($option[3]), ENT_QUOTES, 'UTF-8')),
            'selected' => str_contains($option[2], 'selected'),
        ], $optionMatches);
    }

    public function test_card_form_saves_styles_options_and_numbers(): void
    {
        $measurement = $this->makeCardMeasurement();

        $this->assertSame('ban', $measurement->collar_style);
        $this->assertSame('choras', $measurement->cuff_style);
        $this->assertSame('side', $measurement->pocket_style);
        $this->assertSame('gol', $measurement->daman_style);
        $this->assertSame('buttons', $measurement->placket_style);
        $this->assertSame(['double_silai', 'cufflink'], $measurement->extraOptions());
        $this->assertSame(['Shalwar Kameez'], $measurement->style_options['garment']);
        $this->assertSame('29.5', $measurement->cardValue('length'));
        $this->assertSame('24', $measurement->cardValue('sleeves'));
        $this->assertSame(
            'Collar: Ban · Cuff: Square · Pocket: Side · Daman: Round · Placket: Buttons · Double Silai, Cufflink',
            $measurement->styleSummary()
        );
    }

    public function test_invalid_style_and_extra_option_are_rejected(): void
    {
        $this->actingAs($this->adminA)
            ->post(route('measurements.store'), $this->cardPayload(['collar_style' => 'triangle']))
            ->assertSessionHasErrors('collar_style');

        $this->actingAs($this->adminA)
            ->post(route('measurements.store'), $this->cardPayload([
                'style_options' => ['extra_options' => ['gold_buttons']],
            ]))
            ->assertSessionHasErrors('style_options.extra_options.0');

        $this->assertSame(0, Measurement::count());
    }

    public function test_create_edit_and_show_pages_render_the_card(): void
    {
        $this->actingAs($this->adminA)->get(route('measurements.create'))
            ->assertOk()
            ->assertSee('Lambai')
            ->assertSee('Chaati')
            ->assertSee('Collar')
            ->assertSee('Double Silai');

        $measurement = $this->makeCardMeasurement();

        $this->actingAs($this->adminA)->get(route('measurements.edit', $measurement))
            ->assertOk()
            ->assertSee('value="ban"', false)
            ->assertSee('29.5');

        $this->actingAs($this->adminA)->get(route('measurements.show', $measurement))
            ->assertOk()
            ->assertSee('Card No.')
            ->assertSee('Ban')
            ->assertSee('Double Silai')
            ->assertSee('Print Card Slip');
    }

    public function test_create_and_edit_pages_hide_sidebar_but_index_keeps_it(): void
    {
        $measurement = $this->makeCardMeasurement();

        $this->actingAs($this->adminA)->get(route('measurements.create'))
            ->assertOk()
            ->assertDontSee('id="admin-sidebar"', false)
            ->assertDontSee('id="sidebar-backdrop"', false)
            ->assertDontSee('id="mobile-menu-btn"', false)
            ->assertSee('Back to Measurements')
            ->assertSee(route('measurements.index'), false);

        $this->actingAs($this->adminA)->get(route('measurements.edit', $measurement))
            ->assertOk()
            ->assertDontSee('id="admin-sidebar"', false)
            ->assertDontSee('id="sidebar-backdrop"', false)
            ->assertDontSee('id="mobile-menu-btn"', false)
            ->assertSee('Back to Measurements');

        $this->actingAs($this->adminA)->get(route('measurements.index'))
            ->assertOk()
            ->assertSee('id="admin-sidebar"', false);
    }

    public function test_suit_profile_dropdown_contains_only_existing_measurement_suits_plus_add_new(): void
    {
        $this->designA->delete();
        $this->makeMeasurementRecord('Shalwar Kameez');
        $this->makeMeasurementRecord('Kurta Pajama');
        $this->makeMeasurementRecord('  shalwar   kameez ');
        $this->makeMeasurementRecord('Beta Secret Suit', tenantB: true);

        $response = $this->actingAs($this->adminA)->get(route('measurements.create'))->assertOk();
        $options = $this->suitProfileOptions($response->getContent());

        $this->assertSame(['', 'Kurta Pajama', 'Shalwar Kameez', '__new__'], array_column($options, 'value'));
        $this->assertSame('+ Naya Suit Profile add karen', $options[3]['label']);
        $response->assertDontSee('Beta Secret Suit')
            ->assertDontSee('id="suitTypes"', false)
            ->assertDontSee('<datalist', false);
    }

    public function test_suit_profile_dropdown_includes_only_this_tenants_design_names(): void
    {
        Design::create(['tenant_id' => $this->tenantA->id, 'branch_id' => $this->branchA->id, 'name' => 'Royal Sherwani', 'slug' => 'royal-sherwani-a', 'category' => 'Sherwani', 'gender' => 'Male', 'price' => 18000, 'is_active' => true]);
        Design::create(['tenant_id' => $this->tenantB->id, 'branch_id' => $this->branchB->id, 'name' => 'Beta Design Suit', 'slug' => 'beta-design-suit', 'category' => 'Suit', 'gender' => 'Male', 'price' => 7000, 'is_active' => true]);

        $response = $this->actingAs($this->adminA)->get(route('measurements.create'))->assertOk();
        $values = array_column($this->suitProfileOptions($response->getContent()), 'value');

        $this->assertContains('Alpha Suit', $values);
        $this->assertContains('Royal Sherwani', $values);
        $this->assertNotContains('Beta Design Suit', $values);
    }

    public function test_add_new_suit_profile_saves_normalized_name_and_then_appears_in_dropdown(): void
    {
        $this->actingAs($this->adminA)
            ->post(route('measurements.store'), $this->cardPayload([
                'name' => '__new__',
                'new_suit_profile' => '  Prince   Coat  ',
            ]))
            ->assertSessionHasNoErrors();

        $measurement = Measurement::latest('id')->firstOrFail();
        $this->assertSame('Prince Coat', $measurement->name);

        $response = $this->actingAs($this->adminA)->get(route('measurements.create'))->assertOk();
        $this->assertContains('Prince Coat', array_column($this->suitProfileOptions($response->getContent()), 'value'));

        $this->actingAs($this->adminA)
            ->post(route('measurements.store'), $this->cardPayload([
                'name' => '__new__',
                'new_suit_profile' => '',
            ]))
            ->assertSessionHasErrors('new_suit_profile');

        $this->actingAs($this->adminA)
            ->post(route('measurements.store'), $this->cardPayload(['name' => '']))
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Measurement::count());
    }

    public function test_edit_preselects_current_suit_profile(): void
    {
        $measurement = $this->makeMeasurementRecord('Kurta Pajama');

        $response = $this->actingAs($this->adminA)->get(route('measurements.edit', $measurement))->assertOk();
        $options = $this->suitProfileOptions($response->getContent());
        $selected = array_values(array_filter($options, fn (array $option) => $option['selected']));

        $this->assertCount(1, $selected);
        $this->assertSame('Kurta Pajama', $selected[0]['value']);
    }

    public function test_print_slip_renders_selected_styles_numbers_and_card_number(): void
    {
        $measurement = $this->makeCardMeasurement();

        $this->actingAs($this->adminA)->get(route('measurements.print', $measurement))
            ->assertOk()
            ->assertSee('Measurement Card')
            ->assertSee((string) $measurement->id)
            ->assertSee('29.5')
            ->assertSee('43')
            ->assertSee('Ali Raza')
            ->assertSee('Double Silai')
            ->assertSee('Cutting Master');
    }

    public function test_copy_to_order_carries_style_summary_to_item_show_and_invoice(): void
    {
        $measurement = $this->makeCardMeasurement();

        // Order-create page prefills the style summary + style-builder radios.
        $this->actingAs($this->adminA)
            ->get(route('orders.create', ['customer_id' => $this->customerA->id, 'measurement_id' => $measurement->id]))
            ->assertOk()
            ->assertSee('Collar: Ban');

        $this->actingAs($this->adminA)->post(route('orders.store'), [
            'customer_id' => $this->customerA->id,
            'measurement_id' => $measurement->id,
            'order_date' => now()->toDateString(),
            'delivery_date' => now()->addDays(7)->toDateString(),
            'items' => [[
                'design_id' => $this->designA->id,
                'quantity' => 1,
                'unit_price' => 5000,
            ]],
            'paid_amount' => 0,
            'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();

        $order = Order::latest('id')->firstOrFail();
        $item = $order->items->first();
        $this->assertNotNull($item);
        $this->assertStringContainsString('Collar: Ban', (string) $item->customization_notes);
        $this->assertStringContainsString('Double Silai', (string) $item->customization_notes);

        $this->actingAs($this->adminA)->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Measurement Card:')
            ->assertSee('Collar: Ban');

        $this->actingAs($this->adminA)->get(route('invoices.a4', $order))
            ->assertOk()
            ->assertSee('Style:')
            ->assertSee('Collar: Ban');
    }

    public function test_cross_tenant_measurement_is_not_visible(): void
    {
        $measurement = $this->makeCardMeasurement();

        $this->actingAs($this->adminB)->get(route('measurements.show', $measurement))->assertNotFound();
        $this->actingAs($this->adminB)->get(route('measurements.print', $measurement))->assertNotFound();
        $this->actingAs($this->adminB)->get(route('measurements.edit', $measurement))->assertNotFound();
    }

    public function test_legacy_style_options_survive_card_update(): void
    {
        $measurement = $this->makeCardMeasurement();

        $this->actingAs($this->adminA)
            ->put(route('measurements.update', $measurement), $this->cardPayload([
                'collar_style' => 'gol',
                'style_options' => ['extra_options' => ['embroidery']],
            ]))
            ->assertSessionHasNoErrors();

        $measurement->refresh();
        $this->assertSame('gol', $measurement->collar_style);
        $this->assertSame(['embroidery'], $measurement->extraOptions());
        // Legacy garment/color data from the first save is preserved.
        $this->assertSame(['Shalwar Kameez'], $measurement->style_options['garment']);
        $this->assertSame(['White'], $measurement->style_options['color']);
    }
}
