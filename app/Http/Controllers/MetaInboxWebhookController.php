<?php

namespace App\Http\Controllers;

use App\Support\Inbox\IngestMessage;
use App\Support\Integrations\IntegrationStore;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MetaInboxWebhookController extends Controller
{
    public function verify(Request $request, IntegrationStore $integrations): Response
    {
        $token = $integrations->metaConfig()['verify_token'];
        if ($token === '' || $request->query('hub_mode') !== 'subscribe' || ! hash_equals($token, (string) $request->query('hub_verify_token'))) {
            return response('Forbidden', 403);
        }

        return response((string) $request->query('hub_challenge'), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    public function receive(Request $request, IngestMessage $ingest, IntegrationStore $integrations): Response
    {
        $meta = $integrations->metaConfig();
        $secret = $meta['app_secret'];
        $signature = (string) $request->header('X-Hub-Signature-256');
        if ($secret === '' || ! hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $secret), $signature)) {
            return response('Forbidden', 403);
        }

        $payload = $request->json()->all();
        foreach ($payload['entry'] ?? [] as $entry) {
            if (($payload['object'] ?? '') === 'whatsapp_business_account') {
                foreach ($entry['changes'] ?? [] as $change) {
                    $value = $change['value'] ?? [];
                    $expectedPhoneId = $meta['whatsapp_phone_id'];
                    if ($expectedPhoneId === '' || (string) ($value['metadata']['phone_number_id'] ?? '') !== $expectedPhoneId) {
                        continue;
                    }
                    foreach ($value['messages'] ?? [] as $message) {
                        $from = (string) ($message['from'] ?? '');
                        $id = (string) ($message['id'] ?? '');
                        if ($from === '' || $id === '') {
                            continue;
                        }
                        $contact = null;
                        foreach ($value['contacts'] ?? [] as $candidate) {
                            if (($candidate['wa_id'] ?? null) === $from) {
                                $contact = $candidate;
                                break;
                            }
                        }
                        $body = $message['text']['body'] ?? '['.($message['type'] ?? 'message').']';
                        $ingest->inbound('whatsapp', $from, $id, (string) $body, $contact['profile']['name'] ?? null, phone: $from);
                    }
                }

                continue;
            }

            $channel = match ($payload['object'] ?? '') {
                'page' => 'messenger',
                'instagram' => 'instagram',
                default => null,
            };
            if ($channel === null) {
                continue;
            }
            $expectedId = $channel === 'messenger' ? $meta['facebook_page_id'] : $meta['instagram_account_id'];
            if ($expectedId === '' || (string) ($entry['id'] ?? '') !== $expectedId) {
                continue;
            }
            foreach ($entry['messaging'] ?? [] as $event) {
                if (($event['message']['is_echo'] ?? false) || ! isset($event['message']['mid'])) {
                    continue;
                }
                $from = (string) ($event['sender']['id'] ?? '');
                if ($from === '') {
                    continue;
                }
                $body = $event['message']['text'] ?? (isset($event['message']['attachments']) ? '[attachment]' : '[message]');
                $ingest->inbound($channel, $from, (string) $event['message']['mid'], (string) $body);
            }
        }

        return response('OK');
    }
}
