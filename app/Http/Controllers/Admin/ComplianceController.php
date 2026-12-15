<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplianceStatus;
use App\Enums\ComplianceType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ClientCompany;
use App\Models\ComplianceObligation;
use App\Models\Lead;
use App\Models\Package;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ComplianceController extends Controller
{
    public function index(): View
    {
        return view('pages.admin.compliance.index', [
            'companies' => ClientCompany::with(['user', 'engagement'])->orderBy('name')->paginate(20),
        ]);
    }

    public function storeCompany(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:80'],
        ]);

        $client = User::whereRaw('lower(email) = ?', [strtolower($data['email'])])
            ->where('role', UserRole::Client->value)->whereNotNull('email_verified_at')->first();

        if (! $client) {
            throw ValidationException::withMessages(['email' => __('Use the email of a verified ITM client account.')]);
        }

        $company = $client->clientCompanies()->create([
            'name' => $data['name'],
            'registration_number' => $data['registration_number'] ?? null,
        ]);

        return to_route('admin.compliance.show', $company)->with('status', __('Company added.'));
    }

    public function show(ClientCompany $company): View
    {
        $company->load(['user', 'engagement']);

        return view('pages.admin.compliance.show', [
            'company' => $company,
            'engagement' => $company->engagement,
            'packages' => Package::published()->whereNotNull('pricing_lines')->ordered()->get(),
            'obligations' => $company->engagement?->obligations()->orderBy('due_on')->orderBy('id')->paginate(20),
        ]);
    }

    public function activate(Request $request, ClientCompany $company): RedirectResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'integer', Rule::exists('packages', 'id')->where('is_published', true)],
            'lead_reference' => ['nullable', 'string', 'max:40'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'renews_on' => ['nullable', 'date_format:Y-m-d', 'after:starts_on'],
            'agreed_first_year' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999'],
            'agreed_renewal' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999'],
            'accepted' => ['accepted'],
        ]);

        $package = Package::published()->whereNotNull('pricing_lines')->find($request->integer('package_id'));
        if (! $package) {
            throw ValidationException::withMessages(['package_id' => __('Choose a published package with pricing.')]);
        }

        $lead = null;
        if (filled($data['lead_reference'] ?? null)) {
            $lead = Lead::where('reference', strtoupper($data['lead_reference']))->first();
            if (! $lead || ($lead->user_id !== null ? $lead->user_id !== $company->user_id : strcasecmp($lead->email, $company->user->email) !== 0)) {
                throw ValidationException::withMessages(['lead_reference' => __('Use an enquiry for this client account.')]);
            }
        }

        $advertised = $lead?->package_snapshot;
        if (($advertised['slug'] ?? null) !== $package->slug || ! isset($advertised['first_year_cents'], $advertised['renewal_cents'])) {
            $advertised = [
                'slug' => $package->slug,
                'name' => $package->name,
                'pricing_lines' => $package->pricing_lines,
                'first_year_cents' => $package->firstYearCents(),
                'renewal_cents' => $package->renewalCents(),
            ];
        }

        $acceptedQuote = $lead?->clientQuotes()->whereNotNull('accepted_at')->first();
        if ($acceptedQuote?->package_slug && $acceptedQuote->package_slug !== $package->slug) {
            throw ValidationException::withMessages(['package_id' => __('Choose the package in the accepted quotation.')]);
        }

        $engagement = $company->engagement()->createOrFirst([], [
            'lead_id' => $lead?->id,
            'starts_on' => $data['starts_on'],
            'renews_on' => $data['renews_on'] ?? null,
            'package_snapshot' => [
                ...$advertised,
                'accepted_quote_id' => $acceptedQuote?->id,
                'agreed_first_year_cents' => $acceptedQuote->first_year_cents ?? (isset($data['agreed_first_year'])
                    ? (int) round((float) $data['agreed_first_year'] * 100) : $advertised['first_year_cents']),
                'agreed_renewal_cents' => $acceptedQuote ? ($acceptedQuote->renewal_cents ?? 0) : (isset($data['agreed_renewal'])
                    ? (int) round((float) $data['agreed_renewal'] * 100) : $advertised['renewal_cents']),
            ],
        ]);

        if (! $engagement->wasRecentlyCreated) {
            throw ValidationException::withMessages(['package_id' => __('This company already has an engagement.')]);
        }

        return back()->with('status', __('Engagement activated.'));
    }

    public function updateEngagement(Request $request, ClientCompany $company): RedirectResponse
    {
        $engagement = $company->engagement()->firstOrFail();
        $data = $request->validate([
            'renews_on' => ['nullable', 'date_format:Y-m-d', 'after:'.$engagement->starts_on->toDateString()],
            'is_active' => ['required', 'boolean'],
        ]);

        $engagement->update(['renews_on' => $data['renews_on'] ?? null, 'is_active' => $data['is_active']]);

        return back()->with('status', __('Engagement updated.'));
    }

    public function storeObligation(Request $request, ClientCompany $company): RedirectResponse
    {
        $engagement = $company->engagement()->firstOrFail();
        $data = $this->obligationData($request);
        $obligation = $engagement->obligations()->createOrFirst(
            ['type' => $data['type'], 'period' => $data['period']],
            $data,
        );

        if (! $obligation->wasRecentlyCreated) {
            throw ValidationException::withMessages(['period' => __('An obligation already exists for this service and period.')]);
        }

        return back()->with('status', __('Obligation added.'));
    }

    public function updateObligation(Request $request, ClientCompany $company, int $obligation): RedirectResponse
    {
        $engagement = $company->engagement()->firstOrFail();
        $record = $engagement->obligations()->findOrFail($obligation);
        $data = $this->obligationData($request, $record);
        $record->update($data);

        return back()->with('status', __('Obligation updated.'));
    }

    /** @return array<string, mixed> */
    private function obligationData(Request $request, ?ComplianceObligation $record = null): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(ComplianceType::class)],
            'period' => ['required', 'string', 'max:60', ...($record ? [Rule::unique('compliance_obligations')
                ->where('compliance_engagement_id', $record->compliance_engagement_id)
                ->where('type', $request->string('type')->toString())->ignore($record)] : [])],
            'due_on' => ['required', 'date_format:Y-m-d'],
            'records_due_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:due_on'],
            'status' => ['required', Rule::enum(ComplianceStatus::class)],
            'filed_on' => ['nullable', 'required_if:status,filed', 'date_format:Y-m-d', 'before_or_equal:'.today('Africa/Harare')->toDateString()],
            'filing_reference' => ['nullable', 'string', 'max:120'],
        ]);

        $filed = $data['status'] === ComplianceStatus::Filed->value;
        $data['records_due_on'] ??= null;
        $data['filed_on'] = $filed ? $data['filed_on'] : null;
        $data['filing_reference'] = $filed ? ($data['filing_reference'] ?? null) : null;

        return $data;
    }
}
