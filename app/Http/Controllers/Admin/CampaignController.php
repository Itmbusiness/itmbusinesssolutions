<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Models\GtmCampaign;
use App\Models\GtmCampaignStep;
use App\Models\GtmOutreachLog;
use App\Models\GtmProspect;
use App\Models\Lead;
use App\Models\Service;
use App\Models\WhatsappTemplate;
use App\Support\Gtm\AiDraftGenerator;
use App\Support\Gtm\OutreachSender;
use App\Support\Gtm\ProspectEnricher;
use App\Support\Gtm\TemplateRenderer;
use App\Support\Integrations\IntegrationStore;
use App\Support\Sql;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CampaignController extends Controller
{
    public function index(IntegrationStore $integrations): View
    {
        $campaigns = GtmCampaign::query()
            ->ordered()
            ->withCount([
                'prospects',
                'prospects as drafted_count' => fn ($q) => $q->whereNotNull('custom_body')->where('custom_body', '!=', ''),
                'prospects as active_sequence_count' => fn ($q) => $q->where('status', 'in_sequence'),
                'prospects as replied_count' => fn ($q) => $q->where('status', 'replied'),
                'prospects as converted_count' => fn ($q) => $q->whereNotNull('lead_id'),
                'logs as sent_count' => fn ($q) => $q->where('status', 'sent'),
            ])
            ->get();

        $totals = [
            'campaigns' => $campaigns->count(),
            'active_campaigns' => $campaigns->where('status', 'active')->count(),
            'prospects' => GtmProspect::query()->count(),
            'sent_today' => GtmOutreachLog::query()->where('status', 'sent')->where('sent_at', '>=', now()->startOfDay())->count(),
            'sent_total' => GtmOutreachLog::query()->where('status', 'sent')->count(),
            'replied' => GtmProspect::query()->where('status', 'replied')->count(),
            'converted' => GtmProspect::query()->whereNotNull('lead_id')->count(),
        ];

        return view('pages.admin.campaigns.index', [
            'campaigns' => $campaigns,
            'totals' => $totals,
            'hasDedicatedSmtp' => $integrations->outboundSmtpConfig() !== null,
            'hasGeminiAi' => $integrations->geminiConfig() !== null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'channel' => ['required', Rule::in(['email', 'whatsapp', 'both'])],
            'offer_pitch' => ['required', 'string', 'max:1000'],
            'pain_point' => ['required', 'string', 'max:1000'],
            'daily_limit' => ['required', 'integer', 'min:1', 'max:500'],
            'sender_name' => ['nullable', 'string', 'max:120'],
            'estimated_market_size' => ['nullable', 'string', 'max:40'],
        ]);

        $baseSlug = Str::slug($data['name']) ?: 'campaign';
        $slug = $baseSlug;
        $counter = 2;
        while (GtmCampaign::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        $campaign = GtmCampaign::query()->create([
            'slug' => $slug,
            'name' => $data['name'],
            'status' => 'draft',
            'channel' => $data['channel'],
            'offer_pitch' => $data['offer_pitch'],
            'pain_point' => $data['pain_point'],
            'daily_limit' => (int) $data['daily_limit'],
            'sender_name' => $data['sender_name'] ?: config('app.name'),
            'estimated_market_size' => $data['estimated_market_size'] ?? null,
            'public_headline' => $data['name'].' Registration & Compliance in Zimbabwe',
            'public_lead' => $data['offer_pitch'],
            'public_quick_answer' => $data['offer_pitch'],
            'public_cta_label' => 'Request a Written Quotation',
            'public_published' => false,
            'position' => (int) GtmCampaign::query()->max('position') + 1,
        ]);

        $campaign->steps()->createMany([
            [
                'step_number' => 1,
                'delay_days' => 0,
                'channel' => 'email',
                'subject_template' => 'Registration & compliance — {{company_name}}',
                'body_template' => "Hi {{first_name}},\n\nI came across {{company_name}} in {{location}}. At ITM Business Solutions, we help organisations with {{offer_pitch}}\n\nMind if I send a brief written outline tailored to {{company_name}}?\n\nBest regards,\n{{sender_name}}",
                'is_active' => true,
            ],
            [
                'step_number' => 2,
                'delay_days' => 3,
                'channel' => 'email',
                'subject_template' => 'Quick follow-up — {{company_name}}',
                'body_template' => "Hi {{first_name}},\n\nFollowing up briefly on my note regarding {{company_name}}. You can also review our Zimbabwe tools at {{tools_url}} or book a quick consultation at {{consultations_url}}.\n\nBest regards,\n{{sender_name}}",
                'is_active' => true,
            ],
            [
                'step_number' => 3,
                'delay_days' => 7,
                'channel' => 'email',
                'subject_template' => 'Closing the loop — {{company_name}}',
                'body_template' => "Hi {{first_name}},\n\nIf {{company_name}} ever needs a separated-fee written quote for Zimbabwe registration or compliance, you can request one anytime at {{quote_url}}.\n\nBest regards,\n{{sender_name}}",
                'is_active' => true,
            ],
        ]);

        return redirect()
            ->route('admin.campaigns.show', $campaign)
            ->with('status', sprintf('Campaign "%s" created with a 3-step sequence.', $campaign->name));
    }

    public function show(
        Request $request,
        GtmCampaign $campaign,
        TemplateRenderer $renderer,
        IntegrationStore $integrations,
    ): View {
        $tab = $request->string('tab', 'prospects')->toString();
        if (! in_array($tab, ['prospects', 'workbench', 'sequence', 'settings'], true)) {
            $tab = 'prospects';
        }

        $search = trim($request->string('q')->toString());
        $statusFilter = $request->string('status')->toString();

        $prospects = $campaign->prospects()
            ->with(['lead', 'conversation'])
            ->when($search !== '', function ($query) use ($search): void {
                $pattern = Sql::likePattern($search);
                $query->where(fn ($q) => $q->where('company_name', 'like', $pattern)
                    ->orWhere('contact_name', 'like', $pattern)
                    ->orWhere('email', 'like', $pattern)
                    ->orWhere('domain', 'like', $pattern)
                    ->orWhere('location', 'like', $pattern));
            })
            ->when(
                in_array($statusFilter, ['new', 'drafted', 'in_sequence', 'replied', 'converted', 'unsubscribed', 'needs_review'], true),
                fn ($q) => $q->where('status', $statusFilter),
            )
            ->orderByRaw("CASE WHEN status = 'replied' THEN 0 WHEN custom_body IS NOT NULL AND custom_body != '' THEN 1 WHEN email IS NOT NULL AND email != '' THEN 2 ELSE 3 END")
            ->orderBy('company_name')
            ->get();

        $selectedProspectId = (int) $request->integer('prospect');
        $selectedProspect = $selectedProspectId > 0
            ? $prospects->firstWhere('id', $selectedProspectId)
            : $prospects->first();

        $steps = $campaign->steps()->get();
        $firstStep = $steps->firstWhere('step_number', 1);

        $draftSubject = '';
        $draftBody = '';
        if ($selectedProspect instanceof GtmProspect) {
            $draftSubject = $selectedProspect->custom_subject
                ?: $renderer->render($firstStep?->subject_template ?: 'Registration & compliance — {{company_name}}', $selectedProspect, $campaign);
            $draftBody = $selectedProspect->custom_body
                ?: $renderer->render($firstStep?->body_template ?: '', $selectedProspect, $campaign);
        }

        $whatsappTemplates = Schema::hasTable('whatsapp_templates')
            ? WhatsappTemplate::query()->approved()->ordered()->get()
            : collect();

        $services = Service::query()->published()->ordered()->get(['id', 'slug', 'name']);

        $stats = [
            'total' => $campaign->prospects()->count(),
            'with_email' => $campaign->prospects()->whereNotNull('email')->where('email', '!=', '')->count(),
            'ready_to_send' => $campaign->prospects()
                ->whereNotNull('email')
                ->where('email', '!=', '')
                ->whereIn('status', ['new', 'drafted'])
                ->where('current_step', 0)
                ->count(),
            'needs_enrichment' => $campaign->prospects()
                ->whereNotNull('domain')
                ->where('domain', '!=', '')
                ->where(fn ($q) => $q->whereNull('email')->orWhere('email', ''))
                ->count(),
            'with_draft' => $campaign->prospects()->whereNotNull('custom_body')->where('custom_body', '!=', '')->count(),
            'in_sequence' => $campaign->prospects()->where('status', 'in_sequence')->count(),
            'sent_today' => $campaign->sentTodayCount(),
            'sent_total' => $campaign->logs()->where('status', 'sent')->count(),
            'replied' => $campaign->prospects()->where('status', 'replied')->count(),
            'converted' => $campaign->prospects()->whereNotNull('lead_id')->count(),
        ];

        $senderAddress = $integrations->outboundSmtpConfig()['from_address']
            ?? ($integrations->emailInboxConfig()['address'] ?: (string) config('mail.from.address', 'info@itmbusinesssolutions.co.zw'));

        return view('pages.admin.campaigns.show', [
            'campaign' => $campaign,
            'tab' => $tab,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'prospects' => $prospects,
            'selectedProspect' => $selectedProspect,
            'draftSubject' => $draftSubject,
            'draftBody' => $draftBody,
            'steps' => $steps,
            'whatsappTemplates' => $whatsappTemplates,
            'services' => $services,
            'stats' => $stats,
            'recentLogs' => $campaign->logs()->with('prospect')->latest('sent_at')->limit(15)->get(),
            'hasDedicatedSmtp' => $integrations->outboundSmtpConfig() !== null,
            'hasGeminiAi' => $integrations->geminiConfig() !== null,
            'senderAddress' => $senderAddress,
        ]);
    }

    public function update(Request $request, GtmCampaign $campaign): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'status' => ['required', Rule::in(['draft', 'active', 'paused'])],
            'channel' => ['required', Rule::in(['email', 'whatsapp', 'both'])],
            'daily_limit' => ['required', 'integer', 'min:1', 'max:500'],
            'sender_name' => ['nullable', 'string', 'max:120'],
            'estimated_market_size' => ['nullable', 'string', 'max:40'],
            'market_share_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'offer_pitch' => ['required', 'string', 'max:1000'],
            'pain_point' => ['required', 'string', 'max:1000'],
            'targeting_criteria_text' => ['nullable', 'string', 'max:2000'],
            'keywords_text' => ['nullable', 'string', 'max:2000'],
            'related_services' => ['nullable', 'array'],
            'related_services.*' => ['string', 'exists:services,slug'],
            'public_headline' => ['nullable', 'string', 'max:255'],
            'public_lead' => ['nullable', 'string', 'max:1000'],
            'public_quick_answer' => ['nullable', 'string', 'max:3000'],
            'public_cta_label' => ['nullable', 'string', 'max:120'],
        ]);

        $campaign->update([
            'name' => $data['name'],
            'status' => $data['status'],
            'channel' => $data['channel'],
            'daily_limit' => (int) $data['daily_limit'],
            'sender_name' => $data['sender_name'] ?: config('app.name'),
            'estimated_market_size' => $data['estimated_market_size'] ?? null,
            'market_share_percent' => $data['market_share_percent'] ?? null,
            'offer_pitch' => $data['offer_pitch'],
            'pain_point' => $data['pain_point'],
            'targeting_criteria' => $this->splitLines($data['targeting_criteria_text'] ?? null),
            'keywords' => $this->splitLines($data['keywords_text'] ?? null),
            'related_services' => array_values(array_unique($data['related_services'] ?? [])),
            'public_headline' => $data['public_headline'] ?? null,
            'public_lead' => $data['public_lead'] ?? null,
            'public_quick_answer' => $data['public_quick_answer'] ?? null,
            'public_cta_label' => $data['public_cta_label'] ?? null,
            'public_published' => $request->boolean('public_published'),
        ]);

        return redirect()
            ->route('admin.campaigns.show', ['campaign' => $campaign, 'tab' => 'settings'])
            ->with('status', 'Campaign settings saved.');
    }

    public function updateStatus(Request $request, GtmCampaign $campaign): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['draft', 'active', 'paused'])],
        ]);

        $campaign->update(['status' => $data['status']]);

        return back()->with('status', sprintf('%s is now %s.', $campaign->name, $data['status']));
    }

    public function updateSteps(Request $request, GtmCampaign $campaign): RedirectResponse
    {
        $data = $request->validate([
            'steps' => ['required', 'array', 'min:1', 'max:5'],
            'steps.*.id' => ['nullable', 'integer'],
            'steps.*.step_number' => ['required', 'integer', 'min:1', 'max:5'],
            'steps.*.delay_days' => ['required', 'integer', 'min:0', 'max:90'],
            'steps.*.channel' => ['required', Rule::in(['email', 'whatsapp_template'])],
            'steps.*.subject_template' => ['nullable', 'string', 'max:255'],
            'steps.*.body_template' => ['required', 'string', 'max:5000'],
            'steps.*.whatsapp_template_name' => ['nullable', 'string', 'max:160'],
            'steps.*.whatsapp_language' => ['nullable', 'string', 'max:20'],
            'steps.*.is_active' => ['nullable'],
        ]);

        foreach ($data['steps'] as $row) {
            GtmCampaignStep::query()->updateOrCreate(
                [
                    'gtm_campaign_id' => $campaign->id,
                    'step_number' => (int) $row['step_number'],
                ],
                [
                    'delay_days' => (int) $row['delay_days'],
                    'channel' => $row['channel'],
                    'subject_template' => $row['subject_template'] ?? null,
                    'body_template' => $row['body_template'],
                    'whatsapp_template_name' => $row['whatsapp_template_name'] ?: null,
                    'whatsapp_language' => $row['whatsapp_language'] ?: 'en_US',
                    'is_active' => ! empty($row['is_active']),
                ],
            );
        }

        return redirect()
            ->route('admin.campaigns.show', ['campaign' => $campaign, 'tab' => 'sequence'])
            ->with('status', 'Sequence steps saved.');
    }

    public function storeProspect(Request $request, GtmCampaign $campaign): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:200'],
            'domain' => ['nullable', 'string', 'max:180'],
            'location' => ['nullable', 'string', 'max:120'],
            'contact_name' => ['nullable', 'string', 'max:180'],
            'job_title' => ['nullable', 'string', 'max:180'],
            'email' => ['nullable', 'email', 'max:200'],
            'phone' => ['nullable', 'string', 'max:50'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'company_description' => ['nullable', 'string', 'max:1000'],
        ]);

        $domain = trim((string) ($data['domain'] ?? ''));
        $domain = preg_replace('#^https?://#i', '', $domain) ?? $domain;
        $domain = rtrim($domain, '/');

        $prospect = $campaign->prospects()->create([
            'company_name' => $data['company_name'],
            'domain' => $domain !== '' ? $domain : null,
            'website_url' => $domain !== '' ? 'https://'.$domain : null,
            'location' => $data['location'] ?: 'Zimbabwe',
            'contact_name' => $data['contact_name'] ?? null,
            'job_title' => $data['job_title'] ?? null,
            'email' => isset($data['email']) ? strtolower(trim($data['email'])) : null,
            'phone' => $data['phone'] ?? null,
            'linkedin_url' => $data['linkedin_url'] ?? null,
            'company_description' => $data['company_description'] ?? null,
            'source' => 'manual',
            'status' => 'new',
        ]);

        return redirect()
            ->route('admin.campaigns.show', ['campaign' => $campaign, 'tab' => 'prospects', 'prospect' => $prospect->id])
            ->with('status', sprintf('Added %s to %s.', $prospect->company_name, $campaign->name));
    }

    public function importCsv(Request $request, GtmCampaign $campaign): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');
        if (! is_resource($handle)) {
            return back()->withErrors(['csv_file' => 'Could not read the uploaded CSV file.']);
        }

        $rawHeaders = fgetcsv($handle);
        if (! is_array($rawHeaders)) {
            fclose($handle);

            return back()->withErrors(['csv_file' => 'The CSV file appears to be empty.']);
        }

        $headers = array_map(fn (?string $h): string => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $rawHeaders);
        $imported = 0;

        while (($row = fgetcsv($handle)) !== false && $imported < 500) {
            if ($row === [null]) {
                continue;
            }

            $mapped = [];
            foreach ($headers as $idx => $key) {
                $mapped[$key] = trim((string) ($row[$idx] ?? ''));
            }

            $company = $mapped['company_name'] ?? $mapped['company'] ?? $mapped['organization'] ?? '';
            $contact = $mapped['contact_name'] ?? $mapped['name'] ?? $mapped['full_name'] ?? '';
            $email = strtolower($mapped['email'] ?? $mapped['email_address'] ?? '');
            $phone = $mapped['phone'] ?? $mapped['whatsapp'] ?? $mapped['mobile'] ?? '';
            $domain = preg_replace('#^https?://#i', '', $mapped['domain'] ?? $mapped['website'] ?? '') ?? '';
            $domain = rtrim($domain, '/');

            if ($company === '' && $contact === '' && $email === '') {
                continue;
            }

            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email = '';
            }

            // Avoid duplicating an existing prospect in the same campaign by email or company+contact.
            $exists = $campaign->prospects()
                ->when($email !== '', fn ($q) => $q->whereRaw('LOWER(email) = ?', [$email]))
                ->when($email === '', fn ($q) => $q->where('company_name', $company ?: $contact)->where('contact_name', $contact ?: null))
                ->exists();

            if ($exists) {
                continue;
            }

            $campaign->prospects()->create([
                'company_name' => $company !== '' ? mb_substr($company, 0, 200) : mb_substr($contact, 0, 200),
                'domain' => $domain !== '' ? mb_substr($domain, 0, 180) : null,
                'website_url' => $domain !== '' ? 'https://'.mb_substr($domain, 0, 240) : null,
                'location' => mb_substr($mapped['location'] ?? $mapped['city'] ?? 'Zimbabwe', 0, 120) ?: 'Zimbabwe',
                'contact_name' => $contact !== '' ? mb_substr($contact, 0, 180) : null,
                'job_title' => ($mapped['job_title'] ?? $mapped['title'] ?? '') !== '' ? mb_substr($mapped['job_title'] ?? $mapped['title'], 0, 180) : null,
                'email' => $email !== '' ? $email : null,
                'phone' => $phone !== '' ? mb_substr($phone, 0, 50) : null,
                'linkedin_url' => ($mapped['linkedin'] ?? $mapped['linkedin_url'] ?? '') !== '' ? mb_substr($mapped['linkedin'] ?? $mapped['linkedin_url'], 0, 255) : null,
                'company_description' => ($mapped['description'] ?? $mapped['notes'] ?? '') !== '' ? mb_substr($mapped['description'] ?? $mapped['notes'], 0, 1000) : null,
                'source' => 'csv',
                'status' => 'new',
            ]);

            $imported++;
        }

        fclose($handle);

        return redirect()
            ->route('admin.campaigns.show', ['campaign' => $campaign, 'tab' => 'prospects'])
            ->with('status', sprintf('Imported %d new prospect(s) into %s.', $imported, $campaign->name));
    }

    public function exportCsv(GtmCampaign $campaign): StreamedResponse
    {
        $filename = $campaign->slug.'-prospects.csv';

        return response()->streamDownload(function () use ($campaign): void {
            $out = fopen('php://output', 'w');
            if (! is_resource($out)) {
                return;
            }

            fputcsv($out, ['company_name', 'domain', 'location', 'contact_name', 'job_title', 'email', 'phone', 'linkedin_url', 'status', 'current_step', 'last_contacted_at', 'replied_at', 'custom_subject', 'custom_body']);

            foreach ($campaign->prospects()->orderBy('company_name')->cursor() as $p) {
                fputcsv($out, [
                    $p->company_name,
                    $p->domain,
                    $p->location,
                    $p->contact_name,
                    $p->job_title,
                    $p->email,
                    $p->phone,
                    $p->linkedin_url,
                    $p->status,
                    $p->current_step,
                    $p->last_contacted_at?->toIso8601String(),
                    $p->replied_at?->toIso8601String(),
                    $p->custom_subject,
                    $p->custom_body,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function saveDraft(Request $request, GtmCampaign $campaign, GtmProspect $prospect): RedirectResponse
    {
        abort_unless($prospect->gtm_campaign_id === $campaign->id, 404);

        $data = $request->validate([
            'email' => ['nullable', 'email', 'max:200'],
            'phone' => ['nullable', 'string', 'max:50'],
            'contact_name' => ['nullable', 'string', 'max:180'],
            'custom_subject' => ['required', 'string', 'max:255'],
            'custom_body' => ['required', 'string', 'max:5000'],
        ]);

        $prospect->update([
            'email' => isset($data['email']) && $data['email'] !== '' ? strtolower(trim($data['email'])) : $prospect->email,
            'phone' => isset($data['phone']) && $data['phone'] !== '' ? trim($data['phone']) : $prospect->phone,
            'contact_name' => isset($data['contact_name']) && $data['contact_name'] !== '' ? trim($data['contact_name']) : $prospect->contact_name,
            'custom_subject' => trim($data['custom_subject']),
            'custom_body' => trim($data['custom_body']),
            'status' => in_array($prospect->status, ['new', 'needs_review'], true) ? 'drafted' : $prospect->status,
        ]);

        return redirect()
            ->route('admin.campaigns.show', ['campaign' => $campaign, 'tab' => 'workbench', 'prospect' => $prospect->id])
            ->with('status', sprintf('Draft saved for %s.', $prospect->displayName()));
    }

    public function generateDraft(GtmCampaign $campaign, GtmProspect $prospect, AiDraftGenerator $generator): RedirectResponse
    {
        abort_unless($prospect->gtm_campaign_id === $campaign->id, 404);

        $draft = $generator->generate($prospect, $campaign);

        $prospect->update([
            'custom_subject' => $draft['subject'],
            'custom_body' => $draft['body'],
            'status' => in_array($prospect->status, ['new', 'needs_review'], true) ? 'drafted' : $prospect->status,
        ]);

        $label = $draft['source'] === 'gemini' ? 'Gemini AI draft' : 'Tailored ITM draft';

        return redirect()
            ->route('admin.campaigns.show', ['campaign' => $campaign, 'tab' => 'workbench', 'prospect' => $prospect->id])
            ->with('status', sprintf('%s generated for %s.', $label, $prospect->displayName()));
    }

    public function enrichProspect(GtmCampaign $campaign, GtmProspect $prospect, ProspectEnricher $enricher): RedirectResponse
    {
        abort_unless($prospect->gtm_campaign_id === $campaign->id, 404);

        try {
            $result = $enricher->enrich($prospect);
            $summary = $result['email']
                ? sprintf('Enriched %s from website (found email %s).', $prospect->company_name, $result['email'])
                : sprintf('Enriched %s from website metadata.', $prospect->company_name);

            return back()->with('status', $summary);
        } catch (Throwable $exception) {
            return back()->with('status', $exception->getMessage())->with('status_variant', 'attention');
        }
    }

    public function sendEmailNow(Request $request, GtmCampaign $campaign, GtmProspect $prospect, OutreachSender $sender): RedirectResponse
    {
        abort_unless($prospect->gtm_campaign_id === $campaign->id, 404);

        $data = $request->validate([
            'email' => ['nullable', 'email', 'max:200'],
            'custom_subject' => ['required', 'string', 'max:255'],
            'custom_body' => ['required', 'string', 'max:5000'],
        ]);

        if (! empty($data['email'])) {
            $prospect->update(['email' => strtolower(trim($data['email']))]);
        }

        $prospect->update([
            'custom_subject' => trim($data['custom_subject']),
            'custom_body' => trim($data['custom_body']),
        ]);

        try {
            $sender->sendEmail(
                prospect: $prospect->fresh() ?? $prospect,
                campaign: $campaign,
                subject: trim($data['custom_subject']),
                body: trim($data['custom_body']),
                sentByUserId: (int) $request->user()->id,
                stepNumber: max(1, $prospect->current_step + 1),
            );

            return redirect()
                ->route('admin.campaigns.show', ['campaign' => $campaign, 'tab' => 'workbench', 'prospect' => $prospect->id])
                ->with('status', sprintf('Email sent to %s and mirrored in /admin/inbox.', $prospect->email));
        } catch (Throwable $exception) {
            return redirect()
                ->route('admin.campaigns.show', ['campaign' => $campaign, 'tab' => 'workbench', 'prospect' => $prospect->id])
                ->withErrors(['outreach' => $exception->getMessage()]);
        }
    }

    public function sendWhatsAppNow(Request $request, GtmCampaign $campaign, GtmProspect $prospect, OutreachSender $sender): RedirectResponse
    {
        abort_unless($prospect->gtm_campaign_id === $campaign->id, 404);

        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:50'],
            'whatsapp_template_id' => ['required', 'integer', 'exists:whatsapp_templates,id'],
            'parameters' => ['nullable', 'array', 'max:10'],
            'parameters.*' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! empty($data['phone'])) {
            $prospect->update(['phone' => trim($data['phone'])]);
        }

        $template = WhatsappTemplate::query()->findOrFail((int) $data['whatsapp_template_id']);
        $params = array_values(array_filter(
            array_map(fn (mixed $v): string => trim((string) $v), $data['parameters'] ?? []),
            fn (string $v): bool => $v !== '',
        ));

        try {
            $sender->sendWhatsAppTemplate(
                prospect: $prospect->fresh() ?? $prospect,
                campaign: $campaign,
                templateName: $template->name,
                language: $template->language,
                parameters: $params,
                sentByUserId: (int) $request->user()->id,
                stepNumber: max(1, $prospect->current_step + 1),
            );

            return redirect()
                ->route('admin.campaigns.show', ['campaign' => $campaign, 'tab' => 'workbench', 'prospect' => $prospect->id])
                ->with('status', sprintf('WhatsApp template "%s" sent to %s and mirrored in /admin/inbox.', $template->name, $prospect->phone));
        } catch (Throwable $exception) {
            return redirect()
                ->route('admin.campaigns.show', ['campaign' => $campaign, 'tab' => 'workbench', 'prospect' => $prospect->id])
                ->withErrors(['outreach' => $exception->getMessage()]);
        }
    }

    public function enrollSequence(GtmCampaign $campaign, GtmProspect $prospect): RedirectResponse
    {
        abort_unless($prospect->gtm_campaign_id === $campaign->id, 404);

        if ($prospect->isOptedOut()) {
            return back()->with('status', 'Cannot enroll an unsubscribed prospect.')->with('status_variant', 'attention');
        }

        $prospect->update([
            'status' => 'in_sequence',
            'next_send_at' => now(),
        ]);

        return back()->with('status', sprintf('%s queued for the next automated sequence run.', $prospect->displayName()));
    }

    public function convertToLead(Request $request, GtmCampaign $campaign, GtmProspect $prospect): RedirectResponse
    {
        abort_unless($prospect->gtm_campaign_id === $campaign->id, 404);

        if ($prospect->lead_id) {
            return redirect()->route('admin.leads.show', $prospect->lead_id);
        }

        $lead = Lead::query()->create([
            'reference' => Lead::generateReference(),
            'status' => LeadStatus::Qualified,
            'name' => $prospect->contact_name ?: $prospect->company_name,
            'email' => $prospect->email ?: 'pending-email@itmbusinesssolutions.co.zw',
            'phone' => $prospect->phone ?: '+263',
            'organisation_name' => $prospect->company_name,
            'preferred_channel' => filled($prospect->phone) ? 'whatsapp' : 'email',
            'message' => sprintf(
                'Converted from Outbound GTM Campaign: %s (%s). %s',
                $campaign->name,
                $prospect->job_title ?: 'Decision Maker',
                $prospect->company_description ?: '',
            ),
            'source' => 'gtm-campaign:'.$campaign->slug,
            'assigned_to' => $request->user()->id,
        ]);

        $prospect->update([
            'lead_id' => $lead->id,
            'status' => 'converted',
            'next_send_at' => null,
        ]);

        if ($prospect->inbox_conversation_id) {
            $prospect->conversation?->update(['lead_id' => $lead->id]);
        }

        return redirect()
            ->route('admin.leads.show', $lead)
            ->with('status', sprintf('Converted %s into ITM Lead %s.', $prospect->company_name, $lead->reference));
    }

    public function sendAllReady(Request $request, GtmCampaign $campaign, OutreachSender $sender, IntegrationStore $integrations): RedirectResponse
    {
        $remaining = max(0, $campaign->daily_limit - $campaign->sentTodayCount());
        if ($remaining === 0) {
            return back()
                ->with('status', sprintf('Daily send limit (%d/day) already reached for %s today.', $campaign->daily_limit, $campaign->name))
                ->with('status_variant', 'attention');
        }

        $ready = $campaign->prospects()
            ->with('campaign')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->whereIn('status', ['new', 'drafted'])
            ->where('current_step', 0)
            ->orderByRaw("CASE WHEN custom_body IS NOT NULL AND custom_body != '' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->limit($remaining)
            ->get();

        if ($ready->isEmpty()) {
            return back()
                ->with('status', 'No unsent prospects with an email address are waiting in this campaign.')
                ->with('status_variant', 'info');
        }

        $sent = 0;
        $failed = 0;
        $lastError = null;

        foreach ($ready as $prospect) {
            try {
                $log = $sender->sendNextStep($prospect, (int) $request->user()->id);
                if ($log !== null) {
                    $sent++;
                }
            } catch (Throwable $exception) {
                $failed++;
                $lastError = $exception->getMessage();
            }
        }

        $from = $integrations->outboundSmtpConfig()['from_address']
            ?? ($integrations->emailInboxConfig()['address'] ?: (string) config('mail.from.address', 'info@itmbusinesssolutions.co.zw'));

        $message = sprintf('Sent %d email(s) from %s and mirrored them into /admin/inbox.', $sent, $from);
        if ($failed > 0) {
            $message .= sprintf(' %d failed (%s).', $failed, (string) $lastError);
        }

        return back()
            ->with('status', $message)
            ->with('status_variant', $failed > 0 && $sent === 0 ? 'attention' : 'success');
    }

    public function enrichMissing(GtmCampaign $campaign, ProspectEnricher $enricher): RedirectResponse
    {
        $targets = $campaign->prospects()
            ->whereNotNull('domain')
            ->where('domain', '!=', '')
            ->where(fn ($q) => $q->whereNull('email')->orWhere('email', ''))
            ->orderBy('id')
            ->limit(10)
            ->get();

        if ($targets->isEmpty()) {
            return back()->with('status', 'All prospects with domains already have an email address.');
        }

        $enriched = 0;
        $emailsFound = 0;

        foreach ($targets as $prospect) {
            try {
                $result = $enricher->enrich($prospect);
                $enriched++;
                if (! empty($result['email'])) {
                    $emailsFound++;
                }
            } catch (Throwable) {
                // Skip unreachable websites without aborting the batch.
            }
        }

        return back()->with(
            'status',
            sprintf('Scanned %d website(s): enriched %d profile(s) and discovered %d new email address(es).', $targets->count(), $enriched, $emailsFound),
        );
    }

    public function runDue(): RedirectResponse
    {
        Artisan::call('gtm:send-due');
        $output = trim(Artisan::output());

        return back()->with('status', $output !== '' ? $output : 'Processed due outreach messages.');
    }

    /**
     * @return list<string>
     */
    private function splitLines(?string $text): array
    {
        if (! filled($text)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn (string $line): string => trim($line),
            preg_split('/\r\n|\r|\n/', (string) $text) ?: [],
        ), fn (string $line): bool => $line !== ''));
    }
}
