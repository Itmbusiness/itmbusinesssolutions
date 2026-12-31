<?php

namespace App\Support\Integrations;

use App\Models\Integration;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Runtime credential and status resolver.
 *
 * Reads encrypted credentials saved via `/admin/integrations` first, falling
 * back cleanly to `.env` (`config('inbox.*')`) or `settings` so existing
 * server configurations continue to work seamlessly while new connections
 * take effect immediately across webhooks, outbound replies and IMAP sync.
 *
 * Uses per-request in-memory memoization (never serializing encrypted Eloquent
 * models into the external cache table).
 */
class IntegrationStore
{
    /** @var Collection<string, Integration>|null */
    private ?Collection $records = null;

    public function flush(): void
    {
        $this->records = null;
    }

    /**
     * @return Collection<string, Integration>
     */
    public function records(): Collection
    {
        if ($this->records !== null) {
            return $this->records;
        }

        try {
            if (! Schema::hasTable('integrations')) {
                return collect();
            }

            /** @var Collection<string, Integration> $loaded */
            $loaded = Integration::query()->get()->keyBy('key');

            return $this->records = $loaded;
        } catch (Throwable) {
            return collect();
        }
    }

    public function record(string $key): ?Integration
    {
        return $this->records()->get($key);
    }

    /**
     * Resolve a single effective value for a connector field (DB first, then env/setting fallback).
     */
    public function value(string $integrationKey, string $fieldName): ?string
    {
        $definition = IntegrationCatalog::find($integrationKey);
        if ($definition === null) {
            return null;
        }

        $field = null;
        if (is_array($definition['fields'] ?? null)) {
            foreach ($definition['fields'] as $candidate) {
                if (is_array($candidate) && ($candidate['name'] ?? null) === $fieldName) {
                    $field = $candidate;
                    break;
                }
            }
        }
        if ($field === null) {
            return null;
        }

        if (($definition['storage'] ?? 'integration') === 'setting') {
            $settingKey = (string) ($field['setting_key'] ?? $fieldName);
            $val = Setting::get($settingKey);

            return filled($val) ? trim((string) $val) : null;
        }

        $record = $this->record($integrationKey);
        if ($record !== null && $record->enabled) {
            $stored = $record->settings[$fieldName] ?? null;
            if (is_string($stored) && trim($stored) !== '') {
                return trim($stored);
            }
            if (is_int($stored) || is_float($stored)) {
                return (string) $stored;
            }
        }

        if (isset($field['env_config'])) {
            $envValue = config((string) $field['env_config']);
            if (is_string($envValue) && trim($envValue) !== '') {
                return trim($envValue);
            }
            if (is_int($envValue) || is_float($envValue)) {
                return (string) $envValue;
            }
        }

        return isset($field['default']) ? (string) $field['default'] : null;
    }

    /**
     * Source indicator for a field: 'dashboard', 'env', or null.
     */
    public function source(string $integrationKey): ?string
    {
        $definition = IntegrationCatalog::find($integrationKey);
        if ($definition === null) {
            return null;
        }

        if (($definition['storage'] ?? 'integration') === 'setting') {
            return $this->isConfigured($integrationKey) ? 'dashboard' : null;
        }

        $record = $this->record($integrationKey);
        if ($record !== null && $record->enabled && ! empty($record->settings)) {
            return 'dashboard';
        }

        return $this->isConfigured($integrationKey) ? 'env' : null;
    }

    public function isConfigured(string $integrationKey): bool
    {
        $definition = IntegrationCatalog::find($integrationKey);
        if ($definition === null) {
            return false;
        }

        $requiredFields = array_values(array_filter(
            $definition['fields'],
            fn (array $field) => (bool) ($field['required'] ?? false),
        ));

        if ($requiredFields === []) {
            foreach ($definition['fields'] as $field) {
                if (filled($this->value($integrationKey, (string) $field['name']))) {
                    return true;
                }
            }

            return false;
        }

        foreach ($requiredFields as $field) {
            if (! filled($this->value($integrationKey, (string) $field['name']))) {
                return false;
            }
        }

        return true;
    }

