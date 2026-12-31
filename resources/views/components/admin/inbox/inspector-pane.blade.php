@props([
    'conversation' => null,
    'assignees' => [],
    'leads' => [],
])

@if ($conversation)
    @php
        $whatsappUrl = $conversation->contact_phone
            ? \App\Support\WhatsAppLink::url($conversation->contact_phone, __('Hello :name, following up from ITM Business Solutions.', ['name' => $conversation->displayName()]))
            : null;
        $isAssignedToMe = $conversation->assigned_to === auth()->id();
    @endphp

    {{-- Mobile/Laptop Backdrop for Slide-Over Inspector --}}
    <div
        x-cloak
        x-show="detailsOpen"
        @click="detailsOpen = false"
        class="fixed inset-0 z-40 bg-navy-900/50 backdrop-blur-xs xl:hidden"
        aria-hidden="true"
    ></div>

    <aside
        aria-label="{{ __('Conversation details') }}"
        :class="detailsOpen ? 'translate-x-0' : 'translate-x-full xl:translate-x-0'"
        class="inbox-pane fixed inset-y-0 end-0 z-50 flex h-full w-80 flex-none flex-col overflow-y-auto border-s border-line bg-white transition-transform duration-200 xl:static xl:z-auto xl:w-76"
    >
        {{-- ── Contact Summary Header ───────────────────────────────────────── --}}
        <div class="border-b border-line-soft px-5 py-5 text-center">
            <div class="flex items-center justify-end xl:hidden">
                <button
                    type="button"
                    @click="detailsOpen = false"
                    class="flex size-8 items-center justify-center rounded-control text-muted hover:bg-page hover:text-navy"
                >
                    <span class="sr-only">{{ __('Close details') }}</span>
                    <x-ui.icon name="x" size="16px" />
                </button>
            </div>

            <div class="relative mx-auto inline-flex">
                <span class="flex size-14 items-center justify-center rounded-full bg-navy/10 text-base font-semibold text-navy dark:bg-white/10 dark:text-white">
                    {{ $conversation->initials() }}
                </span>
                <x-admin.inbox.channel-icon
                    :channel="$conversation->channel"
                    size="dot"
                    class="absolute -bottom-0.5 -end-0.5"
                />
            </div>

            <h3 class="mt-3 truncate text-base font-semibold text-navy">{{ $conversation->displayName() }}</h3>

            @if ($conversation->contact_phone)
                <p class="mt-0.5 text-xs text-muted">{{ $conversation->contact_phone }}</p>
            @endif
            @if ($conversation->contact_email)
                <p class="mt-0.5 truncate text-xs text-muted">{{ $conversation->contact_email }}</p>
            @endif

            <div class="mt-3 flex flex-wrap justify-center gap-2">
                @if ($whatsappUrl)
                    <a
                        href="{{ $whatsappUrl }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1.5 rounded-control border border-line px-3 py-1.5 text-xs font-semibold text-navy no-underline transition-colors hover:border-emerald-500 hover:text-emerald-700 hover:no-underline dark:hover:text-emerald-300"
                    >
                        <x-ui.icon name="whatsapp-logo" size="14px" class="text-emerald-600 dark:text-emerald-400" />
                        <span>{{ __('Open WhatsApp') }}</span>
                        <x-ui.icon name="arrow-up-right" size="12px" />
                    </a>
                @elseif ($conversation->contact_email)
                    <button
                        type="button"
                        @click="openComposeEmail(@js($conversation->contact_email), @js($conversation->contact_name ?? ''))"
                        class="inline-flex items-center gap-1.5 rounded-control border border-line px-3 py-1.5 text-xs font-semibold text-navy transition-colors hover:border-teal hover:text-teal"
                    >
                        <x-ui.icon name="envelope-simple" size="14px" class="text-teal" />
                        <span>{{ __('Email contact') }}</span>
                    </button>
                @endif
            </div>
        </div>

        <div class="space-y-5 p-4">
            {{-- ── Quick Assign to Me Shortcut ──────────────────────────────── --}}
            @if (! $isAssignedToMe)
                <form method="POST" action="{{ route('admin.inbox.update', $conversation) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="assigned_to" value="{{ auth()->id() }}">
                    <button
                        type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-control border border-teal/40 bg-teal-tint/60 px-3 py-2 text-xs font-semibold text-teal-700 transition-colors hover:bg-teal hover:text-white dark:bg-teal/15 dark:text-teal-200 dark:hover:bg-teal dark:hover:text-white"
                    >
                        <x-ui.icon name="user-check" size="15px" />
                        <span>{{ __('Assign to me') }}</span>
                    </button>
                </form>
            @endif

            {{-- ── Linked Quotation Lead Context ────────────────────────────── --}}
            @if ($conversation->lead)
                <div class="rounded-card border border-teal-tint-line bg-teal-tint/45 p-3.5 dark:border-teal/35 dark:bg-teal/15">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-xs font-semibold text-navy">{{ $conversation->lead->reference }}</span>
                        <x-ui.badge :variant="$conversation->lead->status->badge()">
                            {{ $conversation->lead->status->label() }}
                        </x-ui.badge>
                    </div>
                    <p class="mt-2 text-xs font-semibold text-navy">
                        {{ $conversation->lead->service?->name ?? __('General quotation request') }}
                    </p>
                    <p class="mt-1 text-[11px] text-muted">
                        @if ($conversation->lead->first_responded_at)
                            {{ __('First response recorded') }} · {{ $conversation->lead->first_responded_at->diffForHumans() }}
                        @else
                            {{ __('Awaiting first recorded response') }}
                        @endif
                    </p>
                    <a
                        href="{{ route('admin.leads.show', $conversation->lead) }}"
                        class="mt-2.5 inline-flex items-center gap-1 text-xs font-semibold text-teal hover:underline"
                    >
                        {{ __('View full lead') }} →
                    </a>
                </div>
            @endif

            {{-- ── Routing & Contact Form ───────────────────────────────────── --}}
            <form method="POST" action="{{ route('admin.inbox.update', $conversation) }}" class="space-y-3.5">
                @csrf
                @method('PATCH')

                <p class="text-[11px] font-semibold uppercase tracking-widest text-muted">{{ __('Routing & lead') }}</p>

                <div class="grid grid-cols-2 gap-2.5">
                    <x-ui.field :label="__('Status')" for="conversation-status">
                        <x-ui.select id="conversation-status" name="status" class="min-h-9.5! py-1.5! text-xs!">
                            @foreach (['open' => __('Open'), 'pending' => __('Waiting'), 'closed' => __('Closed')] as $value => $label)
                                <option value="{{ $value }}" @selected($conversation->status === $value)>{{ $label }}</option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>

                    <x-ui.field :label="__('Assigned to')" for="conversation-assignee">
                        <x-ui.select id="conversation-assignee" name="assigned_to" class="min-h-9.5! py-1.5! text-xs!">
                            <option value="">{{ __('Unassigned') }}</option>
                            @foreach ($assignees as $assignee)
                                <option value="{{ $assignee->id }}" @selected($conversation->assigned_to === $assignee->id)>
                                    {{ $assignee->name }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </x-ui.field>
                </div>

                <x-ui.field :label="__('Linked lead')" for="conversation-lead">
                    <x-ui.select id="conversation-lead" name="lead_id" class="min-h-9.5! py-1.5! text-xs!">
                        <option value="">{{ __('No linked lead') }}</option>
                        @foreach ($leads as $lead)
                            <option value="{{ $lead->id }}" @selected($conversation->lead_id === $lead->id)>
                                {{ $lead->reference }} · {{ $lead->name }}
                            </option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>

                <div class="border-t border-line-soft pt-3.5">
                    <p class="mb-3 text-[11px] font-semibold uppercase tracking-widest text-muted">{{ __('Contact details') }}</p>

                    <div class="space-y-3">
                        <x-ui.field :label="__('Name')" for="contact-name">
                            <x-ui.input id="contact-name" name="contact_name" :value="old('contact_name', $conversation->contact_name)" class="min-h-9.5! py-1.5! text-xs!" />
                        </x-ui.field>

                        <x-ui.field :label="__('Email')" for="contact-email">
                            <x-ui.input id="contact-email" type="email" name="contact_email" :value="old('contact_email', $conversation->contact_email)" class="min-h-9.5! py-1.5! text-xs!" />
                        </x-ui.field>

                        <x-ui.field :label="__('Phone')" for="contact-phone">
                            <x-ui.input id="contact-phone" name="contact_phone" :value="old('contact_phone', $conversation->contact_phone)" class="min-h-9.5! py-1.5! text-xs!" />
                        </x-ui.field>
                    </div>
                </div>

                <x-ui.button type="submit" variant="secondary" block class="min-h-9.5! py-1.5! text-xs!">
                    {{ __('Save details') }}
                </x-ui.button>
            </form>
        </div>
    </aside>
@endif
