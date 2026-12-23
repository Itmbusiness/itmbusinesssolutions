<x-layouts::public
    :title="$page?->seo_title ?? __('Business consultancy sessions in Zimbabwe')"
    :meta-description="$page?->meta_description ?? __('Compare ITM consultancy session prices and book a time for advice on business setup, compliance or planning.')"
    :indexable="$indexable"
>
    <x-public.page-header
        image="quotation"
        :eyebrow="__('Consultations')"
        :heading="$page?->title ?? __('Book a business consultation')"
        lead="Choose a session for your business question. Times are shown in Zimbabwe time."
    />

    <div class="page-shell-wide section-tight">
        @if (session('status'))
            <x-ui.alert class="mb-6" variant="info" :title="session('status')" />
        @endif

        <form method="GET" action="{{ route('consultations.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
            <input type="hidden" name="month" value="{{ $calendarMonth->format('Y-m') }}">
            <x-ui.field label="Session type" for="calendar-service" class="min-w-60 flex-1 sm:flex-none">
                <x-ui.select id="calendar-service" name="service">
                    <option value="">{{ __('All consultation types') }}</option>
                    @foreach ($services as $service)
                        <option value="{{ $service->id }}" @selected($selectedService?->id === $service->id)>{{ $service->name }}</option>
                    @endforeach
                </x-ui.select>
            </x-ui.field>
            <x-ui.button variant="secondary" type="submit">{{ __('Show times') }}</x-ui.button>
        </form>
        <x-ui.consultation-calendar class="mb-7" :month="$calendarMonth" :weeks="$calendarWeeks" :slots="$calendarSlots" route-name="consultations.index" :query-params="$selectedService ? ['service' => $selectedService->id] : []" />

        <div class="grid gap-5 md:grid-cols-2">
            @forelse ($services as $service)
                <article class="itm-consultation-card flex flex-col justify-between rounded-[18px] border border-[#cde0de] bg-white p-6 shadow-2xs sm:p-7">
                    <div class="border-s-4 border-teal ps-4">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0">
                                <h2 class="text-h3 font-semibold tracking-tight text-navy">{{ $service->name }}</h2>
                                <p class="card-meta mt-1">{{ $service->duration_minutes }} minutes</p>
                            </div>
                            <p class="flex-none text-[1.6rem] leading-tight font-bold text-navy tabular-nums">
                                {{ $service->price_cents > 0 ? \App\Models\Package::formatUsd($service->price_cents) : 'Free' }}
                            </p>
                        </div>

                        <p class="card-body mt-4">{{ $service->description }}</p>
                    </div>

                    <div class="mt-6 border-t border-line-soft pt-5">
                        <h3 class="text-[11px] font-semibold uppercase tracking-widest text-teal">
                            {{ __('Available times') }}
                        </h3>
                        <ul class="mt-2.5 grid gap-2">
                            @forelse ($service->slots as $slot)
                                <li>
                                    <x-ui.button variant="secondary" :href="route('consultations.create', $slot)" class="btn-block">
                                        {{ $slot->startsInHarare()->format('D, j M · H:i') }} · {{ $slot->channel === 'online' ? 'Online' : 'At ITM’s office' }}
                                    </x-ui.button>
                                </li>
                            @empty
                                <li class="card-meta">No times are currently available.</li>
                            @endforelse
                        </ul>
                    </div>
                </article>
            @empty
                <div class="md:col-span-2">
                    <x-ui.empty-state :title="__('Consultation sessions are currently unavailable.')">
                        {{ __('Contact ITM Business Solutions to arrange a tailored time with a consultant.') }}
                    </x-ui.empty-state>
                </div>
            @endforelse
        </div>

        <p class="mt-6 text-meta text-muted">
            {{ __('Need a different time?') }}
            <a href="{{ route('page', 'contact') }}" class="font-semibold text-teal">{{ __('Contact ITM') }}</a>.
        </p>
    </div>
</x-layouts::public>
