@props([
    'conversation',
    'active' => false,
    'filterParams' => [],
])

@php
    $latest = $conversation->messages->first();
    $statusMeta = match ($conversation->status) {
        'open' => ['label' => __('Open'), 'class' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'],
        'pending' => ['label' => __('Waiting'), 'class' => 'bg-amber-50 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300'],
        default => ['label' => __('Closed'), 'class' => 'bg-page text-muted dark:bg-white/8 dark:text-navy-300'],
    };
    $href = route('admin.inbox.show', array_merge(['conversation' => $conversation], $filterParams));
@endphp

<a
    href="{{ $href }}"
    @class([
        'inbox-row group relative block border-b border-line-soft px-3.5 py-3 no-underline transition-colors hover:no-underline',
        'inbox-row-active border-s-3 border-s-teal bg-teal-tint/60' => $active,
        'border-s-3 border-s-transparent hover:bg-page/70 dark:hover:bg-white/4' => ! $active,
    ])
    @if ($active) aria-current="true" @endif
>
    <div class="flex items-start gap-3">
        <div class="relative flex-none">
            <span class="flex size-10 items-center justify-center rounded-full bg-navy/10 text-xs font-semibold text-navy dark:bg-white/10 dark:text-white">
                {{ $conversation->initials() }}
            </span>
            <x-admin.inbox.channel-icon
                :channel="$conversation->channel"
                size="dot"
                class="absolute -bottom-0.5 -end-0.5"
            />
        </div>

        <div class="min-w-0 flex-1">
            <div class="flex items-baseline justify-between gap-2">
                <p class="truncate text-meta font-semibold text-navy">
                    {{ $conversation->displayName() }}
                </p>
                <time
                    class="flex-none text-[11px] text-muted"
                    datetime="{{ $conversation->last_message_at?->toIso8601String() }}"
                >
                    {{ $conversation->last_message_at?->diffForHumans(short: true) }}
                </time>
            </div>

            <p class="mt-0.5 line-clamp-1 text-xs text-muted">
                @if ($latest?->direction === 'note')
                    <span class="font-medium text-amber-700 dark:text-amber-300">{{ __('Note:') }}</span>
                @elseif ($latest?->direction === 'outbound')
                    <span class="font-medium text-teal">{{ __('You:') }}</span>
                @endif
                {{ $latest?->body ?: __('No messages yet') }}
            </p>

            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium {{ $statusMeta['class'] }}">
                    {{ $statusMeta['label'] }}
                </span>

                @if ($conversation->assignee)
                    <span class="truncate text-[11px] text-muted">{{ $conversation->assignee->name }}</span>
                @elseif ($conversation->status !== 'closed')
                    <span class="text-[11px] font-medium text-amber-700 dark:text-amber-300">{{ __('Unassigned') }}</span>
                @endif

                @if ($conversation->lead)
                    <span class="ms-auto rounded bg-page px-1.5 py-0.5 font-mono text-[10px] text-muted dark:bg-white/8">
                        {{ $conversation->lead->reference }}
                    </span>
                @endif
            </div>
        </div>
    </div>
</a>
