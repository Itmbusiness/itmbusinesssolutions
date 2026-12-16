<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Page;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaveTwoServiceAeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_service_page_renders_quick_facts_and_statutory_fee_summary(): void
    {
        $category = ServiceCategory::create([
            'slug' => 'company-registration',
            'name' => 'Company Registration',
            'is_published' => true,
        ]);

        $service = Service::create([
            'service_category_id' => $category->id,
            'slug' => 'private-limited-company-registration',
            'name' => 'Private Limited Company Registration',
            'summary' => 'Register a PLC in Zimbabwe.',
            'quick_answer' => 'PLC registration creates a separate limited-liability company with CIPZ.',
            'governing_authority' => 'Companies & Intellectual Property Zimbabwe (CIPZ)',
            'statutory_forms' => 'CR2, CR5, CR6',
            'typical_turnaround' => 'Typically 5–7 working days post-name approval',
            'price_cents' => 15000,
            'statutory_fee_summary' => 'Official CIPZ statutory tariff itemized separately',
            'is_published' => true,
        ]);

        $this->get(route('services.show', $service))
            ->assertOk()
            ->assertSee('Quick facts')
            ->assertSee('PLC registration creates a separate limited-liability company with CIPZ.')
            ->assertSee('Companies &amp; Intellectual Property Zimbabwe (CIPZ)', false)
            ->assertSee('CR2, CR5, CR6')
            ->assertSee('Typically 5–7 working days post-name approval')
            ->assertSee('Official CIPZ statutory tariff itemized separately')
            ->assertSee(route('tools.show', 'company-registration-cost-calculator'));
    }

    public function test_admin_can_save_service_aeo_fields(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $category = ServiceCategory::create([
            'slug' => 'company-registration',
            'name' => 'Company Registration',
            'is_published' => true,
        ]);

        $service = Service::create([
            'service_category_id' => $category->id,
            'slug' => 'test-service',
            'name' => 'Test Service',
            'summary' => 'Summary text.',
            'is_published' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.services.update', $service), [
                'service_category_id' => $category->id,
                'name' => 'Test Service',
                'slug' => 'test-service',
                'summary' => 'Summary text.',
                'quick_answer' => 'Direct AEO answer text for test service.',
                'governing_authority' => 'ZIMRA',
                'statutory_forms' => 'ITF263',
                'typical_turnaround' => 'Typically 2–5 working days',
                'statutory_fee_summary' => 'No statutory application fee',
                'is_published' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $service->refresh();
        $this->assertSame('Direct AEO answer text for test service.', $service->quick_answer);
        $this->assertSame('ZIMRA', $service->governing_authority);
        $this->assertSame('ITF263', $service->statutory_forms);
        $this->assertSame('Typically 2–5 working days', $service->typical_turnaround);
        $this->assertSame('No statutory application fee', $service->statutory_fee_summary);
    }

    public function test_aeo_migration_populates_existing_without_overwriting_and_creates_seven_new_services(): void
    {
        $category = ServiceCategory::create([
            'slug' => 'company-registration',
            'name' => 'Company Registration',
            'is_published' => true,
        ]);

        Service::create([
            'service_category_id' => $category->id,
            'slug' => 'private-limited-company-registration',
            'name' => 'Private Limited Company Registration',
            'summary' => 'Register a PLC.',
            'quick_answer' => 'Custom owner quick answer that must be preserved.',
            'seo_title' => 'Private Limited Company Registration Zimbabwe | ITM Business Solutions',
            'is_published' => true,
        ]);

        $migration = require database_path('migrations/2026_12_18_010000_populate_service_aeo_and_add_secretarial_services.php');
        $migration->up();

        $plc = Service::where('slug', 'private-limited-company-registration')->sole();
        $this->assertSame('Custom owner quick answer that must be preserved.', $plc->quick_answer);
        $this->assertNotNull($plc->governing_authority);
        $this->assertSame('Private Limited Company Registration in Zimbabwe (PLC) | ITM Business Solutions', $plc->seo_title);

        $newSlugs = [
            'company-name-search',
            'annual-returns-filing',
            'change-of-directors-cr6',
            'share-allotment-transfer-cr9-cr11',
            'change-of-registered-office-cr5',
            'beneficial-ownership-register-cr16',
            'foreign-and-diaspora-company-registration',
        ];

        foreach ($newSlugs as $slug) {
            $service = Service::where('slug', $slug)->first();
            $this->assertNotNull($service, "Expected new service {$slug} to be created.");
            $this->assertSame(4, $service->faqs()->count(), "Expected 4 FAQs on {$slug}.");

            $response = $this->get(route('services.show', $service))->assertOk();
            $response->assertSee('Quick facts');
            preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $match);
            $schema = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
            $types = array_column($schema['@graph'], '@type');
            $this->assertContains('Service', $types);
            $this->assertContains('FAQPage', $types);
        }
    }

    public function test_statutory_fees_guide_renders_live_tables_schema_sitemap_and_noindex_flag(): void
    {
        $category = ServiceCategory::create([
            'slug' => 'tax-fiscal-compliance',
            'name' => 'Tax and Fiscal Compliance',
            'is_published' => true,
        ]);

        Service::create([
            'service_category_id' => $category->id,
            'slug' => 'tin-tax-clearance',
            'name' => 'TIN and Tax Clearance Support',
            'summary' => 'ZIMRA TIN and ITF263.',
            'governing_authority' => 'Zimbabwe Revenue Authority (ZIMRA)',
            'price_cents' => 5000,
            'statutory_fee_summary' => 'No ZIMRA statutory application fee',
            'is_published' => true,
        ]);

        $this->app->detectEnvironment(fn () => 'production');
        config(['seo.public_url' => 'https://itmbusinesssolutions.co.zw']);

        $response = $this->get(route('statutory-fees-guide'))->assertOk();
        $response->assertSee('TIN and Tax Clearance Support')
            ->assertSee('US$50')
            ->assertSee('No ZIMRA statutory application fee')
            ->assertSee('rel="canonical" href="https://itmbusinesssolutions.co.zw/zimbabwe-statutory-fees-guide"', false);

        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $match);
        $schema = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        $types = array_column($schema['@graph'], '@type');
        $this->assertContains('WebPage', $types);
        $this->assertContains('FAQPage', $types);
        $this->assertContains('BreadcrumbList', $types);

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertSee('https://itmbusinesssolutions.co.zw/zimbabwe-statutory-fees-guide');

        Page::updateOrCreate(
            ['slug' => 'zimbabwe-statutory-fees-guide'],
            ['title' => 'Fees Guide', 'is_published' => true, 'is_indexable' => false]
        );

        $this->get(route('statutory-fees-guide'))
            ->assertOk()
            ->assertSee('name="robots" content="noindex, follow"', false);
    }

    public function test_homepage_displays_interactive_tools_and_fees_guide_callout(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Free interactive tools')
            ->assertSee(route('tools.show', 'company-registration-cost-calculator'))
            ->assertSee(route('tools.show', 'company-name-search'))
            ->assertSee(route('tools.show', 'praz-tender-readiness-check'))
            ->assertSee(route('statutory-fees-guide'));
    }
}
