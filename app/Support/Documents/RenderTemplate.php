<?php

namespace App\Support\Documents;

use App\Models\Lead;
use App\Models\Package;

class RenderTemplate
{
    public function render(string $body, Lead $lead): string
    {
        $package = $lead->package_snapshot;

        return strtr($body, [
            '{{date}}' => today('Africa/Harare')->format('j F Y'),
            '{{lead_reference}}' => $lead->reference,
            '{{contact_name}}' => $lead->name,
            '{{company_name}}' => $lead->organisation_name ?: '[Confirm company name]',
            '{{package_name}}' => $package['name'] ?? '[Confirm package]',
            '{{first_year_price}}' => isset($package['first_year_cents']) ? Package::formatUsd($package['first_year_cents']) : '[Confirm price]',
            '{{renewal_price}}' => isset($package['renewal_cents']) ? Package::formatUsd($package['renewal_cents']) : '[Confirm renewal]',
        ]);
    }
}
