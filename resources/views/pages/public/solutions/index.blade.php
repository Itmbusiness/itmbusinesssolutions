<x-layouts::public
    :title="__('Solutions by Business Type in Zimbabwe').' | '.config('app.name')"
    :meta-description="__('Tailored Zimbabwe company registration, PVO & Trust compliance, PRAZ tender readiness, ZIMRA tax clearance, licensing, and branding solutions for every stage of business.')"
    :canonical="route('solutions.index')"
    :schema="$schema"
>
    <x-public.page-header
        image="consultation"
        :eyebrow="__('Solutions by Business Type')"
        :heading="__('Tailored registration & compliance for every Zimbabwe organisation')"
        :lead="__('Choose the stage or sector that matches your organisation to see required statutory filings, interactive planning tools, and transparent written-quote options.')"
        :breadcrumbs="[
            __('Home') => route('home'),
            __('Solutions') => null,
        ]"
    />

    <section class="page-shell-wide section-tight">
        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($segments as $segment)
                <x-ui.card class="card-lift flex flex-col justify-between gap-4">
                    <div>
                        <p class="card-kicker text-teal">{{ __('Zimbabwe Business Segment') }}</p>
                        <h2 class="text-h3 mt-1.5 font-semibold tracking-tight text-navy">
                            <a href="{{ route('solutions.show', $segment) }}" class="no-underline hover:text-teal">
                                {{ $segment->name }}
                            </a>
                        </h2>
                        <p class="card-body mt-2.5">{{ $segment->offer_pitch }}</p>

                        @if (! empty($segment->targeting_criteria))
                            <ul class="mt-4 space-y-1.5 text-meta text-muted">
                                @foreach (array_slice($segment->targeting_criteria, 0, 3) as $item)
                                    <li class="flex items-start gap-2">
                                        <x-ui.icon name="check-circle" weight="fill" size="15px" class="mt-0.5 flex-none text-teal" />
                                        <span>{{ $item }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="border-t border-line-soft pt-3.5">
                        <a href="{{ route('solutions.show', $segment) }}" class="inline-flex items-center gap-1.5 text-meta font-semibold text-teal hover:underline">
                            {{ __('Explore :name solution', ['name' => $segment->name]) }}
                            <x-ui.icon name="arrow-right" size="15px" />
                        </a>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    </section>

    <x-public.cta />
</x-layouts::public>
