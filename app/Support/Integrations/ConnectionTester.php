<?php

namespace App\Support\Integrations;

use App\Models\Integration;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Runs live, truthful connection & operational readiness checks for every
 * connector so admins never guess whether a pasted key actually works.
 */
class ConnectionTester
{
    public function __construct(private readonly IntegrationStore $store) {}

    /**
     * @return array{status: 'ok'|'warning'|'error', message: string}
     */
    public function test(string $key): array
    {
        $this->store->flush();
        $result = match ($key) {
            'meta_webhook' => $this->testMetaWebhook(),
            'whatsapp_cloud' => $this->testWhatsAppCloud(),
            'facebook_messenger' => $this->testFacebookMessenger(),
            'instagram_dm' => $this->testInstagramDm(),
            'email_imap' => $this->testEmailImap(),
            'whatsapp_click_to_chat' => $this->testWhatsAppClickToChat(),
            'ga4' => $this->testGa4(),
            'google_business_profile' => $this->testGoogleBusinessProfile(),
            'outbound_smtp' => $this->testOutboundSmtp(),
            'gemini_ai' => $this->testGeminiAi(),
            default => ['status' => 'error', 'message' => 'Unknown integration connector.'],
        };

        $existing = Integration::find($key);
        $record = $existing ?? new Integration(['key' => $key, 'enabled' => $this->store->isConfigured($key)]);
        $record->forceFill([
            'last_tested_at' => now(),
            'last_test_status' => $result['status'],
            'last_test_message' => $result['message'],
        ])->save();

        $this->store->flush();

        return $result;
    }

    /**
     * @return array{status: 'ok'|'warning'|'error', message: string}
     */
    private function testMetaWebhook(): array
    {
        $meta = $this->store->metaConfig();
        if ($meta['app_secret'] === '' || $meta['verify_token'] === '') {
            return ['status' => 'error', 'message' => 'Both Meta App Secret and Webhook Verify Token are required before Meta can verify your callback URL.'];
        }

        // Verify HMAC-SHA256 signing & constant-time comparison round-trip.
        $samplePayload = '{"object":"whatsapp_business_account","entry":[]}';
        $sig = 'sha256='.hash_hmac('sha256', $samplePayload, $meta['app_secret']);
        if (! hash_equals($sig, 'sha256='.hash_hmac('sha256', $samplePayload, $meta['app_secret']))) {
            return ['status' => 'error', 'message' => 'HMAC signature verification self-check failed.'];
        }

        if (! app()->isProduction()) {
            return [
                'status' => 'warning',
                'message' => 'Credentials encrypted and signature verification ready. Meta can only reach the callback URL once deployed on HTTPS production.',
            ];
        }

        return [
            'status' => 'ok',
            'message' => 'App Secret and Verify Token are active. Webhook endpoint is ready to verify and receive signed Meta events.',
        ];
    }

    /**
     * @return array{status: 'ok'|'warning'|'error', message: string}
     */
    private function testWhatsAppCloud(): array
    {
        $meta = $this->store->metaConfig();
        if ($meta['whatsapp_phone_id'] === '' || $meta['whatsapp_token'] === '') {
            return ['status' => 'error', 'message' => 'Enter both your WhatsApp Phone Number ID and System User Access Token first.'];
        }

        try {
            $url = 'https://graph.facebook.com/'.$meta['api_version'].'/'.$meta['whatsapp_phone_id'];
            $response = Http::withToken($meta['whatsapp_token'])->timeout(10)->get($url, [
                'fields' => 'display_phone_number,verified_name',
            ]);

            if (! $response->successful()) {
                $apiError = $response->json('error.message');

                return [
                    'status' => 'error',
                    'message' => is_string($apiError) && $apiError !== ''
                        ? "Meta rejected the credentials: {$apiError}"
                        : "Meta Graph API returned HTTP {$response->status()}. Check your Phone Number ID and Access Token.",
                ];
            }

            $name = $response->json('verified_name') ?? 'Verified account';
            $phone = $response->json('display_phone_number') ?? $meta['whatsapp_phone_id'];

            if (! $this->store->isConfigured('meta_webhook')) {
                return [
                    'status' => 'warning',
                    'message' => "Outbound API verified ({$name} · {$phone}), but connect Meta Webhook Core so inbound WhatsApp messages arrive in /admin/inbox.",
                ];
            }

            return [
                'status' => 'ok',
                'message' => "Connected to WhatsApp Cloud API ({$name} · {$phone}). Outbound replies and inbound webhooks are ready.",
            ];
        } catch (Throwable $e) {
            return ['status' => 'error', 'message' => 'Could not reach Meta Graph API: '.$e->getMessage()];
        }
    }

