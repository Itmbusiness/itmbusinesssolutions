<x-layouts::admin :title="__('Catalogue')">
    <div class="page-shell py-8">
        <header class="catalogue-page-heading">
            <div>
                <p class="text-eyebrow uppercase text-teal">Sales tools</p>
                <h1 class="mt-2 text-h2">Services catalogue</h1>
                <p class="mt-2 max-w-2xl text-muted">A visual collection of ITM Business Solutions offers. Prices and names stay in sync with Services and Packages; manage each card’s photo, short description, order and visibility here.</p>
            </div>
            <a href="{{ route('catalogue.index') }}" target="_blank" rel="noopener" class="btn btn-secondary">View customer catalogue <span aria-hidden="true">&rarr;</span></a>
        </header>

        @if (session('status'))<x-ui.alert variant="success" :title="session('status')" class="mt-5" />@endif
        @if ($errors->any())<x-ui.alert variant="problem" title="Check catalogue details" class="mt-5">{{ $errors->first() }}</x-ui.alert>@endif

        <div class="catalogue-overview mt-6">
            <div><strong>{{ $totalItems }}</strong><span>Cards in catalogue</span></div>
            <div><strong>{{ $activeItems }}</strong><span>Visible to customers and inbox staff</span></div>
            <div><strong>{{ $totalItems - $activeItems }}</strong><span>Paused or unpublished</span></div>
        </div>

        <div class="catalogue-toolbar mt-7">
            <form method="GET" action="{{ route('admin.catalogue.index') }}" class="catalogue-filters">
                <label for="catalogue-search" class="sr-only">Search catalogue</label>
                <x-ui.input id="catalogue-search" name="q" type="search" :value="$q" placeholder="Search services and packages" />
                <label for="catalogue-group" class="sr-only">Filter category</label>
                <x-ui.select id="catalogue-group" name="group">
                    <option value="all">All categories</option>
                    <option value="package" @selected($group === 'package')>Packages</option>
                    @foreach ($groups as $category)<option value="{{ $category->slug }}" @selected($group === $category->slug)>{{ $category->name }}</option>@endforeach
                </x-ui.select>
                <x-ui.button type="submit" variant="secondary">Filter</x-ui.button>
                @if ($q !== '' || ($group !== '' && $group !== 'all'))<a href="{{ route('admin.catalogue.index') }}" class="text-meta font-semibold text-teal">Clear</a>@endif
            </form>
            <a href="#add-catalogue-offer" class="btn btn-primary">Add an offer</a>
        </div>

        <section class="mt-7" aria-labelledby="catalogue-items-heading">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <h2 id="catalogue-items-heading" class="text-h3">Catalogue cards</h2>
                <p class="card-meta">Showing {{ $items->count() }} of {{ $totalItems }}</p>
            </div>
            @if ($items->isNotEmpty())
                <div class="catalogue-grid mt-4">
                    @foreach ($items as $item)<x-catalogue.offer-card :item="$item" admin />@endforeach
                </div>
            @else
                <div class="catalogue-empty mt-4">
                    <span class="catalogue-empty-icon"><x-ui.icon name="storefront" size="28px" /></span>
                    <h3>{{ $totalItems ? 'No cards match your search' : 'Build your services catalogue' }}</h3>
                    <p>{{ $totalItems ? 'Try another search or category.' : 'Add a published service or package below. It will appear as a card for customers and in the inbox picker.' }}</p>
                </div>
            @endif
        </section>

        <section id="add-catalogue-offer" class="catalogue-add mt-8" aria-labelledby="add-catalogue-heading">
            <div>
                <p class="text-eyebrow uppercase text-teal">Catalogue management</p>
                <h2 id="add-catalogue-heading" class="mt-1 text-h3">Add another offer</h2>
                <p class="card-body mt-2">Only published offers appear here. Edit the source page to change its name or price.</p>
            </div>
            <form method="POST" action="{{ route('admin.catalogue.store') }}" class="catalogue-add-form">
                @csrf
                <label for="item_key" class="mb-1 block text-meta font-semibold">Published service or package</label>
                <div class="flex flex-wrap gap-3">
                    <x-ui.select id="item_key" name="item_key" class="min-w-64 flex-1" required>
                        <option value="">Choose an offer</option>
                        <optgroup label="Packages">@foreach ($packages as $package)<option value="package:{{ $package->id }}">{{ $package->name }}</option>@endforeach</optgroup>
                        <optgroup label="Services">@foreach ($services as $service)<option value="service:{{ $service->id }}">{{ $service->name }}</option>@endforeach</optgroup>
                    </x-ui.select>
                    <x-ui.button type="submit" icon="plus">Add to catalogue</x-ui.button>
                </div>
                @if ($packages->isEmpty() && $services->isEmpty())<p class="mt-2 text-meta text-muted">Every published offer is already in the catalogue.</p>@endif
            </form>
        </section>
    </div>
</x-layouts::admin>
