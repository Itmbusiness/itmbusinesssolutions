<?php

namespace App\Support\Inbox;

use App\Models\ConsultationBooking;
use App\Models\GtmProspect;
use App\Models\InboxConversation;
use App\Models\InboxMessage;
use App\Models\Lead;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class IngestMessage
{
    public function inbound(string $channel, string $contactKey, string $externalId, string $body, ?string $name = null, ?string $email = null, ?string $phone = null, ?string $subject = null): InboxMessage
    {
        return DB::transaction(function () use ($channel, $contactKey, $externalId, $body, $name, $email, $phone, $subject): InboxMessage {
            $existing = InboxMessage::where('channel', $channel)->where('external_id', $externalId)->first();
            if ($existing) {
                return $existing;
            }

            $conversation = InboxConversation::firstOrCreate(
                ['channel' => $channel, 'external_key' => $contactKey],
                ['contact_name' => $name, 'contact_email' => $email, 'contact_phone' => $phone,
                    'lead_id' => $email ? Lead::where('email', $email)->latest()->value('id') : null],
            );
            $conversation->fill(array_filter([
                'contact_name' => $name,
                'contact_email' => $email,
                'contact_phone' => $phone,
            ], fn ($value) => $value !== null && $value !== ''));
            $conversation->status = 'open';
            $conversation->last_message_at = now();
            $conversation->last_inbound_at = now();
            $conversation->save();

            $this->pauseActiveOutreachOnReply($conversation, $channel, $contactKey, $email, $phone);

            return $conversation->messages()->create([
                'channel' => $channel,
                'external_id' => $externalId,
                'direction' => 'inbound',
                'status' => 'received',
                'body' => $body,
                'subject' => $subject,
                'occurred_at' => now(),
            ]);
        }, 3);
    }

    /**
     * Automatically stop outbound GTM follow-up sequences the moment a prospect replies.
     */
    private function pauseActiveOutreachOnReply(
        InboxConversation $conversation,
        string $channel,
        string $contactKey,
        ?string $email,
        ?string $phone,
    ): void {
        if (! Schema::hasTable('gtm_prospects')) {
            return;
        }

        $normalizedEmail = $email ? strtolower(trim($email)) : ($channel === 'email' ? strtolower(trim($contactKey)) : null);
        $digits = preg_replace('/\D+/', '', (string) ($phone ?: ($channel === 'whatsapp' ? $contactKey : ''))) ?? '';

        GtmProspect::query()
            ->whereIn('status', ['new', 'drafted', 'in_sequence'])
            ->where(function ($query) use ($conversation, $normalizedEmail, $digits): void {
                $query->where('inbox_conversation_id', $conversation->id);
                if ($normalizedEmail && filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL)) {
                    $query->orWhereRaw('LOWER(email) = ?', [$normalizedEmail]);
                }
                if (strlen($digits) >= 9) {
                    $tail = substr($digits, -9);
                    $query->orWhere('phone', 'like', '%'.$tail);
                }
            })
            ->update([
                'status' => 'replied',
                'replied_at' => now(),
                'next_send_at' => null,
                'inbox_conversation_id' => $conversation->id,
            ]);
    }

    public function websiteLead(Lead $lead): InboxMessage
    {
        return DB::transaction(function () use ($lead): InboxMessage {
            $message = $this->inbound('website', (string) $lead->id, 'lead:'.$lead->id, $lead->message ?: 'New quotation request '.$lead->reference, $lead->name, $lead->email, $lead->phone);
            $message->conversation->update(['lead_id' => $lead->id]);

            return $message;
        });
    }

    public function websiteBooking(ConsultationBooking $booking): InboxMessage
    {
        return $this->inbound(
            'website', 'consultation:'.$booking->id, 'booking:'.$booking->id,
            'Consultation request '.$booking->reference.($booking->topic ? "\n\n".$booking->topic : ''),
            $booking->name, $booking->email, $booking->phone,
        );
    }
}
