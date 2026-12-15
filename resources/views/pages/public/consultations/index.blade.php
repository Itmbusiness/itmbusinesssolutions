<x-layouts::public :title="$page?->seo_title ?? __('Business consultancy sessions in Zimbabwe')"
    :meta-description="$page?->meta_description ?? __('Compare ITM consultancy session prices and book a time for advice on business setup, compliance or planning.')"
    :indexable="$indexable">
    <x-public.page-header image="quotation" :heading="$page?->title ?? __('Book a business consultation')" lead="Choose a session for your business question. Times are shown in Zimbabwe time." />
    <div class="page-shell-wide section-tight">
        @if (session('status'))
            <x-ui.alert class="mb-6" variant="info" :title="session('status')" />
        @endif
        <div class="grid gap-4 md:grid-cols-3">
            @forelse ($services as $service)
                <x-ui.card>
                    <h2 class="text-h3 font-semibold">{{ $service->name }}</h2>
                    <p class="card-meta mt-1">{{ $service->duration_minutes }} minutes</p>
                    <p class="mt-4 text-h3 font-semibold text-ink">{{ $service->price_cents > 0 ? \App\Models\Package::formatUsd($service->price_cents) : 'Free' }}</p>
                    <p class="card-body mt-2">{{ $service->description }}</p>
                    <h3 class="mt-5 font-semibold">Available times</h3>
                    <ul class="mt-2 grid gap-2">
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
                </x-ui.card>
            @empty
                <p class="text-muted">Consultation sessions are currently unavailable.</p>
            @endforelse
        </div>
        <p class="mt-6">Need a different time? <a href="{{ route('page', 'contact') }}">Contact ITM</a>.</p>
    </div>
</x-layouts::public>
