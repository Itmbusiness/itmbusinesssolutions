<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->json('pricing_lines')->nullable();
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->json('package_snapshot')->nullable();
        });

        DB::table('packages')->insert([
            'slug' => 'pvt-ltd-launch-and-compliance',
            'name' => 'Pvt Ltd Launch and Compliance',
            'summary' => 'Register your Zimbabwean Pvt Ltd and get a full year of bookkeeping, year-end accounts and filing support.',
            'includes' => json_encode([
                'For a small business with one bank account, up to 30 transactions per month, no employees and no VAT registration.',
                'You provide a Zimbabwe registered office, appointed company secretary and complete records.',
                'Year one includes the first Companies Registry annual filing cycle, budgeted around the incorporation anniversary.',
                'Payroll, VAT, catch-up work and taxes payable are separate.',
            ], JSON_THROW_ON_ERROR),
            'pricing_lines' => json_encode([
                ['label' => 'Pvt Ltd company registration', 'billing' => 'one_time', 'amount_cents' => 15000],
                ['label' => 'ZIMRA registration and TIN setup', 'billing' => 'one_time', 'amount_cents' => 4000],
                ['label' => 'Monthly bookkeeping and reconciliation', 'billing' => 'annual', 'amount_cents' => 78000],
                ['label' => 'Year-end financial statements', 'billing' => 'annual', 'amount_cents' => 18000],
                ['label' => 'Up to four quarterly provisional tax returns', 'billing' => 'annual', 'amount_cents' => 10000],
                ['label' => 'Annual corporate income-tax return (ITF12C)', 'billing' => 'annual', 'amount_cents' => 9000],
                ['label' => 'Tax clearance monitoring and support', 'billing' => 'annual', 'amount_cents' => 4000],
                ['label' => 'Companies Registry annual filing', 'billing' => 'annual', 'amount_cents' => 7000],
            ], JSON_THROW_ON_ERROR),
            'is_published' => true,
            'position' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('packages')->where('slug', 'pvt-ltd-launch-and-compliance')->delete();

        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn('package_snapshot');
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn('pricing_lines');
        });
    }
};
