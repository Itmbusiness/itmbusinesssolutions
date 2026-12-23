<x-layouts::admin :title="__('Interactive Tools')">
    <x-admin.header :title="__('Interactive Tools')">
        <x-ui.button variant="quiet" href="{{ route('tools.index') }}" target="_blank" rel="noopener">
            <x-ui.icon name="arrow-square-out" size="16px" />
            {{ __('View /tools') }}
        </x-ui.button>
        <x-ui.button variant="primary" href="{{ route('admin.tools.tax-rates.edit') }}">
            <x-ui.icon name="percent" size="16px" />
            {{ __('Edit ZIMRA & NSSA Rates') }}
        </x-ui.button>
    </x-admin.header>

    <p class="card-body mt-2 max-w-[70ch]">
        {{ __('Manage the interactive calculators, diagnostics and checklists on your public website. Toggle visibility, adjust display order (the top 3 published tools appear on the homepage), edit AEO summaries, FAQs, SEO metadata, statutory notes and ZIMRA/NSSA tax tables.') }}
    </p>

    {{-- Summary cards --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.card>
            <p class="card-kicker text-teal">{{ __('Published tools') }}</p>
            <p class="mt-2 text-h2 font-semibold text-navy">{{ $publishedCount }} <span class="text-meta font-normal text-muted">/ {{ $tools->count() }}</span></p>
            <p class="mt-1 text-meta text-muted">{{ __('Visible on /tools & sitemap') }}</p>
        </x-ui.card>

        <x-ui.card>
            <p class="card-kicker text-muted">{{ __('Hidden tools') }}</p>
            <p class="mt-2 text-h2 font-semibold text-navy">{{ $hiddenCount }}</p>
            <p class="mt-1 text-meta text-muted">{{ __('Hidden tools return 404 publicly') }}</p>
        </x-ui.card>

        <x-ui.card>
            <p class="card-kicker text-teal">{{ __('Tax & VAT table') }}</p>
            <p class="mt-2 text-h2 font-semibold text-navy">{{ $taxRatesVersion }}</p>
            <p class="mt-1 text-meta text-muted">
                {{ __('VAT :rate%', ['rate' => rtrim(rtrim(number_format($vatRatePercent, 2, '.', ''), '0'), '.')]) }} ·
                {{ $hasCustomTaxRates ? __('Custom override active') : __('Bundled defaults') }}
            </p>
        </x-ui.card>

        <x-ui.card>
            <p class="card-kicker text-teal">{{ __('Cost Estimator fees') }}</p>
            <p class="mt-2 text-h3 font-semibold text-navy">{{ __('Live service sync') }}</p>
            <p class="mt-1 text-meta text-muted">
                {{ __('ITM fees sync from') }}
                <a href="{{ route('admin.services.index') }}" class="font-medium text-teal hover:underline">{{ __('Services') }}</a>.
            </p>
        </x-ui.card>
    </div>

    <x-ui.table class="mt-6" :caption="__('Interactive website tools')">
        <thead>
            <tr>
                <th scope="col" class="w-16">{{ __('Order') }}</th>
                <th scope="col">{{ __('Tool') }}</th>
                <th scope="col">{{ __('Category') }}</th>
                <th scope="col">{{ __('FAQs') }}</th>
                <th scope="col">{{ __('Status') }}</th>
                <th scope="col" class="text-end">{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($tools as $tool)
                <tr>
                    <td class="font-mono text-meta text-muted">#{{ $tool->position }}</td>
                    <th scope="row" class="font-normal">
                        <div class="flex items-start gap-3">
                            <span class="mt-0.5 flex size-8 flex-none items-center justify-center rounded-control bg-teal-100/70 text-teal dark:bg-teal/15">
                                <x-ui.icon :name="$tool->icon ?: 'wrench'" size="17px" />
                            </span>
                            <div class="min-w-0">
                                <a href="{{ route('admin.tools.edit', $tool) }}" class="font-semibold text-navy hover:text-teal">
                                    {{ $tool->name }}
                                </a>
                                <p class="mt-0.5 font-mono text-[12px] text-muted">/tools/{{ $tool->slug }}</p>
                            </div>
                        </div>
                    </th>
                    <td class="text-meta text-muted">{{ $tool->category }}</td>
                    <td class="text-meta text-muted">{{ count($tool->faqs ?? []) }}</td>
                    <td>
                        <div class="flex flex-wrap gap-1.5">
                            <x-ui.badge :variant="$tool->is_published ? 'success' : 'neutral'">
                                {{ $tool->is_published ? __('Published') : __('Hidden') }}
                            </x-ui.badge>
                            @unless ($tool->is_indexable)
                                <x-ui.badge variant="neutral">{{ __('Noindex') }}</x-ui.badge>
                            @endunless
                        </div>
                    </td>
                    <td>
                        <div class="flex flex-wrap items-center justify-end gap-2">
                            <form method="POST" action="{{ route('admin.tools.toggle', $tool) }}">
                                @csrf
                                @method('PATCH')
                                <x-ui.button type="submit" variant="quiet" class="min-h-9 px-3 py-1.5 text-meta">
                                    {{ $tool->is_published ? __('Hide') : __('Publish') }}
                                </x-ui.button>
                            </form>

                            <x-ui.button href="{{ route('admin.tools.edit', $tool) }}" variant="secondary" class="min-h-9 px-3 py-1.5 text-meta">
                                {{ __('Edit') }}
                            </x-ui.button>

                            @if ($tool->is_published)
                                <a
                                    href="{{ route('tools.show', $tool->slug) }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex size-8 items-center justify-center rounded-control border border-line text-muted transition-colors hover:border-teal hover:text-teal"
                                    title="{{ __('Open live tool') }}"
                                    aria-label="{{ __('Open :name on public site', ['name' => $tool->name]) }}"
                                >
                                    <x-ui.icon name="arrow-square-out" size="15px" />
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-ui.table>
</x-layouts::admin>
