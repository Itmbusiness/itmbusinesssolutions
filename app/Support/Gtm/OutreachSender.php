<?php

namespace App\Support\Gtm;

use App\Mail\CampaignOutreachMail;
use App\Models\GtmCampaign;
use App\Models\GtmCampaignStep;
use App\Models\GtmOutreachLog;
use App\Models\GtmProspect;
use App\Models\InboxConversation;
use App\Models\WhatsappTemplate;
use App\Support\Inbox\SendReply;
use App\Support\Integrations\IntegrationStore;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class OutreachSender
{
    public function __construct(
        private readonly IntegrationStore $integrations,
        private readonly TemplateRenderer $renderer,
        private readonly SendReply $inboxSender,
    ) {}

    /**
     * Send an immediate personalized email to a prospect (mirrors into /admin/inbox & logs).
     */
    public function sendEmail(
        GtmProspect $prospect,
        GtmCampaign $campaign,
        string $subject,
        string $body,
        ?int $sentByUserId = null,
        ?GtmCampaignStep $step = null,
        int $stepNumber = 1,
        bool $enforceDailyLimit = true,
    ): GtmOutreachLog {
        if ($prospect->isOptedOut()) {
            throw new RuntimeException('This prospect has unsubscribed and cannot be contacted.');
        }

        $email = strtolower(trim((string) $prospect->email));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('A valid prospect email address is required before sending.');
        }

        if ($enforceDailyLimit && $campaign->sentTodayCount() >= max(1, $campaign->daily_limit)) {
            throw new RuntimeException(sprintf(
                'Daily send limit (%d/day) reached for %s. Increase the cap or resume tomorrow to protect deliverability.',
                $campaign->daily_limit,
                $campaign->name,
            ));
        }

        $unsubscribeUrl = route('outreach.unsubscribe.show', $prospect->unsubscribe_token);
        $smtp = $this->integrations->outboundSmtpConfig();

        $replyTo = ($smtp !== null && $smtp['reply_to'] !== '')
            ? $smtp['reply_to']
            : ($this->integrations->emailInboxConfig()['address'] ?: null);

        $mailable = new CampaignOutreachMail(
            bodyText: $body,
            mailSubject: $subject,
            unsubscribeUrl: $unsubscribeUrl,
            replyToEmail: $replyTo,
            fromAddress: ($smtp !== null && $smtp['from_address'] !== '') ? $smtp['from_address'] : null,
            fromName: $smtp !== null ? ($smtp['from_name'] ?: ($campaign->sender_name ?: config('app.name'))) : null,
        );

        try {
            if ($smtp !== null) {
                $this->sendViaDedicatedSmtp($smtp, $email, $mailable);
            } else {
                Mail::to($email)->send($mailable);
            }

            $externalId = 'gtm-email:'.Str::ulid();

            $conversation = $this->mirrorToInbox(
                prospect: $prospect,
                channel: 'email',
                externalKey: $email,
                subject: $subject,
                body: $body,
                externalId: $externalId,
                sentByUserId: $sentByUserId,
            );

            $log = GtmOutreachLog::query()->create([
                'gtm_campaign_id' => $campaign->id,
                'gtm_prospect_id' => $prospect->id,
                'gtm_campaign_step_id' => $step?->id,
                'step_number' => $stepNumber,
                'channel' => 'email',
                'subject' => $subject,
                'body' => $body,
                'status' => 'sent',
                'external_id' => $externalId,
                'sent_by' => $sentByUserId,
                'sent_at' => now(),
            ]);

            $this->advanceProspectAfterSend($prospect, $campaign, $stepNumber, $conversation->id);

            return $log;
        } catch (Throwable $exception) {
            GtmOutreachLog::query()->create([
                'gtm_campaign_id' => $campaign->id,
                'gtm_prospect_id' => $prospect->id,
                'gtm_campaign_step_id' => $step?->id,
                'step_number' => $stepNumber,
                'channel' => 'email',
                'subject' => $subject,
                'body' => $body,
                'status' => 'failed',
                'error' => mb_substr($exception->getMessage(), 0, 500),
                'sent_by' => $sentByUserId,
                'sent_at' => now(),
            ]);

            throw new RuntimeException('Email delivery failed: '.$exception->getMessage(), 0, $exception);
        }
    }

    /**
     * Send an approved WhatsApp message template to a prospect (mirrors into /admin/inbox & logs).
     *
     * @param  list<string>  $parameters
     */
    public function sendWhatsAppTemplate(
        GtmProspect $prospect,
        GtmCampaign $campaign,
        string $templateName,
        string $language = 'en_US',
        array $parameters = [],
        ?int $sentByUserId = null,
        ?GtmCampaignStep $step = null,
        int $stepNumber = 1,
        bool $enforceDailyLimit = true,
    ): GtmOutreachLog {
        if ($prospect->isOptedOut()) {
            throw new RuntimeException('This prospect has unsubscribed and cannot be contacted.');
        }

        $digits = $prospect->normalizedPhoneDigits();
        if (strlen($digits) < 9 || strlen($digits) > 15) {
            throw new RuntimeException('A valid WhatsApp phone number with country code (e.g. +263775423197) is required.');
        }

        if ($enforceDailyLimit && $campaign->sentTodayCount() >= max(1, $campaign->daily_limit)) {
            throw new RuntimeException(sprintf(
                'Daily send limit (%d/day) reached for %s.',
                $campaign->daily_limit,
                $campaign->name,
            ));
        }

        $template = WhatsappTemplate::query()
            ->where('name', $templateName)
            ->where('language', $language)
            ->first();

        $renderedBody = $template instanceof WhatsappTemplate
            ? $template->renderBody($parameters)
            : sprintf('Sent Meta template "%s" (%s)', $templateName, $language);

        $conversation = InboxConversation::firstOrCreate(
            ['channel' => 'whatsapp', 'external_key' => $digits],
            [
                'contact_name' => $prospect->displayName(),
                'contact_phone' => '+'.$digits,
                'contact_email' => $prospect->email,
                'lead_id' => $prospect->lead_id,
                'assigned_to' => $sentByUserId,
                'status' => 'pending',
                'last_message_at' => now(),
            ],
        );

        try {
            $externalId = $this->inboxSender->sendWhatsAppTemplate($conversation, $templateName, $language, $parameters);

            $conversation->messages()->create([
                'channel' => 'whatsapp',
                'direction' => 'outbound',
                'status' => 'sent',
                'external_id' => $externalId,
                'subject' => sprintf('Template: %s (%s)', $templateName, $language),
                'body' => $renderedBody,
                'author_id' => $sentByUserId,
                'occurred_at' => now(),
            ]);
            $conversation->update(['last_message_at' => now(), 'status' => 'pending']);

            $log = GtmOutreachLog::query()->create([
                'gtm_campaign_id' => $campaign->id,
                'gtm_prospect_id' => $prospect->id,
                'gtm_campaign_step_id' => $step?->id,
                'step_number' => $stepNumber,
                'channel' => 'whatsapp',
                'subject' => sprintf('Template: %s (%s)', $templateName, $language),
                'body' => $renderedBody,
                'status' => 'sent',
                'external_id' => $externalId,
                'sent_by' => $sentByUserId,
                'sent_at' => now(),
            ]);

            $this->advanceProspectAfterSend($prospect, $campaign, $stepNumber, $conversation->id);

            return $log;
        } catch (Throwable $exception) {
            GtmOutreachLog::query()->create([
                'gtm_campaign_id' => $campaign->id,
                'gtm_prospect_id' => $prospect->id,
                'gtm_campaign_step_id' => $step?->id,
                'step_number' => $stepNumber,
                'channel' => 'whatsapp',
                'subject' => sprintf('Template: %s (%s)', $templateName, $language),
                'body' => $renderedBody,
                'status' => 'failed',
                'error' => mb_substr($exception->getMessage(), 0, 500),
                'sent_by' => $sentByUserId,
                'sent_at' => now(),
            ]);

            throw new RuntimeException($exception->getMessage(), 0, $exception);
        }
    }

    /**
     * Execute the next scheduled sequence step for a prospect (called by scheduler or manual run).
     */
    public function sendNextStep(GtmProspect $prospect, ?int $sentByUserId = null): ?GtmOutreachLog
    {
        $campaign = $prospect->campaign;
        if (! $campaign instanceof GtmCampaign || ! $prospect->canBeMessaged()) {
            return null;
        }

        $nextNumber = $prospect->current_step + 1;
        $step = $campaign->steps()
            ->where('is_active', true)
            ->where('step_number', '>=', $nextNumber)
            ->orderBy('step_number')
            ->first();

        if (! $step instanceof GtmCampaignStep) {
            $prospect->update(['next_send_at' => null]);

            return null;
        }

        if ($step->channel === 'whatsapp_template' && filled($step->whatsapp_template_name)) {
            $params = [];
            $tpl = WhatsappTemplate::query()
                ->where('name', $step->whatsapp_template_name)
                ->where('language', $step->whatsapp_language ?: 'en_US')
                ->first();
            if ($tpl && $tpl->parameter_count > 0) {
                $params[] = $prospect->firstName();
                if ($tpl->parameter_count > 1) {
                    $params[] = $prospect->company_name;
                }
                while (count($params) < $tpl->parameter_count) {
                    $params[] = $campaign->name;
                }
            }

            return $this->sendWhatsAppTemplate(
                prospect: $prospect,
                campaign: $campaign,
                templateName: (string) $step->whatsapp_template_name,
                language: $step->whatsapp_language ?: 'en_US',
                parameters: $params,
                sentByUserId: $sentByUserId,
                step: $step,
                stepNumber: $step->step_number,
            );
        }

        // Step 1 honours any custom drafted subject/body saved in the workbench!
        $useCustom = $step->step_number === 1 && filled($prospect->custom_body);
        $subject = $useCustom && filled($prospect->custom_subject)
            ? (string) $prospect->custom_subject
            : $this->renderer->render($step->subject_template ?: 'Registration & compliance — {{company_name}}', $prospect, $campaign);

        $body = $useCustom
            ? (string) $prospect->custom_body
            : $this->renderer->render($step->body_template, $prospect, $campaign);

        return $this->sendEmail(
            prospect: $prospect,
            campaign: $campaign,
            subject: $subject,
            body: $body,
            sentByUserId: $sentByUserId,
            step: $step,
            stepNumber: $step->step_number,
        );
    }

    /**
     * @param  array{host: string, port: int, encryption: string, username: string, password: string, from_address: string, from_name: string, reply_to: string}  $smtp
     */
    private function sendViaDedicatedSmtp(array $smtp, string $toEmail, CampaignOutreachMail $mailable): void
    {
        Config::set('mail.mailers.gtm_outbound', [
            'transport' => 'smtp',
            'scheme' => $smtp['encryption'] === 'smtp' ? 'smtp' : 'smtps',
            'host' => $smtp['host'],
            'port' => $smtp['port'],
            'username' => $smtp['username'],
            'password' => $smtp['password'],
            'timeout' => 15,
        ]);

        Mail::purge('gtm_outbound');
        Mail::mailer('gtm_outbound')->to($toEmail)->send($mailable);
    }

    private function mirrorToInbox(
        GtmProspect $prospect,
        string $channel,
        string $externalKey,
        string $subject,
        string $body,
        string $externalId,
        ?int $sentByUserId,
    ): InboxConversation {
        $conversation = InboxConversation::firstOrCreate(
            ['channel' => $channel, 'external_key' => $externalKey],
            [
                'contact_name' => $prospect->displayName(),
                'contact_email' => $prospect->email,
                'contact_phone' => $prospect->phone,
                'lead_id' => $prospect->lead_id,
                'assigned_to' => $sentByUserId,
                'status' => 'pending',
                'last_message_at' => now(),
            ],
        );

        $conversation->messages()->create([
            'channel' => $channel,
            'direction' => 'outbound',
            'status' => 'sent',
            'external_id' => $externalId,
            'subject' => $subject,
            'body' => $body,
            'author_id' => $sentByUserId,
            'occurred_at' => now(),
        ]);

        $conversation->update([
            'last_message_at' => now(),
            'status' => 'pending',
        ]);

        return $conversation;
    }

    private function advanceProspectAfterSend(
        GtmProspect $prospect,
        GtmCampaign $campaign,
        int $sentStepNumber,
        int $conversationId,
    ): void {
        $nextStep = $campaign->steps()
            ->where('is_active', true)
            ->where('step_number', '>', $sentStepNumber)
            ->orderBy('step_number')
            ->first();

        $nextSendAt = null;
        if ($nextStep instanceof GtmCampaignStep) {
            $delayDays = max(1, $nextStep->delay_days);
            $nextSendAt = now()->addDays($delayDays);
        }

        $prospect->update([
            'status' => 'in_sequence',
            'current_step' => max($prospect->current_step, $sentStepNumber),
            'last_contacted_at' => now(),
            'next_send_at' => $nextSendAt,
            'inbox_conversation_id' => $conversationId,
        ]);
    }
}
