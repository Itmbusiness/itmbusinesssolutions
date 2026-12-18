@props([
    'service',
    'imageSubject' => null,
    'categoryLabel' => null,
    'summaryLimit' => null,
    'compactMobile' => false,
])

@php
    $subject = $imageSubject ?? $service->slug;
    $kicker = $categoryLabel ?? $service->category?->name;
    $icon = $service->category?->icon ?? 'file-text';
    $summary = $summaryLimit ? \Illuminate\Support\Str::limit((string) $service->summary, (int) $summaryLimit, '…', preserveWords: true) : $service->summary;
@endphp

<article {{ $attributes->class('itm-immersive-card itm-dark-surface group relative flex flex-col overflow-hidden rounded-[20px] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:shadow-xl'.($compactMobile ? ' itm-service-compact-mobile' : '')) }}>
    <div class="itm-service-image relative aspect-16/11 w-full overflow-hidden">
        <x-public.media
            :subject="$subject"
            class="size-full object-cover transition-transform duration-500 group-hover:scale-105"
        />
        <div aria-hidden="true" class="itm-service-photo-scrim pointer-events-none absolute inset-0"></div>

        <span class="absolute start-4 top-4 flex size-11 items-center justify-center rounded-xl border border-white/25 bg-[#102e39]/80 text-white backdrop-blur-xs">
            <x-ui.icon :name="$icon" size="21px" />
        </span>

        <div class="absolute inset-x-0 bottom-0 px-5 pb-3.5">
            @if ($kicker)
                <p class="text-[11px] font-semibold uppercase tracking-widest text-teal-200/95">
                    {{ $kicker }}
                </p>
            @endif
            <h3 class="mt-1.5 text-[1.4rem] leading-tight font-semibold tracking-tight text-white">
                {{ $service->name }}
            </h3>
        </div>
    </div>

    <div class="itm-service-content flex flex-1 flex-col px-5 pt-2 pb-5">
        @if ($compactMobile)
            <div class="itm-service-mobile-heading flex items-start gap-3 sm:hidden">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-control bg-teal-100 text-teal">
                    <x-ui.icon :name="$icon" size="20px" />
                </span>
                <div class="min-w-0">
                    @if ($kicker)
                        <p class="text-meta text-muted">{{ $kicker }}</p>
                    @endif
                    <h3 class="text-h3 font-semibold leading-tight text-navy dark:text-white">{{ $service->name }}</h3>
                </div>
            </div>
        @endif

        @if ($service->formattedPrice())
            <p class="itm-service-price text-meta font-semibold text-teal-200">
                {{ $service->formattedPrice() }}
            </p>
        @endif

        <p class="itm-service-summary mt-2 flex-1 text-meta leading-relaxed text-white/78">
            {{ $summary }}
        </p>

        <div class="itm-service-action mt-5">
            <span class="itm-pill-cta flex w-full items-center justify-between rounded-full bg-white px-5 py-3 text-meta font-semibold text-[#102e39] shadow-xs transition-colors duration-200 group-hover:bg-[#eaf3f2]">
                <span>{{ __('View service') }}</span>
                <x-ui.icon name="arrow-right" size="16px" class="transition-transform duration-300 group-hover:translate-x-1" />
            </span>
        </div>
    </div>

    <a
        href="{{ route('services.show', $service) }}"
        class="absolute inset-0 z-20 rounded-[20px] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-300"
        aria-label="{{ $service->name }}"
    ></a>
</article>
