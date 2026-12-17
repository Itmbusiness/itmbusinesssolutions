@props([
    'label',
    'value',
    'note',
    'href',
    'icon' => 'chart-bar',
])

<a
    href="{{ $href }}"
    {{ $attributes->class('itm-metric-card group relative flex items-stretch gap-4 overflow-hidden rounded-[18px] border border-[#cde0de] bg-white p-5 no-underline shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-teal/60 hover:shadow-md hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal sm:p-6') }}
>
    <span aria-hidden="true" class="w-1 flex-none rounded-full bg-teal"></span>

    <div class="relative z-10 min-w-0 flex-1 pe-16">
        <p class="text-[11px] font-semibold uppercase tracking-widest text-muted">{{ $label }}</p>
        <p class="stat-figure mt-3 text-[2.1rem] leading-none font-bold text-navy tabular-nums">{{ $value }}</p>
        <p class="mt-3 text-xs text-muted">{{ $note }}</p>
    </div>

    <span
        aria-hidden="true"
        class="itm-metric-orb pointer-events-none absolute -end-6 top-1/2 flex size-36 -translate-y-1/2 items-center justify-center rounded-full bg-[#eaf3f2]/80 transition-transform duration-300 group-hover:scale-105"
    >
        <span class="itm-metric-orb-inner flex size-20 items-center justify-center rounded-full bg-[#d6eae7]/85 text-teal/65">
            <x-ui.icon :name="$icon" size="30px" />
        </span>
    </span>
</a>
