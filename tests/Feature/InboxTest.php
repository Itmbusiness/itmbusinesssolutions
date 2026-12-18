<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\InboxReply;
use App\Models\InboxConversation;
use App\Models\InboxMessage;
use App\Models\Lead;
use App\Models\User;
use App\Support\Inbox\IngestMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class InboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_website_lead_enters_staff_inbox_and_non_admin_cannot_see_it(): void
    {
        $lead = Lead::factory()->create(['email' => 'client@example.com', 'message' => 'Please register my company']);
        app(IngestMessage::class)->websiteLead($lead);
        $conversation = InboxConversation::sole();
        $this->assertSame($lead->id, $conversation->lead_id);
        $this->assertSame('Please register my company', $conversation->messages()->sole()->body);

        $this->actingAs(User::factory()->create())->get(route('admin.inbox.index'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->get(route('admin.inbox.index'))->assertOk()->assertSee('Please register my company');
        $this->get(route('admin.leads.show', $lead))->assertOk()->assertSee(route('admin.inbox.show', $conversation));
        $this->get(route('admin.inbox.show', $conversation))->assertOk()->assertSee('Please register my company');
    }

    public function test_meta_webhook_verifies_signature_deduplicates_and_rejects_wrong_account(): void
    {
        config()->set('inbox.meta.app_secret', 'test-secret');
        config()->set('inbox.meta.verify_token', 'verify-token');
        config()->set('inbox.meta.whatsapp_phone_id', '123');

        $this->get(route('inbox.meta.verify', ['hub.mode' => 'subscribe', 'hub.verify_token' => 'verify-token', 'hub.challenge' => '987']))
            ->assertOk()->assertSeeText('987');
        $this->get(route('inbox.meta.verify', ['hub.mode' => 'subscribe', 'hub.verify_token' => 'bad', 'hub.challenge' => '987']))->assertForbidden();

        $payload = ['object' => 'whatsapp_business_account', 'entry' => [['changes' => [['value' => [
            'metadata' => ['phone_number_id' => '123'],
            'contacts' => [['wa_id' => '263771234567', 'profile' => ['name' => 'Tariro']]],
            'messages' => [['id' => 'wamid.123', 'from' => '263771234567', 'type' => 'text', 'text' => ['body' => 'Hello ITM']]],
        ]]]]]];
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $headers = ['X-Hub-Signature-256' => 'sha256='.hash_hmac('sha256', $body, 'test-secret')];
        $this->call('POST', route('inbox.meta.receive'), [], [], [], ['HTTP_X_HUB_SIGNATURE_256' => 'sha256=bad', 'CONTENT_TYPE' => 'application/json'], $body)->assertForbidden();
        $this->call('POST', route('inbox.meta.receive'), [], [], [], ['HTTP_X_HUB_SIGNATURE_256' => $headers['X-Hub-Signature-256'], 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        $this->call('POST', route('inbox.meta.receive'), [], [], [], ['HTTP_X_HUB_SIGNATURE_256' => $headers['X-Hub-Signature-256'], 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        $this->assertDatabaseCount('inbox_messages', 1);
        $this->assertSame('Tariro', InboxConversation::sole()->contact_name);

        $payload['entry'][0]['changes'][0]['value']['metadata']['phone_number_id'] = 'wrong-account';
        $payload['entry'][0]['changes'][0]['value']['messages'][0]['id'] = 'wamid.other';
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $this->call('POST', route('inbox.meta.receive'), [], [], [], [
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'test-secret'),
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertOk();
        $this->assertDatabaseCount('inbox_messages', 1);
    }

    public function test_admin_can_assign_note_and_send_whatsapp_reply(): void
    {
        config()->set('inbox.meta.whatsapp_phone_id', '123');
        config()->set('inbox.meta.whatsapp_token', 'test-token');
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.reply']]], 200)]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $lead = Lead::factory()->create();
        $conversation = InboxConversation::create([
            'channel' => 'whatsapp', 'external_key' => '263771234567', 'last_inbound_at' => now(), 'last_message_at' => now(),
        ]);
        $this->actingAs($admin)->patch(route('admin.inbox.update', $conversation), [
            'status' => 'open', 'assigned_to' => $admin->id, 'lead_id' => $lead->id,
        ])->assertSessionHasNoErrors();
        $this->post(route('admin.inbox.notes.store', $conversation), ['body' => 'Call after lunch'])->assertSessionHasNoErrors();
        $this->post(route('admin.inbox.reply', $conversation), ['body' => 'Hello from ITM'])->assertSessionHasNoErrors();
        $this->assertSame('pending', $conversation->refresh()->status);
        $this->assertSame($lead->id, $conversation->lead_id);
        $this->assertNotNull($lead->refresh()->first_responded_at);
        $this->assertSame('sent', InboxMessage::where('direction', 'outbound')->sole()->status);
        Http::assertSentCount(1);
    }

    public function test_expired_social_reply_is_recorded_as_failed_and_email_reply_uses_existing_mailer(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $social = InboxConversation::create([
            'channel' => 'whatsapp', 'external_key' => '263771234567', 'last_inbound_at' => now()->subDays(2),
        ]);
        $this->actingAs($admin)->post(route('admin.inbox.reply', $social), ['body' => 'Too late'])->assertSessionHasErrors('body');
        $this->assertSame('failed', $social->messages()->sole()->status);

        $email = InboxConversation::create(['channel' => 'email', 'external_key' => 'client@example.com', 'contact_email' => 'client@example.com']);
        $this->post(route('admin.inbox.reply', $email), ['body' => 'Thanks for your email'])->assertSessionHasNoErrors();
        $this->assertSame('sent', $email->messages()->sole()->status);
        Mail::assertSentCount(1);
    }

    public function test_three_pane_inbox_queues_reply_window_and_quick_actions_work(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Blessing']);
        $lead = Lead::factory()->create(['email' => 'tendai@example.com']);

        $activeWhatsapp = InboxConversation::create([
            'channel' => 'whatsapp',
            'external_key' => '263774128890',
            'contact_name' => 'Tendai Moyo',
            'contact_phone' => '+263774128890',
            'status' => 'open',
            'assigned_to' => $admin->id,
            'lead_id' => $lead->id,
            'last_inbound_at' => now()->subHours(2),
            'last_message_at' => now()->subMinutes(5),
        ]);
        $activeWhatsapp->messages()->create([
            'channel' => 'whatsapp',
            'direction' => 'inbound',
            'status' => 'received',
            'body' => 'Need PLC registration and ZIMRA tax clearance.',
            'occurred_at' => now()->subMinutes(5),
        ]);

        $unassignedExpired = InboxConversation::create([
            'channel' => 'messenger',
            'external_key' => 'psid_999',
            'contact_name' => 'Rumbidzai Mupfumi',
            'status' => 'open',
            'assigned_to' => null,
            'last_inbound_at' => now()->subDays(2),
            'last_message_at' => now()->subHour(),
        ]);

        // Mine queue shows assigned conversation with live 24h window & quick replies.
        $this->actingAs($admin)->get(route('admin.inbox.index', ['queue' => 'mine']))
            ->assertOk()
            ->assertSee('Tendai Moyo')
            ->assertSee('Window open')
            ->assertSee('PLC / PBC Docs')
            ->assertSee($lead->reference)
            ->assertDontSee('Rumbidzai Mupfumi');

        // Unassigned queue shows expired 24h window warning.
        $this->actingAs($admin)->get(route('admin.inbox.show', ['conversation' => $unassignedExpired, 'queue' => 'unassigned']))
            ->assertOk()
            ->assertSee('Rumbidzai Mupfumi')
            ->assertSee('24h window expired')
            ->assertSee('Assign to me');

        // 1-click Assign to me (partial PATCH with only assigned_to).
        $this->actingAs($admin)->patch(route('admin.inbox.update', $unassignedExpired), [
            'assigned_to' => $admin->id,
        ])->assertRedirect();
        $this->assertSame($admin->id, $unassignedExpired->refresh()->assigned_to);

        // 1-click Resolve (partial PATCH with only status).
        $this->actingAs($admin)->patch(route('admin.inbox.update', $activeWhatsapp), [
            'status' => 'closed',
        ])->assertRedirect();
        $this->assertSame('closed', $activeWhatsapp->refresh()->status);
    }

    public function test_admin_can_compose_new_email_and_replies_preserve_thread_subject(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $lead = Lead::factory()->create(['email' => 'client@harare.co.zw', 'first_responded_at' => null]);

        // Compose button is rendered on /admin/inbox
        $this->actingAs($admin)
            ->get(route('admin.inbox.index'))
            ->assertOk()
            ->assertSee('Compose Email');

        // Composing a brand-new email sends with custom subject and creates a tracked Email conversation
        $response = $this->actingAs($admin)->post(route('admin.inbox.compose'), [
            'to_email' => 'CLIENT@HARARE.CO.ZW',
            'to_name' => 'Tatenda Ncube',
            'subject' => 'Pvt Ltd Registration Quotation',
            'body' => 'Please find your separated-fee quotation attached.',
        ]);

        $conversation = InboxConversation::where('channel', 'email')
            ->where('external_key', 'client@harare.co.zw')
            ->sole();

        $response->assertRedirect(route('admin.inbox.show', $conversation));
        $this->assertSame('Tatenda Ncube', $conversation->contact_name);
        $this->assertSame($lead->id, $conversation->lead_id);
        $this->assertSame($admin->id, $conversation->assigned_to);
        $this->assertSame('pending', $conversation->status);
        $this->assertNotNull($lead->refresh()->first_responded_at);

        $outbound = $conversation->messages()->sole();
        $this->assertSame('sent', $outbound->status);
        $this->assertSame('Pvt Ltd Registration Quotation', $outbound->subject);

        Mail::assertSent(InboxReply::class, function (InboxReply $mail): bool {
            return $mail->hasTo('client@harare.co.zw')
                && $mail->envelope()->subject === 'Pvt Ltd Registration Quotation'
                && str_contains($mail->bodyText, 'separated-fee quotation');
        });

        // Subsequent reply on the same thread reuses "Re: <thread subject>"
        $this->actingAs($admin)->post(route('admin.inbox.reply', $conversation), [
            'body' => 'Following up on our quotation above.',
        ])->assertSessionHasNoErrors();

        Mail::assertSent(InboxReply::class, function (InboxReply $mail): bool {
            return $mail->hasTo('client@harare.co.zw')
                && $mail->envelope()->subject === 'Re: Pvt Ltd Registration Quotation';
        });

        // Invalid compose request returns errors in the dedicated `compose` bag
        $this->actingAs($admin)->post(route('admin.inbox.compose'), [
            'to_email' => 'not-an-email',
            'subject' => '',
            'body' => '',
        ])->assertSessionHasErrors(['to_email', 'subject'], errorBag: 'compose');

        $this->actingAs($admin)->post(route('admin.inbox.compose'), [
            'to_email' => 'client@example.com',
            'subject' => 'Hello',
            'body' => '',
        ])->assertSessionHasErrors(['body'], errorBag: 'compose');
    }

    public function test_email_attachment_is_private_downloadable_and_can_be_sent_without_body(): void
    {
        Storage::fake('local');
        Mail::fake();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->post(route('admin.inbox.compose'), [
            'to_email' => 'client@example.com',
            'subject' => 'Your proposal',
            'files' => [UploadedFile::fake()->createWithContent('proposal.pdf', '%PDF-1.4 test proposal')],
        ])->assertSessionHasNoErrors();

        $attachment = InboxMessage::sole()->attachments()->sole();
        Storage::disk('local')->assertExists($attachment->path);
        $this->assertSame('proposal.pdf', $attachment->filename);
        Mail::assertSent(InboxReply::class, fn (InboxReply $mail): bool => count($mail->attachments()) === 1);
        $this->get(route('admin.inbox.attachments.download', $attachment))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('admin.inbox.attachments.download', $attachment))->assertForbidden();
        $this->get(URL::temporarySignedRoute('inbox.attachment.media', now()->addMinutes(10), ['attachment' => $attachment]))->assertOk();
        $this->get(route('inbox.attachment.media', $attachment))->assertForbidden();
    }

    public function test_whatsapp_attachment_uploads_media_then_sends_a_captioned_message(): void
    {
        Storage::fake('local');
        config()->set('inbox.meta.whatsapp_phone_id', '123');
        config()->set('inbox.meta.whatsapp_token', 'test-token');
        Http::fake([
            '*/media' => Http::response(['id' => 'media-123'], 200),
            '*/messages' => Http::response(['messages' => [['id' => 'wamid.media']]], 200),
        ]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $conversation = InboxConversation::create(['channel' => 'whatsapp', 'external_key' => '263771234567', 'last_inbound_at' => now()]);

        $this->actingAs($admin)->post(route('admin.inbox.reply', $conversation), [
            'body' => 'Here is the document.',
            'files' => [UploadedFile::fake()->createWithContent('requirements.pdf', '%PDF-1.4 requirements')],
        ])->assertSessionHasNoErrors();

        $this->assertSame('sent', $conversation->messages()->sole()->status);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/messages')
            && $request['type'] === 'document'
            && $request['document']['id'] === 'media-123'
            && $request['document']['caption'] === 'Here is the document.');
    }
}
