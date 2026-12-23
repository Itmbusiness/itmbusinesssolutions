<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Mail\ClientQuoteIssued;
use App\Models\BusinessDocument;
use App\Models\ClientQuote;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Setting;
use App\Models\User;
use App\Support\Documents\BusinessPdfRenderer;
use App\Support\Documents\DocumentLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClientQuoteController extends Controller
{
    public function invoice(Request $request, Lead $lead, ClientQuote $quote): RedirectResponse
    {
        abort_unless($quote->lead_id === $lead->id, 404);
        $data = $request->validate([
            'due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today('Africa/Harare')->toDateString()],
        ]);

        $invoice = DB::transaction(function () use ($request, $lead, $quote, $data): BusinessDocument {
            $record = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();
            $acceptedQuote = ClientQuote::whereKey($quote->id)->lockForUpdate()->firstOrFail();
            if ($acceptedQuote->accepted_at === null) {
                throw ValidationException::withMessages(['quote' => 'The client must accept this quotation before an invoice is created.']);
            }
            if ($acceptedQuote->first_year_cents < 1) {
                throw ValidationException::withMessages(['quote' => 'A zero-value quotation does not need an invoice.']);
            }
            if ($acceptedQuote->invoice()->exists()) {
                throw ValidationException::withMessages(['quote' => 'This quotation already has an invoice.']);
            }
            $customer = $record->customer;
            if (! $customer instanceof Customer) {
                throw ValidationException::withMessages(['quote' => 'Link this enquiry to a customer before creating its invoice.']);
            }

            $invoice = BusinessDocument::create([
                'customer_id' => $customer->id,
                'lead_id' => $record->id,
                'client_quote_id' => $acceptedQuote->id,
                'created_by' => $request->user()->id,
                'type' => 'invoice',
                'layout' => $acceptedQuote->print_layout,
                'issued_on' => today('Africa/Harare'),
                'due_on' => $data['due_on'],
                'title' => $acceptedQuote->title,
                'items' => [[
                    'description' => $acceptedQuote->title,
                    'quantity' => 1,
                    'unit_cents' => $acceptedQuote->first_year_cents,
                    'total_cents' => $acceptedQuote->first_year_cents,
                ]],
                'total_cents' => $acceptedQuote->first_year_cents,
                'customer_snapshot' => [
                    'name' => $customer->name,
                    'organisation_name' => $customer->organisation_name,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                    'billing_address' => $customer->billing_address,
                ],
                'issuer_snapshot' => [
                    'name' => 'ITM Business Solutions',
                    'address' => Setting::get('contact.address'),
                    'email' => Setting::get('contact.email'),
                    'phone' => Setting::get('contact.phone'),
                    'registration_number' => Setting::get('billing.registration_number'),
                    'tax_number' => Setting::get('billing.tax_number'),
                    'bank_details' => Setting::get('billing.bank_details'),
                ],
                'notes' => $acceptedQuote->scope.($acceptedQuote->renewal_cents !== null ? "\n\nAnnual renewal: ".BusinessDocument::usd($acceptedQuote->renewal_cents) : ''),
            ]);
            $invoice->update(['number' => BusinessDocument::numberFor($invoice)]);

            return $invoice;
        }, 3);

        return to_route('admin.business-documents.show', $invoice)->with('status', 'Invoice created from accepted quotation. Review it before sharing.');
    }

    public function print(Request $request, Lead $lead, ClientQuote $quote): View
    {
        $document = $this->documentFor($lead, $quote);

        return view('pages.admin.documents.business-print', [
            'document' => $document,
            'balanceCents' => null,
            'backUrl' => route('admin.leads.show', $lead),
            'layout' => DocumentLayout::forPrint($request, $quote->print_layout),
            'pdfUrl' => route('admin.leads.quotes.pdf', ['lead' => $lead, 'quote' => $quote, 'layout' => DocumentLayout::forPrint($request, $quote->print_layout)]),
        ]);
    }

    public function pdf(Request $request, Lead $lead, ClientQuote $quote, BusinessPdfRenderer $renderer): Response
    {
        $document = $this->documentFor($lead, $quote);
        $bytes = $renderer->render($document, DocumentLayout::forPrint($request, $quote->print_layout));

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$document->number.'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function documentFor(Lead $lead, ClientQuote $quote): BusinessDocument
    {
        abort_unless($quote->lead_id === $lead->id, 404);
        $document = new BusinessDocument([
            'type' => 'quotation',
            'number' => 'ITM-QUO-'.$lead->reference.'-V'.$quote->version,
            'issued_on' => $quote->created_at->toDateString(),
            'due_on' => $quote->valid_until->toDateString(),
            'title' => $quote->title,
            'items' => [[
                'description' => $quote->title,
                'quantity' => 1,
                'unit_cents' => $quote->first_year_cents,
                'total_cents' => $quote->first_year_cents,
            ]],
            'total_cents' => $quote->first_year_cents,
            'customer_snapshot' => [
                'name' => $lead->name,
                'organisation_name' => $lead->organisation_name,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'billing_address' => $lead->customer?->billing_address,
            ],
            'issuer_snapshot' => [
                'name' => 'ITM Business Solutions',
                'address' => Setting::get('contact.address'),
                'email' => Setting::get('contact.email'),
                'phone' => Setting::get('contact.phone'),
                'registration_number' => Setting::get('billing.registration_number'),
                'tax_number' => Setting::get('billing.tax_number'),
                'bank_details' => Setting::get('billing.bank_details'),
            ],
            'notes' => $quote->scope.($quote->renewal_cents !== null ? "\n\nAnnual renewal: ".BusinessDocument::usd($quote->renewal_cents) : ''),
        ]);

        return $document;
    }

    public function store(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'first_year' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999'],
            'renewal' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999'],
            'scope' => ['required', 'string', 'max:5000'],
            'valid_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today('Africa/Harare')->toDateString()],
            'print_layout' => ['sometimes', Rule::in(DocumentLayout::keys())],
        ]);

        [$quote, $client] = DB::transaction(function () use ($lead, $data): array {
            $record = Lead::lockForUpdate()->findOrFail($lead->id);
            $client = User::where('role', UserRole::Client->value)->whereNotNull('email_verified_at')
                ->when($record->user_id, fn ($query, $id) => $query->whereKey($id),
                    fn ($query) => $query->whereRaw('lower(email) = ?', [strtolower($record->email)]))->first();
            if (! $client) {
                throw ValidationException::withMessages(['quote' => __('This enquiry needs a verified client account before an online quote can be issued.')]);
            }
            if ($record->clientQuotes()->whereNotNull('accepted_at')->exists()) {
                throw ValidationException::withMessages(['quote' => __('The client already accepted a quote for this enquiry.')]);
            }

            $version = ((int) $record->clientQuotes()->max('version')) + 1;
            $record->clientQuotes()->whereNull('accepted_at')->whereNull('superseded_at')->update(['superseded_at' => now()]);

            return [ClientQuote::create([
                'lead_id' => $record->id,
                'user_id' => $client->id,
                'version' => $version,
                'title' => $data['title'],
                'package_slug' => $record->package_snapshot['slug'] ?? null,
                'first_year_cents' => (int) round((float) $data['first_year'] * 100),
                'renewal_cents' => isset($data['renewal']) ? (int) round((float) $data['renewal'] * 100) : null,
                'scope' => $data['scope'],
                'valid_until' => $data['valid_until'],
                'print_layout' => $data['print_layout'] ?? DocumentLayout::CLASSIC,
            ]), $client];
        }, 3);

        Mail::to($client->email)->queue(new ClientQuoteIssued($quote));

        return back()->with('status', __('Quote version :version issued.', ['version' => $quote->version]));
    }
}
