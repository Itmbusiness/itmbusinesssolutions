<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CatalogueItem;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_staff_can_curate_published_offers_with_live_prices(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $package = Package::create([
            'slug' => 'pvt-ltd-test',
            'name' => 'Pvt Ltd Complete',
            'is_published' => true,
            'pricing_lines' => [['label' => 'Registration', 'billing' => 'once', 'amount_cents' => 15000]],
        ]);

        $this->actingAs($admin)->post(route('admin.catalogue.store'), ['item_key' => 'package:'.$package->id])->assertSessionHasNoErrors();
        $item = CatalogueItem::sole();
        $this->assertSame('US$150', $item->price());
        $this->assertStringContainsString('Pvt Ltd Complete', $item->shareText());
        $this->get(route('admin.catalogue.index'))->assertOk()->assertSee('US$150');

        $package->update(['pricing_lines' => [['label' => 'Registration', 'billing' => 'once', 'amount_cents' => 17500]]]);
        $this->assertSame('US$175', $item->price());
        $this->actingAs($admin)->patch(route('admin.catalogue.update', $item), ['position' => 2, 'is_active' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($item->refresh()->isShareable());
        $this->actingAs($admin)->delete(route('admin.catalogue.destroy', $item))->assertSessionHasNoErrors();
        $this->assertModelExists($package);
    }

    public function test_catalogue_is_admin_only_and_unpublished_offers_cannot_be_added(): void
    {
        $package = Package::create(['slug' => 'hidden-test', 'name' => 'Hidden', 'is_published' => false]);
        $client = User::factory()->create();
        $this->actingAs($client)->get(route('admin.catalogue.index'))->assertForbidden();
        $this->actingAs($client)->post(route('admin.catalogue.store'), ['item_key' => 'package:'.$package->id])->assertForbidden();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->post(route('admin.catalogue.store'), ['item_key' => 'package:'.$package->id])->assertSessionHasErrors('item_key');
        $this->assertDatabaseCount('catalogue_items', 0);
    }
}
