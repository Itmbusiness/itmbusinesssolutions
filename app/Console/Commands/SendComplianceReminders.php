<?php

namespace App\Console\Commands;

use App\Enums\ComplianceStatus;
use App\Enums\UserRole;
use App\Models\ComplianceEngagement;
use App\Models\ComplianceObligation;
use App\Models\Package;
use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendComplianceReminders extends Command
{
    protected $signature = 'compliance:send-reminders';

    protected $description = 'Remind active ITM clients about records, compliance deadlines and renewals';

    private int $sent = 0;

    private bool $failed = false;

    public function handle(): int
    {
        $this->sent = 0;
        $this->failed = false;
        $today = today('Africa/Harare');
        $week = $today->copy()->addDays(7)->toDateString();
        $start = $today->toDateString();

        $active = fn ($query) => $query->where('is_active', true)
            ->whereHas('company.user', fn ($user) => $user->where('role', UserRole::Client->value)->whereNotNull('email_verified_at'));

        ComplianceObligation::with('engagement.company.user')->whereHas('engagement', $active)
            ->where('status', '!=', ComplianceStatus::Filed->value)
            ->where(fn ($query) => $query->whereBetween('due_on', [$start, $week])
                ->orWhere(fn ($records) => $records->where('status', ComplianceStatus::WaitingForRecords->value)
                    ->whereBetween('records_due_on', [$start, $week])))
            ->chunkById(100, function ($obligations) use ($start, $week) {
                foreach ($obligations as $obligation) {
                    $company = $obligation->engagement->company;
                    $records = $obligation->status === ComplianceStatus::WaitingForRecords
                        ? $obligation->records_due_on?->toDateString() : null;
                    $deadline = $obligation->due_on->toDateString();

                    if ($records && $records >= $start && $records <= $week) {
                        $this->deliver('records:'.$obligation->id.':'.$records, $company->user->email, 'ITM needs your records',
                            "{$obligation->type->label()} for {$obligation->period} needs records by {$records}.\n".route('compliance.show', $company));
                    } elseif ($deadline >= $start && $deadline <= $week) {
                        $this->deliver('due:'.$obligation->id.':'.$deadline, $company->user->email, 'Upcoming ITM compliance deadline',
                            "{$obligation->type->label()} for {$obligation->period} is due on {$deadline}.\n".route('compliance.show', $company));
                    }
                }
            });

        ComplianceEngagement::with('company.user')->where($active)
            ->whereBetween('renews_on', [$start, $today->copy()->addDays(30)->toDateString()])
            ->chunkById(100, function ($engagements) {
                foreach ($engagements as $engagement) {
                    $company = $engagement->company;
                    $date = $engagement->renews_on?->toDateString();
                    if ($date === null) {
                        continue;
                    }

                    $price = Package::formatUsd($engagement->package_snapshot['agreed_renewal_cents']);
                    $this->deliver('renewal:'.$engagement->id.':'.$date, $company->user->email, 'Your ITM renewal is approaching',
                        "Your package renewal is scheduled for {$date} at {$price}. View your workspace or contact ITM to confirm the next term.\n".route('compliance.show', $company));
                }
            });

        $this->info("Sent {$this->sent} reminder(s).");

        return $this->failed ? self::FAILURE : self::SUCCESS;
    }

    private function deliver(string $key, string $email, string $subject, string $body): void
    {
        try {
            $sent = DB::transaction(function () use ($key, $email, $subject, $body): bool {
                if (! DB::table('compliance_reminder_deliveries')->insertOrIgnore(['reminder_key' => $key, 'sent_at' => now()])) {
                    return false;
                }

                Mail::raw($body, fn (Message $message) => $message->to($email)->subject($subject));

                return true;
            });
            $this->sent += (int) $sent;
        } catch (Throwable $exception) {
            report($exception);
            $this->failed = true;
        }
    }
}
