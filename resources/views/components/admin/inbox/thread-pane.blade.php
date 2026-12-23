@props([
    'conversation' => null,
    'filterParams' => [],
    'quickReplies' => [],
    'catalogueItems' => [],
    'whatsappTemplates' => [],
])

<section
    aria-label="{{ __('Active conversation') }}"
    {{ $attributes->class(['flex min-w-0 flex-1 flex-col bg-page/60 dark:bg-transparent']) }}
>
    @if (! $conversation)
        <div class="flex flex-1 items-center justify-center p-8 text-center">
            <div class="max-w-sm">
                <span class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-white text-teal shadow-xs dark:bg-white/8">
                    <x-ui.icon name="chat-teardrop-text" size="26px" />
                </span>
                <h2 class="text-h3 font-semibold text-navy">{{ __('Select a conversation') }}</h2>
                <p class="mt-2 text-meta text-muted">
                    {{ __('Website enquiries and connected WhatsApp, Email, Messenger, and Instagram conversations will appear in the queue on the left.') }}
                </p>
                <div class="mt-5">
                    <x-ui.button variant="secondary" icon="plugs-connected" :href="route('admin.integrations.index')">
                        {{ __('Connect channels') }}
                    </x-ui.button>
                </div>
            </div>
        </div>
    @else
        @php
            $hoursRemaining = $conversation->replyWindowHoursRemaining();
            $backUrl = route('admin.inbox.index', $filterParams);
            $lastDate = null;
        @endphp

        {{-- ── Sticky Thread Header ─────────────────────────────────────────── --}}
        <header class="inbox-pane flex flex-none flex-wrap items-center justify-between gap-3 border-b border-line bg-white px-4 py-3">
            <div class="flex min-w-0 items-center gap-3">
                <a
                    href="{{ $backUrl }}"
                    class="flex size-8 flex-none items-center justify-center rounded-control border border-line text-navy no-underline hover:border-teal hover:text-teal lg:hidden"
                    aria-label="{{ __('Back to inbox list') }}"
                >
                    <x-ui.icon name="arrow-left" size="16px" />
                </a>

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

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="truncate text-base font-semibold text-navy">
                            {{ $conversation->displayName() }}
                        </h2>
                        <x-admin.inbox.channel-icon :channel="$conversation->channel" size="pill" />

                        @if ($hoursRemaining !== null)
                            @if ($hoursRemaining > 0)
                                <span class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:border-emerald-700/40 dark:bg-emerald-950/50 dark:text-emerald-300">
                                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                    {{ __('Window open · :hours h left', ['hours' => $hoursRemaining]) }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-800 dark:border-amber-600/40 dark:bg-amber-950/50 dark:text-amber-300">
                                    <x-ui.icon name="clock" size="12px" />
                                    {{ __('24h window expired') }}
                                </span>
                            @endif
                        @endif
                    </div>

                    @if ($conversation->contact_phone || $conversation->contact_email)
                        <p class="mt-0.5 truncate text-xs text-muted">
                            {{ collect([$conversation->contact_phone, $conversation->contact_email])->filter()->implode(' · ') }}
                        </p>
                    @endif
                </div>
            </div>

            {{-- 1-Click Quick Status Actions + Details Drawer Button --}}
            <div class="flex flex-none items-center gap-2">
                @if ($conversation->status !== 'pending')
                    <form method="POST" action="{{ route('admin.inbox.update', $conversation) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="pending">
                        <button
                            type="submit"
                            class="inline-flex min-h-8.5 items-center gap-1.5 rounded-control border border-line bg-white px-3 py-1 text-xs font-semibold text-navy transition-colors hover:border-teal hover:text-teal dark:bg-white/6 dark:text-white"
                        >
                            <x-ui.icon name="clock" size="14px" />
                            <span>{{ __('Waiting') }}</span>
                        </button>
                    </form>
                @endif

                @if ($conversation->status !== 'closed')
                    <form method="POST" action="{{ route('admin.inbox.update', $conversation) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="closed">
                        <button
                            type="submit"
                            class="inline-flex min-h-8.5 items-center gap-1.5 rounded-control bg-teal px-3 py-1 text-xs font-semibold text-white transition-colors hover:bg-teal-700"
                        >
                            <x-ui.icon name="check" size="14px" />
                            <span>{{ __('Resolve') }}</span>
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.inbox.update', $conversation) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="open">
                        <button
                            type="submit"
                            class="inline-flex min-h-8.5 items-center gap-1.5 rounded-control border border-teal px-3 py-1 text-xs font-semibold text-teal transition-colors hover:bg-teal hover:text-white"
                        >
                            <x-ui.icon name="arrow-counter-clockwise" size="14px" />
                            <span>{{ __('Reopen') }}</span>
                        </button>
                    </form>
                @endif

                <button
                    type="button"
                    @click="detailsOpen = !detailsOpen"
                    :aria-expanded="detailsOpen.toString()"
                    title="{{ __('Contact & lead details') }}"
                    class="flex size-8.5 items-center justify-center rounded-control border border-line text-navy transition-colors hover:border-teal hover:text-teal xl:hidden"
                >
                    <span class="sr-only">{{ __('Toggle contact details') }}</span>
                    <x-ui.icon name="info" size="16px" />
                </button>
            </div>
        </header>

        {{-- ── Scrollable Chat Timeline ─────────────────────────────────────── --}}
        <div
            aria-label="{{ __('Messages') }}"
            class="min-h-0 flex-1 space-y-4 overflow-y-auto px-4 py-5 sm:px-6"
        >
            @foreach ($conversation->messages as $message)
                @php
                    $dateKey = $message->occurred_at?->toDateString();
                    $dateLabel = match (true) {
                        $message->occurred_at === null => null,
                        $message->occurred_at->isToday() => __('Today'),
                        $message->occurred_at->isYesterday() => __('Yesterday'),
                        default => $message->occurred_at->format('j M Y'),
                    };
                @endphp

                @if ($dateLabel && $dateKey !== $lastDate)
                    @php $lastDate = $dateKey; @endphp
                    <div class="flex items-center gap-3 py-1">
                        <span class="h-px flex-1 bg-line-soft"></span>
                        <span class="rounded-full bg-white px-3 py-0.5 text-[11px] font-medium text-muted shadow-2xs dark:bg-white/6">
                            {{ $dateLabel }}
                        </span>
                        <span class="h-px flex-1 bg-line-soft"></span>
                    </div>
                @endif

                @if ($message->direction === 'note')
                    <article class="mx-auto max-w-2xl rounded-card border border-amber-200 bg-amber-50 px-4 py-3 text-amber-950 shadow-2xs dark:border-amber-500/35 dark:bg-amber-950/35 dark:text-amber-100">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-semibold text-amber-800 dark:text-amber-300">
                            <span class="inline-flex items-center gap-1.5">
                                <x-ui.icon name="lock-simple" size="13px" />
                                {{ __('Internal note') }}
                                @if ($message->author)
                                    · {{ $message->author->name }}
                                @endif
                            </span>
                            <time datetime="{{ $message->occurred_at?->toIso8601String() }}" class="font-normal">
                                {{ $message->occurred_at?->format('H:i') }}
                            </time>
                        </div>
                        <p class="mt-1.5 whitespace-pre-wrap break-words text-meta">{{ $message->body }}</p>
                    </article>
                @elseif ($message->direction === 'outbound')
                    <div class="flex flex-col items-end">
                        <article class="max-w-[85%] rounded-2xl rounded-ee-sm bg-teal px-4 py-3 text-white shadow-xs sm:max-w-[75%]">
                            @if ($message->subject)
                                <p class="mb-1 text-xs font-semibold text-white/90">{{ $message->subject }}</p>
                            @endif
                            @if ($message->body !== '')
                                <p class="whitespace-pre-wrap break-words text-meta text-white">{{ $message->body }}</p>
                            @endif
                            @foreach ($message->attachments as $file)
                                <a href="{{ route('admin.inbox.attachments.download', $file) }}" class="mt-2 flex items-center gap-2 rounded-control border border-white/30 px-3 py-2 text-meta text-white underline" download>
                                    <x-ui.icon name="paperclip" size="16px" /> {{ $file->filename }}
                                </a>
                            @endforeach
                        </article>

                        <div class="mt-1 flex flex-wrap items-center justify-end gap-1.5 px-1 text-[11px] text-muted">
                            @if ($message->author)
                                <span>{{ $message->author->name }}</span>
                                <span>·</span>
                            @endif
                            <time datetime="{{ $message->occurred_at?->toIso8601String() }}">
                                {{ $message->occurred_at?->format('H:i') }}
                            </time>
                            @if ($message->status === 'failed')
                                <span class="inline-flex items-center gap-1 font-semibold text-red-600 dark:text-red-400">
                                    · {{ __('Failed:') }} {{ $message->error }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-teal">
                                    · {{ __('Sent via :channel', ['channel' => ucfirst($message->channel)]) }}
                                    <x-ui.icon name="check" size="11px" />
                                </span>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="flex flex-col items-start">
                        <article class="inbox-bubble-in max-w-[85%] rounded-2xl rounded-es-sm border border-line bg-white px-4 py-3 text-ink shadow-2xs sm:max-w-[75%]">
                            @if ($message->subject)
                                <p class="mb-1 text-xs font-semibold text-navy">{{ $message->subject }}</p>
                            @endif
                            <p class="whitespace-pre-wrap break-words text-meta text-navy">{{ $message->body }}</p>
                        </article>

                        <div class="mt-1 flex items-center gap-1.5 px-1 text-[11px] text-muted">
                            <span>{{ $conversation->displayName() }}</span>
                            <span>·</span>
                            <time datetime="{{ $message->occurred_at?->toIso8601String() }}">
                                {{ $message->occurred_at?->format('H:i') }}
                            </time>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        {{-- ── Unified Tabbed Composer ──────────────────────────────────────── --}}
        <x-admin.inbox.composer
            :conversation="$conversation"
            :quick-replies="$quickReplies"
            :catalogue-items="$catalogueItems"
            :whatsapp-templates="$whatsappTemplates"
        />
    @endif
</section>
