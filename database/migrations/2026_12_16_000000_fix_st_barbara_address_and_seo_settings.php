<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $address = DB::table('settings')->where('key', 'contact.address')->value('value');

        if (is_string($address) && stripos($address, 'Babara') !== false) {
            $fixed = preg_replace('/\b(?:Saint|St\.?)\s+Babara\b/i', 'St Barbara', $address) ?? $address;
            $fixed = str_ireplace(['Babara', '3rd floor'], ['Barbara', '3rd Floor'], $fixed);

            DB::table('settings')
                ->where('key', 'contact.address')
                ->update([
                    'value' => $fixed,
                    'updated_at' => now(),
                ]);
        }

        $defaults = [
            [
                'key' => 'site.payment_methods',
                'value' => 'EcoCash, InnBucks, ZIPIT, USD Bank Transfer, Cash at Office (St Barbara House), Mukuru, WorldRemit',
                'group' => 'site',
            ],
            [
                'key' => 'seo.same_as_urls',
                'value' => null,
                'group' => 'seo',
            ],
            [
                'key' => 'analytics.ga4_id',
                'value' => null,
                'group' => 'analytics',
            ],
            [
                'key' => 'contact.gbp_review_url',
                'value' => null,
                'group' => 'contact',
            ],
        ];

        foreach ($defaults as $setting) {
            DB::table('settings')->insertOrIgnore([
                ...$setting,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Cache::forget('settings.all');
    }

    public function down(): void
    {
        DB::table('settings')
            ->whereIn('key', ['site.payment_methods', 'seo.same_as_urls', 'analytics.ga4_id', 'contact.gbp_review_url'])
            ->delete();

        Cache::forget('settings.all');
    }
};
