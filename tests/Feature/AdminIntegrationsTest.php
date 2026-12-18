<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\InboxConversation;
use App\Models\Setting;
use App\Models\User;
use App\Support\Inbox\SendReply;
use App\Support\Integrations\IntegrationStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminIntegrationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_only_verified_admins_can_access_integrations_hub(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->get(route('admin.integrations.index'))->assertRedirect(route('login'));
        $this->actingAs($client)->get(route('admin.integrations.index'))->assertForbidden();
        $this->actingAs($admin)
            ->get(route('admin.integrations.index'))
            ->assertOk()
            ->assertSee('Connections &amp; Integrations', false)
            ->assertSee('Meta Webhook Core')
            ->assertSee('WhatsApp Cloud API')
            ->assertSee('Google Analytics 4 (GA4)');
    }

    public function test_connecting_meta_and_whatsapp_encrypts_secrets_and_activates_live_webhook_and_reply(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        // 1. Connect Meta Webhook Core from the dashboard UI
        $this->actingAs($admin)
            ->put(route('admin.integrations.update', 'meta_webhook'), [
                'run_test' => '1',
                'fields' => [
                    'app_secret' => 'super-secret-meta-app-key-9876',
                    'verify_token' => 'verify-token-xyz-4321',
                    'api_version' => 'v27.0',
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.integrations.index'));

        // Verify secrets are encrypted at rest in raw DB column (never plaintext)
        $rawSettings = (string) DB::table('integrations')->where('key', 'meta_webhook')->value('settings');
        $this->assertNotSame('', $rawSettings);
        $this->assertStringNotContainsString('super-secret-meta-app-key-9876', $rawSettings);
        $this->assertStringNotContainsString('verify-token-xyz-4321', $rawSettings);

        // Verify rendered page masks secrets and never echoes raw token back into HTML
        $this->actingAs($admin)
            ->get(route('admin.integrations.index'))
            ->assertOk()
            ->assertSee('••••9876')
            ->assertDontSee('super-secret-meta-app-key-9876');

        // 2. Connect WhatsApp Cloud API & verify live Test Connection with mocked Graph API
        Http::fake([
            'https://graph.facebook.com/v27.0/10987654321/messages' => Http::response([
                'messages' => [['id' => 'wamid.TEST_OUTBOUND_1']],
            ], 200),
            'https://graph.facebook.com/v27.0/10987654321*' => Http::response([
                'verified_name' => 'ITM Business Solutions',
                'display_phone_number' => '+263 775 423 197',
            ], 200),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.integrations.update', 'whatsapp_cloud'), [
                'run_test' => '1',
                'fields' => [
                    'whatsapp_phone_id' => '10987654321',
                    'whatsapp_token' => 'EAAG_SECRET_TOKEN_5555',
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.integrations.index'));

        // Verify /admin/inbox immediately reflects WhatsApp: configured
        $this->actingAs($admin)
            ->get(route('admin.inbox.index'))
            ->assertOk()
            ->assertSee('WhatsApp: configured');

        // 3. Verify GET /inbox/meta/webhook works immediately with dashboard-saved verify_token
        $this->get('/inbox/meta/webhook?hub_mode=subscribe&hub_verify_token=verify-token-xyz-4321&hub_challenge=CHALLENGE_OK')
            ->assertOk()
            ->assertSee('CHALLENGE_OK');

        // 4. Verify POST /inbox/meta/webhook verifies HMAC using dashboard-saved app_secret & ingests conversation
        $payload = json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'metadata' => ['phone_number_id' => '10987654321'],
                        'contacts' => [['wa_id' => '263771999888', 'profile' => ['name' => 'Chipo Moyo']]],
                        'messages' => [[
                            'from' => '263771999888',
                            'id' => 'wamid.INBOUND_01',
                            'type' => 'text',
                            'text' => ['body' => 'Hello, I want to register a Pvt Ltd company.'],
                        ]],
                    ],
                ]],
            ]],
        ], JSON_THROW_ON_ERROR);

        $signature = 'sha256='.hash_hmac('sha256', $payload, 'super-secret-meta-app-key-9876');
        $this->call('POST', '/inbox/meta/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $signature,
        ], $payload)->assertOk();

        $conversation = InboxConversation::where('channel', 'whatsapp')->where('external_key', '263771999888')->sole();
        $this->assertSame('Chipo Moyo', $conversation->contact_name);

        // 5. Verify outbound SendReply works immediately using the encrypted dashboard token
        $externalId = app(SendReply::class)->send($conversation, 'Thank you Chipo, sending your separated-fee quote now.');
        $this->assertSame('wamid.TEST_OUTBOUND_1', $externalId);

        // 6. Verify leaving secret blank on subsequent save preserves the encrypted token
        $this->actingAs($admin)
            ->put(route('admin.integrations.update', 'whatsapp_cloud'), [
                'run_test' => '0',
                'fields' => [
                    'whatsapp_phone_id' => '10987654321',
                    'whatsapp_token' => '',
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('EAAG_SECRET_TOKEN_5555', app(IntegrationStore::class)->value('whatsapp_cloud', 'whatsapp_token'));

        // 7. Disconnect removes stored credentials and webhook rejects immediately
        $this->actingAs($admin)
            ->delete(route('admin.integrations.destroy', 'meta_webhook'))
            ->assertRedirect(route('admin.integrations.index'));

        $this->get('/inbox/meta/webhook?hub_mode=subscribe&hub_verify_token=verify-token-xyz-4321&hub_challenge=CHALLENGE_OK')
            ->assertForbidden();
    }

    public function test_failed_graph_api_test_records_plain_english_error_state(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        Http::fake([
            'https://graph.facebook.com/*' => Http::response([
                'error' => ['message' => 'Error validating access token: Session has expired.'],
            ], 401),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.integrations.update', 'facebook_messenger'), [
                'run_test' => '1',
                'fields' => [
                    'facebook_page_id' => '555666777',
                    'facebook_page_token' => 'EXPIRED_TOKEN',
                ],
            ])
            ->assertRedirect(route('admin.integrations.index'));

        $this->actingAs($admin)
            ->get(route('admin.integrations.index'))
            ->assertOk()
            ->assertSee('Connection error')
            ->assertSee('Error validating access token: Session has expired.');
    }

    public function test_messenger_test_succeeds_for_pages_messaging_token_via_conversations_probe(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        // Connect Meta Webhook Core first so Messenger verifies as full `ok`
        $this->actingAs($admin)
            ->put(route('admin.integrations.update', 'meta_webhook'), [
                'run_test' => '0',
                'fields' => [
                    'app_secret' => 'messenger-test-secret-1234',
                    'verify_token' => 'messenger-verify-5678',
                    'api_version' => 'v27.0',
                ],
            ])
            ->assertSessionHasNoErrors();

        Http::fake([
            'https://graph.facebook.com/v27.0/188937834301771/conversations*' => Http::response([
                'data' => [['id' => 't_1129946246647993']],
            ], 200),
            'https://graph.facebook.com/v27.0/188937834301771*' => Http::response([
                'error' => [
                    'message' => "(#100) Object does not exist, cannot be loaded due to missing permission or reviewable feature, or does not support this operation. This endpoint requires the 'pages_read_engagement' permission.",
                    'code' => 100,
                ],
            ], 400),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.integrations.update', 'facebook_messenger'), [
                'run_test' => '1',
                'fields' => [
                    'facebook_page_id' => '188937834301771',
                    'facebook_page_token' => 'EAA_MESSENGER_SCOPED_TOKEN',
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.integrations.index'));

        $this->actingAs($admin)
            ->get(route('admin.integrations.index'))
            ->assertOk()
            ->assertSee('Connected to Facebook Messenger (Page ID 188937834301771). Inbound Messenger and replies are ready.')
            ->assertDontSee('pages_read_engagement');
    }

    public function test_instagram_unified_login_token_routes_via_graph_facebook_for_test_and_reply(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->put(route('admin.integrations.update', 'meta_webhook'), [
                'run_test' => '0',
                'fields' => [
                    'app_secret' => 'ig-test-secret-1234',
                    'verify_token' => 'ig-verify-5678',
                    'api_version' => 'v27.0',
                ],
            ])
            ->assertSessionHasNoErrors();

        Http::fake([
            'https://graph.facebook.com/v27.0/17841468968672197/messages' => Http::response([
                'message_id' => 'ig_mid.TEST_OUTBOUND_1',
            ], 200),
            'https://graph.facebook.com/v27.0/17841468968672197*' => Http::response([
                'id' => '17841468968672197',
                'username' => 'itmbusinesssolutions',
            ], 200),
        ]);

        $this->actingAs($admin)
            ->put(route('admin.integrations.update', 'instagram_dm'), [
                'run_test' => '1',
                'fields' => [
                    'instagram_account_id' => '17841468968672197',
                    'instagram_token' => 'EAA_UNIFIED_LOGIN_SYSTEM_TOKEN',
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.integrations.index'));

        $this->actingAs($admin)
            ->get(route('admin.integrations.index'))
            ->assertOk()
            ->assertSee('Connected to Instagram (@itmbusinesssolutions). Inbound DMs and replies are ready.');

        $conversation = InboxConversation::create([
            'channel' => 'instagram',
            'external_key' => 'igsid_client_001',
            'contact_name' => 'Kudzai Chikomo',
            'status' => 'open',
            'last_inbound_at' => now(),
            'last_message_at' => now(),
        ]);

        $externalId = app(SendReply::class)->send($conversation, 'Thanks Kudzai, happy to help on Instagram!');
        $this->assertSame('ig_mid.TEST_OUTBOUND_1', $externalId);

        // Verify legacy IGAA tokens continue routing via graph.instagram.com
        $this->assertSame(
            'graph.instagram.com',
            app(IntegrationStore::class)->instagramApiHost('IGAA_LEGACY_INSTAGRAM_LOGIN_TOKEN'),
        );
    }

    public function test_setting_backed_connectors_sync_with_settings_and_filter_cleanly(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->put(route('admin.integrations.update', 'ga4'), [
                'run_test' => '1',
                'fields' => ['ga4_id' => 'G-ITM2026TEST'],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.integrations.index'));

        $this->assertSame('G-ITM2026TEST', Setting::get('analytics.ga4_id'));

        $this->actingAs($admin)
            ->get(route('admin.integrations.index', ['filter' => 'growth', 'q' => 'Analytics']))
            ->assertOk()
            ->assertSee('Google Analytics 4 (GA4)')
            ->assertDontSee('Facebook Messenger');
    }
}
