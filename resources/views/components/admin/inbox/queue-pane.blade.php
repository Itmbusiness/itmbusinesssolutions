@props([
    'conversations',
    'activeConversation' => null,
    'connections' => [],
    'emailSync' => null,
    'queueCounts' => [],
    'queue' => 'all',
    'channel' => '',
    'search' => '',
    'filterParams' => [],
])

@php
    $activeChannelsCount = collect($connections)->filter()->count() + 1;
    $totalChannelsCount = count($connections) + 1;
    $tabs = [
        ['key' => 'all', 'label' => __('All'), 'count' => $queueCounts['all'] ?? 0],
        ['key' => 'open', 'label' => __('Open'), 'count' => $queueCounts['open'] ?? 0],
        ['key' => 'mine', 'label' => __('Mine'), 'count' => $queueCounts['mine'] ?? 0],
        ['key' => 'unassigned', 'label' => __('Unassigned'), 'count' => $queueCounts['unassigned'] ?? 0],
        ['key' => 'pending', 'label' => __('Waiting'), 'count' => $queueCounts['pending'] ?? 0],
        ['key' => 'closed', 'label' => __('Closed'), 'count' => $queueCounts['closed'] ?? 0],
    ];
    $channels = [
        'whatsapp' => ['label' => 'WhatsApp', 'icon' => 'whatsapp-logo', 'color' => 'text-emerald-600 dark:text-emerald-400'],
        'email' => ['label' => 'Email', 'icon' => 'envelope-simple', 'color' => 'text-indigo-600 dark:text-indigo-400'],
        'website' => ['label' => 'Website', 'icon' => 'globe', 'color' => 'text-teal'],
        'messenger' => ['label' => 'Messenger', 'icon' => 'messenger-logo', 'color' => 'text-sky-600 dark:text-sky-400'],
        'instagram' => ['label' => 'Instagram', 'icon' => 'instagram-logo', 'color' => 'text-pink-600 dark:text-pink-400'],
    ];
@endphp

<section
    aria-label="{{ __('Conversation queue') }}"
    x-data="{ showChannels: false }"
    {{ $attributes->class(['inbox-pane flex h-full w-full flex-none flex-col border-e border-line bg-white lg:w-80 xl:w-88']) }}
