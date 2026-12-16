@props([
    'variant' => 'card',
])

@inject('chrome', 'App\Support\SiteChrome')
@php
    $methods = $chrome->paymentMethods();
@endphp

@if ($methods !== [])
    @if ($variant === 'footer')
        <div {{ $attributes->class('border-b border-white/12 py-6') }}>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                <p class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-gold">
                    <x-ui.icon name="credit-card" size="15px" />
                    {{ __('Accepted payment channels') }}
                </p>
                <ul class="flex flex-wrap items-center gap-2" aria-label="{{ __('Accepted payment channels') }}">
                    @foreach ($methods as $method)
                        <li class="rounded-full border border-white/15 bg-white/6 px-3 py-1 text-[12px] font-medium text-navy-100">
                            {{ $method }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @else
        <x-ui.card {{ $attributes }}>
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="card-kicker text-teal">{{ __('Local & diaspora payments') }}</p>
                    <h2 class="text-h3 mt-1 font-semibold tracking-tight">{{ __('Accepted payment channels') }}</h2>
                    <p class="card-body mt-1.5 max-w-[65ch]">
                        {{ __('Payment instructions are issued only inside your approved written quotation.') }}
                    </p>
                </div>
            </div>
            <ul class="mt-4 flex flex-wrap gap-2" aria-label="{{ __('Accepted payment channels') }}">
                @foreach ($methods as $method)
                    <li class="inline-flex items-center gap-1.5 rounded-full border border-line bg-page px-3.5 py-1.5 text-meta font-medium text-navy">
                        <x-ui.icon name="check-circle" weight="fill" size="14px" class="text-teal" />
                        <span>{{ $method }}</span>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif
@endif
