<?php

namespace App\Support\Gtm;

use App\Models\GtmCampaign;
use App\Models\GtmProspect;

class TemplateRenderer
{
    public function render(string $template, GtmProspect $prospect, ?GtmCampaign $campaign = null): string
    {
        $campaign ??= $prospect->campaign;

        $replacements = [
            '{{first_name}}' => $prospect->firstName(),
            '{{contact_name}}' => $prospect->displayName(),
            '{{company_name}}' => $prospect->company_name,
            '{{job_title}}' => $prospect->job_title ?: 'Team',
            '{{location}}' => $prospect->location ?: 'Zimbabwe',
            '{{domain}}' => $prospect->domain ?: '',
            '{{offer_pitch}}' => $campaign?->offer_pitch ?: 'Zimbabwean company registration and statutory compliance',
            '{{pain_point}}' => $campaign?->pain_point ?: 'keeping registration and compliance records in order',
            '{{sender_name}}' => $campaign?->sender_name ?: config('app.name'),
            '{{consultations_url}}' => route('consultations.index'),
            '{{quote_url}}' => route('quote.create'),
            '{{tools_url}}' => route('tools.index'),
            '{{solution_url}}' => $campaign ? route('solutions.show', $campaign) : route('services.index'),
        ];

        return strtr($template, $replacements);
    }
}
