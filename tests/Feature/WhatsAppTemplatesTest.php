<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\InboxConversation;
use App\Models\User;
use App\Models\WhatsappTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppTemplatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_hello_world_template_is_seeded_and_visible_on_whatsapp_thread(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $conversation = InboxConversation::query()->create([
            'channel' => 'whatsapp',
            'external_key' => '263775423197',
            'contact_name' => 'Tendai Moyo',
            'contact_phone' => '+263775423197',
            'status' => 'open',
            'last_message_at' => now()->subDays(2),
            'last_inbound_at' => now()->subDays(2),
        ]);

        $this->assertDatabaseHas('whatsapp_templates', [
            'name' => 'hello_world',
            'language' => 'en_US',
            'status' => 'APPROVED',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.inbox.show', $conversation))
            ->assertOk()
            ->assertSee('WhatsApp template')
            ->assertSee('hello_world (en_US)');
    }

    public function test_admin_can_send_approved_whatsapp_template_even_after_24h_window_expires(): void
    {
        config([
            'inbox.meta.whatsapp_phone_id' => '100200300',
            'inbox.meta.whatsapp_token' => 'test-wa-token',
            'inbox.meta.api_version' => 'v27.0',
        ]);

        Http::fake([
            'https://graph.facebook.com/v27.0/100200300/messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.template.123']],
            ], 200),
        ]);

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $template = WhatsappTemplate::query()->create([
            'name' => 'quote_ready',
            'language' => 'en_US',
            'category' => 'UTILITY',
            'status' => 'APPROVED',
            'body_text' => 'Hello {{1}}, your written ITM quotation for {{2}} is ready.',
            'parameter_count' => 2,
        ]);

        $conversation = InboxConversation::query()->create([
            'channel' => 'whatsapp',
            'external_key' => '263715330559',
            'contact_name' => 'Blessing',
            'contact_phone' => '+263715330559',
            'status' => 'open',
            'last_message_at' => now()->subHours(48),
            'last_inbound_at' => now()->subHours(48),
        ]);

        // Free-form reply is still blocked outside the 24-hour window.
        $this->actingAs($admin)
            ->post(route('admin.inbox.reply', $conversation), ['body' => 'Normal text reply'])
            ->assertSessionHasErrors('body');

        // Approved WhatsApp template succeeds outside the 24-hour window.
        $this->actingAs($admin)
            ->post(route('admin.inbox.template', $conversation), [
                'template_id' => $template->id,
                'parameters' => ['Blessing', 'Private Limited Company Registration'],
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'WhatsApp template "quote_ready" sent.');

        Http::assertSent(function ($request) {
            return $request->url() === 'https://graph.facebook.com/v27.0/100200300/messages'
                && $request['type'] === 'template'
                && $request['to'] === '263715330559'
                && $request['template']['name'] === 'quote_ready'
                && $request['template']['language']['code'] === 'en_US'
                && $request['template']['components'][0]['parameters'][0]['text'] === 'Blessing'
                && $request['template']['components'][0]['parameters'][1]['text'] === 'Private Limited Company Registration';
        });

        $this->assertDatabaseHas('inbox_messages', [
            'inbox_conversation_id' => $conversation->id,
            'direction' => 'outbound',
            'status' => 'sent',
            'external_id' => 'wamid.template.123',
            'subject' => 'Template: quote_ready (en_US)',
            'body' => 'Hello Blessing, your written ITM quotation for Private Limited Company Registration is ready.',
        ]);
    }

    public function test_admin_can_compose_new_whatsapp_conversation_using_approved_template(): void
    {
        config([
            'inbox.meta.whatsapp_phone_id' => '100200300',
            'inbox.meta.whatsapp_token' => 'test-wa-token',
            'inbox.meta.api_version' => 'v27.0',
        ]);

        Http::fake([
            'https://graph.facebook.com/v27.0/100200300/messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.compose.456']],
            ], 200),
        ]);

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $template = WhatsappTemplate::query()->where('name', 'hello_world')->firstOrFail();

        $response = $this->actingAs($admin)
            ->post(route('admin.inbox.compose-whatsapp'), [
                'to_phone' => '+263 775 423 197',
                'to_name' => 'Rudo Chikwanda',
                'template_id' => $template->id,
            ]);

        $conversation = InboxConversation::query()
            ->where('channel', 'whatsapp')
            ->where('external_key', '263775423197')
            ->firstOrFail();

        $response->assertRedirect(route('admin.inbox.show', $conversation));

        $this->assertSame('Rudo Chikwanda', $conversation->contact_name);
        $this->assertDatabaseHas('inbox_messages', [
            'inbox_conversation_id' => $conversation->id,
            'status' => 'sent',
            'external_id' => 'wamid.compose.456',
            'subject' => 'Template: hello_world (en_US)',
        ]);
    }

    public function test_admin_can_sync_templates_from_meta_graph_api(): void
    {
        config([
            'inbox.meta.whatsapp_waba_id' => '9988776655',
            'inbox.meta.whatsapp_token' => 'test-wa-token',
            'inbox.meta.api_version' => 'v27.0',
        ]);

        Http::fake([
            'https://graph.facebook.com/v27.0/9988776655/message_templates*' => Http::response([
                'data' => [
                    [
                        'id' => 'tpl_1',
                        'name' => 'itm_quote_followup',
                        'language' => 'en',
                        'category' => 'UTILITY',
                        'status' => 'APPROVED',
                        'components' => [
                            ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'ITM Quotation Update'],
                            ['type' => 'BODY', 'text' => 'Hi {{1}}, please let us know if you have any questions about {{2}}.'],
                            ['type' => 'FOOTER', 'text' => 'ITM Business Solutions Harare'],
                        ],
                    ],
                    [
                        'id' => 'tpl_2',
                        'name' => 'pending_promo',
                        'language' => 'en',
                        'category' => 'MARKETING',
                        'status' => 'PENDING',
                        'components' => [
                            ['type' => 'BODY', 'text' => 'Pending template'],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->post(route('admin.inbox.whatsapp-templates.sync'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Synced 2 WhatsApp templates from Meta (1 approved and ready to send).');

        $this->assertDatabaseHas('whatsapp_templates', [
            'name' => 'itm_quote_followup',
            'language' => 'en',
            'status' => 'APPROVED',
            'header_text' => 'ITM Quotation Update',
            'footer_text' => 'ITM Business Solutions Harare',
            'parameter_count' => 2,
        ]);
    }

    public function test_expired_messenger_thread_shows_email_followup_fallback_when_email_exists(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $conversation = InboxConversation::query()->create([
            'channel' => 'messenger',
            'external_key' => 'psid_999',
            'contact_name' => 'Farai Nyathi',
            'contact_email' => 'farai@example.co.zw',
            'status' => 'open',
            'last_message_at' => now()->subDays(2),
            'last_inbound_at' => now()->subDays(2),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.inbox.show', $conversation))
            ->assertOk()
            ->assertSee('Follow up via Email')
            ->assertDontSee('Use WhatsApp template');
    }
}
