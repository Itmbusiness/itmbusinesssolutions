<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessDocument;
use App\Models\Customer;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            'issued_on' => today('Africa/Harare'),
            'due_on' => $data['due_on'],
            'title' => $data['title'],
            'items' => $items,
            'total_cents' => $total,
            'customer_snapshot' => self::customerSnapshot($customer),
            'issuer_snapshot' => self::issuerSnapshot(),
            'notes' => $data['notes'] ?? null,
        ]);
        $document->update(['number' => self::number($document)]);

        return to_route('admin.business-documents.show', $document)->with('status', 'Document created. Review it before sharing.');
    }

    public function receipt(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'invoice_id' => ['required', Rule::exists('business_documents', 'id')->where('customer_id', $customer->id)->where('type', 'invoice')],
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
                'issued_on' => $data['paid_on'],
                'title' => 'Payment for '.$invoice->number,
                'total_cents' => $amount,
                'customer_snapshot' => self::customerSnapshot($customer),
                'issuer_snapshot' => self::issuerSnapshot(),
                'notes' => $data['notes'] ?? null,
                'payment_method' => $data['payment_method'],
                'payment_reference' => $data['payment_reference'],
            ]);
            $receipt->update(['number' => self::number($receipt)]);

            return $receipt;
        }, 3);

        return to_route('admin.business-documents.show', $document)->with('status', 'Payment receipt recorded.');
    }

    public function show(BusinessDocument $document): View
    {
        return view('pages.admin.documents.business-print', [
            'document' => $document->load(['customer', 'invoice']),
            'balanceCents' => $document->type === 'invoice' ? $document->balanceCents() : null,
        ]);
    }

    private static function cents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private static function number(BusinessDocument $document): string
    {
        $prefix = ['quotation' => 'QUO', 'invoice' => 'INV', 'receipt' => 'REC'][$document->type];

        return sprintf('ITM-%s-%s-%06d', $prefix, $document->issued_on->format('Y'), $document->id);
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
