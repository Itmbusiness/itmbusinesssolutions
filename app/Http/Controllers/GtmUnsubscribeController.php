<?php

namespace App\Http\Controllers;

use App\Models\GtmProspect;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GtmUnsubscribeController extends Controller
{
    public function show(string $token): View
    {
        $prospect = GtmProspect::query()->where('unsubscribe_token', $token)->firstOrFail();

        return view('pages.public.outreach-unsubscribe', [
            'prospect' => $prospect,
        ]);
    }

    public function store(string $token): RedirectResponse
    {
        $prospect = GtmProspect::query()->where('unsubscribe_token', $token)->firstOrFail();

        $prospect->update([
            'status' => 'unsubscribed',
            'unsubscribed_at' => now(),
            'next_send_at' => null,
        ]);

        return back()->with('status', 'You have been unsubscribed from ITM Business Solutions outreach emails.');
    }
}
