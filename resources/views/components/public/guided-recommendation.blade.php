<aside {{ $attributes->class('itm-editorial-panel flex flex-col justify-between overflow-hidden rounded-[20px] border border-[#cde0de] bg-white shadow-xs') }}>
    <div class="grid flex-1 items-center gap-6 p-7 sm:p-9 md:grid-cols-[minmax(0,1fr)_13.5rem]">
        <div class="min-w-0">
            <p class="eyebrow-rule text-teal">{{ __('Guided recommendation') }}</p>
            <h3 class="mt-4 text-[1.85rem] leading-tight font-semibold tracking-tight text-navy sm:text-[2.1rem]">
                {{ __('A clear answer before you commit.') }}
            </h3>
            <p class="mt-4 text-base font-semibold text-teal-700 dark:text-teal-300">
                {{ __('Not sure which registration or compliance route fits?') }}
            </p>
            <p class="card-body mt-2.5 max-w-[54ch]">
                {{ __('Tell us what your organisation is planning to do. A consultant reviews your goals, confirms the exact statutory requirements, and sends a clear written quotation before you commit.') }}
            </p>
        </div>

        <div aria-hidden="true" class="itm-mint-panel relative hidden aspect-square items-center justify-center overflow-hidden rounded-2xl md:flex">
            <svg viewBox="0 0 200 200" fill="none" class="size-full">
                <circle cx="110" cy="112" r="76" stroke="currentColor" stroke-opacity="0.16" stroke-width="1.5" />
                <circle cx="122" cy="126" r="56" stroke="currentColor" stroke-opacity="0.14" stroke-width="1.5" />
                <rect x="44" y="48" width="108" height="96" rx="16" fill="#ffffff" stroke="currentColor" stroke-opacity="0.18" stroke-width="1.5" class="dark:fill-[#153844]" />
                <line x1="66" y1="76" x2="128" y2="76" stroke="currentColor" stroke-opacity="0.45" stroke-width="3" stroke-linecap="round" />
                <line x1="66" y1="94" x2="118" y2="94" stroke="currentColor" stroke-opacity="0.28" stroke-width="3" stroke-linecap="round" />
                <line x1="66" y1="112" x2="104" y2="112" stroke="currentColor" stroke-opacity="0.22" stroke-width="3" stroke-linecap="round" />
                <circle cx="132" cy="126" r="17" fill="#247ba0" />
                <path d="M125 126.5L130 131.5L140 121.5" stroke="#ffffff" stroke-width="2.75" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </div>
    </div>

    <div class="itm-dark-surface flex flex-wrap items-center justify-between gap-4 px-7 py-5 sm:px-9">
        <p class="text-base font-semibold text-white">
            {{ __('Ready to find your next step?') }}
        </p>

        <div class="flex flex-wrap items-center gap-3">
            <a
                href="{{ route('quote.create') }}"
                class="itm-pill-cta inline-flex min-h-11 items-center gap-2.5 rounded-xl bg-white px-5 py-2.5 text-meta font-semibold text-[#102e39] no-underline shadow-xs transition-colors hover:bg-[#eaf3f2] hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-300"
            >
                <span>{{ __('Get a Recommendation') }}</span>
                <x-ui.icon name="arrow-right" size="15px" />
            </a>
            <a
                href="{{ route('packages') }}"
                class="itm-outline-cta inline-flex min-h-11 items-center rounded-xl border border-white/30 bg-white/6 px-5 py-2.5 text-meta font-semibold text-white no-underline transition-colors hover:border-teal-300 hover:bg-white/12 hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-300"
            >
                {{ __('Compare package prices') }}
            </a>
        </div>
    </div>
</aside>
