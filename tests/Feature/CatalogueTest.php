<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CatalogueItem;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
        $item = CatalogueItem::where('source_type', 'package')->where('source_id', $package->id)->sole();
        $this->assertSame('US$150', $item->price());
        $this->assertStringContainsString('Pvt Ltd Complete', $item->shareText());
        $this->get(route('admin.catalogue.index'))->assertOk()->assertSee('US$150');
        $this->get(route('catalogue.index'))->assertOk()->assertSee('Pvt Ltd Complete');

        $package->update(['pricing_lines' => [['label' => 'Registration', 'billing' => 'once', 'amount_cents' => 17500]]]);
        $this->assertSame('US$175', CatalogueItem::findOrFail($item->id)->price());
        $this->actingAs($admin)->patch(route('admin.catalogue.update', $item), ['position' => 2, 'is_active' => 0])->assertSessionHasNoErrors();
        $this->assertFalse($item->refresh()->isShareable());
        $this->get(route('catalogue.index'))->assertOk()->assertDontSee('Pvt Ltd Complete');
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
        $this->assertDatabaseMissing('catalogue_items', ['source_type' => 'package', 'source_id' => $package->id]);
    }

    public function test_staff_can_manage_catalogue_copy_image_and_public_visibility(): void
    {
        Storage::fake('public_images');
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $package = Package::create(['slug' => 'test-offer', 'name' => 'Launch Support', 'summary' => 'Base summary', 'is_published' => true]);
        $this->actingAs($admin)->post(route('admin.catalogue.store'), ['item_key' => 'package:'.$package->id])->assertSessionHasNoErrors();
        $item = CatalogueItem::where('source_type', 'package')->where('source_id', $package->id)->sole();

        $this->patch(route('admin.catalogue.update', $item), [
            'position' => 1, 'is_active' => 1, 'description' => 'Clear, practical business launch support.',
        ])->assertSessionHasNoErrors();
        $this->post(route('admin.catalogue.image', $item), ['image' => UploadedFile::fake()->image('offer.jpg', 800, 500)])->assertSessionHasNoErrors();
        $path = $item->refresh()->image_path;
        $this->assertNotNull($path);
        Storage::disk('public_images')->assertExists(str_replace('images/uploads/', '', $path));
        $this->get(route('admin.catalogue.index', ['q' => 'Launch Support']))->assertOk()->assertSee('Clear, practical business launch support.');
        $this->get(route('catalogue.index', ['q' => 'Launch Support', 'group' => 'package']))->assertOk()->assertSee('Clear, practical business launch support.');

        $this->delete(route('admin.catalogue.image.destroy', $item))->assertSessionHasNoErrors();
        Storage::disk('public_images')->assertMissing(str_replace('images/uploads/', '', $path));
        $this->assertNull($item->refresh()->image_path);
        $this->patch(route('admin.catalogue.update', $item), ['position' => 1, 'is_active' => 0])->assertSessionHasNoErrors();
        $this->get(route('catalogue.index'))->assertOk()->assertDontSee('Launch Support');
        $this->get(route('admin.catalogue.index'))->assertOk()->assertSee('Launch Support');
    }
}
