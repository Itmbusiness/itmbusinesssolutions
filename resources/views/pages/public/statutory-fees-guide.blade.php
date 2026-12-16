<x-layouts::public
    :title="$page?->seo_title ?? __('Zimbabwe Company Registration & Compliance Fees Guide (2026)')"
    :meta-description="$page?->meta_description ?? __('Compare Zimbabwe statutory tariffs alongside ITM Business Solutions published professional fees across registration, tax, PRAZ, NSSA and licensing.')"
    :canonical="route('statutory-fees-guide')"
    :indexable="$indexable"
    :schema="$schema"
>
    <x-public.page-header
        image="requirements"
        :eyebrow="__('Fee Transparency Guide')"
        :heading="$page?->title ?? __('Zimbabwe Statutory Fees & ITM Professional Fee Guide')"
        :lead="$page?->body ?? __('Every ITM Business Solutions quotation separates official statutory authority charges from our professional handling fees so you know exactly what goes to regulators and what covers our work.')"
        :breadcrumbs="[
            __('Services') => route('services.index'),
            __('Zimbabwe Statutory Fees Guide') => null,
        ]"
    >
        <div class="mt-8 flex flex-wrap items-center gap-3">
            <x-ui.button :href="route('tools.show', 'company-registration-cost-calculator')" icon-trailing="arrow-right">
                {{ __('Open Separated-Fee Cost Estimator') }}
            </x-ui.button>
            <x-ui.button variant="secondary" :href="route('packages')" class="on-navy">
                {{ __('Compare Packages') }}
            </x-ui.button>
        </div>
    </x-public.page-header>

    <div class="page-shell-wide section-tight">
        {{-- Answer-First summary --}}
        <section class="card mb-10 border-s-4 border-s-teal" aria-labelledby="fees-summary-heading">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="fees-summary-heading" class="text-meta font-semibold uppercase tracking-[0.12em] text-teal">
                    {{ __('How separated fees work in Zimbabwe') }}
                </h2>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-line bg-page px-3 py-0.5 text-[12px] font-medium text-muted">
                    <x-ui.icon name="clock-counter-clockwise" size="13px" />
                    {{ __('Updated December 2026') }}
                </span>
            </div>
            <p class="mt-3 max-w-[82ch] leading-relaxed text-ink">
                {{ __('Registering or maintaining a business in Zimbabwe involves two distinct cost layers: (1) official statutory tariffs set by regulators such as CIPZ, ZIMRA, PRAZ, NSSA, the Deeds Registry or City of Harare, and (2) ITM Business Solutions professional fees for preparing forms, lodging applications and tracking approvals. Below are our live published professional fees alongside statutory fee notes for every service.') }}
            </p>
        </section>

        {{-- Category-by-category HTML tables (AEO extractable) --}}
        <div class="flex flex-col gap-10">
            @foreach ($categories as $category)
                <section aria-labelledby="cat-{{ $category->slug }}">
                    <div class="flex flex-wrap items-baseline justify-between gap-4">
                        <h2 id="cat-{{ $category->slug }}" class="text-h2 font-semibold tracking-tight text-navy">
                            {{ $category->name }}
                        </h2>
                        <a href="{{ route('services.category', $category) }}" class="text-meta font-semibold text-teal hover:underline">
                            {{ __('Explore category →') }}
                        </a>
                    </div>

                    <div class="mt-4 overflow-x-auto">
                        <x-ui.table :caption="$category->name.' '.__('separated fee schedule')">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('Service') }}</th>
                                    <th scope="col">{{ __('Authority & Forms') }}</th>
                                    <th scope="col">{{ __('ITM Professional Fee') }}</th>
                                    <th scope="col">{{ __('Statutory / Authority Charge') }}</th>
                                    <th scope="col">{{ __('Typical Processing Window') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($category->services as $service)
                                    <tr>
                                        <th scope="row" class="font-semibold text-navy">
                                            <a href="{{ route('services.show', $service) }}" class="text-navy hover:text-teal">
                                                {{ $service->name }}
                                            </a>
                                        </th>
                                        <td class="text-meta text-muted">
                                            {{ $service->governing_authority ?? '—' }}
                                            @if (filled($service->statutory_forms))
                                                <span class="mt-0.5 block text-[12px]">{{ $service->statutory_forms }}</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap font-semibold text-teal">
                                            {{ $service->formattedPrice() ?? __('Quoted after assessment') }}
                                        </td>
                                        <td class="text-meta text-muted">
                                            {{ $service->statutory_fee_summary ?: __('Confirmed in written quotation') }}
                                        </td>
                                        <td class="text-meta text-muted">
                                            {{ $service->typical_turnaround ?: __('Confirmed at quotation') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </x-ui.table>
                    </div>
                </section>
            @endforeach
        </div>

        <x-ui.alert variant="info" :title="__('Written quotation issued before payment')" class="mt-10">
            {{ __('A "From" price applies to straightforward standard scope. Statutory tariffs, notary fees, third-party software licences, courier costs and overdue regulatory penalties are confirmed separately in your written quotation before you commit.') }}
        </x-ui.alert>

        <x-public.payment-methods variant="card" class="mt-8" />

        {{-- FAQs --}}
        <section class="mt-12" aria-labelledby="fees-faq-heading">
            <h2 id="fees-faq-heading" class="text-h2 font-semibold tracking-tight">{{ __('Frequently asked questions') }}</h2>
            <div class="mt-5 flex flex-col gap-2.5">
                @foreach ($faqs as $faq)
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
    </div>

    <x-public.cta :heading="__('Need an exact separated-fee quotation for your business?')" />
</x-layouts::public>
