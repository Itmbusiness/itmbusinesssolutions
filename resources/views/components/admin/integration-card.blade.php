@props([
    'card',
    'expanded' => false,
])

@php
    $status = $card['status'];
    $state = $status['state'];
    $badgeClass = match ($state) {
        'connected' => 'border-teal/35 bg-teal-100/50 text-navy',
        'attention' => 'border-gold/50 bg-gold/15 text-navy',
        'error' => 'border-problem/40 bg-problem-tint text-problem',
        default => 'border-line bg-page text-muted',
    };
@endphp

<article
    id="connector-{{ $card['key'] }}"
    x-data="{ open: {{ $expanded ? 'true' : 'false' }}, saving: false, testing: false }"
    class="card flex min-w-0 flex-col justify-between gap-4"
>
    {{-- Card Header --}}
    <div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-[11px] font-semibold uppercase tracking-widest text-muted">{{ $card['category'] }}</p>
            <span class="inline-flex flex-none items-center gap-1.5 rounded-full border px-2.5 py-1 text-[12px] font-semibold {{ $badgeClass }}">
                <x-ui.icon :name="$status['icon']" weight="fill" size="14px" />
                {{ $status['label'] }}
            </span>
        </div>

        <div class="mt-3 flex items-center gap-3">
            <span class="flex size-10 flex-none items-center justify-center rounded-control bg-teal-100 text-teal">
                <x-ui.icon :name="$card['icon']" size="20px" />
            </span>
            <h2 class="min-w-0 text-h3 font-semibold leading-snug tracking-tight text-navy">{{ $card['name'] }}</h2>
        </div>

        <p class="card-body mt-3">{{ $card['description'] }}</p>

        {{-- Prerequisite warning if dependency missing --}}
        @if ($card['missing_prerequisites'] !== [])
            <div class="mt-3 flex items-start gap-2 rounded-control border border-gold/50 bg-gold/15 px-3 py-2 text-[12px] text-navy">
                <x-ui.icon name="warning" weight="fill" size="15px" class="mt-0.5 flex-none text-gold" />
                <span>
                    {{ __('Requires :deps to receive inbound webhooks.', ['deps' => implode(', ', $card['missing_prerequisites'])]) }}
                </span>
            </div>
        @endif

        {{-- Latest Test Connection feedback --}}
        @if (filled($card['last_test_message']))
            <div @class([
                'mt-3 rounded-control border px-3 py-2 text-[12px]',
                'border-teal/30 bg-teal-100/35 text-navy' => $card['last_test_status'] === 'ok',
                'border-gold/50 bg-gold/15 text-navy' => $card['last_test_status'] === 'warning',
                'border-problem/40 bg-problem-tint text-problem' => $card['last_test_status'] === 'error',
            ])>
                <p class="font-medium">{{ $card['last_test_message'] }}</p>
                @if ($card['last_tested_at'])
                    <p class="mt-0.5 text-[11px] opacity-80">{{ __('Last checked :time', ['time' => $card['last_tested_at']->diffForHumans()]) }}</p>
                @endif
            </div>
        @endif
    </div>

    {{-- Card Footer Actions --}}
    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line-soft pt-3.5">
        <span class="text-[12px] text-muted">
            @if ($card['source'] === 'dashboard')
                {{ __('Managed in dashboard') }}
            @elseif ($card['source'] === 'env')
                {{ __('Active via server .env') }}
            @else
                {{ __('Ready to connect') }}
            @endif
        </span>

        <div class="flex flex-wrap items-center gap-2">
            @if ($card['is_configured'])
                <form method="POST" action="{{ route('admin.integrations.test', $card['key']) }}" @submit="testing = true">
                    @csrf
                    <x-ui.button type="submit" variant="secondary" x-bind:disabled="testing">
                        <span x-show="!testing">{{ __('Test') }}</span>
                        <span x-cloak x-show="testing">{{ __('Testing…') }}</span>
                    </x-ui.button>
                </form>
            @endif

            <x-ui.button
                type="button"
                :variant="$card['is_configured'] ? 'quiet' : 'primary'"
                @click="open = !open"
                x-bind:aria-expanded="open.toString()"
            >
                <span x-show="!open">{{ $card['is_configured'] ? __('Configure') : __('Connect') }}</span>
                <span x-cloak x-show="open">{{ __('Close') }}</span>
            </x-ui.button>
        </div>
    </div>

    {{-- Progressive-Disclosure Configuration Drawer --}}
    <div x-cloak x-show="open" class="border-t border-line pt-5">
        @if ($card['help_url'])
            <div class="mb-4 flex items-center justify-between gap-2 rounded-control bg-page px-3.5 py-2.5 text-[13px]">
                <span class="text-muted">{{ __('Need your credentials or setup steps?') }}</span>
                <a href="{{ $card['help_url'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-semibold text-teal hover:underline">
                    {{ $card['help_label'] ?? __('Open docs') }}
                    <x-ui.icon name="arrow-up-right" size="13px" />
                </a>
            </div>
        @endif

        @if ($card['copy_fields'] !== [])
            <div class="mb-5 flex flex-col gap-3">
                @foreach ($card['copy_fields'] as $copy)
                    <x-admin.copy-field :label="$copy['label']" :value="$copy['value']" />
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.integrations.update', $card['key']) }}" @submit="saving = true" class="flex flex-col gap-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="run_test" value="1">

            @foreach ($card['fields'] as $field)
                @php
                    $fieldId = $card['key'].'-'.Str::slug($field['name']);
                    $fieldInputName = 'fields['.$field['name'].']';
                    $errorKey = 'fields.'.$field['name'];
                    $type = $field['type'] ?? 'text';
                @endphp

                @if ($type === 'secret' || $type === 'token')
                    <x-admin.secret-input
                        :id="$fieldId"
                        :name="$fieldInputName"
                        :label="$field['label']"
                        :hint="$field['hint'] ?? null"
                        :masked-hint="$field['masked_hint']"
                        :required="(bool) ($field['required'] ?? false)"
                        :generatable="$type === 'token'"
                        :error="$errors->first($errorKey)"
                    />
                @elseif ($type === 'textarea')
                    <x-ui.field :label="$field['label']" :for="$fieldId" :hint="$field['hint'] ?? null" :error="$errors->first($errorKey)">
                        <x-ui.textarea :id="$fieldId" :name="$fieldInputName" rows="3">{{ old($errorKey, $field['value']) }}</x-ui.textarea>
                    </x-ui.field>
                @else
                    <x-ui.field :label="$field['label']" :for="$fieldId" :hint="$field['hint'] ?? null" :error="$errors->first($errorKey)">
                        <x-ui.input
                            :id="$fieldId"
                            :name="$fieldInputName"
                            :type="$type"
                            :value="old($errorKey, $field['value'])"
                            :required="(bool) ($field['required'] ?? false)"
                        />
                    </x-ui.field>
                @endif
            @endforeach

            <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
                <x-ui.button type="submit" icon="plugs-connected" x-bind:disabled="saving">
                    <span x-show="!saving">{{ __('Save & Test Connection') }}</span>
                    <span x-cloak x-show="saving">{{ __('Saving & Testing…') }}</span>
                </x-ui.button>

                @if ($card['is_configured'])
                    <button
                        type="submit"
                        form="disconnect-{{ $card['key'] }}"
                        class="text-meta font-semibold text-problem hover:underline"
                    >
                        {{ __('Disconnect') }}
                    </button>
                @endif
            </div>
        </form>

        @if ($card['is_configured'])
            <form
                id="disconnect-{{ $card['key'] }}"
                method="POST"
                action="{{ route('admin.integrations.destroy', $card['key']) }}"
                onsubmit="return confirm('{{ __('Disconnect :name and remove stored credentials?', ['name' => $card['name']]) }}')"
                class="hidden"
            >
                @csrf
                @method('DELETE')
            </form>
        @endif
    </div>
</article>
