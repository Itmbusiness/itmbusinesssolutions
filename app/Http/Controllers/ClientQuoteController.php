<?php

namespace App\Http\Controllers;

use App\Models\ClientQuote;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClientQuoteController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isClient(), 404);

        return view('pages.dashboard.quotes', [
            'quotes' => ClientQuote::where('user_id', $request->user()->id)->latest('id')->paginate(15),
        ]);
    }

    public function accept(Request $request, ClientQuote $quote): RedirectResponse
    {
        abort_unless($request->user()->isClient() && $quote->user_id === $request->user()->id, 404);
        $request->validate(['accepted' => ['accepted']]);

        DB::transaction(function () use ($quote): void {
            // Issue and accept take the same lead lock so a revision cannot race acceptance.
            $lead = Lead::lockForUpdate()->find($quote->lead_id);
            if (! $lead || ! $quote->refresh()->canAccept()) {
                throw ValidationException::withMessages(['accepted' => __('This quote can no longer be accepted. Contact ITM for the current version.')]);
            }

            $updated = ClientQuote::whereKey($quote->id)->whereNull('accepted_at')->whereNull('superseded_at')
                ->update(['accepted_at' => now()]);
            if (! $updated) {
                throw ValidationException::withMessages(['accepted' => __('This quote has already changed.')]);
            }
        }, 3);

        return back()->with('status', __('You accepted this quotation. ITM will confirm the next steps.'));
    }
}