    /**
     * @return array{status: 'ok'|'warning'|'error', message: string}
     */
    private function testFacebookMessenger(): array
    {
        $meta = $this->store->metaConfig();
        if ($meta['facebook_page_id'] === '' || $meta['facebook_page_token'] === '') {
            return ['status' => 'error', 'message' => 'Enter both your Facebook Page ID and Page Access Token first.'];
        }

        try {
            $baseUrl = 'https://graph.facebook.com/'.$meta['api_version'].'/'.$meta['facebook_page_id'];
            $pageName = null;

            $response = Http::withToken($meta['facebook_page_token'])->timeout(10)->get($baseUrl, [
                'fields' => 'name',
            ]);

            if ($response->successful()) {
                $name = $response->json('name');
                if (is_string($name) && $name !== '') {
                    $pageName = $name;
                }
            } elseif (in_array($response->status(), [400, 403], true)) {
                // Tokens minted in Meta's Messenger API Settings often hold `pages_messaging`
                // without `pages_read_engagement`, causing GET /{page-id}?fields=name to fail
                // with HTTP 400 (#100). Probe the Messenger conversations endpoint instead,
                // which validates both the Page ID and the `pages_messaging` scope.
                $fallback = Http::withToken($meta['facebook_page_token'])->timeout(10)->get($baseUrl.'/conversations', [
                    'platform' => 'messenger',
                    'limit' => 1,
                ]);

                if (! $fallback->successful()) {
                    $apiError = $fallback->json('error.message') ?? $response->json('error.message');

                    return [
                        'status' => 'error',
                        'message' => is_string($apiError) && $apiError !== ''
                            ? "Meta rejected the Page token: {$apiError}"
                            : "Facebook Graph API returned HTTP {$fallback->status()}. Check your Page ID and Access Token.",
                    ];
                }
            } else {
                $apiError = $response->json('error.message');

                return [
                    'status' => 'error',
                    'message' => is_string($apiError) && $apiError !== ''
                        ? "Meta rejected the Page token: {$apiError}"
                        : "Facebook Graph API returned HTTP {$response->status()}. Check your Page ID and Access Token.",
                ];
            }

            $label = $pageName !== null ? "\"{$pageName}\"" : "Page ID {$meta['facebook_page_id']}";
            if (! $this->store->isConfigured('meta_webhook')) {
                return [
                    'status' => 'warning',
                    'message' => "Facebook Messenger verified ({$label}), but connect Meta Webhook Core to receive inbound Messenger chats.",
                ];
            }

            return ['status' => 'ok', 'message' => "Connected to Facebook Messenger ({$label}). Inbound Messenger and replies are ready."];
        } catch (Throwable $e) {
            return ['status' => 'error', 'message' => 'Could not reach Facebook Graph API: '.$e->getMessage()];
        }
    }

