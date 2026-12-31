<?php

namespace App\Console\Commands;

use App\Models\GtmCampaign;
use App\Models\GtmProspect;
use App\Support\Gtm\OutreachSender;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendDueGtmOutreach extends Command
{
    protected $signature = 'gtm:send-due {--campaign= : Limit run to a specific campaign slug}';

    protected $description = 'Send due multi-step outbound GTM campaign emails and WhatsApp templates while respecting daily limits and replies.';

    public function handle(OutreachSender $sender): int
    {
        $slug = $this->option('campaign');

        $campaigns = GtmCampaign::query()
            ->where('status', 'active')
            ->when(is_string($slug) && $slug !== '', fn ($q) => $q->where('slug', $slug))
            ->ordered()
            ->get();

        $sent = 0;
        $failed = 0;

        foreach ($campaigns as $campaign) {
            $remaining = max(0, $campaign->daily_limit - $campaign->sentTodayCount());
            if ($remaining === 0) {
                continue;
            }

            $dueProspects = GtmProspect::query()
                ->with('campaign')
                ->where('gtm_campaign_id', $campaign->id)
                ->where('status', 'in_sequence')
                ->whereNotNull('next_send_at')
                ->where('next_send_at', '<=', now())
                ->orderBy('next_send_at')
                ->limit($remaining)
                ->get();

            foreach ($dueProspects as $prospect) {
                try {
                    $log = $sender->sendNextStep($prospect);
                    if ($log !== null) {
                        $sent++;
                    }
                } catch (Throwable $exception) {
                    $failed++;
                    Log::warning('Scheduled GTM outreach step failed.', [
                        'campaign_id' => $campaign->id,
                        'prospect_id' => $prospect->id,
                        'error' => $exception->getMessage(),
                    ]);
                }
            }
        }

        $this->info(sprintf('GTM outreach run complete: %d sent, %d failed.', $sent, $failed));

        return self::SUCCESS;
    }
}
