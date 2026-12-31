@props([
    'fromEmail' => 'info@itmbusinesssolutions.co.zw',
    'quickReplies' => [],
    'catalogueItems' => [],
    'whatsappTemplates' => [],
])

@php
    $defaultComposeTemplateId = old('template_id', $whatsappTemplates[0]['id'] ?? '');
@endphp

<div
    x-cloak
    x-show="composeOpen"
    x-transition.opacity.duration.150ms
    class="fixed inset-0 z-50 flex justify-end bg-navy/50 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    aria-labelledby="compose-drawer-title"
>
    {{-- Backdrop click closes drawer --}}
    <div class="flex-1" @click="composeOpen = false" aria-hidden="true"></div>

    {{-- Slide-over panel --}}
    <div
        x-show="composeOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        x-data="{
            showQuickReplies: false,
            showCatalogue: false,
            selectedFiles: '',
            templates: @js($whatsappTemplates),
            selectedTemplateId: @js((string) $defaultComposeTemplateId),
            templateParams: ['', '', '', '', ''],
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
            insertTemplate(text) {
                const target = this.$refs.composeBody;
                if (!target) return;
                target.value = target.value.trim() ? target.value.trimEnd() + '\n\n' + text : text;
                this.showQuickReplies = false;
                this.showCatalogue = false;
                target.focus();
            },
            submitOnShortcut(event) {
                if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
                    event.preventDefault();
                    this.$refs.composeForm?.requestSubmit();
                }
            }
        }"
        class="flex h-full w-full max-w-lg flex-col border-s border-line bg-white shadow-2xl dark:bg-navy-900"
    >
        {{-- Drawer Header --}}
        <div class="flex items-center justify-between gap-3 border-b border-line-soft px-5 py-4">
            <div class="flex items-center gap-2.5">
                <span
                    class="inline-flex size-9 items-center justify-center rounded-control"
                    :class="composeChannel === 'whatsapp'
                        ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'
                        : 'bg-teal-100 text-teal dark:bg-teal/20 dark:text-teal-200'"
                >
                    <x-ui.icon x-show="composeChannel !== 'whatsapp'" name="envelope-simple" size="18px" />
                    <x-ui.icon x-cloak x-show="composeChannel === 'whatsapp'" name="whatsapp-logo" size="18px" />
                </span>
                <div>
                    <h2 id="compose-drawer-title" class="text-base font-semibold text-navy" x-text="composeChannel === 'whatsapp' ? '{{ __('New WhatsApp Template') }}' : '{{ __('Compose Email') }}'">
                        {{ __('Compose Email') }}
                    </h2>
                    <p class="text-xs text-muted" x-show="composeChannel !== 'whatsapp'">
                        {{ __('Sending from') }}
                        <span class="font-medium text-navy">{{ $fromEmail }}</span>
                    </p>
                    <p class="text-xs text-muted" x-cloak x-show="composeChannel === 'whatsapp'">
                        {{ __('Start a new WhatsApp chat using a Meta-approved template') }}
                    </p>
                </div>
            </div>

            <button
                type="button"
                @click="composeOpen = false"
                aria-label="{{ __('Close compose drawer') }}"
                class="inline-flex size-8 items-center justify-center rounded-control border border-line text-muted transition-colors hover:border-teal hover:text-navy"
            >
                <x-ui.icon name="x" size="16px" />
            </button>
        </div>

        {{-- Channel Switcher --}}
        <div class="flex gap-1 border-b border-line-soft bg-page/50 px-5 py-2 dark:bg-white/4" role="tablist" aria-label="{{ __('Compose channel') }}">
            <button
                type="button"
                role="tab"
                :aria-selected="(composeChannel === 'email').toString()"
                @click="composeChannel = 'email'"
                :class="composeChannel === 'email'
                    ? 'bg-white text-teal shadow-2xs border-line dark:bg-navy-800 dark:text-teal-200'
                    : 'border-transparent text-muted hover:text-navy'"
                class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-control border px-3 py-1.5 text-xs font-semibold transition-colors"
            >
                <x-ui.icon name="envelope-simple" size="14px" />
                <span>{{ __('Email') }}</span>
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(composeChannel === 'whatsapp').toString()"
                @click="composeChannel = 'whatsapp'"
                :class="composeChannel === 'whatsapp'
                    ? 'bg-white text-emerald-700 shadow-2xs border-line dark:bg-navy-800 dark:text-emerald-300'
                    : 'border-transparent text-muted hover:text-navy'"
                class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-control border px-3 py-1.5 text-xs font-semibold transition-colors"
            >
                <x-ui.icon name="whatsapp-logo" size="14px" />
                <span>{{ __('WhatsApp Template') }}</span>
            </button>
        </div>

        {{-- Email Form Body --}}
        <form
            x-show="composeChannel === 'email'"
            x-ref="composeForm"
            method="POST"
            enctype="multipart/form-data"
            action="{{ route('admin.inbox.compose') }}"
            class="flex min-h-0 flex-1 flex-col"
        >
            @csrf

            <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                @if ($errors->compose->any())
                    <x-ui.alert variant="problem" :title="__('Could not send email')">
                        {{ $errors->compose->first() }}
                    </x-ui.alert>
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="compose-to-email" class="mb-1.5 block text-xs font-semibold text-navy">
                            {{ __('To (Email)') }} <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="compose-to-email"
                            name="to_email"
                            type="email"
                            required
                            autocomplete="email"
                            value="{{ old('to_email', request()->query('to_email')) }}"
                            placeholder="client@company.co.zw"
                            class="input text-sm"
                        >
                        @error('to_email', 'compose')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="compose-to-name" class="mb-1.5 block text-xs font-semibold text-navy">
                            {{ __('Recipient Name') }} <span class="font-normal text-muted">({{ __('optional') }})</span>
                        </label>
                        <input
                            id="compose-to-name"
                            name="to_name"
                            type="text"
                            autocomplete="name"
                            value="{{ old('to_name', request()->query('to_name')) }}"
                            placeholder="e.g. Tendai Moyo"
                            class="input text-sm"
                        >
                        @error('to_name', 'compose')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="compose-subject" class="mb-1.5 block text-xs font-semibold text-navy">
                        {{ __('Subject') }} <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="compose-subject"
                        name="subject"
                        type="text"
                        required
                        value="{{ old('subject', request()->query('subject')) }}"
                        placeholder="e.g. Company Registration Requirements & Quotation"
                        class="input text-sm"
                    >
                    @error('subject', 'compose')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label for="compose-body" class="block text-xs font-semibold text-navy">
                            {{ __('Message') }}
                        </label>

                        <div class="flex items-center gap-2">
                            <div class="relative" @click.outside="showCatalogue = false">
                                <button type="button" @click="showCatalogue = !showCatalogue" class="rounded-control border border-line px-2 py-1 text-xs font-medium text-navy hover:border-teal">{{ __('Catalogue') }}</button>
                                <div x-cloak x-show="showCatalogue" class="absolute end-0 z-20 mt-1 w-72 rounded-card border border-line bg-white p-2 shadow-lg dark:bg-navy-900">
                                    @forelse ($catalogueItems as $item)
                                        @php $offer = $item->source(); @endphp
                                        <button type="button" @click="insertTemplate(@js($item->shareText()))" class="flex w-full items-center gap-2 rounded-control px-2 py-2 text-start text-xs hover:bg-page">
                                            <img src="{{ $item->imageUrl() }}" alt="" width="40" height="40" loading="lazy" class="size-10 rounded-control object-cover">
                                            <span class="min-w-0"><span class="block truncate font-semibold text-navy">{{ $offer?->name }}</span><span class="block text-muted">{{ $item->price() }}</span></span>
                                        </button>
                                    @empty
                                        <p class="p-2 text-xs text-muted">{{ __('No active offers yet.') }}</p>
                                    @endforelse
                                    <a href="{{ route('admin.catalogue.index') }}" class="block border-t border-line px-2 py-2 text-xs font-semibold text-teal">{{ __('Manage catalogue') }}</a>
                                </div>
                            </div>
                            @if (! empty($quickReplies))
                                <div class="relative" @click.outside="showQuickReplies = false">
                                    <button
                                        type="button"
                                        @click="showQuickReplies = !showQuickReplies"
                                        :aria-expanded="showQuickReplies.toString()"
                                        class="inline-flex items-center gap-1 rounded-control border border-line px-2 py-0.5 text-xs font-medium text-navy transition-colors hover:border-teal hover:text-teal"
                                    >
                                        <x-ui.icon name="lightning" size="12px" class="text-gold" />
                                        <span>{{ __('Insert snippet') }}</span>
                                    </button>

                                    <div
                                        x-cloak
                                        x-show="showQuickReplies"
                                        class="absolute end-0 z-20 mt-1.5 max-h-60 w-72 overflow-y-auto rounded-card border border-line bg-white p-1.5 shadow-lg dark:bg-navy-900"
                                    >
                                        @foreach ($quickReplies as $reply)
                                            <button
                                                type="button"
                                                @click="insertTemplate(@js($reply['body'] ?? ''))"
                                                class="block w-full rounded-control px-2.5 py-2 text-start transition-colors hover:bg-page dark:hover:bg-white/6"
                                            >
                                                <span class="block text-xs font-semibold text-navy">{{ $reply['label'] ?? __('Snippet') }}</span>
                                                <span class="mt-0.5 line-clamp-2 block text-[11px] text-muted">{{ $reply['body'] ?? '' }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <textarea
                        id="compose-body"
                        x-ref="composeBody"
                        name="body"
                        rows="9"
                        @keydown="submitOnShortcut($event)"
                        placeholder="{{ __('Write your email message…') }}"
                        class="input min-h-44 resize-y text-sm leading-relaxed"
                    >{{ old('body') }}</textarea>
                    @error('body', 'compose')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                    <div class="mt-3 flex items-center gap-2">
                        <label for="compose-files" class="inline-flex min-h-10 cursor-pointer items-center gap-1 rounded-control border border-line px-3 py-1.5 text-xs font-semibold text-navy hover:border-teal">{{ __('Attach files') }}</label>
                        <input id="compose-files" name="files[]" type="file" accept=".jpg,.jpeg,.png,.pdf" multiple class="sr-only" @change="selectedFiles = Array.from($event.target.files).map(file => file.name).join(', ')" />
                        <span class="min-w-0 truncate text-xs text-muted" x-text="selectedFiles" aria-live="polite"></span>
                    </div>
                    <p class="mt-1 text-xs text-muted">{{ __('Up to 5 JPG, PNG or PDF files; 20 MB total. Write a message or attach a file.') }}</p>
                    <p class="mt-1.5 text-[11px] text-muted">
                        {{ __('Sent via cPanel SMTP and tracked in your Shared Inbox. Client replies automatically land in this same thread.') }}
                    </p>
                </div>
            </div>

            {{-- Footer Actions --}}
            <div class="flex items-center justify-between gap-3 border-t border-line-soft bg-page/60 px-5 py-3.5 dark:bg-white/4">
                <span class="hidden text-[11px] text-muted sm:inline">{{ __('Ctrl + Enter to send') }}</span>
                <div class="ms-auto flex items-center gap-2">
                    <button
                        type="button"
                        @click="composeOpen = false"
                        class="rounded-control border border-line px-3.5 py-2 text-xs font-semibold text-navy transition-colors hover:border-teal hover:text-teal"
                    >
                        {{ __('Cancel') }}
                    </button>
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 rounded-control bg-teal px-4 py-2 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-teal-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal"
                    >
                        <x-ui.icon name="paper-plane-tilt" size="14px" />
                        <span>{{ __('Send Email') }}</span>
                    </button>
                </div>
            </div>
        </form>

        {{-- WhatsApp Template Form Body --}}
        <form
            x-cloak
            x-show="composeChannel === 'whatsapp'"
            method="POST"
            action="{{ route('admin.inbox.compose-whatsapp') }}"
            class="flex min-h-0 flex-1 flex-col"
        >
            @csrf

            <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
                @if ($errors->composeWhatsapp->any())
                    <x-ui.alert variant="problem" :title="__('Could not send WhatsApp template')">
                        {{ $errors->composeWhatsapp->first() }}
                    </x-ui.alert>
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="compose-wa-phone" class="mb-1.5 block text-xs font-semibold text-navy">
                            {{ __('WhatsApp Number') }} <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <input
                            id="compose-wa-phone"
                            name="to_phone"
                            type="tel"
                            required
                            value="{{ old('to_phone', request()->query('to_phone')) }}"
                            placeholder="+263775423197"
                            class="input text-sm"
                        >
                        @error('to_phone', 'composeWhatsapp')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="compose-wa-name" class="mb-1.5 block text-xs font-semibold text-navy">
                            {{ __('Recipient Name') }} <span class="font-normal text-muted">({{ __('optional') }})</span>
                        </label>
                        <input
                            id="compose-wa-name"
                            name="to_name"
                            type="text"
                            value="{{ old('to_name', request()->query('to_name')) }}"
                            placeholder="e.g. Tendai Moyo"
                            class="input text-sm"
                        >
                    </div>
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label for="compose-wa-template" class="block text-xs font-semibold text-navy">
                            {{ __('Approved Meta Template') }} <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <button
                            type="submit"
                            form="sync-wa-templates-drawer-form"
                            class="inline-flex items-center gap-1 rounded-control border border-line px-2 py-0.5 text-[11px] font-semibold text-emerald-700 hover:border-emerald-500 dark:text-emerald-300"
                        >
                            <x-ui.icon name="arrows-clockwise" size="12px" />
                            <span>{{ __('Sync from Meta') }}</span>
                        </button>
                    </div>

                    <select
                        id="compose-wa-template"
                        name="template_id"
                        x-model="selectedTemplateId"
                        class="input text-sm"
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
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="compose-wa-custom-name" class="mb-1 block text-xs font-semibold text-navy">{{ __('Template name') }}</label>
                            <input id="compose-wa-custom-name" type="text" name="custom_name" value="{{ old('custom_name') }}" placeholder="e.g. quote_ready" class="input font-mono text-sm">
                        </div>
                        <div>
                            <label for="compose-wa-custom-lang" class="mb-1 block text-xs font-semibold text-navy">{{ __('Language code') }}</label>
                            <input id="compose-wa-custom-lang" type="text" name="custom_language" value="{{ old('custom_language', 'en_US') }}" placeholder="en_US" class="input font-mono text-sm">
                        </div>
                    </div>
                </template>

                <template x-if="activeTemplate && activeTemplate.parameter_count > 0">
                    <div class="space-y-3">
                        <p class="text-xs font-semibold text-navy">{{ __('Template variables') }}</p>
                        <template x-for="idx in activeTemplate.parameter_count" :key="idx">
                            <div>
                                <label :for="`compose-wa-param-${idx}`" class="mb-1 block text-xs font-medium text-muted" x-text="'Variable {' + '{' + idx + '}' + '}'"></label>
                                <input
                                    :id="`compose-wa-param-${idx}`"
                                    type="text"
                                    :name="`parameters[${idx - 1}]`"
                                    x-model="templateParams[idx - 1]"
                                    required
                                    class="input text-sm"
                                    :placeholder="'Enter value for {' + '{' + idx + '}' + '}'"
                                />
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="activeTemplate">
                    <div class="rounded-card border border-emerald-200 bg-emerald-50/50 p-3.5 text-xs text-navy dark:border-emerald-700/40 dark:bg-emerald-950/30">
                        <p class="text-[11px] font-semibold uppercase tracking-widest text-emerald-700 dark:text-emerald-300">{{ __('Live Preview') }}</p>
                        <p class="mt-1.5 whitespace-pre-wrap leading-relaxed" x-text="renderedPreview"></p>
                    </div>
                </template>

                <p class="text-[11px] text-muted">
                    {{ __('Creates or reopens a WhatsApp thread in your Shared Inbox. Once the client responds, normal free-form messaging opens for 24 hours.') }}
                </p>
            </div>

            {{-- Footer Actions --}}
            <div class="flex items-center justify-end gap-2 border-t border-line-soft bg-page/60 px-5 py-3.5 dark:bg-white/4">
                <button
                    type="button"
                    @click="composeOpen = false"
                    class="rounded-control border border-line px-3.5 py-2 text-xs font-semibold text-navy transition-colors hover:border-teal hover:text-teal"
                >
                    {{ __('Cancel') }}
                </button>
                <button
                    type="submit"
                    class="inline-flex items-center gap-1.5 rounded-control bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-emerald-700"
                >
                    <x-ui.icon name="whatsapp-logo" size="15px" />
                    <span>{{ __('Send WhatsApp Template') }}</span>
                </button>
            </div>
        </form>

        <form id="sync-wa-templates-drawer-form" method="POST" action="{{ route('admin.inbox.whatsapp-templates.sync') }}" class="hidden">
            @csrf
        </form>
    </div>
</div>