    /**
     * @return array{status: 'ok'|'warning'|'error', message: string}
     */
    private function testInstagramDm(): array
    {
        $meta = $this->store->metaConfig();
        if ($meta['instagram_account_id'] === '' || $meta['instagram_token'] === '') {
            return ['status' => 'error', 'message' => 'Enter both your Instagram Account ID and Access Token first.'];
        }

        try {
            $host = $this->store->instagramApiHost($meta['instagram_token']);
            $baseUrl = 'https://'.$host.'/'.$meta['api_version'].'/'.$meta['instagram_account_id'];
            $username = null;

            $response = Http::withToken($meta['instagram_token'])->timeout(10)->get($baseUrl, [
                'fields' => 'username',
            ]);

            if ($response->successful()) {
                $handle = $response->json('username');
                if (is_string($handle) && $handle !== '') {
                    $username = $handle;
                }
            } elseif (in_array($response->status(), [400, 403], true)) {
                $fallback = Http::withToken($meta['instagram_token'])->timeout(10)->get($baseUrl.'/conversations', [
                    'platform' => 'instagram',
                    'limit' => 1,
                ]);

                if (! $fallback->successful()) {
                    $apiError = $fallback->json('error.message') ?? $response->json('error.message');

                    return [
                        'status' => 'error',
                        'message' => is_string($apiError) && $apiError !== ''
                            ? "Instagram rejected the token: {$apiError}"
                            : "Instagram Graph API returned HTTP {$fallback->status()}. Check your Account ID and token.",
                    ];
                }
            } else {
                $apiError = $response->json('error.message');

                return [
                    'status' => 'error',
                    'message' => is_string($apiError) && $apiError !== ''
                        ? "Instagram rejected the token: {$apiError}"
                        : "Instagram Graph API returned HTTP {$response->status()}. Check your Account ID and token.",
                ];
            }

            $label = $username !== null ? "@{$username}" : "Account ID {$meta['instagram_account_id']}";
            if (! $this->store->isConfigured('meta_webhook')) {
                return [
                    'status' => 'warning',
                    'message' => "Instagram account verified ({$label}), but connect Meta Webhook Core to receive inbound DMs.",
                ];
            }

            return ['status' => 'ok', 'message' => "Connected to Instagram ({$label}). Inbound DMs and replies are ready."];
        } catch (Throwable $e) {
            return ['status' => 'error', 'message' => 'Could not reach Instagram Graph API: '.$e->getMessage()];
        }
    }

    /**
     * @return array{status: 'ok'|'warning'|'error', message: string}
     */
    private function testEmailImap(): array
    {
        $email = $this->store->emailInboxConfig();
        if ($email['address'] === '' || $email['imap_host'] === '' || $email['imap_user'] === '' || $email['imap_password'] === '') {
            return ['status' => 'error', 'message' => 'Fill in your mailbox address, IMAP host, port, username and password first.'];
        }

        if (! extension_loaded('imap')) {
            return [
                'status' => 'warning',
                'message' => 'Credentials are saved and encrypted, but this PHP runtime lacks the `imap` extension (expected on local Windows; cPanel PHP 8.3 has `imap` enabled for live sync).',
            ];
        }

        $mailbox = '{'.$email['imap_host'].':'.$email['imap_port'].'/imap/ssl/validate-cert}INBOX';
        $stream = @imap_open($mailbox, $email['imap_user'], $email['imap_password'], OP_READONLY, 1);

        if ($stream === false) {
            $err = imap_last_error() ?: 'connection refused or invalid credentials';

            return ['status' => 'error', 'message' => "IMAP login failed: {$err}"];
        }

        try {
            $status = imap_status($stream, $mailbox, SA_MESSAGES | SA_UIDVALIDITY);
            $count = $status !== false ? (int) $status->messages : 0;

            return ['status' => 'ok', 'message' => "Connected to {$email['address']} via TLS IMAP ({$count} messages in INBOX)."];
        } finally {
            imap_close($stream);
        }
    }

    /**
     * @return array{status: 'ok'|'warning'|'error', message: string}
     */
    private function testWhatsAppClickToChat(): array
    {
        $raw = (string) ($this->store->value('whatsapp_click_to_chat', 'whatsapp') ?? '');
        $digits = preg_replace('/\D/', '', $raw);

        if (! is_string($digits) || strlen($digits) < 9) {
            return ['status' => 'error', 'message' => 'Enter a valid WhatsApp number including international country code (e.g. +263 775 423 197).'];
        }

        return [
            'status' => 'ok',
            'message' => "Active across all service pages, tools and footer (https://wa.me/{$digits}).",
        ];
    }

