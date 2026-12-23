<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\ClientQuoteIssued;
use App\Models\ClientQuote;
use App\Models\Lead;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ClientQuoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_quote_can_be_accepted_once_by_its_own_client_and_used_for_activation(): void
    {
        Mail::fake();
        $this->withoutVite();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $client = User::factory()->create();
        $package = Package::where('slug', Package::FLAGSHIP_SLUG)->sole();
        $lead = Lead::factory()->create([
            'user_id' => null,
            'email' => $client->email,
            'package_snapshot' => ['slug' => $package->slug, 'name' => $package->name],
        ]);

        $payload = [
            'title' => 'First proposal',
            'first_year' => '1450.50',
            'renewal' => '1250.40',
            'scope' => 'Registry filing and tax preparation.',
            'valid_until' => today('Africa/Harare')->addDays(5)->toDateString(),
            'print_layout' => 'editorial',
        ];
        $this->actingAs($admin)->post(route('admin.leads.quotes.store', $lead), $payload)->assertSessionHasNoErrors();
        $this->post(route('admin.leads.quotes.store', $lead), array_replace($payload, ['title' => 'Revised proposal']))
            ->assertSessionHasNoErrors();
        $old = ClientQuote::where('version', 1)->sole();
        $quote = ClientQuote::where('version', 2)->sole();
        $this->assertNotNull($old->superseded_at);
        $this->assertSame($client->id, $quote->user_id);
        $this->assertSame('editorial', $quote->print_layout);
        Mail::assertQueued(ClientQuoteIssued::class, 2);
        $this->get(route('admin.leads.quotes.print', [$lead, $quote]))->assertOk()
            ->assertSee('ITM-QUO-'.$lead->reference.'-V2')
            ->assertSee('class="document-layout-editorial"', false)
            ->assertSee('US$1,450.50')
            ->assertSee('Annual renewal: US$1,250.40');
        $this->get(route('admin.leads.quotes.print', ['lead' => $lead, 'quote' => $quote, 'layout' => 'classic']))
            ->assertOk()->assertSee('class="document-layout-classic"', false);

        $other = User::factory()->create();
        $this->actingAs($other)->get(route('client-quotes.index'))->assertOk()->assertDontSee('Revised proposal');
        $this->post(route('client-quotes.accept', $quote), ['accepted' => '1'])->assertNotFound();

        $this->actingAs($client)->get(route('client-quotes.index'))->assertOk()->assertSee('Revised proposal')->assertSee('US$1,450.50');
        $this->post(route('client-quotes.accept', $old), ['accepted' => '1'])->assertSessionHasErrors('accepted');
        $this->post(route('client-quotes.accept', $quote), ['accepted' => '1'])->assertSessionHasNoErrors();
        $this->post(route('client-quotes.accept', $quote), ['accepted' => '1'])->assertSessionHasErrors('accepted');
        $this->assertNotNull($quote->refresh()->accepted_at);

        $company = $client->clientCompanies()->create(['name' => 'Riverbank Pvt Ltd']);
        $this->actingAs($admin)->post(route('admin.leads.quotes.store', $lead), $payload)->assertSessionHasErrors('quote');
        $this->post(route('admin.compliance.activate', $company), [
            'package_id' => $package->id, 'lead_reference' => $lead->reference, 'starts_on' => '2027-04-01',
            'agreed_first_year' => '1', 'accepted' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame(145050, $company->engagement()->sole()->package_snapshot['agreed_first_year_cents']);
    }
}
