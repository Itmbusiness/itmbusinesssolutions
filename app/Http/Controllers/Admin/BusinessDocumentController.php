<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessDocument;
use App\Models\Customer;
use App\Models\Setting;
use App\Support\Documents\BusinessPdfRenderer;
use App\Support\Documents\DocumentLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BusinessDocumentController extends Controller
{
    public function store(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['quotation', 'invoice'])],
            'layout' => ['sometimes', Rule::in(DocumentLayout::keys())],
            'title' => ['required', 'string', 'max:255'],
            'due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today('Africa/Harare')->toDateString()],
            'lead_id' => ['nullable', Rule::exists('leads', 'id')->where('customer_id', $customer->id)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:10'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'items.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999'],
        ]);

        $rawItems = $data['items'];
        if (! is_array($rawItems)) {
            throw ValidationException::withMessages(['items' => 'Add at least one line item.']);
        }
        $items = [];
        foreach ($rawItems as $item) {
            if (! is_array($item)) {
                throw ValidationException::withMessages(['items' => 'Check the line items.']);
            }
            $quantity = (int) $item['quantity'];
            $unitCents = self::cents((string) $item['unit_price']);

            $items[] = [
                'description' => $item['description'],
                'quantity' => $quantity,
                'unit_cents' => $unitCents,
                'total_cents' => $quantity * $unitCents,
            ];
        }
        $total = array_sum(array_column($items, 'total_cents'));
        if ($total < 1) {
            throw ValidationException::withMessages(['items' => 'The document total must be greater than zero.']);
        }

        $document = BusinessDocument::create([
            'customer_id' => $customer->id,
            'lead_id' => $data['lead_id'] ?? null,
            'created_by' => $request->user()->id,
            'type' => $data['type'],
            'layout' => $data['layout'] ?? DocumentLayout::CLASSIC,
            'issued_on' => today('Africa/Harare'),
            'due_on' => $data['due_on'],
            'title' => $data['title'],
            'items' => $items,
            'total_cents' => $total,
            'customer_snapshot' => self::customerSnapshot($customer),
            'issuer_snapshot' => self::issuerSnapshot(),
            'notes' => $data['notes'] ?? null,
        ]);
        $document->update(['number' => BusinessDocument::numberFor($document)]);

        return to_route('admin.business-documents.show', $document)->with('status', 'Document created. Review it before sharing.');
    }

    public function receipt(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'invoice_id' => ['required', Rule::exists('business_documents', 'id')->where('customer_id', $customer->id)->where('type', 'invoice')],
            'layout' => ['sometimes', Rule::in(DocumentLayout::keys())],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today('Africa/Harare')->toDateString()],
            'payment_method' => ['required', 'string', 'max:80'],
            'payment_reference' => ['required', 'string', 'max:120'],
            'confirmed' => ['accepted'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $amount = self::cents((string) $data['amount']);

        $document = DB::transaction(function () use ($data, $amount, $customer, $request): BusinessDocument {
            $invoice = BusinessDocument::whereKey($data['invoice_id'])->lockForUpdate()->firstOrFail();
            if ($invoice->customer_id !== $customer->id || $invoice->type !== 'invoice' || $amount > $invoice->balanceCents()) {
                throw ValidationException::withMessages(['amount' => 'Payment exceeds the invoice balance.']);
            }
            if ($invoice->receipts()->where('payment_reference', $data['payment_reference'])->exists()) {
                throw ValidationException::withMessages(['payment_reference' => 'This payment reference already has a receipt for this invoice.']);
            }

            $receipt = BusinessDocument::create([
                'customer_id' => $customer->id,
                'invoice_id' => $invoice->id,
                'created_by' => $request->user()->id,
                'type' => 'receipt',
                'layout' => $data['layout'] ?? $invoice->layout,
                'issued_on' => $data['paid_on'],
                'title' => 'Payment for '.$invoice->number,
                'total_cents' => $amount,
                'customer_snapshot' => self::customerSnapshot($customer),
                'issuer_snapshot' => self::issuerSnapshot(),
                'notes' => $data['notes'] ?? null,
                'payment_method' => $data['payment_method'],
                'payment_reference' => $data['payment_reference'],
            ]);
            $receipt->update(['number' => BusinessDocument::numberFor($receipt)]);

            return $receipt;
        }, 3);

        return to_route('admin.business-documents.show', $document)->with('status', 'Payment receipt recorded.');
    }

    public function show(Request $request, BusinessDocument $document): View
    {
        return view('pages.admin.documents.business-print', [
            'document' => $document->load(['customer', 'invoice', 'quotation', 'invoices', 'clientQuote']),
            'balanceCents' => $document->type === 'invoice' ? $document->balanceCents() : null,
            'layout' => DocumentLayout::forPrint($request, $document->layout),
            'pdfUrl' => route('admin.business-documents.pdf', ['document' => $document, 'layout' => DocumentLayout::forPrint($request, $document->layout)]),
        ]);
    }

    public function pdf(Request $request, BusinessDocument $document, BusinessPdfRenderer $renderer): Response
    {
        $document->load('invoice');
        $layout = DocumentLayout::forPrint($request, $document->layout);
        $bytes = $renderer->render($document, $layout, $document->type === 'invoice' ? $document->balanceCents() : null);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$document->number.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function convert(Request $request, BusinessDocument $document): RedirectResponse
    {
        abort_unless($document->type === 'quotation', 404);
        $data = $request->validate([
            'due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today('Africa/Harare')->toDateString()],
        ]);

        $invoice = DB::transaction(function () use ($document, $data, $request): BusinessDocument {
            $quotation = BusinessDocument::whereKey($document->id)->lockForUpdate()->firstOrFail();
            if ($quotation->due_on?->lt(today('Africa/Harare'))) {
                throw ValidationException::withMessages(['quotation' => 'This quotation has expired. Create a new quotation before invoicing.']);
            }
            if ($quotation->invoices()->exists()) {
                throw ValidationException::withMessages(['quotation' => 'This quotation already has an invoice.']);
            }

            $invoice = BusinessDocument::create([
                'customer_id' => $quotation->customer_id,
                'lead_id' => $quotation->lead_id,
                'quotation_id' => $quotation->id,
                'created_by' => $request->user()->id,
                'type' => 'invoice',
                'layout' => $quotation->layout,
                'issued_on' => today('Africa/Harare'),
                'due_on' => $data['due_on'],
                'title' => $quotation->title,
                'items' => $quotation->items,
                'total_cents' => $quotation->total_cents,
                'customer_snapshot' => $quotation->customer_snapshot,
                'issuer_snapshot' => $quotation->issuer_snapshot,
                'notes' => $quotation->notes,
            ]);
            $invoice->update(['number' => BusinessDocument::numberFor($invoice)]);

            return $invoice;
        }, 3);

        return to_route('admin.business-documents.show', $invoice)->with('status', 'Invoice created from quotation. Review it before sharing.');
    }

    public function updateLayout(Request $request, BusinessDocument $document): RedirectResponse
    {
        $data = $request->validate(['layout' => ['required', Rule::in(DocumentLayout::keys())]]);
        $document->update(['layout' => $data['layout']]);

        return to_route('admin.business-documents.show', $document)->with('status', 'Document layout saved.');
    }

    public function preview(Request $request, string $layout, string $type): View
    {
        abort_unless(in_array($layout, DocumentLayout::keys(), true) && in_array($type, ['quotation', 'invoice', 'receipt'], true), 404);

        $customer = new Customer(['name' => 'Example Contact', 'organisation_name' => 'Example Pvt Ltd']);
        $invoice = new BusinessDocument(['number' => 'SAMPLE-INV-001', 'title' => 'Pvt Ltd Launch and Compliance']);
        $document = new BusinessDocument([
            'type' => $type,
            'layout' => $layout,
            'number' => 'SAMPLE-'.strtoupper(substr($type, 0, 3)).'-001',
            'issued_on' => today('Africa/Harare'),
            'due_on' => $type === 'receipt' ? null : today('Africa/Harare')->addDays(14),
            'title' => 'Pvt Ltd Launch and Compliance',
            'items' => [
                ['description' => 'Pvt Ltd company registration', 'quantity' => 1, 'unit_cents' => 15000, 'total_cents' => 15000],
                ['description' => 'Bookkeeping and annual compliance support', 'quantity' => 1, 'unit_cents' => 130000, 'total_cents' => 130000],
            ],
            'total_cents' => 145000,
            'customer_snapshot' => [
                'name' => 'Example Contact', 'organisation_name' => 'Example Pvt Ltd',
                'billing_address' => 'Harare, Zimbabwe', 'email' => 'example@example.com', 'phone' => '+263 00 000 0000',
            ],
            'issuer_snapshot' => self::issuerSnapshot(),
            'notes' => 'Sample scope and payment terms. Confirm each real document before sharing.',
            'payment_method' => $type === 'receipt' ? 'Bank transfer' : null,
            'payment_reference' => $type === 'receipt' ? 'SAMPLE-REF' : null,
        ]);
        $document->setRelation('customer', $customer);
        if ($type === 'receipt') {
            $document->setRelation('invoice', $invoice);
        }

        return view('pages.admin.documents.business-print', [
            'document' => $document,
            'balanceCents' => $type === 'invoice' ? 145000 : null,
            'backUrl' => route('admin.documents.index'),
            'layout' => DocumentLayout::forPrint($request, $layout),
            'sample' => true,
        ]);
    }

    private static function cents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    /** @return array<string, string|null> */
    private static function customerSnapshot(Customer $customer): array
    {
        return [
            'name' => $customer->name,
            'organisation_name' => $customer->organisation_name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'billing_address' => $customer->billing_address,
        ];
    }

    /** @return array<string, string|null> */
    private static function issuerSnapshot(): array
    {
        return [
            'name' => 'ITM Business Solutions',
            'address' => Setting::get('contact.address'),
            'email' => Setting::get('contact.email'),
            'phone' => Setting::get('contact.phone'),
            'registration_number' => Setting::get('billing.registration_number'),
            'tax_number' => Setting::get('billing.tax_number'),
            'bank_details' => Setting::get('billing.bank_details'),
        ];
    }
}
