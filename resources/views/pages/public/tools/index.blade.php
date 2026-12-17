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
                <x-public.tool-card
                    :icon="$tool['icon'] ?? 'wrench'"
                    :category="$tool['category']"
                    :title="$tool['name']"
                    :description="$tool['lead']"
                    :href="route('tools.show', $tool['slug'])"
                    cta="Open tool"
                    heading-tag="h2"
                />
            @endforeach
        </div>

        <x-public.separated-fee-banner class="mt-10" />
    </div>
</x-layouts::public>
