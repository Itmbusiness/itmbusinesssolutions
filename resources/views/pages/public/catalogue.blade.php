<x-layouts::public
    title="Services catalogue | ITM Business Solutions"
    meta-description="Browse ITM Business Solutions services and packages for company registration, compliance and advisory in Zimbabwe. View clear prices and request a tailored quotation."
    :canonical="route('catalogue.index')"
>
    <section class="catalogue-public-hero">
        <div class="page-shell-wide py-14 sm:py-20">
            <p class="text-eyebrow uppercase text-teal-200">ITM Business Solutions catalogue</p>
            <h1 class="mt-3 max-w-3xl text-h1 text-white">Services for every stage of your business.</h1>
            <p class="mt-4 max-w-2xl text-lg text-white/80">Explore company formation, ongoing compliance and advisory support. Open any card for the full scope and request a written quotation when you are ready.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="#browse-offers" class="btn btn-primary">Browse services</a>
                <a href="{{ route('consultations.index') }}" class="btn btn-secondary">Book a consultation</a>
            </div>
        </div>
    </section>

    <section id="browse-offers" class="page-shell-wide section-tight" aria-labelledby="catalogue-public-heading">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div><p class="text-eyebrow uppercase text-teal">Find the right offer</p><h2 id="catalogue-public-heading" class="mt-2 text-h2">Browse the catalogue</h2></div>
            <p class="card-meta">{{ $items->count() }} matching {{ $items->count() === 1 ? 'offer' : 'offers' }}</p>
        </div>
        <form method="GET" action="{{ route('catalogue.index') }}" class="catalogue-filters catalogue-public-filters mt-6">
            <label for="public-catalogue-search" class="sr-only">Search services</label>
            <x-ui.input id="public-catalogue-search" name="q" type="search" :value="$q" placeholder="What do you need help with?" />
            <label for="public-catalogue-group" class="sr-only">Filter category</label>
            <x-ui.select id="public-catalogue-group" name="group">
                <option value="all">All categories</option>
                <option value="package" @selected($group === 'package')>Packages</option>
                @foreach ($groups as $category)<option value="{{ $category->slug }}" @selected($group === $category->slug)>{{ $category->name }}</option>@endforeach
            </x-ui.select>
            <x-ui.button type="submit">Search</x-ui.button>
            @if ($q !== '' || ($group !== '' && $group !== 'all'))<a href="{{ route('catalogue.index') }}" class="text-meta font-semibold text-teal">Clear</a>@endif
        </form>

        @if ($items->isNotEmpty())
            <div class="catalogue-grid mt-7" data-reveal-stagger="60">
                @foreach ($items as $item)<x-catalogue.offer-card :item="$item" data-reveal="up" />@endforeach
            </div>
        @else
            <div class="catalogue-empty mt-7"><h3>No offers match this search</h3><p>Try another term or browse all of our services.</p><a href="{{ route('services.index') }}" class="btn btn-secondary mt-4">See all services</a></div>
        @endif
    </section>
    <x-public.cta />
</x-layouts::public>
