<x-layouts::admin :title="$document->title">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><a href="{{ route('admin.leads.show', $document->lead) }}" class="text-meta text-teal">&larr; {{ $document->lead->reference }}</a><h1 class="mt-2 text-h2">{{ $document->title }}</h1></div>
        <button type="button" onclick="window.print()" class="btn btn-secondary">Print or save as PDF</button>
    </div>
    <p class="mt-2 text-muted">Template version {{ $document->template_version }} · Generated {{ $document->created_at->format('j M Y, H:i') }}. Review this draft before sharing.</p>
    <x-ui.card class="mt-6 max-w-4xl"><div class="whitespace-pre-wrap text-ink">{{ $document->body }}</div></x-ui.card>
</x-layouts::admin>
