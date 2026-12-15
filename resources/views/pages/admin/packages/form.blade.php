@php $editing = $package->exists; @endphp

<x-layouts::admin :title="$editing ? $package->name : __('New package')">
    <x-admin.header
        :title="$editing ? $package->name : __('New package')"
        :back="route('admin.packages.index')"
        :back-label="__('Packages')"
    />

    <form method="POST" action="{{ $editing ? route('admin.packages.update', $package) : route('admin.packages.store') }}" class="mt-6">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
            <x-ui.card>
                <div class="flex flex-col gap-5">
                    <x-ui.field :label="__('Name')" for="name" :error="$errors->first('name')">
                        <x-ui.input id="name" name="name" :value="old('name', $package->name)" required />
                    </x-ui.field>
                    <x-ui.field :label="__('URL slug')" for="slug" :error="$errors->first('slug')"
                        hint="{{ __('Leave blank to generate from the name.') }}">
                        <x-ui.input id="slug" name="slug" :value="old('slug', $package->slug)" />
                    </x-ui.field>
                    <x-ui.field :label="__('Summary')" for="summary" :error="$errors->first('summary')">
                        <x-ui.textarea id="summary" name="summary">{{ old('summary', $package->summary) }}</x-ui.textarea>
                    </x-ui.field>
                    <x-ui.field :label="__('What it includes')" for="includes" hint="{{ __('One item per line.') }}">
                        <x-ui.textarea id="includes" name="includes">{{ old('includes', filled($package->includes) ? implode("\n", $package->includes) : '') }}</x-ui.textarea>
                    </x-ui.field>
                    @php
                        $defaultPricingLines = collect($package->pricing_lines ?? [])->map(fn (array $line) => [
                            'label' => $line['label'],
                            'amount' => number_format($line['amount_cents'] / 100, 2, '.', ''),
                            'billing' => $line['billing'],
                        ])->all();
                        $pricingLines = array_values(array_filter((array) old('pricing_lines', $defaultPricingLines), 'is_array'));
                        $lastPricingLine = collect($pricingLines)->filter(fn ($line) => filled($line['label'] ?? null) || filled($line['amount'] ?? null))->keys()->max();
                        $visiblePricingLines = min(12, max(2, ($lastPricingLine ?? -1) + 2));
                    @endphp
                    <fieldset class="flex flex-col gap-3" x-data="{ visible: {{ $visiblePricingLines }} }">
                        <legend class="card-title">{{ __('Package pricing (USD)') }}</legend>
                        <p class="card-meta">{{ __('Leave blank for quote-only packages. Clear an item’s description and amount to remove it.') }}</p>
                        @error('pricing_lines')
                            <p class="text-meta text-red-700">{{ $message }}</p>
                        @enderror
                        @for ($i = 0; $i < 12; $i++)
                            <div class="grid gap-2 sm:grid-cols-[2fr_1fr_1fr]" @if ($i >= $visiblePricingLines) hidden x-bind:hidden="visible <= {{ $i }}" @endif>
                                <x-ui.field :label="__('Service line :number', ['number' => $i + 1])" :for="'price-label-'.$i" :error="$errors->first('pricing_lines.'.$i.'.label')">
                                    <x-ui.input :id="'price-label-'.$i" name="pricing_lines[{{ $i }}][label]" :value="$pricingLines[$i]['label'] ?? ''" maxlength="100" />
                                </x-ui.field>
                                <x-ui.field :label="__('Amount')" :for="'price-amount-'.$i" :error="$errors->first('pricing_lines.'.$i.'.amount')">
                                    <x-ui.input :id="'price-amount-'.$i" name="pricing_lines[{{ $i }}][amount]" :value="$pricingLines[$i]['amount'] ?? ''" type="number" min="0" max="999999.99" step="0.01" />
                                </x-ui.field>
                                <x-ui.field :label="__('Billing')" :for="'price-billing-'.$i" :error="$errors->first('pricing_lines.'.$i.'.billing')">
                                    <x-ui.select :id="'price-billing-'.$i" name="pricing_lines[{{ $i }}][billing]">
                                        <option value="annual" @selected(($pricingLines[$i]['billing'] ?? 'annual') === 'annual')>{{ __('Annual') }}</option>
                                        <option value="one_time" @selected(($pricingLines[$i]['billing'] ?? null) === 'one_time')>{{ __('One-time') }}</option>
                                    </x-ui.select>
                                </x-ui.field>
                            </div>
                        @endfor
                        <x-ui.button type="button" variant="secondary" x-on:click="visible++" x-bind:disabled="visible >= 12" class="self-start">
                            {{ __('Add a service line') }}
                        </x-ui.button>
                    </fieldset>

                    <x-ui.field :label="__('Body')" for="body" hint="{{ __('Optional. Markdown is supported.') }}">
                        <x-ui.textarea id="body" name="body">{{ old('body', $package->body) }}</x-ui.textarea>
                    </x-ui.field>
                </div>
            </x-ui.card>

            <aside>
                <x-ui.card class="elev-md">
                    <h2 class="card-title">{{ __('Publishing') }}</h2>
                    <div class="mt-4 flex flex-col gap-4">
                        <x-ui.choice type="checkbox" name="is_published" value="1" :checked="(bool) old('is_published', $package->is_published)">
                            {{ __('Published') }}
                        </x-ui.choice>
                        <x-ui.field :label="__('Order')" for="position">
                            <x-ui.input id="position" name="position" type="number" min="0" :value="old('position', $package->position ?? 0)" />
                        </x-ui.field>
                        <x-ui.button type="submit" class="btn-block">
                            {{ $editing ? __('Save package') : __('Create package') }}
                        </x-ui.button>
                    </div>
                </x-ui.card>
            </aside>
        </div>
    </form>

    @if ($editing)
        <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" class="mt-4"
            onsubmit="return confirm('{{ __('Delete this package?') }}')">
            @csrf
            @method('DELETE')
            <x-ui.button type="submit" variant="quiet">{{ __('Delete package') }}</x-ui.button>
        </form>
    @endif
</x-layouts::admin>