    public function hasAllPrerequisites(string $integrationKey): bool
    {
        $definition = IntegrationCatalog::find($integrationKey);
        if ($definition === null) {
            return false;
        }

        foreach ($definition['requires'] ?? [] as $dep) {
            if (! $this->isConfigured((string) $dep)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Computed 4-state connector status following modern SaaS standards:
     * `connected`, `attention`, `error`, or `disconnected`.
     *
     * @return array{state: string, label: string, badge: string, icon: string}
     */
    public function status(string $integrationKey): array
    {
        $configured = $this->isConfigured($integrationKey);
        $record = $this->record($integrationKey);

        if (! $configured) {
            return [
                'state' => 'disconnected',
                'label' => 'Not connected',
                'badge' => 'neutral',
                'icon' => 'plug',
            ];
        }

        if ($record?->last_test_status === 'error') {
            return [
                'state' => 'error',
                'label' => 'Connection error',
                'badge' => 'problem',
                'icon' => 'x-circle',
            ];
        }

        if (! $this->hasAllPrerequisites($integrationKey) || $record?->last_test_status === 'warning') {
            return [
                'state' => 'attention',
                'label' => 'Needs attention',
                'badge' => 'attention',
                'icon' => 'warning',
            ];
        }

        return [
            'state' => 'connected',
            'label' => $record?->last_test_status === 'ok' ? 'Connected & verified' : 'Connected',
            'badge' => 'success',
            'icon' => 'check-circle',
        ];
    }

    /**
     * Safe masked tail (e.g. `••••a9f2`) for secret inputs — never exposes full secrets.
     */
    public function maskedHint(string $integrationKey, string $fieldName): ?string
    {
        $val = $this->value($integrationKey, $fieldName);
        if (! filled($val)) {
            return null;
        }

        $len = strlen((string) $val);
        if ($len <= 4) {
            return '••••';
        }

        return '••••'.substr((string) $val, -4);
    }

    /**
     * Effective Meta configuration array used by webhooks and outbound replies.
     *
     * @return array{
     *     app_secret: string,
     *     verify_token: string,
     *     api_version: string,
     *     whatsapp_phone_id: string,
     *     whatsapp_waba_id: string,
     *     whatsapp_token: string,
     *     facebook_page_id: string,
     *     facebook_page_token: string,
     *     instagram_account_id: string,
     *     instagram_token: string
     * }
     */
    public function metaConfig(): array
    {
        return [
            'app_secret' => (string) ($this->value('meta_webhook', 'app_secret') ?? ''),
            'verify_token' => (string) ($this->value('meta_webhook', 'verify_token') ?? ''),
            'api_version' => (string) ($this->value('meta_webhook', 'api_version') ?: 'v27.0'),
            'whatsapp_phone_id' => (string) ($this->value('whatsapp_cloud', 'whatsapp_phone_id') ?? ''),
            'whatsapp_waba_id' => (string) ($this->value('whatsapp_cloud', 'whatsapp_waba_id') ?? ''),
            'whatsapp_token' => (string) ($this->value('whatsapp_cloud', 'whatsapp_token') ?? ''),
            'facebook_page_id' => (string) ($this->value('facebook_messenger', 'facebook_page_id') ?? ''),
            'facebook_page_token' => (string) ($this->value('facebook_messenger', 'facebook_page_token') ?? ''),
            'instagram_account_id' => (string) ($this->value('instagram_dm', 'instagram_account_id') ?? ''),
            'instagram_token' => (string) ($this->value('instagram_dm', 'instagram_token') ?? ''),
        ];
    }

    /**
     * Effective IMAP email inbox configuration used by `inbox:sync-email`.
     *
     * @return array{address: string, imap_host: string, imap_port: int, imap_user: string, imap_password: string}
     */
    public function emailInboxConfig(): array
    {
        return [
            'address' => (string) ($this->value('email_imap', 'address') ?? ''),
            'imap_host' => (string) ($this->value('email_imap', 'imap_host') ?? ''),
            'imap_port' => (int) ($this->value('email_imap', 'imap_port') ?: 993),
            'imap_user' => (string) ($this->value('email_imap', 'imap_user') ?? ''),
            'imap_password' => (string) ($this->value('email_imap', 'imap_password') ?? ''),
        ];
    }

    /**
     * Live inbox channel readiness map for `/admin/inbox`.
     *
     * @return array<string, bool>
     */
    public function inboxChannelMap(): array
    {
        return [
            'Email' => $this->isConfigured('email_imap'),
            'WhatsApp' => $this->isConfigured('meta_webhook') && $this->isConfigured('whatsapp_cloud'),
            'Messenger' => $this->isConfigured('meta_webhook') && $this->isConfigured('facebook_messenger'),
            'Instagram' => $this->isConfigured('meta_webhook') && $this->isConfigured('instagram_dm'),
        ];
    }

    /**
     * Unified Login / Facebook Business tokens (`EAA...`) route through `graph.facebook.com`,
     * whereas direct Instagram Login tokens (`IG...`) route through `graph.instagram.com`.
     */
    public function instagramApiHost(string $token): string
    {
        return str_starts_with(trim($token), 'IG') ? 'graph.instagram.com' : 'graph.facebook.com';
    }

    /**
     * Optional dedicated SMTP credentials for outbound GTM campaigns.
     *
     * @return array{host: string, port: int, encryption: string, username: string, password: string, from_address: string, from_name: string, reply_to: string}|null
     */
    public function outboundSmtpConfig(): ?array
    {
        if (! $this->isConfigured('outbound_smtp')) {
            return null;
        }

        return [
            'host' => (string) ($this->value('outbound_smtp', 'host') ?? ''),
            'port' => (int) ($this->value('outbound_smtp', 'port') ?: 465),
            'encryption' => (string) ($this->value('outbound_smtp', 'encryption') ?: 'smtps'),
            'username' => (string) ($this->value('outbound_smtp', 'username') ?? ''),
            'password' => (string) ($this->value('outbound_smtp', 'password') ?? ''),
            'from_address' => (string) ($this->value('outbound_smtp', 'from_address') ?? ''),
            'from_name' => (string) ($this->value('outbound_smtp', 'from_name') ?: config('app.name')),
            'reply_to' => (string) ($this->value('outbound_smtp', 'reply_to') ?? ''),
        ];
    }

    /**
     * Optional Gemini API configuration for AI draft personalization.
     *
     * @return array{api_key: string, model: string}|null
     */
    public function geminiConfig(): ?array
    {
        $key = (string) ($this->value('gemini_ai', 'api_key') ?? '');
        if ($key === '') {
            return null;
        }

        return [
            'api_key' => $key,
            'model' => (string) ($this->value('gemini_ai', 'model') ?: 'gemini-2.5-flash'),
        ];
    }
}
