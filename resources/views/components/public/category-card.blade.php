@props([
    'category',
])

<article {{ $attributes->class('itm-immersive-card group relative flex min-h-104 flex-col justify-between overflow-hidden rounded-[20px] shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:shadow-xl') }}>
    <x-public.media
        :subject="$category->slug"
        class="pointer-events-none absolute inset-0 size-full object-cover transition-transform duration-500 group-hover:scale-105"
    />
    <div aria-hidden="true" class="itm-immersive-scrim pointer-events-none absolute inset-0"></div>

    <div class="relative z-10 p-5">
        <span class="inline-flex items-center rounded-full bg-white px-3.5 py-1.5 text-xs font-semibold text-[#102e39] shadow-xs">
            {{ trans_choice(':count service|:count services', $category->services_count) }}
        </span>
    </div>

    <div class="relative z-10 mt-auto flex flex-col p-6 pt-16">
        <p class="text-[11px] font-semibold uppercase tracking-widest text-teal-200/90">
            {{ __('Company services') }}
        </p>
        <h3 class="mt-2 text-[1.7rem] leading-tight font-semibold tracking-tight text-white">
            {{ $category->name }}
        </h3>
        <p class="mt-3 text-meta leading-relaxed text-white/82">
            {{ $category->summary }}
        </p>

        <div class="mt-6">
            <span class="itm-pill-cta flex w-full items-center justify-between rounded-full bg-white px-5 py-3.5 text-meta font-semibold text-[#102e39] shadow-xs transition-colors duration-200 group-hover:bg-[#eaf3f2]">
                <span>{{ __('View services') }}</span>
                <x-ui.icon name="arrow-right" size="16px" class="transition-transform duration-300 group-hover:translate-x-1" />
            </span>
        </div>
    </div>

    <a
        href="{{ route('services.category', $category) }}"
        class="absolute inset-0 z-20 rounded-[20px] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-300"
        aria-label="{{ $category->name }}"
    ></a>
</article>
