<x-layouts::public
    :title="($segment->public_headline ?: $segment->name).' | '.config('app.name')"
    :meta-description="$segment->public_lead ?: $segment->offer_pitch"
    :canonical="route('solutions.show', $segment)"
    :schema="$schema"
>
    <x-public.page-header
        image="registration"
        :eyebrow="__('Solutions · :segment', ['segment' => $segment->name])"
        :heading="$segment->public_headline ?: $segment->name"
        :lead="$segment->public_lead ?: $segment->offer_pitch"
        :breadcrumbs="[
            __('Home') => route('home'),
            __('Solutions') => route('solutions.index'),
            $segment->name => null,
        ]"
    >
        <div class="mt-7 flex flex-wrap gap-3">
            <x-ui.button href="{{ route('quote.create', ['segment' => $segment->slug]) }}" icon-trailing="arrow-right">
                {{ $segment->public_cta_label ?: __('Request a Written Quotation') }}
            </x-ui.button>
            <x-ui.button variant="secondary" href="{{ route('consultations.index') }}" class="border-white/40! bg-white/10! text-white! hover:bg-white/20!">
                {{ __('Book a Consultation') }}
            </x-ui.button>
            @if ($whatsappUrl)
                <x-ui.button variant="whatsapp" href="{{ $whatsappUrl }}" target="_blank" rel="noopener" data-analytics-event="whatsapp_cta_click" data-analytics-label="solution-{{ $segment->slug }}" class="border-white/40! bg-white/10! text-white! hover:bg-white/20!">
                    <x-ui.icon name="whatsapp-logo" weight="fill" size="18px" />
                    {{ __('Chat on WhatsApp') }}
                </x-ui.button>
            @endif
        </div>
    </x-public.page-header>

    <div class="page-shell-wide section-tight">
        {{-- AEO Answer-First Summary --}}
        @if ($segment->public_quick_answer)
            <section class="card mb-10 border-s-4 border-s-teal" aria-labelledby="segment-quick-answer">
                <h2 id="segment-quick-answer" class="text-meta font-semibold uppercase tracking-widest text-teal">
                    {{ __('How ITM supports :segment', ['segment' => $segment->name]) }}
                </h2>
                <p class="mt-3 max-w-[82ch] text-ink leading-relaxed">{{ $segment->public_quick_answer }}</p>
            </section>
        @endif

        {{-- Challenge vs ITM Solution --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card>
                <p class="card-kicker text-muted">{{ __('The compliance challenge') }}</p>
                <h2 class="text-h3 mt-1.5 font-semibold text-navy">{{ __('What slows :segment down', ['segment' => $segment->name]) }}</h2>
                <p class="card-body mt-3">{{ $segment->pain_point }}</p>
            </x-ui.card>

            <x-ui.card>
                <p class="card-kicker text-teal">{{ __('The ITM approach') }}</p>
                <h2 class="text-h3 mt-1.5 font-semibold text-navy">{{ __('Written separated-fee execution') }}</h2>
                <p class="card-body mt-3">{{ $segment->offer_pitch }}</p>

                @if (! empty($segment->targeting_criteria))
                    <ul class="mt-4 space-y-2 text-meta text-ink">
                        @foreach ($segment->targeting_criteria as $point)
                            <li class="flex items-start gap-2">
                                <x-ui.icon name="check-circle" weight="fill" size="16px" class="mt-0.5 flex-none text-teal" />
                                <span>{{ $point }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        </div>

        {{-- Matched Services --}}
        @if ($services->isNotEmpty())
            <section class="mt-12" aria-labelledby="matched-services-heading">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow-rule text-teal">{{ __('Recommended Services') }}</p>
                        <h2 id="matched-services-heading" class="text-h2 mt-2 font-semibold tracking-tight text-navy">
                            {{ __('Core filings for :segment', ['segment' => $segment->name]) }}
                        </h2>
                    </div>
                    <a href="{{ route('services.index') }}" class="inline-flex items-center gap-1.5 text-meta font-semibold text-teal hover:underline">
                        {{ __('Browse all services') }}
                        <x-ui.icon name="arrow-right" size="15px" />
                    </a>
                </div>

                <div class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                    @foreach ($services as $service)
                        <x-ui.card class="card-lift flex flex-col justify-between gap-4">
                            <div>
                                <h3 class="text-h3 font-semibold text-navy">
                                    <a href="{{ route('services.show', $service) }}" class="no-underline hover:text-teal">
                                        {{ $service->name }}
                                    </a>
                                </h3>
                                <p class="card-body mt-2 text-meta">{{ $service->summary }}</p>
                            </div>
                            <div class="flex items-center justify-between gap-2 border-t border-line-soft pt-3">
                                <span class="text-meta font-semibold text-teal">
                                    {{ $service->formattedPrice() ?: __('Quoted in writing') }}
                                </span>
                                <a href="{{ route('services.show', $service) }}" class="text-xs font-semibold text-navy hover:text-teal">
                                    {{ __('Details') }} &rarr;
                                </a>
                            </div>
                        </x-ui.card>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Interactive Planning Tools --}}
        @if (! empty($featuredTools))
            <section class="mt-12" aria-labelledby="segment-tools-heading">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow-rule text-teal">{{ __('Free Planning Tools') }}</p>
                        <h2 id="segment-tools-heading" class="text-h2 mt-2 font-semibold tracking-tight text-navy">
                            {{ __('Estimate fees and check readiness before you apply') }}
                        </h2>
                    </div>
                    <a href="{{ route('tools.index') }}" class="inline-flex items-center gap-1.5 text-meta font-semibold text-teal hover:underline">
                        {{ __('All 10 interactive tools') }}
                        <x-ui.icon name="arrow-right" size="15px" />
                    </a>
                </div>

                <div class="mt-6 grid gap-5 md:grid-cols-3">
                    @foreach ($featuredTools as $tool)
                        <x-ui.card class="card-lift flex flex-col justify-between gap-3">
                            <div>
                                <p class="card-kicker text-teal">{{ $tool['category'] }}</p>
                                <h3 class="text-h3 mt-1 font-semibold text-navy">{{ $tool['name'] }}</h3>
                                <p class="card-body mt-2 text-meta">{{ $tool['lead'] }}</p>
                            </div>
                            <a href="{{ route('tools.show', $tool['slug']) }}" class="inline-flex items-center gap-1.5 text-meta font-semibold text-teal hover:underline">
                                {{ __('Open tool') }}
                                <x-ui.icon name="arrow-right" size="15px" />
                            </a>
                        </x-ui.card>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Other Segments --}}
        @if ($otherSegments->isNotEmpty())
            <section class="mt-12 border-t border-line pt-8" aria-labelledby="other-segments-heading">
                <h2 id="other-segments-heading" class="text-h3 font-semibold text-navy">{{ __('Other business solutions') }}</h2>
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($otherSegments as $other)
                        <a href="{{ route('solutions.show', $other) }}" class="rounded-full border border-line bg-white px-4 py-2 text-meta font-medium text-navy no-underline transition-colors hover:border-teal hover:text-teal dark:bg-white/6 dark:text-white">
                            {{ $other->name }}
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <x-public.cta />
</x-layouts::public>
