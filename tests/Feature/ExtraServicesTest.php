<?php

namespace Tests\Feature;

use App\Models\CatalogueItem;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExtraServicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_new_services_are_published_and_shareable(): void
    {
        $this->assertSame(1, ServiceCategory::where('slug', 'digital-creative-services')->count());

        foreach (['duns-number-registration', 'graphic-design', 'web-development'] as $slug) {
            $service = Service::where('slug', $slug)->sole();
            $this->assertTrue($service->is_published);
            $this->assertNull($service->price_cents);
            $this->assertTrue(CatalogueItem::where('source_type', 'service')->where('source_id', $service->id)->sole()->isShareable());
            $this->get(route('services.show', $service))->assertOk()->assertSee($service->name);
        }

        $this->get(route('services.index'))->assertOk()->assertSee('Digital and Creative Services')->assertSee('Graphic Design')->assertSee('Web Development');
        $this->get(route('catalogue.index'))->assertOk()->assertSee('D-U-N-S Number Registration Support')->assertSee('Graphic Design')->assertSee('Web Development');
        $this->get(route('services.show', 'duns-number-registration'))
            ->assertOk()
            ->assertSee('Dun &amp; Bradstreet', false)
            ->assertSee('Dun &amp; Bradstreet does not charge for a standard D-U-N-S Number request', false)
            ->assertSee('ITM Business Solutions may charge a separately quoted fee');
        $this->get(route('services.show', 'graphic-design'))->assertOk()->assertDontSee('Authority / third-party fee');
        $this->get(route('quote.create', ['service' => 'graphic-design']))
            ->assertOk()
            ->assertSee('Request a quotation for Graphic Design');
    }

    public function test_migration_does_not_replace_owner_edits_when_reapplied(): void
    {
        $service = Service::where('slug', 'graphic-design')->sole();
        $service->update(['summary' => 'Custom owner description']);

        $migration = require database_path('migrations/2026_12_23_150000_add_duns_and_digital_services.php');
        $migration->up();

        $this->assertSame('Custom owner description', $service->fresh()->summary);
        $this->assertSame(1, Service::where('slug', 'graphic-design')->count());
        $this->assertSame(1, CatalogueItem::where('source_type', 'service')->where('source_id', $service->id)->count());
    }
}
