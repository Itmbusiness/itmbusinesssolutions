<?php

namespace App\Support\Inbox;

use App\Mail\InboxReply;
use App\Models\InboxAttachment;
use App\Models\InboxConversation;
use App\Support\Integrations\IntegrationStore;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;

class SendReply
{
    public function __construct(private readonly IntegrationStore $integrations) {}

    /** @param list<InboxAttachment> $attachments */
    public function send(InboxConversation $conversation, string $body, ?string $subject = null, array $attachments = []): string
    {
        if (in_array($conversation->channel, ['email', 'website'], true)) {
            $address = $conversation->contact_email;
            if (! $address || ! filter_var($address, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('A valid contact email is required for this reply.');
            }
            $resolvedSubject = $this->resolveEmailSubject($conversation, $subject);
            Mail::to($address)->send(new InboxReply($body, $resolvedSubject, array_map(
                fn (InboxAttachment $file): array => $file->only(['disk', 'path', 'filename', 'mime_type']),
                $attachments,
            )));

            return 'email:'.Str::ulid();
        }

        if (! $conversation->last_inbound_at || $conversation->last_inbound_at->lt(now()->subHours(24))) {
            throw new RuntimeException('The platform reply window has expired. Ask the contact to message ITM again.');
        }

        $meta = $this->integrations->metaConfig();
        [$host, $accountId, $token, $payload] = match ($conversation->channel) {
            'whatsapp' => [
                'graph.facebook.com', $meta['whatsapp_phone_id'], $meta['whatsapp_token'],
                ['messaging_product' => 'whatsapp', 'to' => $conversation->external_key, 'type' => 'text', 'text' => ['body' => $body]],
            ],
            'messenger' => [
                'graph.facebook.com', $meta['facebook_page_id'], $meta['facebook_page_token'],
                ['recipient' => ['id' => $conversation->external_key], 'messaging_type' => 'RESPONSE', 'message' => ['text' => $body]],
            ],
            'instagram' => [
                $this->integrations->instagramApiHost($meta['instagram_token']),
                $meta['instagram_account_id'],
                $meta['instagram_token'],
                ['recipient' => ['id' => $conversation->external_key], 'message' => ['text' => $body]],
            ],
            default => throw new RuntimeException('Unsupported inbox channel.'),
        };

        if (! $accountId || ! $token) {
            throw new RuntimeException('This channel is not configured yet.');
        }

        $url = 'https://'.$host.'/'.$meta['api_version'].'/'.$accountId.'/messages';
        if ($attachments !== []) {
            $file = $attachments[0];
            if ($conversation->channel === 'whatsapp') {
                $mediaUrl = 'https://graph.facebook.com/'.$meta['api_version'].'/'.$accountId.'/media';
                $upload = Http::withToken($token)->timeout(30)
                    ->attach('file', Storage::disk($file->disk)->get($file->path), $file->filename, ['Content-Type' => $file->mime_type])
                    ->post($mediaUrl, ['messaging_product' => 'whatsapp']);
                $mediaId = $upload->json('id');
                if (! $upload->successful() || ! is_string($mediaId) || $mediaId === '') {
                    throw new RuntimeException('WhatsApp rejected the attachment (HTTP '.$upload->status().').');
                }
                $type = str_starts_with($file->mime_type, 'image/') ? 'image' : 'document';
                $media = ['id' => $mediaId];
                if ($body !== '') {
                    $media['caption'] = $body;
                }
                if ($type === 'document') {
                    $media['filename'] = $file->filename;
                }
                $payload = ['messaging_product' => 'whatsapp', 'to' => $conversation->external_key, 'type' => $type, $type => $media];
            } else {
                $signedUrl = URL::temporarySignedRoute('inbox.attachment.media', now()->addMinutes(10), ['attachment' => $file]);
                $payload['message'] = ['attachment' => [
                    'type' => str_starts_with($file->mime_type, 'image/') ? 'image' : 'file',
                    'payload' => ['url' => $signedUrl],
                ]];
            }
        }
        $response = Http::withToken($token)->timeout(15)->post($url, $payload);
        if (! $response->successful()) {
            throw new RuntimeException('Provider rejected the message (HTTP '.$response->status().').');
        }

        $externalId = (string) ($response->json('messages.0.id') ?? $response->json('message_id') ?? Str::ulid());

        if ($attachments !== [] && $body !== '' && $conversation->channel !== 'whatsapp') {
            $textPayload = $conversation->channel === 'messenger'
                ? ['recipient' => ['id' => $conversation->external_key], 'messaging_type' => 'RESPONSE', 'message' => ['text' => $body]]
                : ['recipient' => ['id' => $conversation->external_key], 'message' => ['text' => $body]];
            $textResponse = Http::withToken($token)->timeout(15)->post($url, $textPayload);
            if (! $textResponse->successful()) {
                throw new RuntimeException('Attachment sent, but the accompanying text was rejected (HTTP '.$textResponse->status().').');
            }
        }

        return $externalId;
    }

    private function resolveEmailSubject(InboxConversation $conversation, ?string $explicitSubject): ?string
    {
        if (is_string($explicitSubject) && trim($explicitSubject) !== '') {
            return trim($explicitSubject);
        }

        $latestSubject = $conversation->messages()
            ->whereNotNull('subject')
            ->where('subject', '!=', '')
            ->latest('occurred_at')
            ->value('subject');

        if (! is_string($latestSubject) || trim($latestSubject) === '') {
            return null;
        }

        $trimmed = trim($latestSubject);

        return preg_match('/^re:/i', $trimmed) === 1 ? $trimmed : 'Re: '.$trimmed;
    }
}
