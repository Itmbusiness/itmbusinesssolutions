@props([
    'icon' => 'wrench',
    'title',
    'description',
    'href',
    'category' => null,
    'cta' => 'Open tool',
    'headingTag' => 'h3',
])

<a
    href="{{ $href }}"
    {{ $attributes->class('itm-dark-surface group flex flex-col rounded-[18px] border border-white/10 p-6 text-white no-underline shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-teal-300/45 hover:shadow-lg hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-300') }}
>
    <div class="flex items-center gap-3.5">
        <span class="flex size-11 flex-none items-center justify-center rounded-xl border border-teal-300/35 bg-teal/20 text-teal-200 transition-colors duration-300 group-hover:bg-teal group-hover:text-white">
            <x-ui.icon :name="$icon" size="22px" />
        </span>

        @if ($category)
            <span class="text-[11px] font-semibold uppercase tracking-widest text-teal-200/85">
                {{ $category }}
            </span>
        @endif
    </div>

    <{{ $headingTag }} class="mt-5 text-h3 font-semibold tracking-tight text-white">
        {{ $title }}
    </{{ $headingTag }}>

    <p class="mt-2.5 flex-1 text-meta leading-relaxed text-white/75">
        {{ $description }}
    </p>

    <span class="mt-6 flex items-center justify-between gap-3 pt-1 text-meta font-semibold text-teal-200">
        <span>{{ __($cta) }}</span>
        <x-ui.icon name="arrow-right" size="16px" class="transition-transform duration-300 group-hover:translate-x-1" />
    </span>
</a>
