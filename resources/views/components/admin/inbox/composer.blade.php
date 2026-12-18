@props([
    'conversation',
    'quickReplies' => [],
    'catalogueItems' => [],
])

@php
    $channelLabel = match ($conversation->channel) {
        'whatsapp' => 'WhatsApp',
        'email' => 'Email',
        'messenger' => 'Messenger',
        'instagram' => 'Instagram',
        default => 'Website',
    };
    $hoursRemaining = $conversation->replyWindowHoursRemaining();
    $windowExpired = $hoursRemaining === 0;
    $emailLike = in_array($conversation->channel, ['email', 'website'], true);
    $composerStyle = match ($conversation->channel) {
        'whatsapp' => 'inbox-input-whatsapp',
        'messenger' => 'inbox-input-messenger',
        'instagram' => 'inbox-input-instagram',
        default => 'inbox-input-email',
    };
@endphp

<div
    x-data="{
        mode: 'reply',
        showReplies: false,
        showCatalogue: false,
        selectedFiles: '',
        insertSnippet(text) {
            const target = this.mode === 'reply' ? this.$refs.replyBody : this.$refs.noteBody;
            if (!target) return;
            target.value = target.value.trim() ? target.value.trimEnd() + '\n\n' + text : text;
            this.showReplies = false;
            this.showCatalogue = false;
            target.focus();
        },
        submitOnShortcut(event, formRef) {
            if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
                event.preventDefault();
                this.$refs[formRef]?.requestSubmit();
            }
        }
    }"
    class="inbox-composer flex-none border-t border-line bg-white px-4 pt-2.5 pb-3.5"
    :class="mode === 'note' ? 'inbox-composer-note' : ''"
