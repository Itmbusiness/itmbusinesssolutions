<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\ClientQuoteIssued;
use App\Models\BusinessDocument;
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

    public function test_accepted_online_quote_becomes_one_invoice_and_a_receipt(): void
    {
        Mail::fake();
        $this->withoutVite();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $client = User::factory()->create();
        $lead = Lead::factory()->create(['email' => $client->email, 'name' => 'Tariro']);
        $due = today('Africa/Harare')->addDays(14)->toDateString();

        $this->actingAs($admin)->post(route('admin.leads.quotes.store', $lead), [
            'title' => 'Company launch', 'first_year' => '1450.00', 'renewal' => '1260.00',
            'scope' => 'Registration and compliance', 'valid_until' => $due,
            'print_layout' => 'editorial',
        ])->assertSessionHasNoErrors();
        $quote = ClientQuote::sole();
        $this->post(route('admin.leads.quotes.invoice', [$lead, $quote]), ['due_on' => $due])->assertSessionHasErrors('quote');

        $this->actingAs($client)->post(route('client-quotes.accept', $quote), ['accepted' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.leads.quotes.invoice', [$lead, $quote]), ['due_on' => $due])->assertSessionHasErrors('quote');
        $this->post(route('admin.leads.customer.store', $lead))->assertSessionHasNoErrors();
        $this->get(route('admin.leads.show', $lead))->assertOk()->assertSee('Create invoice from accepted quote');
        $this->post(route('admin.leads.quotes.invoice', [$lead, $quote]), ['due_on' => $due])->assertSessionHasNoErrors();

        $invoice = BusinessDocument::where('type', 'invoice')->sole();
        $this->assertSame($quote->id, $invoice->client_quote_id);
        $this->assertSame(145000, $invoice->total_cents);
        $this->assertSame('editorial', $invoice->layout);
        $this->assertSame($lead->refresh()->customer_id, $invoice->customer_id);
        $this->get(route('admin.business-documents.show', $invoice))->assertOk()->assertSee('online quotation version 1');
        $this->post(route('admin.leads.quotes.invoice', [$lead, $quote]), ['due_on' => $due])->assertSessionHasErrors('quote');

        $this->post(route('admin.customers.receipts.store', $lead->customer), [
            'invoice_id' => $invoice->id, 'amount' => '1450.00',
            'paid_on' => today('Africa/Harare')->toDateString(), 'payment_method' => 'Bank transfer',
            'payment_reference' => 'ONLINE-123', 'confirmed' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame(0, $invoice->balanceCents());
    }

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
        $pdf = $this->get(route('admin.leads.quotes.pdf', [$lead, $quote]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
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
