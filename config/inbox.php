<?php

return [
    'email' => [
        'address' => env('INBOX_EMAIL_ADDRESS'),
        'imap_host' => env('INBOX_IMAP_HOST'),
        'imap_port' => (int) env('INBOX_IMAP_PORT', 993),
        'imap_user' => env('INBOX_IMAP_USER'),
        'imap_password' => env('INBOX_IMAP_PASSWORD'),
    ],
    'meta' => [
        'app_secret' => env('INBOX_META_APP_SECRET'),
        'verify_token' => env('INBOX_META_VERIFY_TOKEN'),
        'api_version' => env('INBOX_META_API_VERSION', 'v27.0'),
        'whatsapp_phone_id' => env('INBOX_WHATSAPP_PHONE_ID'),
        'whatsapp_waba_id' => env('INBOX_WHATSAPP_WABA_ID'),
        'whatsapp_token' => env('INBOX_WHATSAPP_TOKEN'),
        'facebook_page_id' => env('INBOX_FACEBOOK_PAGE_ID'),
        'facebook_page_token' => env('INBOX_FACEBOOK_PAGE_TOKEN'),
        'instagram_account_id' => env('INBOX_INSTAGRAM_ACCOUNT_ID'),
        'instagram_token' => env('INBOX_INSTAGRAM_TOKEN'),
    ],
];
