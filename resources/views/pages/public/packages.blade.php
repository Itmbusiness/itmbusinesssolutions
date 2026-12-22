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
        compact
    />

    <div class="page-shell-wide section-tight">
        @php
            [$priced, $assessed] = $packages->partition(fn ($package) => filled($package->pricing_lines));
            $flagship = $priced->first(fn ($package) => $package->slug === \App\Models\Package::FLAGSHIP_SLUG);
            $alternatives = $priced->reject(fn ($package) => $package->slug === \App\Models\Package::FLAGSHIP_SLUG);
            $comparisonLabels = $priced->flatMap(fn ($package) => $package->pricing_lines ?? [])
                ->pluck('label')->map(fn ($label) => trim((string) $label))->filter()
                ->unique(fn ($label) => mb_strtolower($label))->values();
        @endphp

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
                <p class="mt-4 text-meta text-muted">{{ __('Prices show the listed ITM Business Solutions work. Any applicable authority charges, taxes payable, third-party costs and work outside the stated scope are confirmed in your written quotation before payment.') }}</p>

                @if ($flagship)
                    <div class="mt-7">
                        <x-public.package-spotlight :package="$flagship" />
                    </div>
                @endif

                @if ($alternatives->isNotEmpty())
                    <div class="mt-10 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="card-kicker">{{ __('Other ways to start') }}</p>
                            <h3 class="mt-2 text-h3 font-semibold">{{ __('Choose only the support you need') }}</h3>
                        </div>
                        <a href="#package-comparison" class="text-meta font-semibold text-teal">{{ __('Compare included work') }} &rarr;</a>
                    </div>
                    <div class="mt-5 grid items-stretch gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($alternatives as $package)
                        <x-public.package-card :package="$package" />
                    @endforeach
                    </div>
                @endif

                @if ($comparisonLabels->isNotEmpty() && $priced->count() > 1)
                    <section id="package-comparison" class="mt-12 scroll-mt-24" aria-labelledby="package-comparison-heading">
                        <div class="max-w-[70ch]">
                            <p class="card-kicker">{{ __('At a glance') }}</p>
                            <h3 id="package-comparison-heading" class="mt-2 text-h3 font-semibold">{{ __('Compare included work') }}</h3>
                            <p class="card-body mt-2">{{ __('Each mark reflects a published price line. Similar sounding services may have different scopes; open the price breakdown above for the exact description.') }}</p>
                        </div>
                        <div class="package-comparison-scroll mt-5" tabindex="0" role="region" aria-label="{{ __('Package comparison table') }}">
                            <table class="package-comparison-table">
                                <caption class="sr-only">{{ __('Included work by package and billing period') }}</caption>
                                <thead><tr>
                                    <th scope="col">{{ __('Included work') }}</th>
                                    @foreach ($priced as $package)
                                        <th scope="col"><a href="#package-{{ $package->slug }}">{{ $package->name }}</a></th>
                                    @endforeach
                                </tr></thead>
                                <tbody>
                                    @foreach ($comparisonLabels as $label)
                                        <tr>
                                            <th scope="row">{{ $label }}</th>
                                            @foreach ($priced as $package)
                                                @php $match = collect($package->pricing_lines)->first(fn ($line) => mb_strtolower(trim((string) $line['label'])) === mb_strtolower($label)); @endphp
                                                <td>
                                                    @if ($match)
                                                        <span class="package-comparison-included"><x-ui.icon name="check-circle" size="17px" /> {{ $match['billing'] === 'annual' ? __('Annual') : __('Once') }}</span>
                                                    @else
                                                        <span class="text-muted" aria-label="{{ __('Not included') }}">&mdash;</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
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

    <x-public.cta />
</x-layouts::public>
