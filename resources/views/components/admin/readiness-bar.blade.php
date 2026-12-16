@props([
    'totalCount',
    'connectedCount',
    'attentionCount',
    'readinessChecks' => [],
    'filter' => 'all',
    'search' => '',
])

<section class="mt-6 flex flex-col gap-5" aria-label="{{ __('Connection health and filters') }}">
    {{-- Top summary stats + server readiness --}}
    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
        <x-ui.card>
            <p class="card-kicker text-teal">{{ __('Connections overview') }}</p>
            <dl class="mt-3 grid grid-cols-3 gap-3 border-t border-line-soft pt-3">
                <div>
                    <dt class="text-[12px] text-muted">{{ __('Connected') }}</dt>
                    <dd class="mt-0.5 text-h2 font-semibold text-navy">{{ $connectedCount }}<span class="text-meta font-normal text-muted">/{{ $totalCount }}</span></dd>
                </div>
                <div>
                    <dt class="text-[12px] text-muted">{{ __('Needs attention') }}</dt>
                    <dd class="mt-0.5 text-h2 font-semibold {{ $attentionCount > 0 ? 'text-problem' : 'text-navy' }}">{{ $attentionCount }}</dd>
                </div>
                <div>
                    <dt class="text-[12px] text-muted">{{ __('Available') }}</dt>
                    <dd class="mt-0.5 text-h2 font-semibold text-navy">{{ $totalCount - $connectedCount - $attentionCount }}</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card>
            <p class="card-kicker text-teal">{{ __('System operational readiness') }}</p>
            <ul class="mt-3 grid gap-2.5 border-t border-line-soft pt-3 sm:grid-cols-2">
                @foreach ($readinessChecks as $check)
                    <li class="flex items-start gap-2.5 text-meta">
                        <x-ui.icon
                            :name="$check['ok'] ? 'check-circle' : 'warning-circle'"
                            weight="fill"
                            size="16px"
                            @class(['mt-0.5 flex-none', 'text-teal' => $check['ok'], 'text-gold' => ! $check['ok']])
                        />
                        <span class="min-w-0">
                            <span class="block font-semibold text-navy">{{ $check['label'] }}</span>
                            <span class="block text-[12px] leading-snug text-muted">{{ $check['detail'] }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    </div>

    {{-- Filter tabs + instant search --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav aria-label="{{ __('Filter connections') }}" class="flex flex-wrap gap-1.5">
            @foreach ([
                'all' => __('All'),
                'connected' => __('Connected'),
                'attention' => __('Needs attention'),
                'disconnected' => __('Not connected'),
                'messaging' => __('Messaging'),
                'growth' => __('Growth & Analytics'),
            ] as $key => $label)
                <a
                    href="{{ route('admin.integrations.index', array_filter(['filter' => $key === 'all' ? null : $key, 'q' => $search ?: null])) }}"
                    @class([
                        'rounded-full border px-3.5 py-1.5 text-[13px] font-semibold no-underline hover:no-underline transition-colors',
                        'border-teal bg-teal text-white' => $filter === $key,
                        'border-line bg-white text-navy hover:border-teal hover:text-teal' => $filter !== $key,
                    ])
                    @if ($filter === $key) aria-current="page" @endif
                >
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admin.integrations.index') }}" class="flex items-center gap-2">
            @if ($filter !== 'all')
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <label for="connector-search" class="sr-only">{{ __('Search connections') }}</label>
            <x-ui.input id="connector-search" name="q" :value="$search" :placeholder="__('Search connectors...')" class="w-56" />
            <x-ui.button type="submit" variant="secondary">{{ __('Filter') }}</x-ui.button>
        </form>
    </div>
</section>
