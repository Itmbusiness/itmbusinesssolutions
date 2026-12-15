<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reconciled cheapest prices across the 7 Dec flyer list and 14 Dec pricing proposal.
     *
     * @var array<string, array{price_cents: int, price_is_starting: bool, price_unit: string|null}>
     */
    private const SERVICE_PRICES = [
        'private-limited-company-registration' => ['price_cents' => 15000, 'price_is_starting' => false, 'price_unit' => null],
        'company-re-registration' => ['price_cents' => 10000, 'price_is_starting' => true, 'price_unit' => null],
        'pbc-registration' => ['price_cents' => 11000, 'price_is_starting' => false, 'price_unit' => null],
        'tax-returns-submission' => ['price_cents' => 3000, 'price_is_starting' => true, 'price_unit' => 'per return'],
        'tin-tax-clearance' => ['price_cents' => 5000, 'price_is_starting' => false, 'price_unit' => null],
        'vat-registration' => ['price_cents' => 10000, 'price_is_starting' => true, 'price_unit' => null],
        'virtual-fiscalisation' => ['price_cents' => 10000, 'price_is_starting' => true, 'price_unit' => null],
        'company-profile-design' => ['price_cents' => 8000, 'price_is_starting' => false, 'price_unit' => 'up to 8 pages'],
        'professional-logo-design' => ['price_cents' => 7500, 'price_is_starting' => false, 'price_unit' => null],
        'praz-registration' => ['price_cents' => 11000, 'price_is_starting' => false, 'price_unit' => 'per category'],
        'vendor-number' => ['price_cents' => 7000, 'price_is_starting' => true, 'price_unit' => null],
        'nssa-compliance-certificate' => ['price_cents' => 5000, 'price_is_starting' => true, 'price_unit' => null],
        'nssa-employer-registration' => ['price_cents' => 6000, 'price_is_starting' => false, 'price_unit' => null],
        'nssa-p4-returns' => ['price_cents' => 3000, 'price_is_starting' => true, 'price_unit' => 'per return'],
        'association-registration' => ['price_cents' => 20000, 'price_is_starting' => true, 'price_unit' => null],
        'family-trust-registration' => ['price_cents' => 35000, 'price_is_starting' => true, 'price_unit' => null],
        'pvo-registration' => ['price_cents' => 35000, 'price_is_starting' => true, 'price_unit' => null],
        'trust-registration' => ['price_cents' => 30000, 'price_is_starting' => true, 'price_unit' => null],
        'harare-business-licence' => ['price_cents' => 10000, 'price_is_starting' => true, 'price_unit' => null],
        'transport-operators-licence' => ['price_cents' => 15000, 'price_is_starting' => true, 'price_unit' => null],
    ];

    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->unsignedInteger('price_cents')->nullable()->after('charges_note');
            $table->boolean('price_is_starting')->default(false)->after('price_cents');
            $table->string('price_unit', 80)->nullable()->after('price_is_starting');
        });

        foreach (self::SERVICE_PRICES as $slug => $price) {
            DB::table('services')
                ->where('slug', $slug)
                ->update([
                    'price_cents' => $price['price_cents'],
                    'price_is_starting' => $price['price_is_starting'],
                    'price_unit' => $price['price_unit'],
                    'updated_at' => now(),
                ]);
        }

        DB::table('packages')->insertOrIgnore([
            'slug' => 'pvt-ltd-and-tax-clearance',
            'name' => 'Company Registration + Tax Clearance',
            'summary' => 'Register your Zimbabwean private limited company and complete TIN and tax clearance support together.',
            'includes' => json_encode([
                'Private limited company registration support (US$150).',
                'TIN setup and tax clearance application guidance (US$50).',
                'Monthly bookkeeping, VAT registration and statutory disbursements outside standard scope are quoted separately.',
            ], JSON_THROW_ON_ERROR),
            'pricing_lines' => json_encode([
                ['label' => 'Pvt Ltd company registration', 'billing' => 'one_time', 'amount_cents' => 15000],
                ['label' => 'TIN and tax clearance support', 'billing' => 'one_time', 'amount_cents' => 5000],
            ], JSON_THROW_ON_ERROR),
            'is_published' => true,
            'position' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('packages')->where('slug', 'pvt-ltd-and-tax-clearance')->delete();

        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['price_cents', 'price_is_starting', 'price_unit']);
        });
    }
};
