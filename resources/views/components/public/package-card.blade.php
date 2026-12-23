@props(['package'])

@php $featured = $package->slug === \App\Models\Package::FLAGSHIP_SLUG; @endphp

<x-ui.card id="package-{{ $package->slug }}" @class(['package-card-standard flex flex-col', 'package-card-featured' => $featured])>
    @if ($featured)
        <p class="package-recommendation mb-4"><x-ui.icon name="star" weight="fill" size="15px" /> {{ __('Recommended for a new Pvt Ltd') }}</p>
    @endif
    <p class="card-kicker">{{ filled($package->pricing_lines) ? ($package->hasAnnualPricing() ? __('Annual support') : __('One-time service')) : __('Quoted after assessment') }}</p>
    <h3 class="mt-2 text-h3 font-semibold tracking-tight">{{ $package->name }}</h3>
    <p class="card-body mt-2">{{ $package->summary }}</p>

    <div class="package-card-price-band mt-5">
        <x-public.package-pricing :package="$package" />
    </div>

    @if (filled($package->includes))
        <p class="mt-5 text-meta font-semibold">{{ __('Scope and conditions') }}</p>
        <ul class="mt-3 flex flex-col gap-2">
            @foreach ($package->includes as $item)
                <li class="flex gap-2.5 text-meta text-ink">
                    <x-ui.icon name="info" size="16px" class="mt-0.5 flex-none text-teal" />
                    <span>{{ $item }}</span>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="mt-auto pt-5">
        <x-ui.button :variant="$featured ? 'primary' : 'secondary'"
            :href="route('quote.create', ['package' => $package->slug])"
            :aria-label="__('Request a quotation for :package', ['package' => $package->name])"
            data-analytics-event="package_cta_click"
            :data-analytics-label="$package->slug"
            class="btn-block">
            {{ $featured ? __('Start with this package') : __('Request a Package Quotation') }}
        </x-ui.button>
    </div>
</x-ui.card>
