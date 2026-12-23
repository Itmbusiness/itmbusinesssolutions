@props([
    'conversation',
    'quickReplies' => [],
    'catalogueItems' => [],
    'whatsappTemplates' => [],
])

@php
    $channelLabel = match ($conversation->channel) {
        'whatsapp' => 'WhatsApp',
        'email' => 'Email',
        'messenger' => 'Messenger',
        'instagram' => 'Instagram',
        default => 'Website',
    };
    $isWhatsapp = $conversation->channel === 'whatsapp';
    $hoursRemaining = $conversation->replyWindowHoursRemaining();
    $windowExpired = $hoursRemaining === 0;
    $emailLike = in_array($conversation->channel, ['email', 'website'], true);
    $fallbackEmail = $conversation->contact_email ?: $conversation->lead?->email;
    $composerStyle = match ($conversation->channel) {
        'whatsapp' => 'inbox-input-whatsapp',
        'messenger' => 'inbox-input-messenger',
        'instagram' => 'inbox-input-instagram',
        default => 'inbox-input-email',
    };
    $defaultMode = ($isWhatsapp && ($windowExpired || $errors->has('template'))) ? 'template' : 'reply';
    $defaultTemplateId = old('template_id', $whatsappTemplates[0]['id'] ?? 'custom');
@endphp

