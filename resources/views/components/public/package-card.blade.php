@props(['package'])

<x-ui.card class="flex flex-col">
    <h3 class="text-h3 font-semibold tracking-tight">{{ $package->name }}</h3>
    <p class="card-body mt-2">{{ $package->summary }}</p>

    <x-public.package-pricing :package="$package" />

    @if (filled($package->includes))
        <ul class="mt-4 flex flex-col gap-2">
            @foreach ($package->includes as $item)
                <li class="flex gap-2.5 text-meta text-ink">
                    <x-ui.icon name="check" size="15px" class="mt-0.5 flex-none text-teal" />
                    <span>{{ $item }}</span>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="mt-auto pt-5">
        <x-ui.button :variant="$package->slug === \App\Models\Package::FLAGSHIP_SLUG ? 'primary' : 'secondary'"
            :href="route('quote.create', ['package' => $package->slug])"
            :aria-label="__('Request a quotation for :package', ['package' => $package->name])"
            class="btn-block">
            {{ __('Request a Package Quotation') }}
        </x-ui.button>
    </div>
</x-ui.card>
