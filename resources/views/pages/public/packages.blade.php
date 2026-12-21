<x-layouts::public
    :title="$page?->seo_title ?? __('Company registration and compliance prices in Zimbabwe')"
    :meta-description="$page?->meta_description ?? __('Compare Pvt Ltd incorporation, first-year bookkeeping and compliance, and annual renewal prices from ITM Business Solutions.')"
    :indexable="$indexable"
>
    <x-public.page-header
        image="registration"
        :eyebrow="__('Packages')"
        :heading="$page?->title ?? __('Practical packages built around your goal')"
        :lead="__('Packages reduce duplicate requirements while keeping every professional, statutory and optional charge visible.')"
    />

    <div class="page-shell-wide section-tight">
        @php [$priced, $assessed] = $packages->partition(fn ($package) => filled($package->pricing_lines)); @endphp

        @if ($priced->isNotEmpty())
            <section aria-labelledby="compare-prices">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 id="compare-prices" class="text-h2 font-semibold">{{ __('Choose the support your business needs') }}</h2>
                        <p class="card-body mt-2 max-w-[70ch]">{{ __('Start with the complete launch and compliance package, or choose registration or annual support separately. Each price shows its billing period and scope.') }}</p>
                    </div>
                    <x-ui.button variant="secondary" icon="calendar-check" :href="route('consultations.index')" data-analytics-event="consultation_cta_click" data-analytics-label="packages-compare">
                        {{ __('Book a consultation') }}
                    </x-ui.button>
                </div>
                <div @class(['mt-5 grid gap-4 md:grid-cols-2', 'xl:grid-cols-3' => $priced->count() !== 4])>
                    @foreach ($priced as $package)
                        <x-public.package-card :package="$package" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($walkthrough)
            <x-ui.card class="mt-8">
                <p class="card-kicker">{{ __('Illustrative walkthrough') }}</p>
                <h2 class="card-title mt-2">{{ $walkthrough->title }}</h2>
                <p class="card-body mt-2">{{ $walkthrough->excerpt }}</p>
                <x-ui.button class="mt-4" variant="secondary" :href="route('articles.show', $walkthrough)">
                    {{ __('Read the first-year example') }}
                </x-ui.button>
            </x-ui.card>
        @endif

        @if ($assessed->isNotEmpty())
            <section class="mt-10" aria-labelledby="assessed-packages">
                <h2 id="assessed-packages" class="text-h3 font-semibold">{{ __('Packages quoted after assessment') }}</h2>
                <div class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($assessed as $package)
                        <x-public.package-card :package="$package" />
                    @endforeach
                </div>
            </section>
        @endif

        <x-ui.card class="mt-10">
            <h2 class="text-h3 font-semibold tracking-tight">{{ __('Your quotation will show') }}</h2>
            <ul class="mt-4 grid gap-2.5 sm:grid-cols-2">
                @foreach ([
                    __('Professional service fees'),
                    __('Statutory or authority charges'),
                    __('Optional third-party costs'),
                    __('Assumptions and exclusions'),
                    __('Payment schedule'),
                    __('Quote validity and estimated processing range'),
                ] as $item)
                    <li class="flex gap-2.5 text-ink">
                        <x-ui.icon name="check-circle" weight="fill" size="17px" class="mt-0.5 flex-none text-teal" />
                        <span>{{ $item }}</span>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>

        <x-public.payment-methods variant="card" class="mt-6" />
    </div>

    <div class="page-shell-wide pb-8">
        <p class="text-muted">Need advice before choosing? <a href="{{ route('consultations.index') }}">Compare consultation sessions and book a time.</a></p>
    </div>
    <x-public.cta />
</x-layouts::public>
