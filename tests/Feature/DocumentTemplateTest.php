<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\DocumentTemplate;
use App\Models\GeneratedDocument;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentTemplateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_only_admins_can_manage_templates_and_generated_documents_keep_their_version(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $client = User::factory()->create();
        $lead = Lead::factory()->create(['name' => 'Tariro', 'organisation_name' => 'Tariro Trading']);
        $template = DocumentTemplate::where('slug', 'client-onboarding-checklist')->sole();

        $this->actingAs($client)->get(route('admin.documents.index'))->assertForbidden();
        $this->post(route('admin.documents.generate', $lead), ['template_id' => $template->id])->assertForbidden();

        $this->actingAs($admin)->get(route('admin.documents.index'))->assertOk()->assertSee('Client onboarding checklist');
        $this->post(route('admin.documents.generate', $lead), ['template_id' => $template->id])->assertRedirect();
        $document = GeneratedDocument::sole();
        $this->assertStringContainsString('Tariro Trading', $document->body);
        $this->assertSame(1, $document->template_version);

        $this->put(route('admin.documents.update', $template), [
            'name' => $template->name, 'body' => 'New text for @{{contact_name}}', 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, $template->refresh()->version);
        $this->assertStringContainsString('Client onboarding checklist', $document->refresh()->body);
        $this->get(route('admin.documents.show', $document))->assertOk()->assertSee('Tariro Trading');
        $this->actingAs($client)->get(route('admin.documents.show', $document))->assertForbidden();
    }

    public function test_generated_document_displays_client_supplied_text_as_text(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $lead = Lead::factory()->create(['name' => '<script>alert(1)</script>']);
        $template = DocumentTemplate::where('slug', 'records-request')->sole();
        $this->actingAs($admin)->post(route('admin.documents.generate', $lead), ['template_id' => $template->id]);
        $this->get(route('admin.documents.show', GeneratedDocument::sole()))
            ->assertOk()->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
