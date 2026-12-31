<?php

namespace App\Support\Gtm;

use App\Models\GtmProspect;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ProspectEnricher
{
    /**
     * Safely fetch public website title, meta description, and any public mailto address.
     * Blocks non-HTTP(S) schemes and private/loopback IP addresses to prevent SSRF.
     *
     * @return array{description: ?string, email: ?string}
     */
    public function enrich(GtmProspect $prospect): array
    {
        $url = trim((string) ($prospect->website_url ?: ($prospect->domain ? 'https://'.$prospect->domain : '')));
        if ($url === '') {
            throw new RuntimeException('Add a domain or website URL on this prospect before enriching.');
        }
        if (! preg_match('#^https?://#i', $url)) {
            $url = 'https://'.$url;
        }

        $parsed = parse_url($url);
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || ! str_contains($host, '.')) {
            throw new RuntimeException('Website URL must be a valid public http(s) domain.');
        }

        $resolvedIp = gethostbyname($host);
        if (filter_var($resolvedIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            throw new RuntimeException('Refused to fetch a private or non-routable host address.');
        }

        $response = Http::timeout(10)
            ->withHeaders(['User-Agent' => 'ITM-Prospect-Research/1.0 (+https://itmbusinesssolutions.co.zw)'])
            ->get($url);

        if (! $response->successful()) {
            throw new RuntimeException('Could not read prospect website (HTTP '.$response->status().').');
        }

        $html = substr($response->body(), 0, 200000);

        $title = null;
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
            $title = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        $metaDesc = null;
        if (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']+)["\']/is', $html, $m)
            || preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+name=["\']description["\']/is', $html, $m)) {
            $metaDesc = trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        $foundEmail = null;
        if (preg_match('/mailto:([a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,})/i', $html, $m)) {
            $candidate = strtolower(trim($m[1]));
            if (filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
                $foundEmail = $candidate;
            }
        }

        $summary = $metaDesc ?: $title;
        if ($summary !== null) {
            $summary = mb_substr(preg_replace('/\s+/', ' ', $summary) ?? $summary, 0, 480);
        }

        $updates = [];
        if ($summary !== null && $summary !== '') {
            $updates['company_description'] = $summary;
        }
        if ($foundEmail !== null && ! filled($prospect->email)) {
            $updates['email'] = $foundEmail;
        }
        if (! filled($prospect->website_url)) {
            $updates['website_url'] = $url;
        }

        if ($updates !== []) {
            $prospect->update($updates);
        }

        return [
            'description' => $summary,
            'email' => $foundEmail,
        ];
    }
}
