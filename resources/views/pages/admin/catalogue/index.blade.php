<x-layouts::admin :title="__('Catalogue')">
    <div class="page-shell py-8">
        <header class="mb-6">
            <p class="text-eyebrow uppercase text-teal">{{ __('Sales tools') }}</p>
            <h1 class="mt-2 text-h2">{{ __('Catalogue') }}</h1>
            <p class="mt-2 max-w-2xl text-muted">{{ __('Choose which published ITM Business Solutions offers staff can share in inbox replies. Names and prices stay synced with Services and Packages.') }}</p>
        </header>

        @if (session('status'))
            <x-ui.alert variant="success" :title="session('status')" class="mb-5" />
        @endif

        <x-ui.card>
            <h2 class="text-h3">{{ __('Add an offer') }}</h2>
            <form method="POST" action="{{ route('admin.catalogue.store') }}" class="mt-4 flex flex-wrap items-end gap-3">
                @csrf
                <div class="min-w-64 flex-1">
                    <label for="item_key" class="mb-1 block text-meta font-semibold">{{ __('Published service or package') }}</label>
                    <x-ui.select id="item_key" name="item_key" required>
                        <option value="">{{ __('Select an offer') }}</option>
                        <optgroup label="{{ __('Packages') }}">
                            @foreach ($packages as $package)
                                <option value="package:{{ $package->id }}">{{ $package->name }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="{{ __('Services') }}">
                            @foreach ($services as $service)
                                <option value="service:{{ $service->id }}">{{ $service->name }}</option>
                            @endforeach
                        </optgroup>
                    </x-ui.select>
                    @error('item_key') <p class="mt-1 text-meta text-problem">{{ $message }}</p> @enderror
                </div>
                <x-ui.button type="submit" icon="plus">{{ __('Add to catalogue') }}</x-ui.button>
            </form>
        </x-ui.card>

        <section class="mt-8" aria-labelledby="catalogue-items-heading">
            <h2 id="catalogue-items-heading" class="text-h3">{{ __('Shareable offers') }}</h2>
            @forelse ($items as $item)
                @php $source = $item->source(); @endphp
                <x-ui.card class="mt-3">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-meta text-teal">{{ ucfirst($item->source_type) }}</p>
                            <h3 class="mt-1 font-semibold">{{ $source?->name ?? __('Source removed') }}</h3>
                            <p class="text-meta text-muted">{{ $item->price() ?? __('Quoted after assessment') }}</p>
                            @unless ($item->isShareable())
                                <p class="mt-1 text-meta text-attention">{{ __('Not available in the inbox picker while paused or unpublished.') }}</p>
                            @endunless
                        </div>
                        @if ($item->publicUrl())
                            <a href="{{ $item->publicUrl() }}" target="_blank" rel="noopener" class="text-meta font-semibold text-teal">{{ __('View public offer') }} &rarr;</a>
                        @endif
                    </div>
                    <div class="mt-4 flex flex-wrap items-end gap-3">
                        <form method="POST" action="{{ route('admin.catalogue.update', $item) }}" class="flex flex-wrap items-end gap-3">
                            @csrf @method('PATCH')
                            <div>
                                <label for="position-{{ $item->id }}" class="mb-1 block text-meta">{{ __('Order') }}</label>
                                <x-ui.input id="position-{{ $item->id }}" name="position" type="number" min="0" max="65535" :value="$item->position" class="w-24" />
                            </div>
                            <div>
                                <label for="active-{{ $item->id }}" class="mb-1 block text-meta">{{ __('Status') }}</label>
                                <x-ui.select id="active-{{ $item->id }}" name="is_active">
                                    <option value="1" @selected($item->is_active)>{{ __('Active') }}</option>
                                    <option value="0" @selected(! $item->is_active)>{{ __('Paused') }}</option>
                                </x-ui.select>
                            </div>
                            <x-ui.button type="submit" variant="secondary">{{ __('Save') }}</x-ui.button>
                        </form>
                        <form method="POST" action="{{ route('admin.catalogue.destroy', $item) }}">
                            @csrf @method('DELETE')
                            <x-ui.button type="submit" variant="quiet">{{ __('Remove') }}</x-ui.button>
                        </form>
                    </div>
                </x-ui.card>
            @empty
                <x-ui.empty-state class="mt-4" :title="__('No catalogue offers yet')">{{ __('Add published services or packages above to make them available in inbox replies.') }}</x-ui.empty-state>
            @endforelse
        </section>
    </div>
</x-layouts::admin>
