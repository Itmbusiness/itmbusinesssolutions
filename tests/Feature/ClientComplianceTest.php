<?php

namespace Tests\Feature;

use App\Enums\ComplianceStatus;
use App\Enums\ComplianceType;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ClientComplianceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(today('Africa/Harare')->setDate(2027, 3, 3)->addHours(12));
    }

    public function test_staff_register_a_company_activate_accepted_pricing_and_manage_client_visible_obligations(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $client = User::factory()->create();
        $package = Package::where('slug', Package::FLAGSHIP_SLUG)->sole();

        $this->actingAs($admin)->get(route('admin.compliance.index'))->assertOk();
        $this->post(route('admin.compliance.store'), [
            'name' => 'Copper Finch Pvt Ltd',
            'email' => strtoupper($client->email),
        ])->assertSessionHasNoErrors();
        $company = $client->clientCompanies()->sole();

        $wrongLead = Lead::factory()->create();
        $activation = [
            'package_id' => $package->id,
            'starts_on' => '2027-03-01',
            'renews_on' => '2028-03-01',
            'agreed_renewal' => '1250.25',
            'accepted' => '1',
        ];
        $this->post(route('admin.compliance.activate', $company), $activation + ['lead_reference' => $wrongLead->reference])
            ->assertSessionHasErrors('lead_reference');
        $this->post(route('admin.compliance.activate', $company), $activation)->assertSessionHasNoErrors();
        $this->post(route('admin.compliance.activate', $company), $activation)->assertSessionHasErrors('package_id');

        $engagement = $company->engagement()->sole();
        $this->assertSame(125025, $engagement->package_snapshot['agreed_renewal_cents']);
        $payload = [
            'type' => 'qpd',
            'period' => '2027 Q1',
            'due_on' => '2027-03-10',
            'records_due_on' => '2027-03-06',
            'status' => 'waiting_for_records',
        ];
        $this->post(route('admin.compliance.obligations.store', $company), $payload)->assertSessionHasNoErrors();
        $this->post(route('admin.compliance.obligations.store', $company), $payload)->assertSessionHasErrors('period');
        $this->get(route('admin.compliance.show', $company))->assertOk()->assertSee('2027 Q1');
        $id = $engagement->obligations()->sole()->id;

        $this->actingAs($client)->get(route('dashboard'))->assertOk()->assertSee('Copper Finch Pvt Ltd');
        $this->get(route('compliance.show', $company))->assertOk()->assertSee('2027 Q1')->assertSee('US$1,250.25');
        $this->actingAs(User::factory()->create())->get(route('compliance.show', $company))->assertNotFound();
        $this->actingAs(User::factory()->consultant()->create())->get(route('compliance.show', $company))->assertNotFound();
        $this->get(route('admin.compliance.index'))->assertForbidden();

        $this->actingAs($admin)->patch(route('admin.compliance.obligations.update', [$company, $id]), array_replace($payload, [
            'status' => 'filed', 'filed_on' => '2027-03-03', 'filing_reference' => 'QPD-2027-A',
        ]))->assertSessionHasNoErrors();

        $this->actingAs($client)->get(route('compliance.show', $company))->assertOk()->assertSee('QPD-2027-A');
        $this->actingAs($admin)->patch(route('admin.compliance.update', $company), ['is_active' => false])->assertSessionHasNoErrors();
        $this->actingAs($client)->get(route('compliance.show', $company))->assertNotFound();
    }

    public function test_reminders_are_sent_once_for_open_work_and_the_renewal(): void
    {
        config(['mail.default' => 'array']);
        $transport = Mail::getSymfonyTransport();
        $client = User::factory()->create();
        $company = $client->clientCompanies()->create(['name' => 'Riverbank']);
        $engagement = $company->engagement()->create([
            'package_snapshot' => ['name' => 'Pvt Ltd Annual Compliance', 'agreed_renewal_cents' => 126000],
            'starts_on' => '2026-03-27',
            'renews_on' => '2027-03-27',
        ]);
        $engagement->obligations()->create([
            'type' => ComplianceType::Books,
            'period' => '2027-02',
            'due_on' => '2027-03-09',
            'records_due_on' => '2027-03-07',
            'status' => ComplianceStatus::WaitingForRecords,
        ]);
        $engagement->obligations()->create([
            'type' => ComplianceType::IncomeTax,
            'period' => '2026',
            'due_on' => '2027-03-09',
            'status' => ComplianceStatus::Filed,
            'filed_on' => '2027-03-02',
        ]);
        $this->artisan('compliance:send-reminders')->expectsOutput('Sent 2 reminder(s).')->assertSuccessful();
        $this->artisan('compliance:send-reminders')->expectsOutput('Sent 0 reminder(s).')->assertSuccessful();
        $this->assertCount(2, $transport->messages());
        $this->assertDatabaseCount('compliance_reminder_deliveries', 2);
    }
}
