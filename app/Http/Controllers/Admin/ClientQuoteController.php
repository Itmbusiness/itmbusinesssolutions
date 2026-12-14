<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Mail\ClientQuoteIssued;
use App\Models\ClientQuote;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class ClientQuoteController extends Controller
{
    public function store(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'first_year' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999'],
            'renewal' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999'],
            'scope' => ['required', 'string', 'max:5000'],
            'valid_until' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today('Africa/Harare')->toDateString()],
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
            ]), $client];
        }, 3);

        Mail::to($client->email)->queue(new ClientQuoteIssued($quote));

        return back()->with('status', __('Quote version :version issued.', ['version' => $quote->version]));
    }
}
