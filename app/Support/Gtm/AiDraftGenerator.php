<?php

namespace App\Support\Gtm;

use App\Models\GtmCampaign;
use App\Models\GtmProspect;
use App\Support\Integrations\IntegrationStore;
use Illuminate\Support\Facades\Http;
use Throwable;

class AiDraftGenerator
{
    public function __construct(
        private readonly IntegrationStore $integrations,
        private readonly TemplateRenderer $renderer,
    ) {}

    /**
     * Generate a personalized first-touch cold email using Gemini API if configured,
     * falling back cleanly to a Zimbabwe-accurate deterministic draft.
     *
     * @return array{subject: string, body: string, source: 'gemini'|'template'}
     */
    public function generate(GtmProspect $prospect, GtmCampaign $campaign): array
    {
        $gemini = $this->integrations->geminiConfig();

        if ($gemini !== null) {
            try {
                $generated = $this->callGemini($gemini['api_key'], $gemini['model'], $prospect, $campaign);
                if ($generated !== null) {
                    return $generated;
                }
            } catch (Throwable) {
                // Fall back seamlessly to structured template draft.
            }
        }

        return $this->deterministicDraft($prospect, $campaign);
    }

    /**
     * @return array{subject: string, body: string, source: 'gemini'}|null
     */
    private function callGemini(string $apiKey, string $model, GtmProspect $prospect, GtmCampaign $campaign): ?array
    {
        $sender = $campaign->sender_name ?: config('app.name');
        $prompt = implode("\n", [
            'Write a short, respectful, human-sounding B2B outreach email from ITM Business Solutions (Harare, Zimbabwe).',
            'Rules:',
            '- Never invent fake staff names; sign strictly as: '.$sender,
            '- Never fabricate fees, guarantees, or fake facts about the prospect.',
            '- Keep it under 110 words, 3 short paragraphs, plain text, no bullet walls, low-friction soft CTA (ask if we can share a brief written outline or separated-fee quotation).',
            '- Output valid JSON with exactly two keys: "subject" (2-5 words, calm, non-salesy) and "body".',
            '',
            'Prospect:',
            '- Company: '.$prospect->company_name,
            '- Contact: '.($prospect->contact_name ?: 'Team').' ('.($prospect->job_title ?: 'Decision Maker').')',
            '- Location: '.($prospect->location ?: 'Zimbabwe'),
            '- Website summary: '.($prospect->company_description ?: 'Not provided'),
            '',
            'ITM Campaign Segment: '.$campaign->name,
            'ITM Offer: '.$campaign->offer_pitch,
            'Core Pain Point: '.$campaign->pain_point,
        ]);

        $url = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            rawurlencode($model),
            rawurlencode($apiKey),
        );

        $response = Http::timeout(20)->post($url, [
            'contents' => [
                ['parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0.4,
            ],
        ]);

        if (! $response->successful()) {
            return null;
        }

        $text = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($text) || trim($text) === '') {
            return null;
        }

        $decoded = json_decode($text, true);
        if (! is_array($decoded) || ! is_string($decoded['subject'] ?? null) || ! is_string($decoded['body'] ?? null)) {
            return null;
        }

        $subject = trim($decoded['subject']);
        $body = trim($decoded['body']);

        if ($subject === '' || $body === '') {
            return null;
        }

        return [
            'subject' => mb_substr($subject, 0, 180),
            'body' => mb_substr($body, 0, 4000),
            'source' => 'gemini',
        ];
    }

    /**
     * @return array{subject: string, body: string, source: 'template'}
     */
    private function deterministicDraft(GtmProspect $prospect, GtmCampaign $campaign): array
    {
        $firstStep = $campaign->steps()->where('step_number', 1)->first();
        $sender = $campaign->sender_name ?: config('app.name');

        if ($prospect->company_description) {
            $opening = sprintf(
                'Hi %s,\n\nI came across %s (%s) — %s',
                $prospect->firstName(),
                $prospect->company_name,
                $prospect->location ?: 'Zimbabwe',
                rtrim($prospect->company_description, '.').'.',
            );
            $body = str_replace('\n', "\n", $opening)."\n\n"
                ."At ITM Business Solutions in Harare, we help organisations like yours with {$campaign->offer_pitch}\n\n"
                ."Every engagement starts with a clear written separated-fee quotation before payment. Mind if I send over a short written outline tailored to {$prospect->company_name}?\n\n"
                ."Best regards,\n{$sender}";

            return [
                'subject' => 'Registration & compliance — '.$prospect->company_name,
                'body' => $body,
                'source' => 'template',
            ];
        }

        $subjectTemplate = $firstStep?->subject_template ?: 'Registration & compliance — {{company_name}}';
        $bodyTemplate = $firstStep?->body_template
            ?: "Hi {{first_name}},\n\nI came across {{company_name}} in {{location}}. At ITM Business Solutions, we help organisations with {{offer_pitch}}\n\nMind if I send a brief written outline?\n\nBest regards,\n{{sender_name}}";

        return [
            'subject' => $this->renderer->render($subjectTemplate, $prospect, $campaign),
            'body' => $this->renderer->render($bodyTemplate, $prospect, $campaign),
            'source' => 'template',
        ];
    }
}
