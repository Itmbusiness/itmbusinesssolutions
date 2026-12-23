<?php

namespace Tests\Feature;

use App\Enums\ConsultationStatus;
use App\Enums\UserRole;
use App\Mail\ConsultationUpdate;
use App\Models\ConsultationBooking;
use App\Models\ConsultationService;
use App\Models\ConsultationSlot;
use App\Models\InboxConversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ConsultationBookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(today('UTC')->setDate(2027, 3, 3)->addHours(9));
    }

    public function test_a_published_time_can_only_be_held_by_one_booking_and_admin_can_manage_it(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $client = User::factory()->create();
        $service = ConsultationService::where('price_cents', 3500)->sole();
        $slotPayload = ['consultation_service_id' => $service->id, 'local_start' => '2027-03-05T11:00', 'channel' => 'online'];

        $this->actingAs($admin)->get(route('admin.consultations.index'))->assertOk()->assertSee('Business consultation');
        $this->post(route('admin.consultations.slots.store'), $slotPayload)->assertSessionHasNoErrors();
        $this->post(route('admin.consultations.slots.store'), $slotPayload)->assertSessionHasErrors('local_start');
        $slot = ConsultationSlot::sole();
        $this->assertSame('09:00', $slot->starts_at->format('H:i'));

        $this->actingAs($client)->get(route('consultations.index'))->assertOk()->assertSee('US$35')->assertSee('11:00');
        $this->get(route('consultations.create', $slot))->assertOk()->assertSee($service->snapshotKey());
        $payload = [
            'name' => 'Patience',
            'email' => $client->email,
            'service_version' => $service->snapshotKey(),
            'consent' => '1',
        ];
        $this->post(route('consultations.store', $slot), $payload)->assertRedirect(route('consultations.index'));
        $booking = ConsultationBooking::sole();
        $this->assertSame(ConsultationStatus::Requested, $booking->status);
        $this->assertStringContainsString($booking->reference, InboxConversation::sole()->messages()->sole()->body);
        $this->post(route('consultations.store', $slot), $payload)->assertSessionHasErrors('slot');
        $this->get(route('dashboard'))->assertOk()->assertSee($booking->reference);
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()->assertDontSee($booking->reference);

        $this->actingAs($admin)->patch(route('admin.consultations.bookings.update', $booking), [
            'status' => 'confirmed', 'joining_details' => 'ITM will send the meeting invitation.',
        ])->assertSessionHasNoErrors();
        $this->assertSame(ConsultationStatus::Confirmed, $booking->refresh()->status);
        $this->patch(route('admin.consultations.bookings.update', $booking), ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame('available', $slot->refresh()->status);
        Mail::assertQueued(ConsultationUpdate::class, 3);
    }

    public function test_staff_can_edit_offers_and_the_booking_cannot_use_an_old_price(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $service = ConsultationService::where('price_cents', 7000)->sole();
        $oldVersion = $service->snapshotKey();
        $slot = ConsultationSlot::create([
            'consultation_service_id' => $service->id,
            'starts_at' => '2027-03-05 09:00:00',
            'channel' => 'office',
        ]);

        $this->actingAs($admin)->put(route('admin.consultations.services.update', $service), [
            'name' => $service->name, 'description' => $service->description, 'duration_minutes' => 60,
            'price' => '75.50', 'is_published' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame(7550, $service->refresh()->price_cents);
        $this->post(route('consultations.store', $slot), [
            'name' => 'Client', 'email' => 'client@example.test', 'service_version' => $oldVersion, 'consent' => '1',
        ])->assertSessionHasErrors('slot');
        $this->assertDatabaseCount('consultation_bookings', 0);
    }

    public function test_one_busy_service_does_not_hide_open_times_for_another(): void
    {
        $busy = ConsultationService::where('price_cents', 0)->sole();
        $other = ConsultationService::where('price_cents', 7000)->sole();
        for ($hour = 1; $hour <= 61; $hour++) {
            ConsultationSlot::create([
                'consultation_service_id' => $busy->id,
                'starts_at' => now()->addHours($hour),
                'channel' => 'office',
            ]);
        }
        $later = ConsultationSlot::create([
            'consultation_service_id' => $other->id,
            'starts_at' => now()->addHours(62),
            'channel' => 'online',
        ]);
        $response = $this->get(route('consultations.index'))->assertOk()
            ->assertSee(route('consultations.create', $later));

        $visible = $response->viewData('services')->keyBy('id');
        $this->assertCount(8, $visible[$busy->id]->slots);
        $this->assertCount(1, $visible[$other->id]->slots);
    }

    public function test_public_and_staff_calendars_show_the_selected_month_in_zimbabwe_time(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $service = ConsultationService::where('price_cents', 3500)->sole();
        $slot = ConsultationSlot::create([
            'consultation_service_id' => $service->id,
            'starts_at' => '2027-04-01 22:00:00', // 2 April in Zimbabwe.
            'channel' => 'online',
        ]);
        $otherService = ConsultationService::where('price_cents', 7000)->sole();
        ConsultationSlot::create([
            'consultation_service_id' => $otherService->id,
            'starts_at' => '2027-04-02 09:00:00',
            'channel' => 'office',
        ]);

        $this->get(route('consultations.index', ['month' => '2027-04']))
            ->assertOk()->assertSee('April 2027')->assertSee('day-2027-04-02')
            ->assertSee(route('consultations.create', $slot));
        $this->get(route('consultations.index', ['month' => '2027-13']))
            ->assertOk()->assertSee('March 2027');
        $this->get(route('consultations.index', ['month' => ['2027-04']]))
            ->assertOk()->assertSee('March 2027');
        $filtered = $this->get(route('consultations.index', ['month' => '2027-04', 'service' => $service->id]))
            ->assertOk()->assertSee('service='.$service->id);
        $this->assertCount(1, $filtered->viewData('calendarSlots')->get('2027-04-02'));
        $this->actingAs($admin)->get(route('admin.consultations.index', ['month' => '2027-04']))
            ->assertOk()->assertSee('day-2027-04-02')->assertSee('Business consultation');
    }
}
