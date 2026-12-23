<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Package;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlagshipPackageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_package_prices_and_quote_links_are_visible_on_both_entry_points(): void
    {
        $category = ServiceCategory::create([
            'slug' => 'company-registration',
            'name' => 'Company Registration',
            'is_published' => true,
        ]);

        $service = Service::create([
            'service_category_id' => $category->id,
            'slug' => 'private-limited-company-registration',
            'name' => 'Private Limited Company Registration',
            'is_published' => true,
        ]);

        $unpriced = Package::create(['slug' => 'quote-only', 'name' => 'Quote-only package', 'is_published' => true]);

        $this->get(route('packages'))
            ->assertOk()
            ->assertSee('Recommended for a new Pvt Ltd')
            ->assertSee('Package comparison table')
            ->assertSee('Book a consultation')
            ->assertSeeInOrder(['Pvt Ltd Launch and Compliance', 'US$1,450', 'US$1,260', 'Pvt Ltd company registration', 'US$150', $unpriced->name])
            ->assertSee(route('quote.create', ['package' => Package::FLAGSHIP_SLUG]))
            ->assertSee(route('quote.create', ['package' => $unpriced->slug]));

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Recommended for a new Pvt Ltd', 'Pvt Ltd Launch and Compliance', 'US$1,450', 'US$1,260'])
            ->assertSee(route('quote.create', ['package' => Package::FLAGSHIP_SLUG]));

        $this->get(route('services.show', $service))
            ->assertOk()
            ->assertSeeInOrder(['Pvt Ltd Launch and Compliance', 'US$1,450', 'US$1,260', 'Pvt Ltd company registration', 'US$150'])
            ->assertSee(route('quote.create', ['package' => Package::FLAGSHIP_SLUG, 'service' => $service->slug]));
    }

    public function test_an_admin_can_edit_prices_and_leave_other_packages_unpriced(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $package = Package::where('slug', Package::FLAGSHIP_SLUG)->sole();

        $this->actingAs($admin)->get(route('admin.packages.edit', $package))
            ->assertOk()
            ->assertSee('Package pricing (USD)');

        $this->put(route('admin.packages.update', $package), [
            'slug' => $package->slug,
            'name' => $package->name,
            'is_published' => '1',
            'pricing_lines' => [
                ['label' => 'Setup', 'amount' => '150.25', 'billing' => 'one_time'],
                ['label' => 'Annual support', 'amount' => '1260', 'billing' => 'annual'],
                ['label' => '', 'amount' => '', 'billing' => 'annual'],
            ],
        ])->assertSessionHasNoErrors();

        $package->refresh();
        $this->assertSame(15025, $package->pricing_lines[0]['amount_cents']);
        $this->assertCount(2, $package->pricing_lines);

        $this->get(route('packages'))
            ->assertSee('US$1,410.25')
            ->assertSee('US$1,260')
            ->assertSee('<th scope="row">Setup</th>', false)
            ->assertDontSee('<th scope="row">ZIMRA registration and TIN setup</th>', false);

        $this->post(route('admin.packages.store'), [
            'name' => 'Ask for pricing',
            'pricing_lines' => [['label' => '', 'amount' => '', 'billing' => 'annual']],
            'is_published' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertNull(Package::where('slug', 'ask-for-pricing')->sole()->pricing_lines);
    }

    public function test_registration_only_and_annual_compliance_are_priced_offers(): void
    {
        $registration = Package::where('slug', 'pvt-ltd-registration-only')->sole();
        $maintenance = Package::where('slug', 'existing-pvt-ltd-compliance')->sole();
        $this->assertSame(15000, $registration->firstYearCents());
        $this->assertSame(0, $registration->renewalCents());
        $this->assertSame(126000, $maintenance->firstYearCents());
        $this->assertSame(126000, $maintenance->renewalCents());

        $this->get(route('packages'))->assertOk()->assertSee('One-time price')
            ->assertSee('Pvt Ltd Annual Compliance')
            ->assertSee(route('quote.create', ['package' => $registration->slug]))
            ->assertSee(route('quote.create', ['package' => $maintenance->slug]));
    }

    public function test_an_admin_cannot_save_an_incomplete_price_line(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->post(route('admin.packages.store'), [
            'name' => 'Incomplete pricing',
            'pricing_lines' => [['label' => 'Bookkeeping', 'amount' => '', 'billing' => 'annual']],
        ])->assertSessionHasErrors('pricing_lines.0.amount');

        $this->assertDatabaseMissing('packages', ['slug' => 'incomplete-pricing']);
    }
}
