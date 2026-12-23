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
            throw new RuntimeException(
                $conversation->channel === 'whatsapp'
                    ? 'The 24-hour WhatsApp reply window has expired. Send an approved WhatsApp Template to reopen the conversation.'
                    : 'The 24-hour Meta reply window has expired. Follow up by email or wait until the contact messages ITM again.',
            );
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

    /**
     * Send a Meta-approved WhatsApp message template (valid outside the 24-hour customer service window
     * and when initiating a new WhatsApp conversation).
     *
     * @param  list<string>  $bodyParameters
     */
    public function sendWhatsAppTemplate(
        InboxConversation $conversation,
        string $templateName,
        string $language = 'en_US',
        array $bodyParameters = [],
    ): string {
        if ($conversation->channel !== 'whatsapp') {
            throw new RuntimeException('WhatsApp templates can only be sent on WhatsApp conversations.');
        }

        $meta = $this->integrations->metaConfig();
        $phoneId = $meta['whatsapp_phone_id'];
        $token = $meta['whatsapp_token'];

        if ($phoneId === '' || $token === '') {
            throw new RuntimeException('WhatsApp Cloud API is not configured yet.');
        }

        $templatePayload = [
            'name' => trim($templateName),
            'language' => ['code' => trim($language) !== '' ? trim($language) : 'en_US'],
        ];

        $cleanedParams = array_map(
            fn (string $value): string => trim($value),
            $bodyParameters,
        );

        if ($cleanedParams !== []) {
            $templatePayload['components'] = [
                [
                    'type' => 'body',
                    'parameters' => array_map(
                        fn (string $value): array => ['type' => 'text', 'text' => $value],
                        $cleanedParams,
                    ),
                ],
            ];
        }

        $url = 'https://graph.facebook.com/'.$meta['api_version'].'/'.$phoneId.'/messages';
        $response = Http::withToken($token)->timeout(15)->post($url, [
            'messaging_product' => 'whatsapp',
            'to' => $conversation->external_key,
            'type' => 'template',
            'template' => $templatePayload,
        ]);

        if (! $response->successful()) {
            $metaError = (string) ($response->json('error.message') ?? '');
            $detail = $metaError !== '' ? ' '.$metaError : '';

            throw new RuntimeException('WhatsApp rejected the template (HTTP '.$response->status().').'.$detail);
        }

        return (string) ($response->json('messages.0.id') ?? Str::ulid());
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
