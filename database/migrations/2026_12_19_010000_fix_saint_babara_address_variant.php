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

            Cache::forget('settings.all');
        }
    }

    public function down(): void
    {
        // Non-destructive spelling fix.
    }
};
