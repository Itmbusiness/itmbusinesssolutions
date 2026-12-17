<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrivateCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_tracking_and_account_responses_cannot_be_stored_in_caches(): void
    {
        $this->withoutVite();
        $lead = Lead::factory()->create();
        $lookup = $this->post(route('track.lookup'), [
            'reference' => $lead->reference,
            'email' => $lead->email,
        ])->assertOk()->assertSee($lead->reference);
        $this->assertTrue($lookup->baseResponse->headers->hasCacheControlDirective('no-store'));

        $dashboard = $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk();
        $quotes = $this->get(route('client-quotes.index'))->assertOk();
        $this->assertTrue($dashboard->baseResponse->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($quotes->baseResponse->headers->hasCacheControlDirective('no-store'));
    }

    public function test_read_only_guest_pages_emit_public_cache_headers_while_forms_utm_and_authenticated_requests_bypass(): void
    {
        $this->withoutVite();

        $home = $this->get(route('home'))->assertOk();
        $home->assertHeader('X-LiteSpeed-Cache-Control', 'public, max-age=300');
        $this->assertTrue($home->baseResponse->headers->hasCacheControlDirective('public'));
        $this->assertSame([], $home->baseResponse->headers->getCookies());

        $tool = $this->get(route('tools.show', 'company-registration-cost-calculator'))->assertOk();
        $tool->assertHeader('X-LiteSpeed-Cache-Control', 'public, max-age=300');

        // UTM query parameters bypass public cache so attribution is recorded in session.
        $utm = $this->get('/?utm_source=google')->assertOk();
        $utm->assertHeaderMissing('X-LiteSpeed-Cache-Control');

        // Form pages with CSRF tokens never get public cache headers.
        $quote = $this->get(route('quote.create'))->assertOk();
        $quote->assertHeaderMissing('X-LiteSpeed-Cache-Control');

        // Authenticated visitors bypass public cache.
        $signedIn = $this->actingAs(User::factory()->create())->get(route('home'))->assertOk();
        $signedIn->assertHeaderMissing('X-LiteSpeed-Cache-Control');

        // Admin CMS writes purge LiteSpeed cache.
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)
            ->put(route('admin.settings.update'), ['settings' => ['contact.phone' => '+263 24 000 0000']])
            ->assertRedirect()
            ->assertHeader('X-LiteSpeed-Purge', '*');
    }
}