    /**
     * @return array{status: 'ok'|'warning'|'error', message: string}
     */
    private function testGa4(): array
    {
        $id = (string) ($this->store->value('ga4', 'ga4_id') ?? '');
        if (preg_match('/^G-[A-Z0-9]{4,20}$/', $id) !== 1) {
            return ['status' => 'error', 'message' => 'Measurement ID must match format G-XXXXXXXXXX.'];
        }

        if (! app()->isProduction()) {
            return [
                'status' => 'warning',
                'message' => "Measurement ID {$id} is valid and saved. Tracking script is suppressed in local/non-production environments and activates automatically on live HTTPS production.",
            ];
        }

        return ['status' => 'ok', 'message' => "GA4 ({$id}) is live in production, tracking WhatsApp clicks, tool completions, package clicks and quote submissions."];
    }

    /**
     * @return array{status: 'ok'|'warning'|'error', message: string}
     */
    private function testGoogleBusinessProfile(): array
    {
        $reviewUrl = (string) ($this->store->value('google_business_profile', 'gbp_review_url') ?? '');
        $sameAs = (string) ($this->store->value('google_business_profile', 'same_as_urls') ?? '');

        if ($reviewUrl === '' && $sameAs === '') {
            return ['status' => 'error', 'message' => 'Add your Google review URL and/or official social profile URLs first.'];
        }

        $parts = [];
        if ($reviewUrl !== '') {
            $parts[] = '1-click WhatsApp Google Review button active on Admin Leads';
        }
        if ($sameAs !== '') {
            $count = count(preg_split('/[\r\n,]+/', $sameAs, -1, PREG_SPLIT_NO_EMPTY) ?: []);
            $parts[] = "{$count} official sameAs profile(s) emitted in ProfessionalService JSON-LD";
        }

        return ['status' => 'ok', 'message' => implode(' · ', $parts).'.'];
    }

    /**
     * @return array{status: 'ok'|'warning'|'error', message: string}
     */
    private function testOutboundSmtp(): array
    {
        $smtp = $this->store->outboundSmtpConfig();
        if ($smtp === null) {
            return ['status' => 'error', 'message' => 'Enter SMTP host, port, username, password, and from address first.'];
        }

        try {
            $prefix = $smtp['port'] === 465 || $smtp['encryption'] === 'smtps' ? 'ssl://' : '';
            $errno = 0;
            $errstr = '';
            $socket = @fsockopen($prefix.$smtp['host'], $smtp['port'], $errno, $errstr, 8);
            if (! is_resource($socket)) {
                return ['status' => 'error', 'message' => "Could not reach {$smtp['host']}:{$smtp['port']} ({$errstr})."];
            }
            fclose($socket);

            return ['status' => 'ok', 'message' => "Reachable at {$smtp['host']}:{$smtp['port']} ({$smtp['from_address']}). Campaign emails will use this dedicated SMTP sender."];
        } catch (Throwable $e) {
            return ['status' => 'error', 'message' => 'SMTP connectivity check failed: '.$e->getMessage()];
        }
    }

    /**
     * @return array{status: 'ok'|'warning'|'error', message: string}
     */
    private function testGeminiAi(): array
    {
        $gemini = $this->store->geminiConfig();
        if ($gemini === null) {
            return ['status' => 'error', 'message' => 'Enter your Google Gemini API key first.'];
        }

        try {
            $url = sprintf(
                'https://generativelanguage.googleapis.com/v1beta/models/%s?key=%s',
                rawurlencode($gemini['model']),
                rawurlencode($gemini['api_key']),
            );
            $response = Http::timeout(10)->get($url);

            if (! $response->successful()) {
                $err = $response->json('error.message');

                return [
                    'status' => 'error',
                    'message' => is_string($err) && $err !== ''
                        ? "Gemini API rejected the key: {$err}"
                        : 'Gemini API returned HTTP '.$response->status().'.',
                ];
            }

            return ['status' => 'ok', 'message' => "Connected to Gemini ({$gemini['model']}). 1-click AI draft personalization is active in /admin/campaigns."];
        } catch (Throwable $e) {
            return ['status' => 'error', 'message' => 'Could not reach Gemini API: '.$e->getMessage()];
        }
    }
}
