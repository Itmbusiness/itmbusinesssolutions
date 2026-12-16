<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Integration;
use App\Models\Setting;
use App\Support\Integrations\ConnectionTester;
use App\Support\Integrations\IntegrationCatalog;
use App\Support\Integrations\IntegrationStore;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IntegrationController extends Controller
{
    public function index(Request $request, IntegrationStore $store): View
    {
        $filter = $request->string('filter')->toString() ?: 'all';
        $search = trim($request->string('q')->toString());
        $webhookUrl = Seo::url(route('inbox.meta.verify'));

        $allCards = [];
        foreach (IntegrationCatalog::all() as $key => $definition) {
            $record = $store->record($key);
            $status = $store->status($key);
            $missingPrerequisites = [];

            foreach ($definition['requires'] ?? [] as $depKey) {
                if (! $store->isConfigured((string) $depKey)) {
                    $depDef = IntegrationCatalog::find((string) $depKey);
                    $missingPrerequisites[] = $depDef['name'] ?? (string) $depKey;
                }
            }

            $fields = array_map(function (array $field) use ($key, $store): array {
                $name = (string) $field['name'];
                $isSecret = in_array($field['type'] ?? 'text', ['secret', 'token'], true);

                return [
                    ...$field,
                    'value' => $isSecret ? '' : (string) ($store->value($key, $name) ?? ($field['default'] ?? '')),
                    'masked_hint' => $isSecret ? $store->maskedHint($key, $name) : null,
                    'has_value' => filled($store->value($key, $name)),
                ];
            }, $definition['fields']);

            $copyFields = array_map(function (array $copy) use ($webhookUrl): array {
                return [
                    'label' => $copy['label'],
                    'value' => ($copy['value_type'] ?? '') === 'meta_webhook_url' ? $webhookUrl : '',
                ];
            }, $definition['copy_fields'] ?? []);

            $allCards[$key] = [
                'key' => $key,
                'name' => $definition['name'],
                'category' => $definition['category'],
                'icon' => $definition['icon'],
                'description' => $definition['description'],
                'storage' => $definition['storage'],
                'help_url' => $definition['help_url'],
                'help_label' => $definition['help_label'],
                'status' => $status,
                'source' => $store->source($key),
                'is_configured' => $store->isConfigured($key),
                'missing_prerequisites' => $missingPrerequisites,
                'last_tested_at' => $record?->last_tested_at,
                'last_test_status' => $record?->last_test_status,
                'last_test_message' => $record?->last_test_message,
                'copy_fields' => $copyFields,
                'fields' => $fields,
            ];
        }

        $connectedCount = count(array_filter($allCards, fn (array $card) => $card['status']['state'] === 'connected'));
        $attentionCount = count(array_filter($allCards, fn (array $card) => in_array($card['status']['state'], ['attention', 'error'], true)));

        $filteredCards = array_values(array_filter($allCards, function (array $card) use ($filter, $search): bool {
            if ($search !== '') {
                $haystack = strtolower($card['name'].' '.$card['description'].' '.$card['category']);
                if (! str_contains($haystack, strtolower($search))) {
                    return false;
                }
            }

            return match ($filter) {
                'connected' => $card['status']['state'] === 'connected',
                'attention' => in_array($card['status']['state'], ['attention', 'error'], true),
                'disconnected' => $card['status']['state'] === 'disconnected',
                'messaging' => $card['category'] === 'Messaging',
                'growth' => $card['category'] === 'Growth & Analytics',
                default => true,
            };
        }));

        $readinessChecks = [
            [
                'label' => 'HTTPS Webhook Endpoint',
                'ok' => str_starts_with($webhookUrl, 'https://') || ! app()->isProduction(),
                'detail' => app()->isProduction() ? $webhookUrl : 'Active on HTTPS once deployed',
            ],
            [
                'label' => 'PHP IMAP Extension',
                'ok' => extension_loaded('imap'),
                'detail' => extension_loaded('imap') ? 'Enabled for 5-min mailbox sync' : 'Not loaded locally (enabled on cPanel PHP 8.3)',
            ],
            [
                'label' => 'Outbound Mailer',
                'ok' => config('mail.default') !== 'log',
                'detail' => 'Driver: '.(string) config('mail.default'),
            ],
            [
                'label' => 'Credential Encryption',
                'ok' => filled(config('app.key')),
                'detail' => 'AES-256 encrypted at rest',
            ],
        ];

        return view('pages.admin.integrations.index', [
            'cards' => $filteredCards,
            'totalCount' => count($allCards),
            'connectedCount' => $connectedCount,
            'attentionCount' => $attentionCount,
            'readinessChecks' => $readinessChecks,
            'filter' => $filter,
            'search' => $search,
            'openConnector' => $request->session()->get('open_connector') ?? $request->query('open'),
        ]);
    }

    public function update(
        Request $request,
        string $integration,
        IntegrationStore $store,
        ConnectionTester $tester,
    ): RedirectResponse {
        $definition = IntegrationCatalog::find($integration);
        abort_if($definition === null, 404);

        $rules = ['fields' => ['required', 'array']];
        foreach ($definition['fields'] as $field) {
            $name = (string) $field['name'];
            $inputKey = 'fields.'.$name;
            $type = (string) ($field['type'] ?? 'text');
            $isSecret = in_array($type, ['secret', 'token'], true);
            $hasExisting = filled($store->value($integration, $name));
            $required = (bool) ($field['required'] ?? false) && (! $isSecret || ! $hasExisting);

            $fieldRules = [$required ? 'required' : 'nullable'];

            if ($type === 'email') {
                $fieldRules[] = 'email';
                $fieldRules[] = 'max:255';
            } elseif ($type === 'number') {
                $fieldRules[] = 'integer';
                $fieldRules[] = 'min:1';
                $fieldRules[] = 'max:65535';
            } elseif ($type === 'url') {
                $fieldRules[] = 'url:https';
                $fieldRules[] = 'max:500';
            } elseif ($name === 'ga4_id') {
                $fieldRules[] = 'regex:/^G-[A-Z0-9]{4,20}$/';
            } elseif ($name === 'same_as_urls') {
                $fieldRules[] = 'string';
                $fieldRules[] = 'max:1000';
                $fieldRules[] = function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }
                    foreach (preg_split('/[\r\n,]+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $candidate) {
                        $url = trim($candidate);
                        if (! filter_var($url, FILTER_VALIDATE_URL) || ! str_starts_with(strtolower($url), 'https://')) {
                            $fail('Each official profile URL must be a valid https:// address.');

                            return;
                        }
                    }
                };
            } else {
                $fieldRules[] = 'string';
                $fieldRules[] = 'max:1000';
            }

            $rules[$inputKey] = $fieldRules;
        }

        $validated = $request->validate($rules);
        /** @var array<string, mixed> $submitted */
        $submitted = $validated['fields'] ?? [];

        if (($definition['storage'] ?? 'integration') === 'setting') {
            foreach ($definition['fields'] as $field) {
                $name = (string) $field['name'];
                $val = isset($submitted[$name]) ? trim((string) $submitted[$name]) : null;
                Setting::put(
                    (string) ($field['setting_key'] ?? $name),
                    $val === '' ? null : $val,
                    (string) ($field['setting_group'] ?? 'general'),
                );
            }
        } else {
            $existingRecord = Integration::find($integration);
            $merged = is_array($existingRecord?->settings) ? $existingRecord->settings : [];

            foreach ($definition['fields'] as $field) {
                $name = (string) $field['name'];
                $isSecret = in_array($field['type'] ?? 'text', ['secret', 'token'], true);
                $raw = isset($submitted[$name]) ? trim((string) $submitted[$name]) : '';

                if ($raw === '' && $isSecret) {
                    // Preserve existing encrypted secret when left blank.
                    continue;
                }

                if ($raw === '' && isset($field['default'])) {
                    $merged[$name] = (string) $field['default'];
                } elseif ($raw === '') {
                    unset($merged[$name]);
                } else {
                    $merged[$name] = $raw;
                }
            }

            Integration::updateOrCreate(
                ['key' => $integration],
                ['enabled' => true, 'settings' => $merged],
            );
            $store->flush();
        }

        if ($request->boolean('run_test', true)) {
            $test = $tester->test($integration);
            $variant = match ($test['status']) {
                'error' => 'problem',
                'warning' => 'attention',
                default => 'success',
            };

            return redirect()
                ->route('admin.integrations.index')
                ->with('open_connector', $integration)
                ->with('status_variant', $variant)
                ->with('status', "{$definition['name']} saved — {$test['message']}");
        }

        return redirect()
            ->route('admin.integrations.index')
            ->with('open_connector', $integration)
            ->with('status', "{$definition['name']} configuration saved.");
    }

    public function test(string $integration, ConnectionTester $tester): RedirectResponse
    {
        $definition = IntegrationCatalog::find($integration);
        abort_if($definition === null, 404);

        $result = $tester->test($integration);
        $variant = match ($result['status']) {
            'error' => 'problem',
            'warning' => 'attention',
            default => 'success',
        };

        return redirect()
            ->route('admin.integrations.index')
            ->with('open_connector', $integration)
            ->with('status_variant', $variant)
            ->with('status', "{$definition['name']} test ({$result['status']}): {$result['message']}");
    }

    public function destroy(string $integration, IntegrationStore $store): RedirectResponse
    {
        $definition = IntegrationCatalog::find($integration);
        abort_if($definition === null, 404);

        if (($definition['storage'] ?? 'integration') === 'setting') {
            foreach ($definition['fields'] as $field) {
                Setting::put(
                    (string) ($field['setting_key'] ?? $field['name']),
                    null,
                    (string) ($field['setting_group'] ?? 'general'),
                );
            }
        }

        Integration::whereKey($integration)->delete();
        $store->flush();

        return redirect()
            ->route('admin.integrations.index')
            ->with('status', "{$definition['name']} disconnected and stored credentials removed.");
    }
}
