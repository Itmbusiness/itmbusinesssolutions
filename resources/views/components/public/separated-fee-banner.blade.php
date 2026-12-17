<section {{ $attributes->class('itm-editorial-panel grid overflow-hidden rounded-[20px] border border-[#cde0de] bg-white shadow-xs lg:grid-cols-[minmax(0,1.35fr)_minmax(340px,0.95fr)]') }}>
    <div class="flex flex-col justify-center p-7 sm:p-9">
        <p class="text-[11px] font-semibold uppercase tracking-widest text-teal">
            {{ __('Separated-fee promise') }}
        </p>
        <h2 class="mt-2.5 text-h2 font-semibold tracking-tight text-navy">
            {{ __('Want a consultant to verify your exact requirements?') }}
        </h2>
        <p class="card-body mt-3 max-w-[56ch]">
            {{ __('Every tool pre-fills your enquiry reference automatically, or you can compare our ready-made packages and book a consultation directly.') }}
        </p>
    </div>

    <div class="itm-mint-panel flex flex-col justify-between gap-5 p-7 sm:p-9">
        <div>
            <p class="text-base font-semibold text-navy">{{ __('Next steps') }}</p>
            <ol class="mt-3 space-y-2 text-meta text-ink">
                <li class="flex items-baseline gap-2.5">
                    <span class="font-mono text-xs font-semibold text-teal">01</span>
                    <span>{{ __('Compare packages') }}</span>
                </li>
                <li class="flex items-baseline gap-2.5">
                    <span class="font-mono text-xs font-semibold text-teal">02</span>
                    <span>{{ __('Request a quotation') }}</span>
                </li>
            </ol>
        </div>

        <div class="flex flex-wrap gap-3">
            <a
                href="{{ route('packages') }}"
                class="itm-outline-cta inline-flex min-h-11 items-center justify-center rounded-xl border border-teal/40 bg-white px-4 py-2.5 text-meta font-semibold text-navy no-underline transition-colors hover:border-teal hover:bg-teal-tint/40 hover:no-underline dark:border-teal-300/40 dark:bg-[#10233a] dark:text-white dark:hover:bg-white/10"
            >
                {{ __('Compare Packages') }}
            </a>
            <x-ui.button :href="route('quote.create')" class="min-h-11 rounded-xl">
                {{ __('Request a Quotation') }}
            </x-ui.button>
        </div>
    </div>
</section>
