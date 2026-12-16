<?php

namespace App\Support;

use App\Models\Setting;

class Seo
{
    public static function url(string $url): string
    {
        if (! app()->isProduction()) {
            return $url;
        }

        return rtrim(config('seo.public_url'), '/').(parse_url($url, PHP_URL_PATH) ?: '/');
    }

    /**
     * @param  array<string, mixed>|null  $pageSchema
     * @return array<string, mixed>
     */
    public static function graph(?array $pageSchema = null): array
    {
        $home = self::url(url('/'));
        $organisation = [
            '@type' => 'ProfessionalService',
            '@id' => $home.'#organization',
            'name' => config('app.name'),
            'url' => $home,
            'logo' => self::url(asset('images/itm-logo.png')),
            'areaServed' => ['@type' => 'Country', 'name' => 'Zimbabwe'],
            'knowsAbout' => [
                'Private Limited Company Registration in Zimbabwe',
                'Private Business Corporation (PBC) Registration in Zimbabwe',
                'ZIMRA TIN and ITF263 Tax Clearance Certificates',
                'VAT Registration and Virtual Fiscalisation in Zimbabwe',
                'PRAZ eGP Supplier Registration',
                'NSSA Employer Registration and P4 Returns',
                'Harare Business and Shop Licensing',
                'Trust, Association and PVO Registration in Zimbabwe',
            ],
        ];

        foreach (['telephone' => 'contact.phone', 'email' => 'contact.email'] as $property => $key) {
            $value = Setting::get($key);
            if (filled($value) && ! str_contains($value, '[')) {
                $organisation[$property] = $value;
            }
        }

        $address = Setting::get('contact.address');
        if (filled($address) && ! str_contains($address, '[')) {
            $organisation['address'] = [
                '@type' => 'PostalAddress',
                'streetAddress' => $address,
                'addressLocality' => 'Harare',
                'addressCountry' => 'ZW',
            ];
        }

        $sameAs = self::sameAsUrls();
        if ($sameAs !== []) {
            $organisation['sameAs'] = $sameAs;
        }

        $graph = [$organisation];
        if ($pageSchema !== null) {
            if (isset($pageSchema['@graph'])) {
                $graph = array_merge($graph, $pageSchema['@graph']);
            } else {
                unset($pageSchema['@context']);
                $graph[] = $pageSchema;
            }
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * @return list<string>
     */
    public static function sameAsUrls(): array
    {
        $raw = Setting::get('seo.same_as_urls');
        if (! filled($raw)) {
            return [];
        }

        $urls = [];
        foreach (preg_split('/[\r\n,]+/', (string) $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $candidate) {
            $url = trim($candidate);
            if (filter_var($url, FILTER_VALIDATE_URL) && str_starts_with(strtolower($url), 'https://')) {
                $urls[] = $url;
            }
        }

        return array_values(array_unique($urls));
    }
}
