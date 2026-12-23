<x-layouts::public
    :title="$page?->seo_title ?? __('Services')"
    :meta-description="$page?->meta_description ?? __('Company registration, tax and fiscal compliance, tenders, employer compliance, trusts and licences — every ITM Business Solutions service with its requirements explained.')"
    :indexable="$page?->is_indexable ?? true"
>
    <x-public.page-header
        compact
        image="registration"
        :eyebrow="__('Services')"
        :heading="__('Find the right business service')"
        :lead="__('Clear scope and prices before you request a quote.')"
    />

    <div class="page-shell-wide section-tight public-task-section">
        <div class="mb-8 flex flex-wrap items-center justify-between gap-4 rounded-card border border-line bg-white p-5 dark:bg-navy-800">
            <div><h2 class="text-h3">Prefer to browse by card?</h2><p class="card-body mt-1">Explore our visual services catalogue with clear prices and short summaries.</p></div>
            <a href="{{ route('catalogue.index') }}" class="btn btn-secondary">View catalogue <span aria-hidden="true">&rarr;</span></a>
        </div>
        @foreach ($categories as $category)
            @continue($category->services->isEmpty())

            <section class="mb-14 last:mb-0" aria-labelledby="cat-{{ $category->slug }}">
                <div class="flex flex-wrap items-end justify-between gap-4 border-b border-line pb-4">
                    <div class="flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-control bg-teal-100 text-teal">
                            <x-ui.icon :name="$category->icon ?? 'folder'" size="20px" />
                        </span>
                        <div>
                            <h2 id="cat-{{ $category->slug }}" class="text-h3 font-semibold tracking-tight">{{ $category->name }}</h2>
                            <p class="card-meta">{{ trans_choice(':count service|:count services', $category->services->count()) }}</p>
                        </div>
                    </div>

                    <a href="{{ route('services.category', $category) }}" class="text-meta font-semibold text-teal">
                        {{ __('About this category') }} &rarr;
                    </a>
                </div>

                <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3" data-reveal-stagger="60">
                    @foreach ($category->services as $service)
                        <x-public.service-card
                            :service="$service"
                            :image-subject="$category->slug"
                            :category-label="$category->name"
                            :summary-limit="115"
                            compact-mobile
                        />
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <x-public.cta />
</x-layouts::public>
