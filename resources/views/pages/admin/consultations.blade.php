<x-layouts::admin title="Consultations">
    <x-admin.header title="Consultations">
        <x-ui.button variant="secondary" :href="route('consultations.index')">Public booking page</x-ui.button>
    </x-admin.header>

    @if (session('status'))
        <x-ui.alert class="mt-5" variant="success" :title="session('status')" />
    @endif
    @if ($errors->any())
        <x-ui.alert class="mt-5" variant="problem" title="Check the form">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <x-ui.consultation-calendar class="mt-6" :month="$calendarMonth" :weeks="$calendarWeeks" :slots="$calendarSlots" route-name="admin.consultations.index" :horizon="12" staff />

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section aria-label="Consultation offers">
            <h2 class="text-h3">Consultation offers</h2>
            @foreach ($services->concat([null]) as $service)
                @php $prefix = 'service-'.($service?->id ?? 'new'); @endphp
                <details class="card mt-3">
                    <summary class="cursor-pointer font-semibold">
                        {{ $service ? $service->name.' · '.\App\Models\Package::formatUsd($service->price_cents) : 'Add an offer' }}
                    </summary>
                    <form method="POST" action="{{ $service ? route('admin.consultations.services.update', $service) : route('admin.consultations.services.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                        @csrf
                        @if ($service)
                            @method('PUT')
                        @endif
                        <x-ui.field label="Session name" :for="$prefix.'-name'">
                            <x-ui.input :id="$prefix.'-name'" name="name" :value="$service?->name" required />
                        </x-ui.field>
                        <x-ui.field label="Description" :for="$prefix.'-description'">
                            <x-ui.textarea :id="$prefix.'-description'" name="description" maxlength="500" required>{{ $service?->description }}</x-ui.textarea>
                        </x-ui.field>
                        <x-ui.field label="Duration (minutes)" :for="$prefix.'-duration'">
                            <x-ui.input :id="$prefix.'-duration'" name="duration_minutes" type="number" min="5" max="60" :value="$service?->duration_minutes ?? 30" required />
                        </x-ui.field>
                        <x-ui.field label="Price (USD)" :for="$prefix.'-price'">
                            <x-ui.input :id="$prefix.'-price'" name="price" type="number" min="0" step="0.01" :value="number_format(($service?->price_cents ?? 0) / 100, 2, '.', '')" required />
                        </x-ui.field>
                        <x-ui.field label="Publication" :for="$prefix.'-published'">
                            <x-ui.select :id="$prefix.'-published'" name="is_published">
                                <option value="1" @selected($service?->is_published ?? true)>Published</option>
                                <option value="0" @selected($service && ! $service->is_published)>Unpublished</option>
                            </x-ui.select>
                        </x-ui.field>
                        <x-ui.button type="submit" class="self-end">Save offer</x-ui.button>
                    </form>
                </details>
            @endforeach
        </section>

        <section aria-label="Consultation availability">
            <h2 class="text-h3">Availability</h2>
            <x-ui.card class="mt-3">
                <form method="POST" action="{{ route('admin.consultations.slots.store') }}" class="flex flex-col gap-3">
                    @csrf
                    <x-ui.field label="Offer" for="consultation_service_id">
                        <x-ui.select id="consultation_service_id" name="consultation_service_id" required>
                            @foreach ($services->where('is_published', true) as $service)
                                <option value="{{ $service->id }}" @selected(old('consultation_service_id') == $service->id)>{{ $service->name }}</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>
                    <x-ui.field label="Start (Zimbabwe time)" for="local_start" hint="One session per hour. Start on the hour.">
                        <x-ui.input id="local_start" name="local_start" type="datetime-local" :value="old('local_start')" required />
                    </x-ui.field>
                    <x-ui.field label="Location" for="channel">
                        <x-ui.select id="channel" name="channel">
                            <option value="online">Online</option>
                            <option value="office">ITM office</option>
                        </x-ui.select>
                    </x-ui.field>
                    <x-ui.button type="submit" class="self-start">Publish time</x-ui.button>
                </form>
            </x-ui.card>
            @foreach ($slots as $slot)
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-b border-line-soft pb-3">
                    <div>
                        <p class="font-semibold">{{ $slot->startsInHarare()->format('D, j M Y, H:i') }}</p>
                        <p class="card-meta">{{ $slot->service->name }} · {{ ucfirst($slot->status) }}</p>
                    </div>
                    @unless ($slot->status === 'reserved')
                        <form method="POST" action="{{ route('admin.consultations.slots.update', $slot) }}">
                            @csrf
                            @method('PATCH')
                            <x-ui.button type="submit" variant="secondary">{{ $slot->status === 'available' ? 'Close time' : 'Reopen time' }}</x-ui.button>
                        </form>
                    @endunless
                </div>
            @endforeach
            <div class="mt-4">{{ $slots->links() }}</div>
        </section>
    </div>

    <section id="booking-requests" class="mt-8 scroll-mt-24" aria-label="Consultation bookings">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-h3">Booking requests</h2>
            <nav class="flex gap-2" aria-label="{{ __('Filter bookings') }}">
                <a class="calendar-month-link" href="{{ route('admin.consultations.index').'#booking-requests' }}">{{ __('All bookings') }}</a>
                <a class="calendar-month-link" href="{{ route('admin.consultations.index', ['booking_status' => 'requested']).'#booking-requests' }}">{{ __('Awaiting confirmation') }}</a>
            </nav>
        </div>
        @forelse ($bookings as $booking)
            <details id="booking-{{ $booking->id }}" class="card mt-3 scroll-mt-24">
                <summary class="cursor-pointer font-semibold">{{ $booking->name }} · {{ $booking->service_snapshot['name'] }} · {{ $booking->status->label() }}</summary>
                <p class="card-meta mt-2">{{ $booking->reference }} · {{ $booking->slot->startsInHarare()->format('j M Y, H:i') }} Zimbabwe time · {{ \App\Models\Package::formatUsd($booking->service_snapshot['price_cents']) }}</p>
                <p class="card-body mt-2">{{ $booking->email }} @if ($booking->phone) · {{ $booking->phone }} @endif</p>
                @if ($booking->topic)
                    <p class="card-body mt-2 whitespace-pre-line">{{ $booking->topic }}</p>
                @endif
                @if ($booking->joining_details)
                    <p class="card-body mt-2">{{ $booking->joining_details }}</p>
                @endif
                @if ($booking->availableTransitions() !== [])
                    <form method="POST" action="{{ route('admin.consultations.bookings.update', $booking) }}" class="mt-4 grid gap-3">
                        @csrf
                        @method('PATCH')
                        <x-ui.field label="Update status" :for="'booking-status-'.$booking->id">
                            <x-ui.select :id="'booking-status-'.$booking->id" name="status" required>
                                @foreach ($booking->availableTransitions() as $status)
                                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>
                        <x-ui.field label="Joining details" :for="'booking-details-'.$booking->id" hint="Required to confirm. Include the meeting link or office address.">
                            <x-ui.textarea :id="'booking-details-'.$booking->id" name="joining_details" maxlength="500">{{ $booking->joining_details }}</x-ui.textarea>
                        </x-ui.field>
                        <x-ui.button type="submit" class="self-start">Save and notify client</x-ui.button>
                    </form>
                @endif
            </details>
        @empty
            <p class="mt-3 text-muted">No bookings yet.</p>
        @endforelse
        <div class="mt-4">{{ $bookings->links() }}</div>
    </section>
</x-layouts::admin>
