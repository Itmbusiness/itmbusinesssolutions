@props(['package'])

@if (filled($package->pricing_lines))
    <dl class="mt-4 grid gap-3 {{ $package->hasAnnualPricing() ? 'sm:grid-cols-2' : '' }}">
        <div>
            <dt class="card-meta">{{ $package->hasAnnualPricing() ? __('Year one') : __('One-time price') }}</dt>
            <dd @class(['font-semibold text-navy', 'text-h2' => $package->slug === \App\Models\Package::FLAGSHIP_SLUG, 'text-lg' => $package->slug !== \App\Models\Package::FLAGSHIP_SLUG])>{{ $package->formatUsd($package->firstYearCents()) }}</dd>
        </div>
        @if ($package->hasAnnualPricing())
            <div>
                <dt class="card-meta">{{ __('Annual renewal') }}</dt>
                <dd class="text-lg font-semibold text-navy">{{ $package->formatUsd($package->renewalCents()) }}</dd>
            </div>
        @endif
    </dl>

    <details class="mt-4">
        <summary class="cursor-pointer text-meta font-semibold text-teal">{{ __('See price breakdown') }}</summary>
        <dl class="mt-2 flex flex-col gap-2 text-meta">
            @foreach ($package->pricing_lines as $line)
                <div class="flex justify-between gap-3">
                    <dt>{{ $line['label'] }}</dt>
                    <dd class="shrink-0 text-right">
                        {{ $package->formatUsd($line['amount_cents']) }}
                        <span class="text-muted">{{ $line['billing'] === 'annual' ? __('/ year') : __('once') }}</span>
                    </dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-3 text-meta text-muted">{{ __('Standard scope. Your written quotation confirms any applicable taxes, authority charges and optional services before you pay.') }}</p>
    </details>
@endif
