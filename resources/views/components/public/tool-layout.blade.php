@props([
    'tool',
    'relatedServices' => collect(),
    'siblingTools' => collect(),
    'schema' => null,
])

<x-layouts::public
    :title="$tool['seo_title'] ?? $tool['name']"
    :meta-description="$tool['meta_description'] ?? $tool['lead']"
    :canonical="route('tools.show', $tool['slug'])"
    :indexable="$tool['is_indexable'] ?? true"
    :schema="$schema"
>
    <x-public.page-header
        :image="$tool['image'] ?? 'registration'"
        :eyebrow="$tool['eyebrow'] ?? __('Interactive Tool')"
        :heading="$tool['name']"
        :lead="$tool['lead']"
        :breadcrumbs="[
            __('Tools') => route('tools.index'),
            $tool['short_name'] ?? $tool['name'] => null,
        ]"
    />

    <div class="page-shell-wide section-tight">
        {{-- Answer-First summary (AEO) --}}
        <section class="card mb-8 border-s-4 border-s-teal" aria-labelledby="how-this-tool-works">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="how-this-tool-works" class="text-meta font-semibold uppercase tracking-[0.12em] text-teal">
                    {{ __('How this tool works') }}
                </h2>
                @if (! empty($tool['last_updated']))
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-line bg-page px-3 py-0.5 text-[12px] font-medium text-muted">
                        <x-ui.icon name="clock-counter-clockwise" size="13px" />
                        {{ __('Updated :date', ['date' => $tool['last_updated']]) }}
                    </span>
                @endif
            </div>
            <p class="mt-3 max-w-[82ch] text-ink leading-relaxed">{{ $tool['quick_answer'] }}</p>
        </section>

        {{-- Interactive tool workspace --}}
        <div>
            {{ $slot }}
        </div>

        {{-- Indicative disclaimer --}}
        @if (! empty($tool['disclaimer']))
            <x-ui.alert variant="info" :title="__('Indicative guidance & written quotation')" class="mt-8">
                {{ $tool['disclaimer'] }}
            </x-ui.alert>
        @endif

        {{-- FAQs (matching FAQPage JSON-LD) --}}
        @if (! empty($tool['faqs']))
            <section class="mt-12" aria-labelledby="tool-faqs-heading">
                <h2 id="tool-faqs-heading" class="text-h2 font-semibold tracking-tight">{{ __('Frequently asked questions') }}</h2>
                <div class="mt-5 flex flex-col gap-2.5">
                    @foreach ($tool['faqs'] as $faq)
                        <details class="card group">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-navy">
                                {{ $faq['question'] }}
                                <x-ui.icon name="plus" size="16px" class="flex-none text-teal transition-transform group-open:rotate-45" />
                            </summary>
                            <p class="card-body mt-3">{{ $faq['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Related services & other tools --}}
        @if ($relatedServices->isNotEmpty() || $siblingTools->isNotEmpty())
            <div class="mt-12 grid gap-6 lg:grid-cols-2">
                @if ($relatedServices->isNotEmpty())
                    <x-ui.card>
                        <p class="card-kicker text-teal">{{ __('Related services') }}</p>
                        <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Let ITM handle the filing') }}</h2>
                        <ul class="mt-4 flex flex-col gap-3">
                            @foreach ($relatedServices as $service)
                                <li class="flex flex-wrap items-center justify-between gap-2 border-b border-line-soft pb-3 last:border-b-0 last:pb-0">
                                    <a href="{{ route('services.show', $service) }}" class="font-medium text-navy hover:text-teal">
                                        {{ $service->name }}
                                    </a>
                                    @if ($service->formattedPrice())
                                        <span class="text-meta font-semibold text-teal">{{ $service->formattedPrice() }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                @endif

                @if ($siblingTools->isNotEmpty())
                    <x-ui.card>
                        <p class="card-kicker text-teal">{{ __('More interactive tools') }}</p>
                        <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Continue planning your setup') }}</h2>
                        <ul class="mt-4 flex flex-col gap-3">
                            @foreach ($siblingTools as $sibling)
                                <li class="border-b border-line-soft pb-3 last:border-b-0 last:pb-0">
                                    <a href="{{ route('tools.show', $sibling['slug']) }}" class="flex items-center justify-between gap-3 font-medium text-navy hover:text-teal">
                                        <span>{{ $sibling['name'] }}</span>
                                        <x-ui.icon name="arrow-right" size="15px" class="flex-none text-teal" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                @endif
            </div>
        @endif
    </div>

    <x-public.cta />
</x-layouts::public>
