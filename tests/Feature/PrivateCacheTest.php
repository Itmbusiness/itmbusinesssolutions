<?php

namespace Tests\Feature;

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
}
