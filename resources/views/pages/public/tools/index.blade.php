<x-layouts::public
    :title="__('Interactive Zimbabwe Business & Compliance Tools')"
    :meta-description="__('Free interactive calculators and checklists for Zimbabwe company registration costs, PRAZ tender readiness, and CIPZ company name pre-checks.')"
    :canonical="route('tools.index')"
    :schema="$schema"
>
    <x-public.page-header
        image="requirements"
        :eyebrow="__('Free Interactive Tools')"
        :heading="__('Plan your registration and compliance with clarity')"
        :lead="__('Zero-gate calculators and checklists designed for Zimbabwean founders, SMEs and diaspora entrepreneurs. Every tool keeps statutory and ITM fees separate and carries your selections straight into a written quotation.')"
    />

    <div class="page-shell-wide section-tight">
        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($tools as $tool)
                <article class="card card-lift group relative flex flex-col">
                    <div class="flex items-start justify-between gap-3">
                        <span class="flex size-12 items-center justify-center rounded-control bg-teal-100 text-teal transition-colors duration-300 group-hover:bg-teal group-hover:text-white">
                            <x-ui.icon :name="$tool['icon'] ?? 'wrench'" size="24px" />
                        </span>
                        <span class="card-meta">{{ $tool['category'] }}</span>
                    </div>

                    <h2 class="mt-5 text-h3 font-semibold tracking-tight text-navy">{{ $tool['name'] }}</h2>
                    <p class="card-body mt-2 flex-1">{{ $tool['lead'] }}</p>

                    <p class="mt-6 inline-flex items-center gap-2 text-meta font-semibold text-teal">
                        {{ __('Open tool') }}
                        <x-ui.icon name="arrow-right" size="15px" class="transition-transform duration-300 group-hover:translate-x-1" />
                    </p>

                    <a href="{{ route('tools.show', $tool['slug']) }}" class="absolute inset-0" aria-label="{{ $tool['name'] }}"></a>
                </article>
            @endforeach
        </div>

        <x-ui.card class="mt-10">
            <div class="flex flex-wrap items-center justify-between gap-6">
                <div class="max-w-[60ch]">
                    <p class="card-kicker text-teal">{{ __('Separated-fee promise') }}</p>
                    <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Want a consultant to verify your exact requirements?') }}</h2>
                    <p class="card-body mt-2">
                        {{ __('Every tool pre-fills your enquiry reference automatically, or you can compare our ready-made packages and book a consultation directly.') }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <x-ui.button :href="route('packages')" variant="secondary">{{ __('Compare Packages') }}</x-ui.button>
                    <x-ui.button :href="route('quote.create')" icon-trailing="arrow-right">{{ __('Request a Quotation') }}</x-ui.button>
                </div>
            </div>
        </x-ui.card>
    </div>
</x-layouts::public>
