<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Package;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicePricingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_combined_registration_and_tax_clearance_package_is_published_at_200_usd(): void
    {
        $combined = Package::where('slug', 'pvt-ltd-and-tax-clearance')->sole();

        $this->assertTrue($combined->is_published);
        $this->assertSame(20000, $combined->firstYearCents());
        $this->assertSame(0, $combined->renewalCents());

        $this->get(route('packages'))
            ->assertOk()
            ->assertSee('Company Registration + Tax Clearance')
            ->assertSee('US$200')
            ->assertSee(route('quote.create', ['package' => $combined->slug]));
    }

    public function test_public_service_pages_display_formatted_prices_and_fallback_when_unpriced(): void
    {
        $category = ServiceCategory::create([
            'slug' => 'tax-compliance',
            'name' => 'Tax Compliance',
            'is_published' => true,
        ]);

        $priced = Service::create([
            'service_category_id' => $category->id,
            'slug' => 'tax-returns-submission',
            'name' => 'Tax Returns Submission',
            'price_cents' => 3000,
            'price_is_starting' => true,
            'price_unit' => 'per return',
            'is_published' => true,
        ]);

        $unpriced = Service::create([
            'service_category_id' => $category->id,
            'slug' => 'custom-advisory',
            'name' => 'Custom Advisory',
            'is_published' => true,
        ]);

        $this->get(route('services.index'))
            ->assertOk()
            ->assertSee('From US$30 per return');

        $this->get(route('services.category', $category))
            ->assertOk()
            ->assertSee('From US$30 per return');

        $this->get(route('services.show', $priced))
            ->assertOk()
            ->assertSee('From US$30 per return');

        $this->get(route('services.show', $unpriced))
            ->assertOk()
            ->assertSee('Quoted after assessment');
    }

    public function test_admin_can_update_and_clear_service_prices_and_negative_values_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $category = ServiceCategory::create([
            'slug' => 'branding',
            'name' => 'Branding',
            'is_published' => true,
        ]);
        $service = Service::create([
            'service_category_id' => $category->id,
            'slug' => 'professional-logo-design',
            'name' => 'Professional Logo Design',
            'is_published' => true,
        ]);

        $this->actingAs($admin);

        $this->put(route('admin.services.update', $service), [
            'service_category_id' => $category->id,
            'name' => $service->name,
            'slug' => $service->slug,
            'price' => '-50',
            'is_published' => '1',
        ])->assertSessionHasErrors('price');

        $this->put(route('admin.services.update', $service), [
            'service_category_id' => $category->id,
            'name' => $service->name,
            'slug' => $service->slug,
            'price' => '75.00',
            'price_is_starting' => '0',
            'price_unit' => '',
            'is_published' => '1',
        ])->assertSessionHasNoErrors();

        $service->refresh();
        $this->assertSame(7500, $service->price_cents);
        $this->assertFalse($service->price_is_starting);
        $this->assertSame('US$75', $service->formattedPrice());

        $this->put(route('admin.services.update', $service), [
            'service_category_id' => $category->id,
            'name' => $service->name,
            'slug' => $service->slug,
            'price' => '',
            'is_published' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertNull($service->refresh()->price_cents);
        $this->assertNull($service->formattedPrice());
    }
}
