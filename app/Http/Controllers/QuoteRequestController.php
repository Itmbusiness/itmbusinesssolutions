<?php

namespace App\Http\Controllers;

use App\Enums\ServiceGoal;
use App\Mail\ConfirmMarketingSubscription;
use App\Mail\LeadConfirmation;
use App\Mail\NewLeadReceived;
use App\Models\Lead;
use App\Models\Package;
use App\Models\Service;
use App\Models\Setting;
use App\Support\Inbox\IngestMessage;
use App\Support\InstantQuote;
use App\Support\MarketingConsent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Guest quotation requests — Journey A in the PRD. No account is required, so
 * this is the site's primary conversion path.
 */
class QuoteRequestController extends Controller
{
    public function create(Request $request): View
    {
        $requestedService = $request->query('service');
        $service = is_string($requestedService) && $requestedService !== ''
            ? Service::published()->where('slug', $requestedService)->first()
            : null;
        $requestedPackage = $request->query('package');
        $packages = Package::published()->ordered()->get();
        $requestedGoal = $request->query('goal');
        $selectedGoal = is_string($requestedGoal) ? ServiceGoal::tryFrom($requestedGoal)?->value : null;

        $requestedOrgStatus = $request->query('organisation_status');
        $selectedOrgStatus = is_string($requestedOrgStatus) && in_array($requestedOrgStatus, ['not-registered', 'registered', 'unsure'], true)
            ? $requestedOrgStatus
            : null;

        $prefilledOrganisationName = $this->cleanQueryText($request->query('organisation_name'), 255);
        $prefilledMessage = $this->cleanQueryText($request->query('summary'), 1800, true);
        $sourceTool = $this->cleanQueryText($request->query('tool'), 100);

        $defaultToFlagship = $service === null && $sourceTool === null && $prefilledMessage === null;
        $selectedPackageSlug = is_string($requestedPackage) && $requestedPackage !== ''
            ? $requestedPackage
            : ($defaultToFlagship && $packages->contains('slug', Package::FLAGSHIP_SLUG) ? Package::FLAGSHIP_SLUG : '');

        return view('pages.public.quote', [
            'service' => $service,
            'packages' => $packages,
            'selectedPackageSlug' => $selectedPackageSlug,
            'selectedGoal' => $selectedGoal,
            'selectedOrgStatus' => $selectedOrgStatus,
            'prefilledOrganisationName' => $prefilledOrganisationName,
            'prefilledMessage' => $prefilledMessage,
            'sourceTool' => $sourceTool,
            'services' => Service::published()->ordered()->with('category')->get()->groupBy(fn (Service $s) => $s->category->name),
            'goals' => ServiceGoal::cases(),
        ]);
    }

    private function cleanQueryText(mixed $value, int $maxLength, bool $preserveNewlines = false): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $pattern = $preserveNewlines ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u';
        $cleaned = trim(preg_replace($pattern, '', $value) ?? '');

        return $cleaned === '' ? null : mb_substr($cleaned, 0, $maxLength);
    }

    public function store(Request $request, MarketingConsent $marketingConsent, IngestMessage $inbox): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'organisation_name' => ['nullable', 'string', 'max:255'],
            'organisation_status' => ['nullable', 'in:not-registered,registered,unsure'],
            'service_id' => ['nullable', Rule::exists('services', 'id')->where('is_published', true)],
            'package_slug' => ['nullable', 'string', 'max:255'],
            'package_versions' => ['sometimes', 'array'],
            'package_versions.*' => ['required', 'string', 'size:64', 'alpha_num:ascii'],
            'goal' => ['nullable', Rule::enum(ServiceGoal::class)],
            'message' => ['nullable', 'string', 'max:2000'],
            'preferred_channel' => ['nullable', 'in:whatsapp,email,phone'],
            'urgency' => ['nullable', 'in:exploring,this-month,urgent'],
            'consent' => ['accepted'],
            'marketing_opt_in' => ['sometimes', 'accepted'],
            // Honeypot: a real person never fills a hidden field.
            'website' => ['prohibited'],
        ], [
            'consent.accepted' => 'Please confirm that ITM Business Solutions may contact you about this request.',
        ]);

        $preferredChannel = $validated['preferred_channel'] ?? (filled($validated['phone'] ?? null) ? 'whatsapp' : 'email');

        [$lead, $subscription] = DB::transaction(function () use ($request, $validated, $preferredChannel, $marketingConsent): array {
            $package = null;

            if (isset($validated['package_slug'])) {
                $package = Package::published()->where('slug', $validated['package_slug'])->lockForUpdate()->first();

                if (! $package) {
                    throw ValidationException::withMessages([
                        'package_slug' => __('This package is no longer available. Please choose another package or leave this blank.'),
                    ]);
                }

                $version = $validated['package_versions'][$package->slug] ?? null;
                if ($version === null || ! hash_equals($package->offerVersion(), $version)) {
                    throw ValidationException::withMessages([
                        'package_slug' => __('This package has changed or needs to be reviewed. Check the current offer below and submit again.'),
                    ]);
                }
            }

            $lead = Lead::create([
                'user_id' => Auth::id(),
                'service_id' => $validated['service_id'] ?? null,
                'package_snapshot' => $package?->offerSnapshot(),
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'organisation_name' => $validated['organisation_name'] ?? null,
                'organisation_status' => $validated['organisation_status'] ?? null,
                'goal' => $validated['goal'] ?? null,
                'message' => $validated['message'] ?? null,
                'preferred_channel' => $preferredChannel,
                'urgency' => $validated['urgency'] ?? null,
                'consent_at' => now(),
                'utm_source' => $request->session()->get('lead_attribution.utm_source') ?: null,
                'utm_medium' => $request->session()->get('lead_attribution.utm_medium') ?: null,
                'utm_campaign' => $request->session()->get('lead_attribution.utm_campaign') ?: null,
            ]);

            $subscription = $request->boolean('marketing_opt_in')
                ? $marketingConsent->requestForLead($lead, 'website_enquiry')
                : null;

            return [$lead, $subscription];
        });

        $inbox->websiteLead($lead);

        if ($contactEmail = Setting::get('contact.email')) {
            Mail::to($contactEmail)->send(new NewLeadReceived($lead));
        }
        Mail::to($lead->email)->send(new LeadConfirmation($lead));
        if ($subscription) {
            Mail::to($subscription->email)->send(new ConfirmMarketingSubscription($subscription));
        }

        return redirect()
            ->route('quote.received')
            ->with('lead_id', $lead->id)
            ->with('lead_reference', $lead->reference)
            ->with('marketing_confirmation_pending', $subscription !== null);
    }

    public function received(Request $request): View
    {
        $leadId = $request->session()->get('lead_id');
        $reference = $request->session()->get('lead_reference');

        $lead = null;
        if (is_numeric($leadId)) {
            $lead = Lead::query()->with('service')->whereKey((int) $leadId)->first();
        } elseif (is_string($reference) && $reference !== '') {
            $lead = Lead::query()->with('service')->where('reference', $reference)->first();
        }

        return view('pages.public.quote-received', [
            'reference' => is_string($reference) && $reference !== '' ? $reference : $lead?->reference,
            'lead' => $lead,
            'instantQuote' => $lead instanceof Lead ? InstantQuote::forLead($lead) : null,
            'marketingConfirmationPending' => $request->session()->get('marketing_confirmation_pending', false),
        ]);
    }

    public function instantPdf(Lead $lead): Response
    {
        $bytes = InstantQuote::renderPdf($lead);
        $filename = 'ITM-Instant-Quotation-'.$lead->reference.'.pdf';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