>
    {{-- ── Mode Tabs + Quick Replies Toolbar ────────────────────────────── --}}
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line-soft pb-2">
        <div class="flex items-center gap-1" role="tablist" aria-label="{{ __('Composer mode') }}">
            <button
                type="button"
                role="tab"
                :aria-selected="(mode === 'reply').toString()"
                @click="mode = 'reply'"
                :class="mode === 'reply'
                    ? 'border-teal text-teal font-semibold'
                    : 'border-transparent text-muted hover:text-navy'"
                class="inline-flex items-center gap-1.5 border-b-2 px-2.5 py-1 text-xs transition-colors"
            >
                <x-ui.icon name="paper-plane-tilt" size="14px" />
                <span>{{ __('Reply via :channel', ['channel' => $channelLabel]) }}</span>
            </button>

            <button
                type="button"
                role="tab"
                :aria-selected="(mode === 'note').toString()"
                @click="mode = 'note'"
                :class="mode === 'note'
                    ? 'border-amber-500 text-amber-800 dark:text-amber-300 font-semibold'
                    : 'border-transparent text-muted hover:text-navy'"
                class="inline-flex items-center gap-1.5 border-b-2 px-2.5 py-1 text-xs transition-colors"
            >
                <x-ui.icon name="lock-simple" size="14px" />
                <span>{{ __('Internal note') }}</span>
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
        @if (! empty($quickReplies))
            <div class="relative" @click.outside="showReplies = false">
                <button
                    type="button"
                    @click="showReplies = !showReplies"
                    :aria-expanded="showReplies.toString()"
                    class="inline-flex items-center gap-1.5 rounded-control border border-line px-2.5 py-1 text-xs font-medium text-navy transition-colors hover:border-teal hover:text-teal"
                >
                    <x-ui.icon name="lightning" size="13px" class="text-gold" />
                    <span>{{ __('Quick replies') }}</span>
                    <x-ui.icon name="caret-down" size="12px" />
                </button>

                <div
                    x-cloak
                    x-show="showReplies"
                    class="inbox-popover absolute end-0 bottom-full z-30 mb-2 w-72 rounded-card border border-line bg-white p-1.5 shadow-lg"
                >
                    <p class="px-2.5 py-1 text-[11px] font-semibold uppercase tracking-widest text-muted">
                        {{ __('Insert ITM template') }}
                    </p>
                    @foreach ($quickReplies as $reply)
                        <button
                            type="button"
                            @click="insertSnippet(@js($reply['body']))"
                            class="block w-full rounded-control px-2.5 py-2 text-start transition-colors hover:bg-page dark:hover:bg-white/6"
                        >
                            <span class="block text-xs font-semibold text-navy">{{ $reply['label'] }}</span>
                            <span class="mt-0.5 block truncate text-[11px] text-muted">{{ $reply['title'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif
            <div class="relative" x-show="mode === 'reply'" @click.outside="showCatalogue = false">
                <button type="button" @click="showCatalogue = !showCatalogue" :aria-expanded="showCatalogue.toString()"
                    class="inline-flex min-h-9 items-center gap-1.5 rounded-control border border-line px-2.5 py-1 text-xs font-medium text-navy hover:border-teal hover:text-teal">
                    <x-ui.icon name="storefront" size="15px" /> {{ __('Catalogue') }}
                </button>
                <div x-cloak x-show="showCatalogue" class="inbox-popover absolute end-0 bottom-full z-30 mb-2 max-h-64 w-80 overflow-y-auto rounded-card border border-line bg-white p-2 shadow-lg">
                    <p class="px-2 py-1 text-xs font-semibold text-navy">{{ __('Share an offer') }}</p>
                    @forelse ($catalogueItems as $item)
                        @php $offer = $item->source(); @endphp
                        <button type="button" @click="insertSnippet(@js($item->shareText()))" class="block w-full rounded-control px-2 py-2 text-start hover:bg-page">
                            <span class="block text-meta font-semibold text-navy">{{ $offer?->name }}</span>
                            <span class="text-xs text-muted">{{ $item->price() ?? __('Quote after assessment') }}</span>
                        </button>
                    @empty
                        <p class="px-2 py-3 text-xs text-muted">{{ __('No active offers yet.') }}</p>
                    @endforelse
                    <a href="{{ route('admin.catalogue.index') }}" class="block border-t border-line px-2 py-2 text-xs font-semibold text-teal">{{ __('Manage catalogue') }} &rarr;</a>
                </div>
            </div>
        </div>
    </div>

    {{-- ── Reply Mode Form ──────────────────────────────────────────────── --}}
    <form
        x-show="mode === 'reply'"
        x-ref="replyForm"
        method="POST"
        enctype="multipart/form-data"
        action="{{ route('admin.inbox.reply', $conversation) }}"
        class="mt-2.5"
    >
        @csrf

        @if ($errors->any())
            <p class="mb-2 text-xs text-problem" role="alert">{{ $errors->first() }}</p>
        @endif

        @if ($windowExpired)
            <div class="mb-2 flex items-center gap-2 rounded-control border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs text-amber-900 dark:border-amber-500/35 dark:bg-amber-950/40 dark:text-amber-200">
                <x-ui.icon name="warning" size="15px" class="flex-none text-amber-600 dark:text-amber-300" />
                <span>{{ __('The 24-hour Meta reply window has closed. Replies may be rejected until the contact messages again.') }}</span>
            </div>
        @endif

        @if ($emailLike)
            <label for="reply-subject" class="mb-1 block text-xs font-semibold text-navy">{{ __('Subject') }}</label>
            <input id="reply-subject" name="subject" type="text" maxlength="255" value="{{ old('subject') }}"
                placeholder="{{ __('Re: Your ITM Business Solutions enquiry') }}" class="input mb-2 text-meta!" />
        @endif

        <label for="reply-body" class="sr-only">{{ __('Message') }}</label>
        <textarea
            id="reply-body"
            x-ref="replyBody"
            name="body"
            rows="3"
            maxlength="4000"
            @keydown="submitOnShortcut($event, 'replyForm')"
            placeholder="{{ $emailLike ? __('Write your email…') : __('Message :name on :channel…', ['name' => $conversation->displayName(), 'channel' => $channelLabel]) }}"
            class="input {{ $composerStyle }} min-h-20! resize-y py-2! text-meta!"
        >{{ old('body') }}</textarea>

        <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2">
            <div class="flex min-w-0 items-center gap-2">
                <label for="reply-files" class="inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-control border border-line px-3 py-1.5 text-xs font-semibold text-navy hover:border-teal hover:text-teal">
                    <x-ui.icon name="paperclip" size="16px" /> {{ __('Attach file') }}
                </label>
                <input id="reply-files" name="files[]" type="file" accept=".jpg,.jpeg,.png,.pdf" @if ($emailLike) multiple @endif
                    class="sr-only" @change="selectedFiles = Array.from($event.target.files).map(file => file.name).join(', ')" />
                <span class="max-w-40 truncate text-xs text-muted" x-text="selectedFiles" aria-live="polite"></span>
            </div>
            <x-ui.button type="submit" icon="paper-plane-tilt" class="min-h-9.5! px-4! py-1.5! text-xs!">
                {{ $emailLike ? __('Send email') : __('Send message') }}
            </x-ui.button>
        </div>
        <p class="mt-1.5 text-xs text-muted">{{ $emailLike ? __('Up to 5 JPG, PNG or PDF files; 20 MB total.') : __('One JPG, PNG or PDF file, up to 10 MB. Text is sent with the file where supported.') }}</p>
    </form>

    {{-- ── Internal Note Mode Form ──────────────────────────────────────── --}}
    <form
        x-cloak
        x-show="mode === 'note'"
        x-ref="noteForm"
        method="POST"
        action="{{ route('admin.inbox.notes.store', $conversation) }}"
        class="mt-2.5"
    >
        @csrf

        <div class="mb-2 flex items-center gap-2 rounded-control border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs text-amber-900 dark:border-amber-500/35 dark:bg-amber-950/40 dark:text-amber-200">
            <x-ui.icon name="lock-simple" size="14px" class="flex-none text-amber-600 dark:text-amber-300" />
            <span>{{ __('Internal note for ITM Business Solutions staff — never sent to the client.') }}</span>
        </div>

        <label for="note-body" class="sr-only">{{ __('Note for ITM Business Solutions staff') }}</label>
        <textarea
            id="note-body"
            x-ref="noteBody"
            name="body"
            rows="3"
            required
            maxlength="10000"
            @keydown="submitOnShortcut($event, 'noteForm')"
            placeholder="{{ __('Add handover context, follow-up reminder, or internal notes…') }}"
            class="input min-h-20! resize-y border-amber-300! bg-amber-50/50! py-2! text-meta! dark:border-amber-500/40! dark:bg-amber-950/25!"
        ></textarea>

        <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs text-muted">{{ __('Press Ctrl + Enter to save note') }}</span>
            <button
                type="submit"
                class="inline-flex min-h-9.5 items-center gap-2 rounded-control bg-amber-600 px-4 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-amber-700"
            >
                <x-ui.icon name="note-pencil" size="14px" />
                <span>{{ __('Save note') }}</span>
            </button>
        </div>
    </form>
</div>
