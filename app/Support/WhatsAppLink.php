<?php

namespace App\Support;

use App\Models\Lead;
use App\Models\Package;
use App\Models\Service;
use App\Models\Setting;

/**
 * Builds context-aware `https://wa.me/...` URLs from the owner-managed
 * `contact.whatsapp` setting so every page and interactive tool pre-fills
 * a relevant enquiry message.
 */
class WhatsAppLink
{
    public static function url(?string $message = null): ?string
    {
        $digits = preg_replace('/\D/', '', (string) Setting::get('contact.whatsapp'));

        if (! is_string($digits) || $digits === '') {
            return null;
        }

        $base = 'https://wa.me/'.$digits;

        if (! filled($message)) {
            return $base;
        }

        return $base.'?text='.rawurlencode(trim((string) $message));
    }

    public static function forService(Service $service): ?string
    {
        return self::url(
            "Hi ITM Business Solutions, I would like a written separated-fee quote for {$service->name}."
        );
    }

    public static function forPackage(Package $package): ?string
    {
        return self::url(
            "Hi ITM Business Solutions, I would like a written quotation for the {$package->name} package."
        );
    }

    public static function forGeneral(?string $context = null): ?string
    {
        if (filled($context)) {
            return self::url("Hi ITM Business Solutions, I would like assistance with {$context}.");
        }

        return self::url(
            'Hi ITM Business Solutions, I would like a written quotation for company registration or compliance support.'
        );
    }

    /**
     * Builds a pre-filled Google Business Profile review request sent to a
     * client's WhatsApp number after their engagement is delivered.
     */
    public static function reviewRequestForLead(Lead $lead): ?string
    {
        $reviewUrl = trim((string) Setting::get('contact.gbp_review_url'));
        $phoneDigits = preg_replace('/\D/', '', (string) $lead->phone);

        if ($reviewUrl === '' || ! is_string($phoneDigits) || $phoneDigits === '') {
            return null;
        }

        $service = $lead->service;
        $deliverable = $service !== null ? $service->name : 'business registration and compliance request';

        $message = "Hi {$lead->name}, congratulations again on getting your {$deliverable} sorted! "
            .'It was a pleasure working with you. As a growing Zimbabwean firm, genuine feedback helps other founders know they can trust us with their compliance. '
            ."Could you spare 30 seconds to leave us a quick Google review here? {$reviewUrl} "
            .'Thank you so much for trusting ITM Business Solutions!';

        return 'https://wa.me/'.$phoneDigits.'?text='.rawurlencode($message);
    }
}
