<?php

namespace App\Support\Inbox;

use App\Models\WhatsappTemplate;
use App\Support\Integrations\IntegrationStore;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WhatsAppTemplateService
{
    public function __construct(private readonly IntegrationStore $integrations) {}

    /**
     * Fetch message templates from the WhatsApp Business Account on Meta Graph API
     * and upsert them locally.
     *
     * @return array{total: int, approved: int}
     */
    public function sync(): array
    {
        $meta = $this->integrations->metaConfig();
        $token = $meta['whatsapp_token'];
        $apiVersion = $meta['api_version'];

        if ($token === '') {
            throw new RuntimeException('WhatsApp Cloud API is not configured yet. Connect it under Admin → Connections first.');
        }

        $wabaId = $this->resolveWabaId($meta['whatsapp_waba_id'], $meta['whatsapp_phone_id'], $token, $apiVersion);

        $url = 'https://graph.facebook.com/'.$apiVersion.'/'.$wabaId.'/message_templates';
        $response = Http::withToken($token)
            ->timeout(20)
            ->get($url, [
                'fields' => 'id,name,language,category,status,components',
                'limit' => 100,
            ]);

        if (! $response->successful()) {
            $metaError = (string) ($response->json('error.message') ?? '');
            $detail = $metaError !== '' ? ' '.$metaError : '';

            throw new RuntimeException('Meta refused the template sync (HTTP '.$response->status().').'.$detail);
        }

        $rows = $response->json('data');
        if (! is_array($rows)) {
            throw new RuntimeException('Meta returned an unexpected response while syncing WhatsApp templates.');
        }

        $syncedAt = now();
        $total = 0;
        $approved = 0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['name'] ?? ''));
            $language = trim((string) ($row['language'] ?? 'en_US'));
            if ($name === '') {
                continue;
            }

            $status = strtoupper(trim((string) ($row['status'] ?? 'PENDING')));
            $category = strtoupper(trim((string) ($row['category'] ?? 'UTILITY')));
            $components = is_array($row['components'] ?? null) ? $row['components'] : [];

            $headerText = null;
            $bodyText = '';
            $footerText = null;

            foreach ($components as $component) {
                if (! is_array($component)) {
                    continue;
                }
                $type = strtoupper((string) ($component['type'] ?? ''));
                if ($type === 'HEADER' && strtoupper((string) ($component['format'] ?? 'TEXT')) === 'TEXT') {
                    $headerText = isset($component['text']) ? trim((string) $component['text']) : null;
                } elseif ($type === 'BODY') {
                    $bodyText = trim((string) ($component['text'] ?? ''));
                } elseif ($type === 'FOOTER') {
                    $footerText = isset($component['text']) ? trim((string) $component['text']) : null;
                }
            }

            if ($bodyText === '') {
                $bodyText = $name;
            }

            WhatsappTemplate::query()->updateOrCreate(
                ['name' => $name, 'language' => $language],
                [
                    'external_id' => isset($row['id']) ? (string) $row['id'] : null,
                    'category' => $category,
                    'status' => $status,
                    'header_text' => $headerText,
                    'body_text' => $bodyText,
                    'footer_text' => $footerText,
                    'parameter_count' => WhatsappTemplate::detectParameterCount($bodyText),
                    'synced_at' => $syncedAt,
                ],
            );

            $total++;
            if ($status === 'APPROVED') {
                $approved++;
            }
        }

        return [
            'total' => $total,
            'approved' => $approved,
        ];
    }

    private function resolveWabaId(string $configuredWabaId, string $phoneId, string $token, string $apiVersion): string
    {
        if ($configuredWabaId !== '') {
            return $configuredWabaId;
        }

        if ($phoneId !== '') {
            $lookup = Http::withToken($token)
                ->timeout(10)
                ->get('https://graph.facebook.com/'.$apiVersion.'/'.$phoneId, [
                    'fields' => 'whatsapp_business_account',
                ]);

            $discovered = $lookup->json('whatsapp_business_account.id');
            if ($lookup->successful() && is_string($discovered) && $discovered !== '') {
                return $discovered;
            }
        }

        throw new RuntimeException(
            'Add your WhatsApp Business Account ID (WABA ID) in Admin → Connections → WhatsApp Cloud API to sync approved templates from Meta.',
        );
    }
}
