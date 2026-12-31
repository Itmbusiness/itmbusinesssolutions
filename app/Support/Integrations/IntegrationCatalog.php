<?php

namespace App\Support\Integrations;

/**
 * Single declarative catalog of all ITM connectors.
 * Adding a new connector here automatically gives it a card, encrypted storage,
 * masked secret fields, validation, and status badge with zero view duplication.
 */
class IntegrationCatalog
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'meta_webhook' => [
                'key' => 'meta_webhook',
                'name' => 'Meta Webhook Core',
                'category' => 'Messaging',
                'icon' => 'webhooks-logo',
                'description' => 'Required once to connect WhatsApp Cloud API, Facebook Messenger and Instagram DM securely to ITM’s inbox.',
                'storage' => 'integration',
                'help_url' => 'https://developers.facebook.com/docs/graph-api/webhooks/getting-started/',
                'help_label' => 'Meta Webhooks setup guide',
                'requires' => [],
                'copy_fields' => [
                    ['label' => 'Callback URL (paste into Meta App)', 'value_type' => 'meta_webhook_url'],
                ],
                'fields' => [
                    [
                        'name' => 'app_secret',
                        'label' => 'Meta App Secret',
                        'type' => 'secret',
                        'required' => true,
                        'env_config' => 'inbox.meta.app_secret',
                        'hint' => 'Found in Meta App Dashboard → App Settings → Basic. Used to verify X-Hub-Signature-256 on every webhook.',
                    ],
                    [
                        'name' => 'verify_token',
                        'label' => 'Webhook Verify Token',
                        'type' => 'token',
                        'required' => true,
                        'env_config' => 'inbox.meta.verify_token',
                        'hint' => 'Generate a random token here and paste the exact same value into Meta’s Webhook setup.',
                    ],
                    [
                        'name' => 'api_version',
                        'label' => 'Graph API Version',
                        'type' => 'text',
                        'required' => false,
                        'default' => 'v27.0',
                        'env_config' => 'inbox.meta.api_version',
                        'hint' => 'Default v27.0. Change only if Meta deprecates your app’s Graph version.',
                    ],
                ],
            ],

            'whatsapp_cloud' => [
                'key' => 'whatsapp_cloud',
                'name' => 'WhatsApp Cloud API',
                'category' => 'Messaging',
                'icon' => 'whatsapp-logo',
                'description' => 'Receive and reply to WhatsApp Business Platform conversations directly inside /admin/inbox.',
                'storage' => 'integration',
                'help_url' => 'https://developers.facebook.com/documentation/business-messaging/whatsapp/overview/',
                'help_label' => 'WhatsApp Cloud API docs',
                'requires' => ['meta_webhook'],
                'fields' => [
                    [
                        'name' => 'whatsapp_phone_id',
                        'label' => 'Phone Number ID',
                        'type' => 'text',
                        'required' => true,
                        'env_config' => 'inbox.meta.whatsapp_phone_id',
                        'hint' => 'Found in Meta App → WhatsApp → API Setup (numeric Phone Number ID, not the phone number itself).',
                    ],
                    [
                        'name' => 'whatsapp_waba_id',
                        'label' => 'WhatsApp Business Account ID (WABA ID)',
                        'type' => 'text',
                        'required' => false,
                        'env_config' => 'inbox.meta.whatsapp_waba_id',
                        'hint' => 'Optional. Found right next to Phone Number ID in Meta API Setup. Enables 1-click syncing of Meta-approved message templates for messaging outside the 24-hour window.',
                    ],
                    [
                        'name' => 'whatsapp_token',
                        'label' => 'System User Access Token',
                        'type' => 'secret',
                        'required' => true,
                        'env_config' => 'inbox.meta.whatsapp_token',
                        'hint' => 'Permanent System User token with whatsapp_business_messaging and whatsapp_business_management permissions.',
                    ],
                ],
            ],

            'facebook_messenger' => [
                'key' => 'facebook_messenger',
                'name' => 'Facebook Messenger',
                'category' => 'Messaging',
                'icon' => 'messenger-logo',
                'description' => 'Sync inbound Facebook Page messages into the staff inbox and reply within Meta’s 24-hour window.',
                'storage' => 'integration',
                'help_url' => 'https://developers.facebook.com/docs/messenger-platform/send-messages/',
                'help_label' => 'Messenger Send API docs',
                'requires' => ['meta_webhook'],
                'fields' => [
                    [
                        'name' => 'facebook_page_id',
                        'label' => 'Facebook Page ID',
                        'type' => 'text',
                        'required' => true,
                        'env_config' => 'inbox.meta.facebook_page_id',
                        'hint' => 'Numeric Page ID subscribed to Page messages webhook events.',
                    ],
                    [
                        'name' => 'facebook_page_token',
                        'label' => 'Page Access Token',
                        'type' => 'secret',
                        'required' => true,
                        'env_config' => 'inbox.meta.facebook_page_token',
                        'hint' => 'Long-lived Page Access Token with pages_messaging permission.',
                    ],
                ],
            ],

            'instagram_dm' => [
                'key' => 'instagram_dm',
                'name' => 'Instagram Direct Messages',
                'category' => 'Messaging',
                'icon' => 'instagram-logo',
                'description' => 'Route Instagram professional account direct messages straight into ITM’s unified staff inbox.',
                'storage' => 'integration',
                'help_url' => 'https://developers.facebook.com/docs/instagram/platform/instagram-api/changelog/',
                'help_label' => 'Instagram Messaging docs',
                'requires' => ['meta_webhook'],
                'fields' => [
                    [
                        'name' => 'instagram_account_id',
                        'label' => 'Instagram Account ID',
                        'type' => 'text',
                        'required' => true,
                        'env_config' => 'inbox.meta.instagram_account_id',
                        'hint' => 'Professional Instagram account ID subscribed to messages webhook events.',
                    ],
                    [
                        'name' => 'instagram_token',
                        'label' => 'Instagram Access Token',
                        'type' => 'secret',
                        'required' => true,
                        'env_config' => 'inbox.meta.instagram_token',
                        'hint' => 'Access token with instagram_manage_messages permission.',
                    ],
                ],
            ],

            'email_imap' => [
                'key' => 'email_imap',
                'name' => 'cPanel Email Mailbox (IMAP)',
                'category' => 'Messaging',
                'icon' => 'envelope-simple',
                'description' => 'Poll your cPanel mailbox every 5 minutes without marking messages read so client emails appear in /admin/inbox.',
                'storage' => 'integration',
                'help_url' => null,
                'help_label' => null,
                'requires' => [],
                'fields' => [
                    [
                        'name' => 'address',
                        'label' => 'Mailbox Email Address',
                        'type' => 'email',
                        'required' => true,
                        'env_config' => 'inbox.email.address',
                        'hint' => 'e.g. info@itmbusinesssolutions.co.zw (used to ignore your own outbound copies).',
                    ],
                    [
                        'name' => 'imap_host',
                        'label' => 'IMAP Server Host',
                        'type' => 'text',
                        'required' => true,
                        'env_config' => 'inbox.email.imap_host',
                        'hint' => 'e.g. mail.itmbusinesssolutions.co.zw or your cPanel TLS mail hostname.',
                    ],
                    [
                        'name' => 'imap_port',
                        'label' => 'IMAP TLS Port',
                        'type' => 'number',
                        'required' => true,
                        'default' => '993',
                        'env_config' => 'inbox.email.imap_port',
                        'hint' => 'Standard encrypted IMAP port is 993.',
                    ],
                    [
                        'name' => 'imap_user',
                        'label' => 'IMAP Username',
                        'type' => 'text',
                        'required' => true,
                        'env_config' => 'inbox.email.imap_user',
                        'hint' => 'Usually your full cPanel email address.',
                    ],
                    [
                        'name' => 'imap_password',
                        'label' => 'IMAP Password',
                        'type' => 'secret',
                        'required' => true,
                        'env_config' => 'inbox.email.imap_password',
                        'hint' => 'Encrypted at rest with AES-256. Leave blank when editing other fields to keep saved password.',
                    ],
                ],
            ],

            'whatsapp_click_to_chat' => [
                'key' => 'whatsapp_click_to_chat',
                'name' => 'WhatsApp Click-to-Chat CTAs',
                'category' => 'Growth & Analytics',
                'icon' => 'chat-circle-dots',
                'description' => 'Powers context-aware pre-filled WhatsApp buttons across every service page, footer and all 10 interactive tools.',
                'storage' => 'setting',
                'help_url' => null,
                'help_label' => null,
                'requires' => [],
                'fields' => [
                    [
                        'name' => 'whatsapp',
                        'label' => 'WhatsApp Business Number',
                        'type' => 'text',
                        'required' => true,
                        'setting_key' => 'contact.whatsapp',
                        'setting_group' => 'contact',
                        'hint' => 'Include country code, e.g. +263 775 423 197.',
                    ],
                ],
            ],

            'ga4' => [
                'key' => 'ga4',
                'name' => 'Google Analytics 4 (GA4)',
                'category' => 'Growth & Analytics',
                'icon' => 'chart-line-up',
                'description' => 'Tracks WhatsApp clicks, interactive tool completions, package clicks and quotation form submissions in production.',
                'storage' => 'setting',
                'help_url' => 'https://analytics.google.com/',
                'help_label' => 'Open Google Analytics',
                'requires' => [],
                'fields' => [
                    [
                        'name' => 'ga4_id',
                        'label' => 'GA4 Measurement ID',
                        'type' => 'text',
                        'required' => true,
                        'setting_key' => 'analytics.ga4_id',
                        'setting_group' => 'analytics',
                        'hint' => 'Format G-XXXXXXXXXX. Only injected into public HTML when APP_ENV=production.',
                    ],
                ],
            ],

            'google_business_profile' => [
                'key' => 'google_business_profile',
                'name' => 'Google Reviews & Official Profiles',
                'category' => 'Growth & Analytics',
                'icon' => 'star',
                'description' => 'Activates the 1-click WhatsApp Google Review button on completed leads and emits sameAs entity links in JSON-LD.',
                'storage' => 'setting',
                'help_url' => 'https://business.google.com/',
                'help_label' => 'Google Business Profile',
                'requires' => [],
                'fields' => [
                    [
                        'name' => 'gbp_review_url',
                        'label' => 'Direct Google Review Link',
                        'type' => 'url',
                        'required' => false,
                        'setting_key' => 'contact.gbp_review_url',
                        'setting_group' => 'contact',
                        'hint' => 'HTTPS link from Google Business Profile → Ask for reviews.',
                    ],
                    [
                        'name' => 'same_as_urls',
                        'label' => 'Official Social & Directory URLs (sameAs)',
                        'type' => 'textarea',
                        'required' => false,
                        'setting_key' => 'seo.same_as_urls',
                        'setting_group' => 'seo',
                        'hint' => 'Comma or newline-separated https:// URLs (LinkedIn, Facebook, X, GBP) emitted in ProfessionalService JSON-LD.',
                    ],
                ],
            ],

            'outbound_smtp' => [
                'key' => 'outbound_smtp',
                'name' => 'Dedicated Outbound Campaign SMTP',
                'category' => 'Outbound GTM',
                'icon' => 'paper-plane-tilt',
                'description' => 'Optional dedicated SMTP account for /admin/campaigns outreach so cold sequences never risk your primary info@ mailbox deliverability.',
                'storage' => 'integration',
                'help_url' => null,
                'help_label' => null,
                'requires' => [],
                'fields' => [
                    [
                        'name' => 'host',
                        'label' => 'SMTP Host',
                        'type' => 'text',
                        'required' => true,
                        'hint' => 'e.g. mail.yourdomain.co.zw or your secondary outreach SMTP hostname.',
                    ],
                    [
                        'name' => 'port',
                        'label' => 'SMTP Port',
                        'type' => 'number',
                        'required' => true,
                        'default' => '465',
                        'hint' => 'Use 465 for SSL/TLS or 587 for STARTTLS.',
                    ],
                    [
                        'name' => 'encryption',
                        'label' => 'Encryption',
                        'type' => 'text',
                        'required' => false,
                        'default' => 'smtps',
                        'hint' => 'smtps (port 465) or smtp (port 587 STARTTLS).',
                    ],
                    [
                        'name' => 'username',
                        'label' => 'SMTP Username',
                        'type' => 'text',
                        'required' => true,
                        'hint' => 'Full outreach mailbox username.',
                    ],
                    [
                        'name' => 'password',
                        'label' => 'SMTP Password',
                        'type' => 'secret',
                        'required' => true,
                        'hint' => 'Encrypted at rest with AES-256.',
                    ],
                    [
                        'name' => 'from_address',
                        'label' => 'From Email Address',
                        'type' => 'email',
                        'required' => true,
                        'hint' => 'Sender address shown on campaign emails.',
                    ],
                    [
                        'name' => 'from_name',
                        'label' => 'From Display Name',
                        'type' => 'text',
                        'required' => false,
                        'default' => 'ITM Business Solutions',
                        'hint' => 'Real sender name shown in prospect inboxes.',
                    ],
                    [
                        'name' => 'reply_to',
                        'label' => 'Reply-To Email (optional)',
                        'type' => 'email',
                        'required' => false,
                        'hint' => 'Set to info@itmbusinesssolutions.co.zw so prospect replies land straight in /admin/inbox.',
                    ],
                ],
            ],

            'gemini_ai' => [
                'key' => 'gemini_ai',
                'name' => 'Gemini AI Outreach Personalizer',
                'category' => 'Outbound GTM',
                'icon' => 'sparkle',
                'description' => 'Optional Google Gemini API key to draft tailored, Zimbabwe-accurate prospect emails inside /admin/campaigns with 1 click.',
                'storage' => 'integration',
                'help_url' => 'https://aistudio.google.com/apikey',
                'help_label' => 'Get a Gemini API key',
                'requires' => [],
                'fields' => [
                    [
                        'name' => 'api_key',
                        'label' => 'Gemini API Key',
                        'type' => 'secret',
                        'required' => true,
                        'hint' => 'Encrypted at rest with AES-256. Falls back to ITM structured templates when not configured.',
                    ],
                    [
                        'name' => 'model',
                        'label' => 'Gemini Model',
                        'type' => 'text',
                        'required' => false,
                        'default' => 'gemini-2.5-flash',
                        'hint' => 'Recommended: gemini-2.5-flash (fast and low cost).',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }
}
