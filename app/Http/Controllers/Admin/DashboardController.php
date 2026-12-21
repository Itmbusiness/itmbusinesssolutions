<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplianceStatus;
use App\Enums\ConsultationStatus;
use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ClientQuote;
use App\Models\ComplianceObligation;
use App\Models\ConsultationBooking;
use App\Models\InboxConversation;
use App\Models\Lead;
use App\Support\Integrations\IntegrationCatalog;
use App\Support\Integrations\IntegrationStore;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(IntegrationStore $integrations): View
    {
        $catalogKeys = array_keys(IntegrationCatalog::all());
        $connectedIntegrations = count(array_filter(
            $catalogKeys,
            fn (string $key) => $integrations->isConfigured($key),
        ));
        $today = Carbon::now('Africa/Harare')->startOfDay();
        $weekStart = $today->copy()->startOfWeek();
        $leadTrend = collect(range(5, 0))->map(function (int $weeksAgo) use ($weekStart): array {
            $start = $weekStart->copy()->subWeeks($weeksAgo);
            $end = $start->copy()->addWeek();

            return [
                'label' => $start->format('j M'),
                'count' => Lead::where('created_at', '>=', $start->copy()->utc())
                    ->where('created_at', '<', $end->utc())->count(),
            ];
        });
        $agenda = ConsultationBooking::with(['slot.service'])
            ->whereIn('consultation_bookings.status', [ConsultationStatus::Requested->value, ConsultationStatus::Confirmed->value])
            ->whereHas('slot', fn ($query) => $query->where('starts_at', '>=', now())
                ->where('starts_at', '<', now()->addDays(7)))
            ->join('consultation_slots', 'consultation_bookings.consultation_slot_id', '=', 'consultation_slots.id')
            ->orderBy('consultation_slots.starts_at')
            ->select('consultation_bookings.*')->limit(8)->get();
        $complianceDue = ComplianceObligation::with('engagement.company')
            ->where('status', '!=', ComplianceStatus::Filed->value)
            ->whereDate('due_on', '<=', $today->copy()->addDays(30)->toDateString())
            ->whereHas('engagement', fn ($query) => $query->where('is_active', true))
            ->orderBy('due_on')->limit(8)->get();

        return view('pages.admin.dashboard', [
            'openLeads' => Lead::query()->open()->count(),
            'pendingBookings' => ConsultationBooking::where('status', ConsultationStatus::Requested->value)->count(),
            'upcomingBookings' => $agenda,
            'complianceDue' => $complianceDue,
            'complianceDueCount' => ComplianceObligation::where('status', '!=', ComplianceStatus::Filed->value)
                ->whereDate('due_on', '<=', $today->copy()->addDays(30)->toDateString())
                ->whereHas('engagement', fn ($query) => $query->where('is_active', true))->count(),
            'quotesAwaitingAcceptance' => ClientQuote::whereNull('accepted_at')->whereNull('superseded_at')
                ->whereNotNull('lead_id')->whereDate('valid_until', '>=', $today->toDateString())->count(),
            'leadTrend' => $leadTrend,
            'leadTrendMax' => max(1, (int) $leadTrend->max('count')),
            'openInbox' => InboxConversation::where('status', 'open')->count(),
            'awaitingResponseCount' => Lead::query()->awaitingResponse()->count(),
            'awaitingResponseLeads' => Lead::query()->awaitingResponse()->oldest()->with(['service', 'assignee'])->limit(8)->get(),
            'newLeads' => Lead::where('status', LeadStatus::New)->count(),
            'convertedLeads' => Lead::where('status', LeadStatus::Converted)->count(),
            'totalLeads' => Lead::count(),
            'articleCount' => Article::count(),
            'staleArticles' => Article::whereNotNull('next_review_date')
                ->whereDate('next_review_date', '<', now())
                ->count(),
            'connectedIntegrations' => $connectedIntegrations,
            'totalIntegrations' => count($catalogKeys),
            'recentLeads' => Lead::latest()->with('service')->limit(8)->get(),
        ]);
    }
}
