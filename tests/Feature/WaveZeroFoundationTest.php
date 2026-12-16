<?php

namespace Tests\Feature;

use App\Enums\ServiceGoal;
use App\Enums\UserRole;
use App\Models\Page;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaveZeroFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_legacy_wordpress_page_id_urls_permanently_redirect_to_contact(): void
    {
        $this->get('/?page_id=501')
            ->assertRedirect('/contact')
            ->assertStatus(301);

        $this->get('/?page_id=999')
            ->assertRedirect('/contact')
            ->assertStatus(301);

        $this->get('/')->assertOk();
    }

    public function test_service_page_whatsapp_button_uses_context_aware_wa_me_link_and_offer_schema(): void
    {
        Setting::put('contact.whatsapp', '+263 775 423 197', 'contact');

        $category = ServiceCategory::create([
            'slug' => 'company-registration',
            'name' => 'Company Registration',
            'is_published' => true,
        ]);

        $service = Service::create([
            'service_category_id' => $category->id,
            'slug' => 'private-limited-company-registration',
            'name' => 'Private Limited Company Registration',
            'summary' => 'Register a private limited company in Zimbabwe.',
            'price_cents' => 15000,
            'is_published' => true,
        ]);

        $response = $this->get(route('services.show', $service))->assertOk();

        $expectedHref = 'https://wa.me/263775423197?text='.rawurlencode(
            'Hi ITM Business Solutions, I would like a written separated-fee quote for Private Limited Company Registration.'
        );

        $response->assertSee('href="'.$expectedHref.'"', false)
            ->assertSee('data-analytics-event="whatsapp_cta_click"', false);

        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $match);
        $schema = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('Offer', $schema['@graph'][1]['offers']['@type']);
        $this->assertSame('150.00', $schema['@graph'][1]['offers']['price']);
        $this->assertSame('USD', $schema['@graph'][1]['offers']['priceCurrency']);
    }

    public function test_quote_form_prefills_sanitized_tool_query_parameters(): void
    {
        $category = ServiceCategory::create([
            'slug' => 'tax',
            'name' => 'Tax & Compliance',
            'is_published' => true,
        ]);

        $service = Service::create([
            'service_category_id' => $category->id,
            'slug' => 'tin-tax-clearance',
            'name' => 'TIN & Tax Clearance',
            'summary' => 'ZIMRA TIN and ITF263 support.',
            'is_published' => true,
        ]);

        $response = $this->get(route('quote.create', [
            'tool' => 'cost-estimator',
            'service' => $service->slug,
            'goal' => ServiceGoal::TaxCompliance->value,
            'organisation_status' => 'registered',
            'organisation_name' => 'Harare Logistics (Pvt) Ltd',
            'summary' => "Entity: Private Limited Company\nAdd-ons: ZIMRA TIN & ITF263",
        ]))->assertOk();

        $response->assertSee('Details carried over for you')
            ->assertSee('Harare Logistics (Pvt) Ltd')
            ->assertSee('Entity: Private Limited Company')
            ->assertSee('data-analytics-form="quote"', false);
    }

    public function test_payment_methods_strip_renders_on_footer_packages_and_contact(): void
    {
        Setting::put('site.payment_methods', 'EcoCash, InnBucks, ZIPIT, USD Bank Transfer, Mukuru', 'site');
        Page::create(['slug' => 'contact', 'title' => 'Contact Us', 'body' => 'Reach out anytime.', 'is_published' => true]);

        $this->get('/')->assertOk()->assertSee('Accepted payment channels')->assertSee('EcoCash')->assertSee('Mukuru');
        $this->get(route('packages'))->assertOk()->assertSee('Local &amp; diaspora payments', false)->assertSee('ZIPIT');
        $this->get(route('page', 'contact'))->assertOk()->assertSee('Accepted payment channels')->assertSee('InnBucks');
    }

    public function test_ga4_script_only_renders_in_production_when_valid_id_is_configured(): void
    {
        Setting::put('analytics.ga4_id', 'G-TEST12345', 'analytics');

        $this->get('/')->assertOk()->assertDontSee('googletagmanager.com/gtag/js');

        $this->app->detectEnvironment(fn () => 'production');
        $this->get('/')->assertOk()->assertSee('https://www.googletagmanager.com/gtag/js?id=G-TEST12345', false);
    }

    public function test_admin_settings_validate_seo_and_analytics_fields(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'settings' => [
                    'analytics.ga4_id' => 'INVALID',
                    'seo.same_as_urls' => 'http://insecure.example.com',
                ],
            ])
            ->assertSessionHasErrors(['settings.analytics.ga4_id', 'settings.seo.same_as_urls']);

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'settings' => [
                    'analytics.ga4_id' => 'G-ITM2026ZW',
                    'seo.same_as_urls' => 'https://www.linkedin.com/company/itm-business-solutions',
                    'contact.gbp_review_url' => 'https://g.page/r/example/review',
                    'site.payment_methods' => 'EcoCash, InnBucks, ZIPIT',
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('G-ITM2026ZW', Setting::get('analytics.ga4_id'));
        $this->assertSame('EcoCash, InnBucks, ZIPIT', Setting::get('site.payment_methods'));
    }

    public function test_robots_txt_allows_ai_search_crawlers_and_disallows_private_routes(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        $this->assertIsString($robots);
        $this->assertStringContainsString('User-agent: OAI-SearchBot', $robots);
        $this->assertStringContainsString('User-agent: PerplexityBot', $robots);
        $this->assertStringContainsString('User-agent: Google-Extended', $robots);
        $this->assertStringContainsString('User-agent: ClaudeBot', $robots);
        $this->assertStringContainsString('Disallow: /admin', $robots);
        $this->assertStringContainsString('Disallow: /dashboard', $robots);
        $this->assertStringContainsString('Sitemap: https://itmbusinesssolutions.co.zw/sitemap.xml', $robots);
    }
}
