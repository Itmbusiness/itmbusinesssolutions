<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Tool;
use App\Models\User;
use App\Support\ToolCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminToolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_non_admins_cannot_access_admin_tools(): void
    {
        $this->get(route('admin.tools.index'))->assertRedirect(route('login'));
        $this->get(route('admin.tools.tax-rates.edit'))->assertRedirect(route('login'));

        $client = User::factory()->create();

        $this->actingAs($client)->get(route('admin.tools.index'))->assertForbidden();
        $this->actingAs($client)->get(route('admin.tools.tax-rates.edit'))->assertForbidden();
    }

    public function test_admin_can_view_all_seeded_tools_and_sidebar_navigation_link(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->get(route('admin.tools.index'));

        $response->assertOk()
            ->assertSee('Interactive Tools')
            ->assertSee(route('admin.tools.index'))
            ->assertSee('Separated-Fee Cost Estimator')
            ->assertSee('ZIMRA PAYE &amp; NSSA Payroll Calculator', false)
            ->assertSee('Edit ZIMRA &amp; NSSA Rates', false);

        $this->assertSame(10, Tool::query()->count());
    }

    public function test_admin_can_toggle_tool_visibility_and_hide_it_from_public_site_and_sitemap(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $tool = Tool::query()->where('slug', 'company-name-search')->firstOrFail();

        $this->get(route('tools.show', $tool->slug))->assertOk();

        $this->actingAs($admin)
            ->patch(route('admin.tools.toggle', $tool))
            ->assertRedirect();

        $this->assertFalse($tool->fresh()->is_published);

        $this->get(route('tools.show', $tool->slug))->assertNotFound();
        $this->get(route('tools.index'))->assertOk()->assertDontSee($tool->name);
        $this->get(route('sitemap'))->assertOk()->assertDontSee('/tools/company-name-search');

        $this->actingAs($admin)
            ->patch(route('admin.tools.toggle', $tool))
            ->assertRedirect();

        $this->assertTrue($tool->fresh()->is_published);
        $this->get(route('tools.show', $tool->slug))->assertOk();
    }

    public function test_admin_can_update_tool_content_faqs_related_services_and_noindex(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $category = ServiceCategory::query()->create([
            'name' => 'Business Registration',
            'slug' => 'business-registration',
            'position' => 1,
            'is_published' => true,
        ]);
        $service = Service::query()->create([
            'service_category_id' => $category->id,
            'name' => 'Private Limited Company Registration',
            'slug' => 'private-limited-company-registration',
            'summary' => 'Register a PLC in Zimbabwe.',
            'price_usd' => 150,
            'position' => 1,
            'is_published' => true,
        ]);

        $tool = Tool::query()->where('slug', 'praz-tender-readiness-check')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.tools.update', $tool), [
                'name' => 'PRAZ & Public Tender Scorer 2026',
                'short_name' => 'PRAZ Scorer',
                'category' => 'Tenders & Procurement',
                'icon' => 'clipboard-text',
                'image' => 'requirements',
                'eyebrow' => 'Updated Diagnostic',
                'lead' => 'Updated tender checklist lead copy.',
                'quick_answer' => 'Direct AEO summary updated from the admin CMS.',
                'disclaimer' => 'Updated disclaimer notice.',
                'last_updated' => 'January 2027',
                'seo_title' => 'Custom PRAZ Scorer SEO Title',
                'meta_description' => 'Custom PRAZ scorer meta description.',
                'position' => 1,
                'is_published' => '1',
                // omit is_indexable => false (noindex)
                'related_services' => [$service->slug],
                'faqs' => [
                    [
                        'question' => 'Can I edit FAQs from admin?',
                        'answer' => 'Yes, every tool FAQ is managed in the ITM admin dashboard.',
                    ],
                    [
                        'question' => '',
                        'answer' => '',
                    ],
                ],
            ])
            ->assertRedirect();

        $tool->refresh();

        $this->assertSame('PRAZ & Public Tender Scorer 2026', $tool->name);
        $this->assertFalse($tool->is_indexable);
        $this->assertCount(1, $tool->faqs);
        $this->assertSame([$service->slug], $tool->related_services);

        $this->get(route('tools.show', $tool->slug))
            ->assertOk()
            ->assertSee('PRAZ &amp; Public Tender Scorer 2026', false)
            ->assertSee('Direct AEO summary updated from the admin CMS.')
            ->assertSee('Can I edit FAQs from admin?')
            ->assertSee('name="robots" content="noindex, follow"', false);

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertDontSee('/tools/praz-tender-readiness-check');
    }

    public function test_admin_can_update_and_reset_cost_estimator_statutory_notes(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $tool = Tool::query()->where('slug', 'company-registration-cost-calculator')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.tools.update', $tool), [
                'name' => $tool->name,
                'short_name' => $tool->short_name,
                'category' => $tool->category,
                'icon' => $tool->icon,
                'image' => $tool->image,
                'eyebrow' => $tool->eyebrow,
                'lead' => $tool->lead,
                'quick_answer' => $tool->quick_answer,
                'disclaimer' => $tool->disclaimer,
                'last_updated' => $tool->last_updated,
                'seo_title' => $tool->seo_title,
                'meta_description' => $tool->meta_description,
                'position' => $tool->position,
                'is_published' => '1',
                'is_indexable' => '1',
                'estimator_entities' => [
                    'plc' => [
                        'statutory_fee_usd' => '125',
                        'statutory_note' => 'Updated CIPZ statutory fee test note.',
                        'turnaround' => '3–5 working days express',
                    ],
                ],
                'estimator_addons' => [
                    'zimra-tin' => [
                        'statutory_fee_usd' => '0',
                        'statutory_note' => 'Updated ZIMRA TIN statutory note.',
                    ],
                ],
            ])
            ->assertRedirect();

        $catalog = app(ToolCatalog::class);
        $this->assertTrue($catalog->hasCustomCostEstimator());

        $this->get(route('tools.show', $tool->slug))
            ->assertOk()
            ->assertSee('Updated CIPZ statutory fee test note.')
            ->assertSee('3–5 working days express');

        $this->actingAs($admin)
            ->post(route('admin.tools.estimator.reset', $tool))
            ->assertRedirect();

        $this->assertFalse($catalog->hasCustomCostEstimator());
    }

    public function test_admin_can_update_and_reset_zimra_nssa_and_vat_rates(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $catalog = app(ToolCatalog::class);
        $defaults = $catalog->defaultTaxRatesConfig();

        $usdBrackets = collect($defaults['paye_monthly_brackets']['USD'])->map(fn (array $row) => [
            'min' => $row['min'],
            'max' => $row['max'],
            'rate_percent' => round(((float) $row['rate']) * 100, 2),
            'deduct' => $row['deduct'],
        ])->all();

        $zigBrackets = collect($defaults['paye_monthly_brackets']['ZiG'])->map(fn (array $row) => [
            'min' => $row['min'],
            'max' => $row['max'],
            'rate_percent' => round(((float) $row['rate']) * 100, 2),
            'deduct' => $row['deduct'],
        ])->all();

        $this->actingAs($admin)
            ->put(route('admin.tools.tax-rates.update'), [
                'version' => '2027-01',
                'source_note' => 'ZIMRA 2027 updated tax table test.',
                'aids_levy_percent' => '3',
                'medical_aid_credit_percent' => '50',
                'nssa_employee_percent' => '4.5',
                'nssa_employer_percent' => '4.5',
                'nssa_ceiling_usd' => '800',
                'nssa_ceiling_zig' => '22400',
                'vat_standard_percent' => '16',
                'vat_legacy_percent' => '15.5',
                'vat_mandatory_threshold_usd' => '30000',
                'vat_approaching_threshold_usd' => '24000',
                'vat_mandatory_threshold_zig' => '840000',
                'vat_approaching_threshold_zig' => '672000',
                'usd_brackets' => $usdBrackets,
                'zig_brackets' => $zigBrackets,
            ])
            ->assertRedirect();

        $this->assertTrue($catalog->hasCustomTaxRates());
        $saved = $catalog->taxRatesConfig();
        $this->assertSame('2027-01', $saved['version']);
        $this->assertSame(0.16, $saved['vat']['standard_rate']);
        $this->assertEquals(800, $saved['nssa']['ceiling_usd']);

        $this->get(route('tools.show', 'zimbabwe-vat-calculator'))
            ->assertOk()
            ->assertSee('ZIMRA 2027 updated tax table test.');

        $this->get(route('tools.show', 'zimra-paye-nssa-calculator'))
            ->assertOk()
            ->assertSee('ZIMRA 2027 updated tax table test.');

        $this->actingAs($admin)
            ->delete(route('admin.tools.tax-rates.reset'))
            ->assertRedirect();

        $this->assertFalse($catalog->hasCustomTaxRates());
        $this->assertSame(0.155, $catalog->taxRatesConfig()['vat']['standard_rate']);
    }
}
