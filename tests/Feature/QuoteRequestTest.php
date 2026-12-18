<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Mail\LeadConfirmation;
use App\Mail\NewLeadReceived;
use App\Models\InboxConversation;
use App\Models\Lead;
use App\Models\Package;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class QuoteRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function service(): Service
    {
        $category = ServiceCategory::create(['slug' => 'tenders', 'name' => 'Tenders', 'is_published' => true]);

        return Service::create([
            'service_category_id' => $category->id,
            'slug' => 'praz-registration',
            'name' => 'PRAZ Registration Support',
            'is_published' => true,
        ]);
    }

    /** @return array<string, mixed> */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Tendai Moyo',
            'email' => 'tendai@example.co.zw',
            'phone' => '+263 77 123 4567',
            'organisation_name' => 'Sunrise Logistics',
            'organisation_status' => 'registered',
            'goal' => 'tenders',
            'message' => 'We want to bid on a council tender.',
            'preferred_channel' => 'whatsapp',
            'urgency' => 'urgent',
            'consent' => '1',
        ], $overrides);
    }

    public function test_a_guest_can_open_the_request_form(): void
    {
        $this->get(route('quote.create'))
            ->assertOk()
            ->assertSee('Request a quotation')
            ->assertSee('value="'.Package::FLAGSHIP_SLUG.'" selected', false);
    }

    public function test_the_form_preselects_a_service_from_the_query_string(): void
    {
        $service = $this->service();

        $this->get(route('quote.create', ['service' => $service->slug]))
            ->assertOk()
            ->assertSee('PRAZ Registration Support')
            ->assertDontSee('value="'.Package::FLAGSHIP_SLUG.'" selected', false);
    }

    public function test_a_tool_prefill_does_not_assume_the_flagship_package(): void
    {
        $this->get(route('quote.create', ['tool' => 'registration-cost', 'summary' => 'Compare registration options']))
            ->assertOk()
            ->assertDontSee('value="'.Package::FLAGSHIP_SLUG.'" selected', false);
    }

    public function test_the_flagship_link_preselects_the_package_and_the_enquiry_keeps_the_advertised_prices(): void
    {
        $package = Package::where('slug', Package::FLAGSHIP_SLUG)->sole();
        $quoteUrl = route('quote.create', ['package' => $package->slug]);

        $this->get($quoteUrl)
            ->assertOk()
            ->assertSee('value="'.$package->slug.'" selected', false)
            ->assertSee($package->offerVersion());

        $this->from($quoteUrl)->post(route('quote.store'), $this->validPayload([
            'email' => 'invalid',
            'package_slug' => $package->slug,
        ]))->assertRedirect($quoteUrl)->assertSessionHasErrors('email');

        $this->get(route('quote.create'))
            ->assertOk()
            ->assertSee('value="'.$package->slug.'" selected', false);

        $this->post(route('quote.store'), $this->validPayload([
            'package_slug' => $package->slug,
            'package_versions' => [$package->slug => $package->offerVersion()],
            'package_snapshot' => ['first_year_cents' => 1],
        ]))->assertRedirect(route('quote.received'));

        $package->update(['pricing_lines' => null]);

        $snapshot = Lead::sole()->package_snapshot;
        $this->assertSame(Lead::sole()->id, InboxConversation::sole()->lead_id);
        $this->assertSame($package->slug, $snapshot['slug']);
        $this->assertSame($package->name, $snapshot['name']);
        $this->assertSame(145000, $snapshot['first_year_cents']);
        $this->assertSame(126000, $snapshot['renewal_cents']);
        $this->assertSame(15000, $snapshot['pricing_lines'][0]['amount_cents']);
    }

    public function test_a_changed_offer_requires_review_before_recording_the_enquiry(): void
    {
        $package = Package::where('slug', Package::FLAGSHIP_SLUG)->sole();
        $before = $package->offerVersion();
        $lines = $package->pricing_lines;
        $lines[0]['amount_cents'] = 15500;
        $package->update(['pricing_lines' => $lines]);

        $url = route('quote.create', ['package' => $package->slug]);
        $values = ['package_slug' => $package->slug, 'organisation_name' => 'Example Logistics'];
        $this->from($url)->post(route('quote.store'), $this->validPayload($values + [
            'package_versions' => [$package->slug => $before],
        ]))->assertRedirect($url)->assertSessionHasErrors('package_slug')
            ->assertSessionHasInput('organisation_name', 'Example Logistics');
        $this->assertDatabaseCount('leads', 0);
        $this->get($url)->assertSee('US$1,455')->assertSee($package->offerVersion());

        $this->post(route('quote.store'), $this->validPayload($values + [
            'package_versions' => [$package->slug => $package->offerVersion()],
        ]))->assertRedirect(route('quote.received'));

        $this->assertSame(145500, Lead::sole()->package_snapshot['first_year_cents']);
    }

    public function test_an_unpublished_package_cannot_be_requested(): void
    {
        $package = Package::where('slug', Package::FLAGSHIP_SLUG)->sole();
        $package->update(['is_published' => false]);

        $this->get(route('quote.create', ['package' => $package->slug]))
            ->assertOk()
            ->assertDontSee($package->name);

        $this->post(route('quote.store'), $this->validPayload(['package_slug' => $package->slug]))
            ->assertSessionHasErrors('package_slug');

        $this->assertSame(0, Lead::count());
    }

    public function test_a_guest_can_submit_a_request_without_an_account(): void
    {
        $service = $this->service();

        $response = $this->post(route('quote.store'), $this->validPayload(['service_id' => $service->id]));

        $response->assertRedirect(route('quote.received'))->assertSessionHas('lead_reference');

        $lead = Lead::sole();
        $this->assertSame('Tendai Moyo', $lead->name);
        $this->assertSame($service->id, $lead->service_id);
        $this->assertNull($lead->user_id);
        $this->assertNull($lead->package_snapshot);
        $this->assertSame(LeadStatus::New, $lead->status);
        $this->assertNotNull($lead->consent_at);
    }

    public function test_campaign_tags_follow_a_visitor_from_landing_page_to_enquiry(): void
    {
        $this->get(route('home', [
            'utm_source' => 'facebook',
            'utm_medium' => 'paid_social',
            'utm_campaign' => 'October enquiries',
        ]))->assertOk();

        $this->post(route('quote.store'), $this->validPayload([
            'utm_source' => 'forged',
        ]))->assertRedirect(route('quote.received'));

        $lead = Lead::sole();
        $this->assertSame('facebook', $lead->utm_source);
        $this->assertSame('paid_social', $lead->utm_medium);
        $this->assertSame('October enquiries', $lead->utm_campaign);
    }

    public function test_a_direct_enquiry_has_no_campaign_attribution(): void
    {
        $this->post(route('quote.store'), $this->validPayload())
            ->assertRedirect(route('quote.received'));

        $this->assertNull(Lead::sole()->utm_source);
    }

    public function test_a_submission_notifies_itm_and_confirms_to_the_client(): void
    {
        Mail::fake();

        Setting::put('contact.email', 'hello@itmbusinesssolutions.co.zw', 'contact');

        $this->post(route('quote.store'), $this->validPayload());
        $lead = Lead::sole();

        Mail::assertQueued(NewLeadReceived::class, fn ($mail) => $mail->hasTo('hello@itmbusinesssolutions.co.zw')
            && $mail->lead->is($lead));

        Mail::assertQueued(LeadConfirmation::class, fn ($mail) => $mail->hasTo('tendai@example.co.zw')
            && $mail->lead->is($lead));
    }

    public function test_the_reference_is_shown_once_on_the_confirmation_page(): void
    {
        $this->post(route('quote.store'), $this->validPayload());

        $this->get(route('quote.received'))
            ->assertOk()
            ->assertSee(Lead::sole()->reference);
    }

    public function test_a_request_without_consent_is_rejected(): void
    {
        $this->post(route('quote.store'), $this->validPayload(['consent' => null]))
            ->assertSessionHasErrors('consent');

        $this->assertSame(0, Lead::count());
    }

    public function test_a_request_without_contact_details_is_rejected(): void
    {
        $this->post(route('quote.store'), $this->validPayload(['email' => 'not-an-email']))
            ->assertSessionHasErrors('email');

        $this->assertSame(0, Lead::count());
    }

    /** The hidden field is bait; a filled one means a bot. */
    public function test_a_submission_that_fills_the_honeypot_is_rejected(): void
    {
        $this->post(route('quote.store'), $this->validPayload(['website' => 'http://spam.example']))
            ->assertSessionHasErrors('website');

        $this->assertSame(0, Lead::count());
    }

    public function test_references_are_unique_and_readable(): void
    {
        $this->post(route('quote.store'), $this->validPayload());
        $this->post(route('quote.store'), $this->validPayload(['email' => 'second@example.co.zw']));

        $references = Lead::pluck('reference');

        $this->assertCount(2, $references->unique());

        foreach ($references as $reference) {
            $this->assertMatchesRegularExpression('/^LEAD-[A-HJ-NP-Z2-9]{6}$/', $reference);
        }
    }

    public function test_tracking_requires_both_the_reference_and_the_matching_email(): void
    {
        $this->post(route('quote.store'), $this->validPayload());
        $lead = Lead::sole();

        $this->post(route('track.lookup'), [
            'reference' => $lead->reference,
            'email' => 'tendai@example.co.zw',
        ])->assertOk()->assertSee($lead->reference);

        $this->post(route('track.lookup'), [
            'reference' => $lead->reference,
            'email' => 'attacker@example.com',
        ])->assertOk()->assertSee('No matching request found');
    }

    /** Guest tracking must never leak internal notes (FR-09). */
    public function test_tracking_never_exposes_internal_notes(): void
    {
        $this->post(route('quote.store'), $this->validPayload());
        $lead = Lead::sole();
        $lead->update(['internal_notes' => 'SENSITIVE INTERNAL DETAIL']);

        $this->post(route('track.lookup'), [
            'reference' => $lead->reference,
            'email' => $lead->email,
        ])->assertOk()->assertDontSee('SENSITIVE INTERNAL DETAIL');
    }
}
