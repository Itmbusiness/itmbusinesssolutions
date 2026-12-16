<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ToolsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_tools_hub_lists_all_wave_one_tools_with_structured_data(): void
    {
        $response = $this->get(route('tools.index'))->assertOk();

        $response->assertSee('Separated-Fee Cost Estimator')
            ->assertSee('Tender &amp; PRAZ Readiness Scorer', false)
            ->assertSee('Company Name Pre-Check &amp; Reservation Tool', false)
            ->assertSee('PBC vs. Private Limited vs. Trust Decision Helper')
            ->assertSee('Company Re-Registration Checker (S.I. 76 of 2026)')
            ->assertSee('Harare Shop &amp; Transport Licence Requirement Finder', false)
            ->assertSee('ZIMRA PAYE &amp; NSSA Payroll Calculator', false)
            ->assertSee('Zimbabwe VAT &amp; Fiscalisation Calculator', false)
            ->assertSee('Compliance Deadline &amp; Calendar Generator', false)
            ->assertSee('Corporate Bank Account Checklist Generator');

        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $match);
        $schema = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        $types = array_column($schema['@graph'], '@type');

        $this->assertContains('CollectionPage', $types);
        $this->assertContains('ItemList', $types);
        $this->assertContains('BreadcrumbList', $types);
    }

    public function test_all_wave_one_tool_pages_render_with_aeo_blocks_and_json_ld(): void
    {
        Setting::put('contact.whatsapp', '+263 775 423 197', 'contact');

        foreach (array_keys(config('tools.items')) as $slug) {
            $response = $this->get(route('tools.show', $slug))->assertOk();

            $response->assertSee('How this tool works')
                ->assertSee('Indicative guidance &amp; written quotation', false)
                ->assertSee('Frequently asked questions');

            preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $match);
            $schema = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
            $types = array_column($schema['@graph'], '@type');

            $this->assertContains('WebApplication', $types, "Missing WebApplication schema for {$slug}");
            $this->assertContains('FAQPage', $types, "Missing FAQPage schema for {$slug}");
            $this->assertContains('BreadcrumbList', $types, "Missing BreadcrumbList schema for {$slug}");
        }
    }

    public function test_cost_estimator_hydrates_live_service_prices_from_database(): void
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
            'price_cents' => 17500,
            'price_is_starting' => false,
            'is_published' => true,
        ]);

        $response = $this->get(route('tools.show', 'company-registration-cost-calculator'))->assertOk();
        $response->assertSee('"professional_fee_usd":175', false)
            ->assertSee('US$175');
    }

    public function test_unknown_tool_slug_returns_404(): void
    {
        $this->get('/tools/does-not-exist')->assertNotFound();
    }

    public function test_sitemap_includes_tools_hub_and_every_tool_page(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['seo.public_url' => 'https://itmbusinesssolutions.co.zw']);

        $xml = $this->get(route('sitemap'))->assertOk()->getContent();

        $this->assertStringContainsString('<loc>https://itmbusinesssolutions.co.zw/tools</loc>', $xml);
        $this->assertStringContainsString('<loc>https://itmbusinesssolutions.co.zw/tools/company-registration-cost-calculator</loc>', $xml);
        $this->assertStringContainsString('<loc>https://itmbusinesssolutions.co.zw/tools/praz-tender-readiness-check</loc>', $xml);
        $this->assertStringContainsString('<loc>https://itmbusinesssolutions.co.zw/tools/company-name-search</loc>', $xml);
        $this->assertStringContainsString('<loc>https://itmbusinesssolutions.co.zw/tools/business-structure-finder</loc>', $xml);
        $this->assertStringContainsString('<loc>https://itmbusinesssolutions.co.zw/tools/company-reregistration-checker</loc>', $xml);
        $this->assertStringContainsString('<loc>https://itmbusinesssolutions.co.zw/tools/business-licence-finder-harare</loc>', $xml);
        $this->assertStringContainsString('<loc>https://itmbusinesssolutions.co.zw/tools/zimra-paye-nssa-calculator</loc>', $xml);
        $this->assertStringContainsString('<loc>https://itmbusinesssolutions.co.zw/tools/zimbabwe-vat-calculator</loc>', $xml);
        $this->assertStringContainsString('<loc>https://itmbusinesssolutions.co.zw/tools/zimbabwe-compliance-calendar</loc>', $xml);
        $this->assertStringContainsString('<loc>https://itmbusinesssolutions.co.zw/tools/corporate-bank-account-checklist-zimbabwe</loc>', $xml);
    }
}
