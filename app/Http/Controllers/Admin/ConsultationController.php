<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ConsultationStatus;
use App\Http\Controllers\Controller;
use App\Mail\ConsultationUpdate;
use App\Models\ConsultationBooking;
use App\Models\ConsultationService;
use App\Models\ConsultationSlot;
use App\Support\ConsultationCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ConsultationController extends Controller
{
    public function index(Request $request): View
    {
        $monthInput = $request->query('month');
        $month = ConsultationCalendar::month(is_string($monthInput) ? $monthInput : null, 12);
        $bookingId = $request->query('booking');
        [$from, $until] = ConsultationCalendar::utcBounds($month);

        return view('pages.admin.consultations', [
            'calendarMonth' => $month,
            'calendarWeeks' => ConsultationCalendar::weeks($month),
            'calendarSlots' => ConsultationSlot::with('service')->where('starts_at', '>=', $from)
                ->where('starts_at', '<', $until)->orderBy('starts_at')->get()
                ->groupBy(fn (ConsultationSlot $slot) => $slot->startsInHarare()->toDateString()),
            'services' => ConsultationService::orderBy('duration_minutes')->get(),
            'slots' => ConsultationSlot::with('service')->where('starts_at', '>', now())->orderBy('starts_at')->paginate(15, pageName: 'slots'),
            'bookings' => ConsultationBooking::with('slot')
                ->when(is_string($bookingId) && ctype_digit($bookingId),
                    fn ($query) => $query->whereKey((int) $bookingId))
                ->when($request->query('booking_status') === ConsultationStatus::Requested->value,
                    fn ($query) => $query->where('status', ConsultationStatus::Requested->value))
                ->latest('id')->paginate(20, pageName: 'bookings')->withQueryString(),
        ]);
    }

    public function saveService(Request $request, ?ConsultationService $service = null): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:500'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:60'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999'],
            'is_published' => ['required', 'boolean'],
        ]);
        $data['price_cents'] = (int) round((float) $data['price'] * 100);
        unset($data['price']);

        ($service ?? new ConsultationService)->fill($data)->save();

        return back()->with('status', __('Consultation offer saved.'));
    }

    public function storeSlot(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'consultation_service_id' => ['required', 'integer', Rule::exists('consultation_services', 'id')->where('is_published', true)],
            'local_start' => ['required', 'date_format:Y-m-d\TH:i'],
            'channel' => ['required', Rule::in(['online', 'office'])],
        ]);

        $start = Carbon::createFromFormat('!Y-m-d\TH:i', $data['local_start'], ConsultationSlot::TIMEZONE)->utc();
        if ($start->isPast() || $start->minute !== 0) {
            throw ValidationException::withMessages(['local_start' => __('Use a future start time on the hour in Zimbabwe time.')]);
        }

        // One ITM calendar. Starting on the hour keeps offers up to 60 minutes from overlapping.
        $slot = ConsultationSlot::createOrFirst(['starts_at' => $start], [
            'consultation_service_id' => $data['consultation_service_id'],
            'channel' => $data['channel'],
            'status' => 'available',
        ]);

        if (! $slot->wasRecentlyCreated) {
            throw ValidationException::withMessages(['local_start' => __('There is already a consultation slot at this time.')]);
        }

        return back()->with('status', __('Consultation time published.'));
    }

    public function updateSlot(ConsultationSlot $slot): RedirectResponse
    {
        $next = $slot->status === 'available' ? 'closed' : 'available';
        if (! ConsultationSlot::whereKey($slot->id)->where('starts_at', '>', now())
            ->whereIn('status', ['available', 'closed'])->where('status', $slot->status)->update(['status' => $next])) {
            throw ValidationException::withMessages(['slot' => __('A reserved or past time cannot be changed here.')]);
        }

        return back()->with('status', __('Availability updated.'));
    }

    public function updateBooking(Request $request, ConsultationBooking $booking): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ConsultationStatus::class)->except(ConsultationStatus::Requested)],
            'joining_details' => ['nullable', 'required_if:status,confirmed', 'string', 'max:500'],
        ]);
        $status = ConsultationStatus::from($data['status']);

        DB::transaction(function () use ($data, $booking, $status): void {
            $record = ConsultationBooking::with('slot')->lockForUpdate()->findOrFail($booking->id);
            if (! in_array($status, $record->availableTransitions(), true)) {
                throw ValidationException::withMessages(['status' => __('This status is no longer available for the booking.')]);
            }

            if (! ConsultationBooking::whereKey($record->id)->where('status', $record->status->value)->update([
                'status' => $status->value,
                'joining_details' => $status === ConsultationStatus::Confirmed ? $data['joining_details'] : $record->joining_details,
            ])) {
                throw ValidationException::withMessages(['status' => __('This booking changed. Refresh the page and try again.')]);
            }

            if ($status === ConsultationStatus::Cancelled) {
                ConsultationSlot::whereKey($record->slot->id)->where('status', 'reserved')
                    ->update(['status' => $record->slot->starts_at->isFuture() ? 'available' : 'closed']);
            }
        }, 3);

        Mail::to($booking->email)->queue(new ConsultationUpdate($booking->refresh(), $status));

        return back()->with('status', __('Booking updated.'));
    }
}
