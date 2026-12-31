<?php

namespace Tests\Feature;

use App\Mail\LeadConfirmation;
use App\Models\Lead;
use App\Models\Package;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Support\InstantQuote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InstantQuickQuoteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_can_get_instant_priced_quotation_with_only_name_email_and_service(): void
    {
        Mail::fake();

        $category = ServiceCategory::create([
            'slug' => 'company-registration',
            'name' => 'Company Registration',
            'is_published' => true,
        ]);

        $service = Service::create([
            'service_category_id' => $category->id,
            'slug' => 'private-limited-company-registration',
            'name' => 'Private Limited Company Registration',
            'summary' => 'Register a PLC in Zimbabwe.',
            'price_cents' => 15000,
            'price_is_starting' => false,
            'statutory_fee_summary' => 'CIPZ statutory fees confirmed separately.',
            'typical_turnaround' => '5–7 working days',
            'is_published' => true,
        ]);

        // Form shows the published price right beside the service name
        $this->get(route('quote.create', ['service' => $service->slug]))
            ->assertOk()
            ->assertSee('Private Limited Company Registration — US$150');

        // Minimal submission: no organisation name, no goal, no urgency, no message, no preferred_channel
        $response = $this->followingRedirects()->post(route('quote.store'), [
            'service_id' => $service->id,
            'name' => 'Rudo Moyo',
            'email' => 'rudo@example.co.zw',
            'consent' => '1',
        ]);

        $lead = Lead::query()->sole();
        $this->assertSame('email', $lead->preferred_channel);
        $this->assertNull($lead->organisation_name);

        $response->assertOk()
            ->assertSee('Your instant quotation is ready.')
            ->assertSee($lead->reference)
            ->assertSee('Private Limited Company Registration')
            ->assertSee('US$150')
            ->assertSee('Download Instant Quote (PDF)');

        Mail::assertQueued(LeadConfirmation::class, function (LeadConfirmation $mail) use ($lead) {
            $rendered = $mail->render();

            return $mail->hasTo('rudo@example.co.zw')
                && str_contains($rendered, $lead->reference)
                && str_contains($rendered, 'US$150')
                && str_contains($rendered, 'Download Instant Quote (PDF)');
        });
    }

    public function test_signed_instant_quote_pdf_downloads_valid_pdf_and_blocks_unsigned_requests(): void
    {
        $package = Package::query()->where('slug', Package::FLAGSHIP_SLUG)->sole();

        $lead = Lead::factory()->create([
            'name' => 'Tendai Chikwanda',
            'email' => 'tendai@example.co.zw',
            'package_snapshot' => $package->offerSnapshot(),
            'preferred_channel' => 'whatsapp',
        ]);

        // Unsigned request is rejected
        $this->get('/request-a-quotation/'.$lead->id.'/instant-pdf')->assertForbidden();

        // Signed instant quote PDF returns valid PDF bytes
        $quote = InstantQuote::forLead($lead);
        $pdfResponse = $this->get($quote['pdf_url']);

        $pdfResponse->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }
}
