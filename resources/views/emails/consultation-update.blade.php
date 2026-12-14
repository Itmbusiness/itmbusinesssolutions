<x-mail::message>
# {{ $booking->service_snapshot['name'] }}

Booking {{ $booking->reference }} is {{ $eventStatus->value }}.

{{ $booking->slot->startsInHarare()->format('D, j M Y, H:i') }} Zimbabwe time · {{ $booking->service_snapshot['duration_minutes'] }} minutes.

@if ($staff)
Open the booking dashboard to review and confirm the request.
@elseif ($eventStatus === \App\Enums\ConsultationStatus::Requested)
ITM will confirm the session and any payment arrangements before you attend.
@elseif ($eventStatus === \App\Enums\ConsultationStatus::Confirmed && $booking->status === $eventStatus && $booking->joining_details)
{{ $booking->joining_details }}
@endif

<x-mail::button :url="$staff ? route('admin.consultations.index') : route('page', 'contact')">
{{ $staff ? 'View bookings' : 'Contact ITM' }}
</x-mail::button>
</x-mail::message>
