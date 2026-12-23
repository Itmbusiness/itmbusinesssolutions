<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\BusinessDocument;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerBillingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_can_link_a_lead_and_manage_its_customer(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $lead = Lead::factory()->create(['name' => 'Tariro', 'organisation_name' => 'Tariro Trading']);
        $this->actingAs($admin)->post(route('admin.leads.customer.store', $lead))->assertRedirect();
        $customer = Customer::sole();
        $this->assertSame($customer->id, $lead->refresh()->customer_id);
        $this->actingAs($admin)->get(route('admin.customers.index'))->assertOk()->assertSee('Tariro Trading');
        $this->get(route('admin.customers.show', $customer))->assertOk()->assertSee($lead->reference);
        $this->patch(route('admin.customers.update', $customer), [
            'name' => 'Tariro', 'organisation_name' => 'Tariro Trading',
            'email' => 'tariro@example.com', 'billing_address' => 'Harare',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Harare', $customer->refresh()->billing_address);
        $this->post(route('admin.leads.customer.store', $lead))->assertRedirect();
        $this->assertSame(1, Customer::count());
    }

    public function test_quotation_invoice_and_receipt_are_numbered_a4_documents_with_safe_balances(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $customer = Customer::create(['name' => '<script>alert(1)</script>', 'organisation_name' => 'Example Pvt Ltd']);
        $this->actingAs($admin);
        $data = [
            'title' => 'Pvt Ltd Launch and Compliance',
            'due_on' => today('Africa/Harare')->addDays(14)->toDateString(),
            'items' => [
                ['description' => 'Company registration', 'quantity' => 1, 'unit_price' => '150.00'],
                ['description' => 'Annual compliance', 'quantity' => 1, 'unit_price' => '1300.00'],
            ],
        ];
        $this->post(route('admin.customers.documents.store', $customer), ['type' => 'quotation', 'layout' => 'executive', ...$data])->assertRedirect();
        $quote = BusinessDocument::where('type', 'quotation')->sole();
        $this->assertSame(145000, $quote->total_cents);
        $this->assertSame('executive', $quote->layout);
        $this->assertStringStartsWith('ITM-QUO-', $quote->number);
        $customer->update(['name' => 'Updated contact']);
        $this->assertSame('<script>alert(1)</script>', $quote->refresh()->customer_snapshot['name']);
        $this->get(route('admin.business-documents.show', $quote))->assertOk()->assertSee('@page { size: A4', false)
            ->assertSee('document-layout-executive')
            ->assertSee('Share PDF to an app')
            ->assertSee('US$1,450.00')->assertDontSee('<script>alert(1)</script>', false);
        $quotePdf = $this->get(route('admin.business-documents.pdf', $quote))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $quotePdf->getContent());
        $this->assertStringContainsString($quote->number.'.pdf', $quotePdf->headers->get('Content-Disposition'));
        $this->get(route('admin.business-documents.show', ['document' => $quote, 'layout' => 'editorial']))
            ->assertOk()->assertSee('class="document-layout-editorial"', false);
        $this->assertSame('executive', $quote->refresh()->layout);

        $unrelatedLead = Lead::factory()->create();
        $this->post(route('admin.customers.documents.store', $customer), ['type' => 'invoice', 'lead_id' => $unrelatedLead->id, ...$data])
            ->assertSessionHasErrors('lead_id');
        $this->post(route('admin.customers.documents.store', $customer), ['type' => 'invoice', 'layout' => 'unknown', ...$data])
            ->assertSessionHasErrors('layout');

        $this->post(route('admin.customers.documents.store', $customer), ['type' => 'invoice', 'layout' => 'editorial', ...$data])->assertRedirect();
        $invoice = BusinessDocument::where('type', 'invoice')->sole();
        $this->assertStringStartsWith('ITM-INV-', $invoice->number);
        $this->assertSame('editorial', $invoice->layout);
        $this->assertStringStartsWith('%PDF-', $this->get(route('admin.business-documents.pdf', $invoice))->assertOk()->getContent());
        $payment = [
            'invoice_id' => $invoice->id, 'amount' => '500.00',
            'paid_on' => today('Africa/Harare')->toDateString(),
            'payment_method' => 'Bank transfer', 'payment_reference' => 'BANK-123',
            'confirmed' => '1', 'layout' => 'executive',
        ];
        $this->post(route('admin.customers.receipts.store', $customer), array_diff_key($payment, ['confirmed' => true]))
            ->assertSessionHasErrors('confirmed');
        $this->post(route('admin.customers.receipts.store', $customer), $payment)->assertRedirect();
        $receipt = BusinessDocument::where('type', 'receipt')->sole();
        $this->assertStringStartsWith('ITM-REC-', $receipt->number);
        $this->assertSame('executive', $receipt->layout);
        $this->assertSame(95000, $invoice->balanceCents());
        $this->get(route('admin.business-documents.show', $receipt))->assertOk()->assertSee('BANK-123')->assertSee($invoice->number);
        $this->assertStringStartsWith('%PDF-', $this->get(route('admin.business-documents.pdf', $receipt))->assertOk()->getContent());
        $this->post(route('admin.customers.receipts.store', $customer), [...$payment, 'amount' => '100.00'])
            ->assertSessionHasErrors('payment_reference');
        $this->post(route('admin.customers.receipts.store', $customer), [...$payment, 'amount' => '950.01'])
            ->assertSessionHasErrors('amount');
        $this->assertSame(3, BusinessDocument::count());
    }

    public function test_customers_and_business_documents_are_admin_only_and_receipts_need_confirmation(): void
    {
        $client = User::factory()->create(['role' => UserRole::Client]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $customer = Customer::create(['name' => 'Client']);
        $this->actingAs($client)->get(route('admin.customers.index'))->assertForbidden();
        $this->post(route('admin.customers.documents.store', $customer), [])->assertForbidden();
        $this->actingAs($admin)->post(route('admin.customers.receipts.store', $customer), [
            'invoice_id' => 1, 'amount' => '50.00', 'paid_on' => today('Africa/Harare')->toDateString(),
            'payment_method' => 'Cash', 'payment_reference' => 'X',
        ])->assertSessionHasErrors();
    }

    public function test_a4_gallery_previews_all_document_types_and_rejects_unknown_layouts(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->get(route('admin.documents.index'))->assertOk()->assertSee('A4 layout gallery');
        foreach (['quotation', 'invoice', 'receipt'] as $type) {
            $this->get(route('admin.document-layouts.preview', ['executive', $type]))
                ->assertOk()->assertSee('SAMPLE')->assertSee('document-layout-executive');
        }
        $this->get(route('admin.document-layouts.preview', ['unknown', 'invoice']))->assertNotFound();
    }

    public function test_quotation_can_be_invoiced_once_with_its_exact_terms_and_layout_then_paid_in_parts(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $customer = Customer::create(['name' => 'Tariro', 'organisation_name' => 'Tariro Trading']);
        $this->actingAs($admin);
        $this->post(route('admin.customers.documents.store', $customer), [
            'type' => 'quotation', 'layout' => 'executive', 'title' => 'Company launch',
            'due_on' => today('Africa/Harare')->addDays(10)->toDateString(),
            'notes' => 'Registration and compliance',
            'items' => [['description' => 'Registration', 'quantity' => 1, 'unit_price' => '150.00']],
        ])->assertSessionHasNoErrors();
        $quotation = BusinessDocument::where('type', 'quotation')->sole();
        $this->get(route('admin.business-documents.show', $quotation))->assertOk()->assertSee('Create invoice from quotation');

        $this->patch(route('admin.business-documents.layout', $quotation), ['layout' => 'editorial'])->assertSessionHasNoErrors();
        $this->assertSame('editorial', $quotation->refresh()->layout);
        $this->patch(route('admin.business-documents.layout', $quotation), ['layout' => 'unknown'])->assertSessionHasErrors('layout');
        $this->post(route('admin.business-documents.convert', $quotation), [
            'due_on' => today('Africa/Harare')->subDay()->toDateString(),
        ])->assertSessionHasErrors('due_on');

        $quotation->update(['due_on' => today('Africa/Harare')->subDay()]);
        $this->post(route('admin.business-documents.convert', $quotation), [
            'due_on' => today('Africa/Harare')->addDays(14)->toDateString(),
        ])->assertSessionHasErrors('quotation');
        $quotation->update(['due_on' => today('Africa/Harare')->addDays(10)]);

        $this->post(route('admin.business-documents.convert', $quotation), [
            'due_on' => today('Africa/Harare')->addDays(14)->toDateString(),
        ])->assertSessionHasNoErrors();
        $invoice = BusinessDocument::where('type', 'invoice')->sole();
        $this->assertSame($quotation->id, $invoice->quotation_id);
        $this->assertSame($quotation->items, $invoice->items);
        $this->assertSame($quotation->total_cents, $invoice->total_cents);
        $this->assertSame($quotation->customer_snapshot, $invoice->customer_snapshot);
        $this->assertSame('editorial', $invoice->layout);
        $this->get(route('admin.business-documents.show', $invoice))->assertOk()->assertSee($quotation->number);
        $this->post(route('admin.business-documents.convert', $quotation), [
            'due_on' => today('Africa/Harare')->addDays(14)->toDateString(),
        ])->assertSessionHasErrors('quotation');

        foreach ([['50.00', 'A'], ['100.00', 'B']] as [$amount, $reference]) {
            $this->post(route('admin.customers.receipts.store', $customer), [
                'invoice_id' => $invoice->id, 'amount' => $amount,
                'paid_on' => today('Africa/Harare')->toDateString(),
                'payment_method' => 'Bank transfer', 'payment_reference' => $reference,
                'confirmed' => '1',
            ])->assertSessionHasNoErrors();
        }
        $this->assertSame(0, $invoice->balanceCents());
        $this->assertSame(2, $invoice->receipts()->count());
        $this->assertSame('editorial', $invoice->receipts()->first()->layout);
        $this->post(route('admin.customers.receipts.store', $customer), [
            'invoice_id' => $invoice->id, 'amount' => '1.00',
            'paid_on' => today('Africa/Harare')->toDateString(),
            'payment_method' => 'Bank transfer', 'payment_reference' => 'C', 'confirmed' => '1',
        ])->assertSessionHasErrors('amount');
    }
}
