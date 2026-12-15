<?php

namespace App\Support\Inbox;

use App\Models\ConsultationBooking;
use App\Models\InboxConversation;
use App\Models\InboxMessage;
use App\Models\Lead;
use Illuminate\Support\Facades\DB;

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
