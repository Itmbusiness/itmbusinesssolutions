@props([
    'title',
    'description',
])

<div class="flex w-full flex-col">
    <h1 class="text-[1.875rem] font-semibold leading-tight tracking-[-0.025em] text-navy">{{ $title }}</h1>
    <p class="mt-2 text-meta leading-relaxed text-muted">{{ $description }}</p>
</div>
