<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Mail\ClientQuoteIssued;
use App\Models\BusinessDocument;
use App\Models\ClientQuote;
use App\Models\Lead;
use App\Models\Setting;
use App\Models\User;
use App\Support\Documents\DocumentLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClientQuoteController extends Controller
{
    public function print(Request $request, Lead $lead, ClientQuote $quote): View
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

        return view('pages.admin.documents.business-print', [
            'document' => $document,
            'balanceCents' => null,
            'backUrl' => route('admin.leads.show', $lead),
            'layout' => DocumentLayout::forPrint($request, $quote->print_layout),
        ]);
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
