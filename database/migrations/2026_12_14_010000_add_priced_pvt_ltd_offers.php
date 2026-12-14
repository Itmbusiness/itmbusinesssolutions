<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $flagship = DB::table('packages')->where('slug', 'pvt-ltd-launch-and-compliance')->value('pricing_lines');
        $lines = json_decode($flagship ?? '[]', true, flags: JSON_THROW_ON_ERROR);

        DB::table('packages')->insertOrIgnore([
            [
                'slug' => 'pvt-ltd-registration-only',
                'name' => 'Pvt Ltd Registration',
                'summary' => 'Incorporate a Zimbabwean private limited company. Add tax setup or ongoing support if you need it.',
                'includes' => json_encode(['Standard name search, incorporation documents and registry filing.', 'ZIMRA registration, bookkeeping and ongoing filings are separate.'], JSON_THROW_ON_ERROR),
                'pricing_lines' => json_encode([['label' => 'Pvt Ltd company registration', 'billing' => 'one_time', 'amount_cents' => 15000]], JSON_THROW_ON_ERROR),
                'is_published' => true,
                'position' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'slug' => 'existing-pvt-ltd-compliance',
                'name' => 'Pvt Ltd Annual Compliance',
                'summary' => 'For an existing small company that needs bookkeeping, year-end accounts, ZIMRA filings and a Registry annual return.',
                'includes' => json_encode(['For up to 30 transactions a month, one bank account, no payroll and no VAT registration.', 'You provide a registered office, an appointed company secretary and current records.', 'Overdue filings and bookkeeping catch-up are quoted separately.'], JSON_THROW_ON_ERROR),
                'pricing_lines' => json_encode(array_values(array_filter($lines, fn (array $line) => $line['billing'] === 'annual')), JSON_THROW_ON_ERROR),
                'is_published' => true,
                'position' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        DB::table('packages')->whereIn('slug', ['pvt-ltd-registration-only', 'existing-pvt-ltd-compliance'])->delete();
    }
};