>
    {{-- ── Queue Header ─────────────────────────────────────────────────── --}}
    <div class="flex-none border-b border-line-soft px-4 pt-4 pb-3">
        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <h1 class="text-h3 font-semibold text-navy">{{ __('Inbox') }}</h1>
                <button
                    type="button"
                    @click="showChannels = !showChannels"
                    :aria-expanded="showChannels.toString()"
                    class="mt-0.5 inline-flex items-center gap-1.5 text-xs text-muted transition-colors hover:text-navy"
                >
                    <span class="inline-block size-2 rounded-full {{ $activeChannelsCount === $totalChannelsCount ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                    <span>{{ __(':active of :total channels active', ['active' => $activeChannelsCount, 'total' => $totalChannelsCount]) }}</span>
                    <x-ui.icon name="caret-down" size="12px" class="transition-transform" ::class="showChannels ? 'rotate-180' : ''" />
                </button>
            </div>

            <div class="flex shrink-0 items-center gap-1.5">
                <button
                    type="button"
                    @click="composeOpen = true; $nextTick(() => document.getElementById('compose-to-email')?.focus())"
                    class="inline-flex items-center gap-1.5 rounded-control bg-teal px-2.5 py-1.5 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-teal-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal"
                >
                    <x-ui.icon name="pencil-simple-line" size="14px" />
                    <span>{{ __('Compose') }}</span>
                </button>

                <a
                    href="{{ route('admin.integrations.index') }}"
                    title="{{ __('Manage connections & keys') }}"
                    aria-label="{{ __('Manage connections & keys') }}"
                    class="inline-flex items-center justify-center rounded-control border border-line p-1.5 text-navy no-underline transition-colors hover:border-teal hover:text-teal hover:no-underline"
                >
                    <x-ui.icon name="plugs-connected" size="15px" class="text-teal" />
                </a>
            </div>
        </div>

        {{-- Expandable channel status strip --}}
        <div x-cloak x-show="showChannels" class="mt-3 rounded-control border border-line-soft bg-page/70 p-2.5 dark:bg-white/4">
            <div class="flex flex-wrap gap-1.5" aria-label="{{ __('Channel connection status') }}">
                <x-ui.badge variant="success">{{ __('Website active') }}</x-ui.badge>
                @foreach ($connections as $name => $connected)
                    <x-ui.badge :variant="$connected ? 'success' : 'attention'">
                        {{ $name }}: {{ $connected ? __('configured') : __('setup needed') }}
                    </x-ui.badge>
                @endforeach
            </div>
            <a href="{{ route('admin.integrations.index') }}" class="mt-2 inline-block text-xs font-semibold text-teal hover:underline">
                {{ __('Manage connections & keys →') }}
            </a>
        </div>

        @if ($emailSync?->last_error)
            <x-ui.alert variant="problem" class="mt-3" :title="__('Email sync needs attention')">
                {{ $emailSync->last_error }}
            </x-ui.alert>
        @endif

        {{-- Search bar --}}
        <form method="GET" action="{{ route('admin.inbox.index') }}" class="mt-3" role="search" aria-label="{{ __('Search conversations') }}">
            @if ($queue !== 'all')
                <input type="hidden" name="queue" value="{{ $queue }}">
            @endif
            @if ($channel !== '')
                <input type="hidden" name="channel" value="{{ $channel }}">
            @endif
            <div class="relative">
                <x-ui.icon name="magnifying-glass" size="15px" class="pointer-events-none absolute start-3 top-1/2 z-10 -translate-y-1/2 text-muted dark:text-navy-300" />
                <input
                    id="inbox-search"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="{{ __('Name, email or phone') }}"
                    class="input min-h-9.5! py-1.5! ps-9! pe-3! text-xs!"
                >
            </div>
        </form>

        {{-- Queue filter tabs --}}
        <div class="mt-3 flex flex-wrap gap-1" role="navigation" aria-label="{{ __('Inbox queues') }}">
            @foreach ($tabs as $tab)
                @php
                    $isCurrent = $queue === $tab['key'];
                    $tabParams = array_filter([
                        'queue' => $tab['key'] !== 'all' ? $tab['key'] : null,
                        'channel' => $channel !== '' ? $channel : null,
                        'q' => $search !== '' ? $search : null,
                    ], fn (?string $value): bool => $value !== null);
                @endphp
                <a
                    href="{{ route('admin.inbox.index', $tabParams) }}"
                    @class([
                        'inline-flex items-center gap-1 rounded-control px-2 py-1 text-xs font-medium no-underline transition-colors hover:no-underline',
                        'bg-teal text-white' => $isCurrent,
                        'text-muted hover:bg-page hover:text-navy dark:hover:bg-white/6 dark:hover:text-white' => ! $isCurrent,
                    ])
                    @if ($isCurrent) aria-current="page" @endif
                >
                    <span>{{ $tab['label'] }}</span>
                    @if ($tab['count'] > 0)
                        <span @class([
                            'rounded-full px-1.5 text-[10px] font-semibold',
                            'bg-white/20 text-white' => $isCurrent,
                            'bg-page text-muted dark:bg-white/10 dark:text-navy-200' => ! $isCurrent,
                        ])>{{ $tab['count'] }}</span>
                    @endif
                </a>
            @endforeach
        </div>

        {{-- Compact circular channel filter pills --}}
        <div class="mt-2.5 flex items-center gap-1.5" role="navigation" aria-label="{{ __('Filter by channel') }}">
            @php
                $allChannelParams = array_filter([
                    'queue' => $queue !== 'all' ? $queue : null,
                    'q' => $search !== '' ? $search : null,
                ], fn (?string $value): bool => $value !== null);
            @endphp
            <a
                href="{{ route('admin.inbox.index', $allChannelParams) }}"
                @class([
                    'inline-flex h-7 items-center rounded-full px-2.5 text-xs font-semibold no-underline transition-colors hover:no-underline',
                    'bg-navy text-white dark:bg-teal dark:text-white' => $channel === '',
                    'border border-line text-muted hover:border-teal hover:text-navy' => $channel !== '',
                ])
            >
                {{ __('All') }}
            </a>

            @foreach ($channels as $key => $meta)
                @php
                    $activeChannel = $channel === $key;
                    $channelParams = array_filter([
                        'queue' => $queue !== 'all' ? $queue : null,
                        'channel' => $key,
                        'q' => $search !== '' ? $search : null,
                    ], fn (?string $value): bool => $value !== null);
                @endphp
                <a
                    href="{{ route('admin.inbox.index', $channelParams) }}"
                    title="{{ $meta['label'] }}"
                    aria-label="{{ __('Filter by :channel', ['channel' => $meta['label']]) }}"
                    @class([
                        'flex size-7 items-center justify-center rounded-full border no-underline transition-colors hover:no-underline',
                        'border-teal bg-teal-tint text-teal-700 ring-1 ring-teal dark:bg-teal/25 dark:text-white' => $activeChannel,
                        'border-line bg-white hover:border-teal/60 dark:bg-white/4 '.$meta['color'] => ! $activeChannel,
                    ])
                >
                    <x-ui.icon :name="$meta['icon']" size="15px" />
                </a>
            @endforeach
        </div>
    </div>

    {{-- ── Scrollable Conversation Feed ─────────────────────────────────── --}}
    <div class="min-h-0 flex-1 overflow-y-auto">
        @forelse ($conversations as $item)
            <x-admin.inbox.conversation-row
                :conversation="$item"
                :active="$activeConversation && $activeConversation->is($item)"
                :filter-params="$filterParams"
            />
        @empty
            <div class="px-5 py-12 text-center">
                <span class="mx-auto mb-3 flex size-12 items-center justify-center rounded-full bg-page text-navy-300 dark:bg-white/6">
                    <x-ui.icon name="tray" size="22px" />
                </span>
                <p class="text-meta font-semibold text-navy">{{ __('No conversations match') }}</p>
                <p class="mt-1 text-xs text-muted">
                    {{ __('Try another queue tab or connect more channels to receive enquiries here.') }}
                </p>
                @if ($queue !== 'all' || $channel !== '' || $search !== '')
                    <a href="{{ route('admin.inbox.index') }}" class="mt-3 inline-block text-xs font-semibold text-teal hover:underline">
                        {{ __('Clear filters') }}
                    </a>
                @endif
            </div>
        @endforelse
    </div>

    @if ($conversations->hasPages())
        <div class="flex-none border-t border-line-soft px-3 py-2 text-xs">
            {{ $conversations->links() }}
        </div>
    @endif
</section>
