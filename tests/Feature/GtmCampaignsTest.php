<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\CampaignOutreachMail;
use App\Models\GtmCampaign;
use App\Models\GtmProspect;
use App\Models\Integration;
use App\Models\Lead;
use App\Models\User;
use App\Models\WhatsappTemplate;
use App\Support\Inbox\IngestMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GtmCampaignsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_six_icp_campaigns_and_preserved_explee_prospects_and_custom_drafts_are_seeded(): void
    {
        $this->assertSame(6, GtmCampaign::query()->count());
        $this->assertGreaterThanOrEqual(35, GtmProspect::query()->where('source', 'explee')->count());

        // All 3 captured custom messages are preserved cleanly with ITM Business Solutions branding.
        $this->assertDatabaseHas('gtm_prospects', [
            'email' => 'chitamboa@zach.org.zw',
            'status' => 'drafted',
            'custom_subject' => 'Registration',
        ]);
        $this->assertDatabaseHas('gtm_prospects', [
            'email' => 'chengetai_makuni@babyheroesafrica.org',
            'status' => 'drafted',
        ]);
        $this->assertDatabaseHas('gtm_prospects', [
            'email' => 'ian@purpletrust.org',
            'status' => 'drafted',
        ]);

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)
            ->get(route('admin.campaigns.index'))
            ->assertOk()
            ->assertSee('Outbound GTM Campaigns')
            ->assertSee('NGO &amp; PVO Field Offices', false)
            ->assertSee('Tender SMEs')
            ->assertSee('SME Founders');
    }

    public function test_guests_and_non_admins_cannot_access_campaigns(): void
    {
        $this->get(route('admin.campaigns.index'))->assertRedirect(route('login'));

        $client = User::factory()->create();
        $this->actingAs($client)->get(route('admin.campaigns.index'))->assertForbidden();
    }

    public function test_admin_can_import_and_export_csv_prospects_without_duplicates(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $campaign = GtmCampaign::query()->where('slug', 'tender-smes')->firstOrFail();

        $csv = implode("\n", [
            'company_name,domain,location,contact_name,job_title,email,phone',
            'Simba Civil Works,simbacivil.co.zw,Harare,Tendai Moyo,Managing Director,tendai@simbacivil.co.zw,+263775111222',
            'Simba Civil Works,simbacivil.co.zw,Harare,Tendai Moyo,Managing Director,tendai@simbacivil.co.zw,+263775111222',
            'Munya Investments,munya.co.zw,Bulawayo,Rudo Ndlovu,Finance Director,rudo@munya.co.zw,+263775333444',
        ]);

        $file = UploadedFile::fake()->createWithContent('prospects.csv', $csv);

        $this->actingAs($admin)
            ->post(route('admin.campaigns.prospects.import', $campaign), ['csv_file' => $file])
            ->assertRedirect();

        $this->assertSame(2, $campaign->prospects()->count());

        $this->actingAs($admin)
            ->get(route('admin.campaigns.prospects.export', $campaign))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_sending_outreach_email_mirrors_to_inbox_schedules_followup_and_auto_stops_on_reply(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $campaign = GtmCampaign::query()->where('slug', 'ngo-field-offices')->firstOrFail();
        $campaign->update(['status' => 'active']);
        $prospect = GtmProspect::query()->where('email', 'chitamboa@zach.org.zw')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.campaigns.prospects.send-email', [$campaign, $prospect]), [
                'email' => $prospect->email,
                'custom_subject' => 'Registration',
                'custom_body' => $prospect->custom_body,
            ])
            ->assertRedirect();

        Mail::assertSent(CampaignOutreachMail::class, function (CampaignOutreachMail $mail) use ($prospect) {
            return $mail->hasTo('chitamboa@zach.org.zw')
                && str_contains($mail->unsubscribeUrl, $prospect->unsubscribe_token);
        });

        $prospect->refresh();
        $this->assertSame('in_sequence', $prospect->status);
        $this->assertSame(1, $prospect->current_step);
        $this->assertNotNull($prospect->next_send_at);
        $this->assertNotNull($prospect->inbox_conversation_id);

        // Inbound reply arrives via Shared Inbox -> automatically pauses sequence!
        app(IngestMessage::class)->inbound(
            channel: 'email',
            contactKey: 'chitamboa@zach.org.zw',
            externalId: 'imap-uid:9001',
            body: 'Yes please send the written outline.',
            name: 'Admire Chitambo',
            email: 'chitamboa@zach.org.zw',
            subject: 'Re: Registration',
        );

        $prospect->refresh();
        $this->assertSame('replied', $prospect->status);
        $this->assertNotNull($prospect->replied_at);
        $this->assertNull($prospect->next_send_at);
    }

    public function test_scheduled_drip_sends_due_step_2_respects_daily_limit_and_honors_unsubscribe(): void
    {
        Mail::fake();

        $campaign = GtmCampaign::query()->where('slug', 'sme-founders')->firstOrFail();
        $campaign->update(['status' => 'active', 'daily_limit' => 1]);

        $dueProspect = $campaign->prospects()->create([
            'company_name' => 'Anakiwa Trading',
            'location' => 'Harare, ZW',
            'contact_name' => 'Tinashe Mhara',
            'email' => 'tinashe@anakiwa.co.zw',
            'status' => 'in_sequence',
            'current_step' => 1,
            'next_send_at' => now()->subMinute(),
        ]);

        $secondDue = $campaign->prospects()->create([
            'company_name' => 'Kunda Logistics',
            'location' => 'Harare, ZW',
            'contact_name' => 'Farai Kunda',
            'email' => 'farai@kunda.co.zw',
            'status' => 'in_sequence',
            'current_step' => 1,
            'next_send_at' => now()->subSeconds(30),
        ]);

        $unsubProspect = $campaign->prospects()->create([
            'company_name' => 'Opted Out Co',
            'email' => 'stop@optedout.co.zw',
            'status' => 'in_sequence',
            'current_step' => 1,
            'next_send_at' => now()->subMinutes(5),
        ]);

        // Unsubscribe works via public token route
        $this->post(route('outreach.unsubscribe.store', $unsubProspect->unsubscribe_token))
            ->assertRedirect();

        $this->assertSame('unsubscribed', $unsubProspect->fresh()->status);

        Artisan::call('gtm:send-due', ['--campaign' => $campaign->slug]);

        // Daily limit is 1: only first eligible prospect sent, unsubscribed never sent, second deferred.
        Mail::assertSent(CampaignOutreachMail::class, 1);
        Mail::assertSent(CampaignOutreachMail::class, fn (CampaignOutreachMail $m) => $m->hasTo('tinashe@anakiwa.co.zw'));
        Mail::assertNotSent(CampaignOutreachMail::class, fn (CampaignOutreachMail $m) => $m->hasTo('stop@optedout.co.zw'));
        Mail::assertNotSent(CampaignOutreachMail::class, fn (CampaignOutreachMail $m) => $m->hasTo('farai@kunda.co.zw'));

        $this->assertSame(2, $dueProspect->fresh()->current_step);
        $this->assertSame(1, $secondDue->fresh()->current_step);
    }

    public function test_admin_can_generate_gemini_draft_send_whatsapp_template_and_convert_prospect_to_lead(): void
    {
        config([
            'inbox.meta.whatsapp_phone_id' => '100200300',
            'inbox.meta.whatsapp_token' => 'test-wa-token',
            'inbox.meta.api_version' => 'v27.0',
        ]);

        Integration::query()->updateOrCreate(
            ['key' => 'gemini_ai'],
            ['enabled' => true, 'settings' => ['api_key' => 'fake-gemini-key', 'model' => 'gemini-2.5-flash']],
        );

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'subject' => 'PVO compliance outline',
                            'body' => 'Hi Chengetai, tailored Gemini draft for Baby Heroes Africa in Bulawayo.',
                        ]),
                    ]]],
                ]],
            ], 200),
            'https://graph.facebook.com/v27.0/100200300/messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.gtm.789']],
            ], 200),
        ]);

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $campaign = GtmCampaign::query()->where('slug', 'ngo-field-offices')->firstOrFail();
        $prospect = GtmProspect::query()->where('email', 'chengetai_makuni@babyheroesafrica.org')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.campaigns.prospects.generate-draft', [$campaign, $prospect]))
            ->assertRedirect();

        $prospect->refresh();
        $this->assertSame('PVO compliance outline', $prospect->custom_subject);
        $this->assertStringContainsString('Baby Heroes Africa', (string) $prospect->custom_body);

        $tpl = WhatsappTemplate::query()->where('name', 'hello_world')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.campaigns.prospects.send-whatsapp', [$campaign, $prospect]), [
                'phone' => '+263775423197',
                'whatsapp_template_id' => $tpl->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('gtm_outreach_logs', [
            'gtm_prospect_id' => $prospect->id,
            'channel' => 'whatsapp',
            'status' => 'sent',
            'external_id' => 'wamid.gtm.789',
        ]);

        // Convert to ITM Lead
        $this->actingAs($admin)
            ->post(route('admin.campaigns.prospects.convert-lead', [$campaign, $prospect]))
            ->assertRedirect();

        $prospect->refresh();
        $this->assertSame('converted', $prospect->status);
        $this->assertNotNull($prospect->lead_id);
        $this->assertDatabaseHas('leads', [
            'id' => $prospect->lead_id,
            'organisation_name' => 'Baby Heroes Africa',
            'source' => 'gtm-campaign:ngo-field-offices',
        ]);
    }

    public function test_public_icp_solution_pages_render_and_appear_in_sitemap(): void
    {
        $this->get(route('solutions.index'))
            ->assertOk()
            ->assertSee('SME Founders')
            ->assertSee('Tender SMEs')
            ->assertSee('NGO &amp; PVO Field Offices', false);

        foreach (['sme-founders', 'tender-smes', 'trading-smes', 'professional-services', 'brand-new-ventures', 'ngo-field-offices'] as $slug) {
            $this->get(route('solutions.show', $slug))
                ->assertOk()
                ->assertSee('Written separated-fee execution');
        }

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertSee('/solutions')
            ->assertSee('/solutions/tender-smes')
            ->assertSee('/solutions/ngo-field-offices');
    }

    public function test_all_twenty_explee_descriptions_linkedin_urls_and_four_custom_drafts_are_seeded(): void
    {
        $this->assertSame(38, GtmProspect::query()->where('source', 'explee')->count());
        $this->assertSame(20, GtmProspect::query()->where('source', 'explee')->whereNotNull('linkedin_url')->count());
        $this->assertSame(4, GtmProspect::query()->where('source', 'explee')->whereNotNull('custom_body')->count());

        $this->assertDatabaseHas('gtm_prospects', [
            'email' => 'alisa@futurewingsfoundation.com',
            'custom_subject' => 'Local registration',
            'status' => 'drafted',
            'linkedin_url' => 'https://linkedin.com/in/alisa-adams',
        ]);
    }

    public function test_admin_can_send_all_ready_campaign_emails_in_one_click(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $campaign = GtmCampaign::query()->where('slug', 'ngo-field-offices')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.campaigns.send-all', $campaign))
            ->assertRedirect()
            ->assertSessionHas('status');

        // All 4 prospects with unmasked emails receive their custom drafted emails in one click.
        Mail::assertSent(CampaignOutreachMail::class, 4);
        Mail::assertSent(CampaignOutreachMail::class, fn (CampaignOutreachMail $m) => $m->hasTo('chitamboa@zach.org.zw'));
        Mail::assertSent(CampaignOutreachMail::class, fn (CampaignOutreachMail $m) => $m->hasTo('chengetai_makuni@babyheroesafrica.org'));
        Mail::assertSent(CampaignOutreachMail::class, fn (CampaignOutreachMail $m) => $m->hasTo('ian@purpletrust.org'));
        Mail::assertSent(CampaignOutreachMail::class, fn (CampaignOutreachMail $m) => $m->hasTo('alisa@futurewingsfoundation.com'));
    }

    public function test_admin_lead_email_button_opens_site_shared_inbox_instead_of_external_mailto(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $lead = Lead::factory()->create([
            'name' => 'Tatenda Gumbo',
            'email' => 'tatenda@example.co.zw',
            'phone' => '+263775999888',
            'preferred_channel' => 'email',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.leads.show', $lead))
            ->assertOk()
            ->assertSee('Email client in Inbox')
            ->assertDontSee('mailto:tatenda@example.co.zw');

        $this->actingAs($admin)
            ->get(route('admin.inbox.index', [
                'compose' => 'email',
                'to_email' => 'tatenda@example.co.zw',
                'to_name' => 'Tatenda Gumbo',
                'subject' => 'Your ITM Business Solutions request '.$lead->reference,
            ]))
            ->assertOk()
            ->assertSee('value="tatenda@example.co.zw"', false)
            ->assertSee('value="Tatenda Gumbo"', false);
    }
}
