<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Article;
use App\Models\Lead;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WaveFiveAuthorityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_lead_page_shows_whatsapp_google_review_button_when_gbp_link_is_configured(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $category = ServiceCategory::create(['slug' => 'company-registration', 'name' => 'Company Registration', 'is_published' => true]);
        $service = Service::create([
            'service_category_id' => $category->id,
            'slug' => 'private-limited-company-registration',
            'name' => 'Private Limited Company Registration',
            'summary' => 'Register a PLC.',
            'is_published' => true,
        ]);

        $lead = Lead::create([
            'service_id' => $service->id,
            'name' => 'Tatenda Moyo',
            'email' => 'tatenda@example.co.zw',
            'phone' => '+263 771 222 333',
            'preferred_channel' => 'whatsapp',
            'consent_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.leads.show', $lead))
            ->assertOk()
            ->assertDontSee('Request Google Review on WhatsApp');

        Setting::put('contact.gbp_review_url', 'https://g.page/r/itm-business-solutions/review', 'contact');

        $response = $this->actingAs($admin)
            ->get(route('admin.leads.show', $lead))
            ->assertOk();

        $response->assertSee('Request Google Review on WhatsApp')
            ->assertSee('https://wa.me/263771222333?text=', false)
            ->assertSee(rawurlencode('https://g.page/r/itm-business-solutions/review'), false)
            ->assertSee(rawurlencode('Tatenda Moyo'), false);
    }

    public function test_articles_render_markdown_tables_and_emit_howto_schema_only_when_steps_exist(): void
    {
        $howToArticle = Article::create([
            'slug' => 'step-by-step-guide',
            'title' => 'How to Register a Company',
            'excerpt' => 'Practical registration steps.',
            'body' => <<<'MD'
Intro text.

## Comparison Table

| Option | Fee |
| --- | --- |
| PLC | US$150 |
| PBC | US$110 |

## Step-by-Step: Registration Process

1. Submit up to 5 proposed company names to CIPZ.
2. Prepare Memorandum and Articles plus Form CR5 and CR6.
3. Receive your electronic Certificate of Incorporation.
MD,
            'is_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->get(route('articles.show', $howToArticle))->assertOk();
        $response->assertSee('<table>', false)
            ->assertSee('US$150');

        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $match);
        $schema = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        $types = array_column($schema['@graph'], '@type');

        $this->assertContains('Article', $types);
        $this->assertContains('BreadcrumbList', $types);
        $this->assertContains('HowTo', $types);

        $howToNode = collect($schema['@graph'])->firstWhere('@type', 'HowTo');
        $this->assertCount(3, $howToNode['step']);

        $plainArticle = Article::create([
            'slug' => 'plain-guide',
            'title' => 'Overview Guide',
            'excerpt' => 'Summary only.',
            'body' => "## Overview\n\nJust narrative guidance without numbered steps.",
            'is_published' => true,
            'published_at' => now(),
        ]);

        $plainResponse = $this->get(route('articles.show', $plainArticle))->assertOk();
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $plainResponse->getContent(), $plainMatch);
        $plainSchema = json_decode($plainMatch[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertNotContains('HowTo', array_column($plainSchema['@graph'], '@type'));
    }

    public function test_wave_five_migration_upgrades_guides_idempotently_and_adds_two_new_guides(): void
    {
        ServiceCategory::create(['slug' => 'company-registration', 'name' => 'Company Registration', 'is_published' => true]);
        ServiceCategory::create(['slug' => 'business-operator-licences', 'name' => 'Business and Operator Licences', 'is_published' => true]);

        Article::create([
            'slug' => 'pbc-vs-private-limited-company-zimbabwe',
            'title' => 'PBC vs Private Limited Company in Zimbabwe',
            'excerpt' => 'Compare PLC and PBC.',
            'body' => "## Overview\n\nOriginal guidance.",
            'is_published' => true,
            'published_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_19_000000_upgrade_aeo_comparison_guides.php');
        $migration->up();
        $migration->up(); // Idempotent re-run must not duplicate sections.

        $upgraded = Article::where('slug', 'pbc-vs-private-limited-company-zimbabwe')->sole();
        $this->assertSame(1, substr_count($upgraded->body, '## Side-by-Side Comparison: PBC vs Private Limited Company'));

        foreach (['corporate-bank-account-guide-zimbabwe', 'city-of-harare-shop-licence-guide'] as $slug) {
            $article = Article::where('slug', $slug)->first();
            $this->assertNotNull($article, "Expected new guide {$slug}.");

            $response = $this->get(route('articles.show', $article))->assertOk();
            $response->assertSee('<table>', false);
            preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $match);
            $schema = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
            $this->assertContains('HowTo', array_column($schema['@graph'], '@type'));
        }
    }
}
