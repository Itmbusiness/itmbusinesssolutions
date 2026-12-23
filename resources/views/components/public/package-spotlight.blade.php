@props(['package'])

<x-ui.card id="package-{{ $package->slug }}" class="package-card-spotlight">
    <div class="grid gap-8 lg:grid-cols-[minmax(0,1.1fr)_minmax(320px,0.9fr)] lg:items-start">
        <div>
            <p class="package-recommendation"><x-ui.icon name="star" weight="fill" size="15px" /> {{ __('Recommended for a new Pvt Ltd') }}</p>
            <h3 class="mt-5 text-h2 font-semibold tracking-tight text-white">{{ $package->name }}</h3>
            <p class="mt-3 max-w-[55ch] text-lead text-navy-100">{{ $package->summary }}</p>

            <p class="mt-7 text-meta font-semibold uppercase tracking-wider text-teal-300">{{ __('Included work') }}</p>
            <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach (array_slice($package->pricing_lines ?? [], 0, 6) as $line)
                    <li class="flex gap-2.5 text-meta text-navy-100">
                        <x-ui.icon name="check-circle" size="18px" class="mt-0.5 flex-none text-teal-300" />
                        <span>{{ $line['label'] }}</span>
                    </li>
                @endforeach
            </ul>

            <div class="mt-8 flex flex-wrap gap-3">
                <x-ui.button :href="route('quote.create', ['package' => $package->slug])" icon-trailing="arrow-right" data-analytics-event="package_cta_click" :data-analytics-label="$package->slug">
                    {{ __('Start with this package') }}
                </x-ui.button>
                <x-ui.button variant="secondary" icon="calendar-check" :href="route('consultations.index')" class="on-navy" data-analytics-event="consultation_cta_click" data-analytics-label="flagship-package">
                    {{ __('Book a consultation') }}
                </x-ui.button>
            </div>
        </div>

        <div class="package-spotlight-pricing">
            <p class="text-meta font-semibold uppercase tracking-wider text-teal-300">{{ __('Clear package pricing') }}</p>
            <x-public.package-pricing :package="$package" />
            @if (filled($package->includes))
                <details class="mt-5 border-t border-white/20 pt-4">
                    <summary class="cursor-pointer text-meta font-semibold text-teal-300">{{ __('Scope and conditions') }}</summary>
                    <ul class="mt-3 flex flex-col gap-2">
                        @foreach ($package->includes as $item)
                            <li class="text-meta text-navy-100">{{ $item }}</li>
                        @endforeach
                    </ul>
                </details>
            @endif
        </div>
    </div>
</x-ui.card>