<div
    x-data="{
        mode: @js($defaultMode),
        showReplies: false,
        showCatalogue: false,
        selectedFiles: '',
        templates: @js($whatsappTemplates),
        selectedTemplateId: @js((string) $defaultTemplateId),
        templateParams: [@js($conversation->displayName()), '', '', '', ''],
        get activeTemplate() {
            return this.templates.find(t => String(t.id) === String(this.selectedTemplateId)) || null;
        },
        get renderedPreview() {
            const tpl = this.activeTemplate;
            if (!tpl) return '';
            let body = tpl.body_text || '';
            for (let i = 0; i < (tpl.parameter_count || 0); i++) {
                const token = '{' + '{' + (i + 1) + '}' + '}';
                const val = (this.templateParams[i] || '').trim() || token;
                body = body.split(token).join(val);
            }
            return [tpl.header_text, body, tpl.footer_text].filter(Boolean).join('\n\n');
        },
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
        <div class="flex flex-wrap items-center gap-1" role="tablist" aria-label="{{ __('Composer mode') }}">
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

            @if ($isWhatsapp)
                <button
                    type="button"
                    role="tab"
                    :aria-selected="(mode === 'template').toString()"
                    @click="mode = 'template'"
                    :class="mode === 'template'
                        ? 'border-emerald-600 text-emerald-700 dark:text-emerald-300 font-semibold'
                        : 'border-transparent text-muted hover:text-navy'"
                    class="inline-flex items-center gap-1.5 border-b-2 px-2.5 py-1 text-xs transition-colors"
                >
                    <x-ui.icon name="whatsapp-logo" size="14px" />
                    <span>{{ __('WhatsApp template') }}</span>
                    @if ($windowExpired)
                        <span class="rounded-full bg-emerald-100 px-1.5 py-0.25 text-[10px] font-semibold text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-200">{{ __('Reopen') }}</span>
                    @endif
                </button>
            @endif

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

        <div class="flex flex-wrap items-center gap-2" x-show="mode !== 'template'">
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
                            {{ __('Insert ITM reply snippet') }}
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
                        <button type="button" @click="insertSnippet(@js($item->shareText()))" class="flex w-full items-center gap-2 rounded-control px-2 py-2 text-start hover:bg-page">
                            <img src="{{ $item->imageUrl() }}" alt="" width="42" height="42" loading="lazy" class="size-10 rounded-control object-cover">
                            <span class="min-w-0"><span class="block truncate text-meta font-semibold text-navy">{{ $offer?->name }}</span><span class="block text-xs text-muted">{{ $item->price() ?? __('Quote after assessment') }}</span></span>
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

        @if ($errors->has('body') || $errors->has('files'))
            <p class="mb-2 text-xs text-problem" role="alert">{{ $errors->first('body') ?: $errors->first('files') }}</p>
        @endif

        @if ($windowExpired)
            <div class="mb-2 flex flex-wrap items-center justify-between gap-2 rounded-control border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900 dark:border-amber-500/35 dark:bg-amber-950/40 dark:text-amber-200">
                <div class="flex min-w-0 items-center gap-2">
                    <x-ui.icon name="warning" size="15px" class="flex-none text-amber-600 dark:text-amber-300" />
                    @if ($isWhatsapp)
                        <span>{{ __('The 24-hour WhatsApp window has closed. Send an approved WhatsApp template to reopen this chat.') }}</span>
                    @else
                        <span>{{ __('Meta’s 24-hour :channel reply window has closed. Wait for a new message or follow up by email.', ['channel' => $channelLabel]) }}</span>
                    @endif
                </div>

                @if ($isWhatsapp)
                    <button
                        type="button"
                        @click="mode = 'template'"
                        class="inline-flex shrink-0 items-center gap-1 rounded-control bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white transition-colors hover:bg-emerald-700"
                    >
                        <x-ui.icon name="whatsapp-logo" size="13px" />
                        <span>{{ __('Use WhatsApp template') }}</span>
                    </button>
                @elseif ($fallbackEmail)
                    <button
                        type="button"
                        @click="openComposeEmail(@js($fallbackEmail), @js($conversation->contact_name ?? ''))"
                        class="inline-flex shrink-0 items-center gap-1 rounded-control bg-teal px-2.5 py-1 text-xs font-semibold text-white transition-colors hover:bg-teal-hover"
                    >
                        <x-ui.icon name="envelope-simple" size="13px" />
                        <span>{{ __('Follow up via Email') }}</span>
                    </button>
                @endif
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

    {{-- ── WhatsApp Template Mode Form (Works Outside 24h Window) ──────── --}}
    @if ($isWhatsapp)
        <div x-cloak x-show="mode === 'template'" class="mt-2.5">
            @if ($errors->has('template') || $errors->has('custom_name'))
                <p class="mb-2 text-xs text-problem" role="alert">{{ $errors->first('template') ?: $errors->first('custom_name') }}</p>
            @endif

            <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2 rounded-control border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-xs text-emerald-950 dark:border-emerald-700/40 dark:bg-emerald-950/35 dark:text-emerald-200">
                <span class="flex items-center gap-1.5">
                    <x-ui.icon name="check-circle" weight="fill" size="14px" class="flex-none text-emerald-600 dark:text-emerald-400" />
                    {{ __('Meta-approved templates work anytime, even after the 24-hour window closes. Free-form chat reopens once the client replies.') }}
                </span>

                <form method="POST" action="{{ route('admin.inbox.whatsapp-templates.sync') }}" class="shrink-0">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1 rounded-control border border-emerald-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-emerald-800 transition-colors hover:border-emerald-500 hover:bg-emerald-50 dark:border-emerald-600/50 dark:bg-white/10 dark:text-emerald-200"
                    >
                        <x-ui.icon name="arrows-clockwise" size="12px" />
                        <span>{{ __('Sync from Meta') }}</span>
                    </button>
                </form>
            </div>

            <form method="POST" action="{{ route('admin.inbox.template', $conversation) }}" class="space-y-2.5">
                @csrf

                <div class="grid gap-2.5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="wa-template-select" class="mb-1 block text-xs font-semibold text-navy">
                            {{ __('Approved Meta template') }}
                        </label>
                        <select
                            id="wa-template-select"
                            name="template_id"
                            x-model="selectedTemplateId"
                            class="input min-h-9.5! py-1.5! text-xs!"
                        >
                            @foreach ($whatsappTemplates as $tpl)
                                <option value="{{ $tpl['id'] }}">
                                    {{ $tpl['name'] }} ({{ $tpl['language'] }}) · {{ $tpl['category'] }}
                                </option>
                            @endforeach
                            <option value="">{{ __('Enter custom approved template name…') }}</option>
                        </select>
                    </div>

                    <template x-if="!activeTemplate">
                        <div class="contents">
                            <div>
                                <label for="wa-custom-name" class="mb-1 block text-xs font-semibold text-navy">{{ __('Template name') }}</label>
                                <input
                                    id="wa-custom-name"
                                    type="text"
                                    name="custom_name"
                                    value="{{ old('custom_name') }}"
                                    placeholder="e.g. quote_ready"
                                    class="input min-h-9.5! py-1.5! font-mono text-xs!"
                                />
                            </div>
                            <div>
                                <label for="wa-custom-lang" class="mb-1 block text-xs font-semibold text-navy">{{ __('Language code') }}</label>
                                <input
                                    id="wa-custom-lang"
                                    type="text"
                                    name="custom_language"
                                    value="{{ old('custom_language', 'en_US') }}"
                                    placeholder="en_US"
                                    class="input min-h-9.5! py-1.5! font-mono text-xs!"
                                />
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Dynamic {{1}}, {{2}} variable inputs --}}
                <template x-if="activeTemplate && activeTemplate.parameter_count > 0">
                    <div class="grid gap-2 sm:grid-cols-2">
                        <template x-for="idx in activeTemplate.parameter_count" :key="idx">
                            <div>
                                <label :for="`wa-param-${idx}`" class="mb-1 block text-[11px] font-semibold text-navy" x-text="'Variable {' + '{' + idx + '}' + '}'"></label>
                                <input
                                    :id="`wa-param-${idx}`"
                                    type="text"
                                    :name="`parameters[${idx - 1}]`"
                                    x-model="templateParams[idx - 1]"
                                    required
                                    class="input min-h-9! py-1! text-xs!"
                                    :placeholder="'Value for {' + '{' + idx + '}' + '}'"
                                />
                            </div>
                        </template>
                    </div>
                </template>

                {{-- Live message preview --}}
                <template x-if="activeTemplate">
                    <div class="rounded-control border border-emerald-200/80 bg-page/80 px-3 py-2 text-xs text-navy dark:border-emerald-700/35 dark:bg-white/5">
                        <p class="text-[10px] font-semibold uppercase tracking-widest text-muted">{{ __('Message preview') }}</p>
                        <p class="mt-1 whitespace-pre-wrap leading-relaxed" x-text="renderedPreview"></p>
                    </div>
                </template>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[11px] text-muted">
                        {{ __('Meta bills per delivered WhatsApp template (Utility templates are lowest cost).') }}
                    </span>
                    <button
                        type="submit"
                        class="inline-flex min-h-9.5 items-center gap-1.5 rounded-control bg-emerald-600 px-4 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-700"
                    >
                        <x-ui.icon name="whatsapp-logo" size="15px" />
                        <span>{{ __('Send WhatsApp template') }}</span>
                    </button>
                </div>
            </form>
        </div>
    @endif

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
