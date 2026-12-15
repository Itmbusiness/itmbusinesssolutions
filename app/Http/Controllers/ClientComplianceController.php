<?php

namespace App\Http\Controllers;

use App\Enums\ComplianceStatus;
use App\Models\ClientCompany;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientComplianceController extends Controller
{
    public function show(Request $request, ClientCompany $company): View
    {
        $client = $request->user();
        abort_unless($client->isClient() && $client->email_verified_at && $company->user_id === $client->id, 404);

        $engagement = $company->engagement()->where('is_active', true)->firstOrFail();
        $open = $engagement->obligations()->where('status', '!=', ComplianceStatus::Filed->value);

        return view('pages.dashboard.compliance', [
            'company' => $company,
            'engagement' => $engagement,
            'next' => (clone $open)->orderBy('due_on')->first(),
            'awaitingRecords' => (clone $open)->where('status', ComplianceStatus::WaitingForRecords->value)->count(),
            'obligations' => $open->orderBy('due_on')->orderBy('id')->paginate(15),
            'recentlyFiled' => $engagement->obligations()->where('status', ComplianceStatus::Filed->value)
                ->orderByDesc('filed_on')->orderByDesc('id')->take(5)->get(),
        ]);
    }
}
