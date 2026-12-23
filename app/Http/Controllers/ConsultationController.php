<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationStatus;
use App\Mail\ConsultationUpdate;
use App\Models\ConsultationBooking;
use App\Models\ConsultationService;
use App\Models\ConsultationSlot;
use App\Models\Page;
use App\Models\Setting;
use App\Support\ConsultationCalendar;
use App\Support\Inbox\IngestMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ConsultationController extends Controller
{
    public function index(Request $request): View
    {
        $page = Page::where('slug', 'consultations')->first();
        $monthInput = $request->query('month');
        $month = ConsultationCalendar::month(is_string($monthInput) ? $monthInput : null);
        [$from, $until] = ConsultationCalendar::utcBounds($month);
        $services = ConsultationService::where('is_published', true)
            ->with(['slots' => fn ($slots) => $slots->available()->orderBy('starts_at')->limit(8)])
            ->orderBy('duration_minutes')->get();
        $selectedService = $services->firstWhere('id', $request->integer('service'));
        $calendarSlots = ConsultationSlot::available()->with('service')
            ->where('starts_at', '>=', $from)->where('starts_at', '<', $until)
            ->when($selectedService, fn ($query) => $query->where('consultation_service_id', $selectedService->id))
            ->orderBy('starts_at')->get();

        return view('pages.public.consultations.index', [
            'page' => $page?->is_published ? $page : null,
            'indexable' => $page === null || ($page->is_published && $page->is_indexable),
            'calendarMonth' => $month,
            'calendarWeeks' => ConsultationCalendar::weeks($month),
            'calendarSlots' => $calendarSlots->groupBy(fn (ConsultationSlot $slot) => $slot->startsInHarare()->toDateString()),
            'selectedService' => $selectedService,
            'services' => $services,
        ]);
    }

    public function create(ConsultationSlot $slot): View|RedirectResponse
    {
        if (! ConsultationSlot::available()->whereKey($slot->id)->exists()) {
            return to_route('consultations.index')->with('status', __('That time is unavailable. Please choose another session.'));
        }

        return view('pages.public.consultations.create', ['slot' => $slot->load('service')]);
    }

    public function store(Request $request, ConsultationSlot $slot, IngestMessage $inbox): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'topic' => ['nullable', 'string', 'max:800'],
            'service_version' => ['required', 'string', 'size:64'],
            'consent' => ['accepted'],
            'website' => ['prohibited'],
        ]);

        $booking = DB::transaction(function () use ($request, $slot, $data): ConsultationBooking {
            $service = ConsultationService::whereKey($slot->consultation_service_id)->lockForUpdate()->firstOrFail();
            if (! hash_equals($service->snapshotKey(), $data['service_version'])) {
                throw ValidationException::withMessages(['slot' => __('This session has changed. Review the updated offer before booking.')]);
            }

            if (! ConsultationSlot::available()->whereKey($slot->id)->update(['status' => 'reserved'])) {
                throw ValidationException::withMessages(['slot' => __('That time has just become unavailable. Please choose another session.')]);
            }

            return ConsultationBooking::create([
                'consultation_slot_id' => $slot->id,
                'user_id' => $request->user()?->isClient() ? $request->user()->id : null,
                'reference' => 'CONS-'.Str::upper((string) Str::ulid()),
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'topic' => $data['topic'] ?? null,
                'service_snapshot' => $service->snapshot(),
                'status' => ConsultationStatus::Requested,
                'consent_at' => now(),
            ]);
        }, 3);

        $inbox->websiteBooking($booking);

        Mail::to($booking->email)->queue(new ConsultationUpdate($booking, ConsultationStatus::Requested));
        if ($officeEmail = Setting::get('contact.email')) {
            Mail::to($officeEmail)->queue(new ConsultationUpdate($booking, ConsultationStatus::Requested, staff: true));
        }

        return to_route('consultations.index')->with('status', __('Request :reference received. ITM will confirm your session.', ['reference' => $booking->reference]));
    }
}
