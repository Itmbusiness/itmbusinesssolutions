@props(['item', 'admin' => false])
@php $offer = $item->source(); @endphp
<article {{ $attributes->class('catalogue-card')->merge(['id' => 'offer-'.$item->id]) }}>
    <div class="catalogue-card-media">
        <img src="{{ $item->imageUrl() }}" alt="" width="640" height="400" loading="lazy" class="catalogue-card-image">
        <div class="catalogue-card-scrim" aria-hidden="true"></div>
        <span class="catalogue-card-category">{{ $item->categoryLabel() }}</span>
        @if ($admin)<span class="catalogue-card-status {{ $item->isShareable() ? 'is-live' : 'is-paused' }}">{{ $item->isShareable() ? 'Live' : 'Paused or unpublished' }}</span>@endif
    </div>
    <div class="catalogue-card-content">
        <h3 class="catalogue-card-title">{{ $offer?->name ?? 'Offer no longer available' }}</h3>
        <p class="catalogue-card-price">{{ $item->price() ?? 'Price confirmed in your quotation' }}</p>
        <p class="catalogue-card-description">{{ $item->displayDescription() ?: 'Speak with ITM Business Solutions about the right scope for your business.' }}</p>
        <div class="catalogue-card-actions">
            @if ($item->publicUrl())<a href="{{ $item->publicUrl() }}" class="catalogue-card-link">{{ $admin ? 'View offer' : 'Explore service' }} <span aria-hidden="true">&rarr;</span></a>@endif
            @if ($admin && $offer)<a href="{{ $item->source_type === 'service' ? route('admin.services.edit', $offer) : route('admin.packages.edit', $offer) }}" class="catalogue-card-edit">Edit source</a>@endif
        </div>
    </div>
    @if ($admin)
        <details class="catalogue-card-manage">
            <summary>Manage this card</summary>
            <div class="catalogue-card-manage-body">
                <form method="POST" action="{{ route('admin.catalogue.update', $item) }}" class="space-y-3">
                    @csrf @method('PATCH')
                    <x-ui.field label="Short description" for="catalogue-description-{{ $item->id }}" hint="Optional. The service summary is used when this is empty."><x-ui.textarea id="catalogue-description-{{ $item->id }}" name="description" rows="3" maxlength="500">{{ $item->description }}</x-ui.textarea></x-ui.field>
                    <div class="grid grid-cols-2 gap-3">
                        <x-ui.field label="Order" for="catalogue-position-{{ $item->id }}"><x-ui.input id="catalogue-position-{{ $item->id }}" name="position" type="number" min="0" max="65535" :value="$item->position" required /></x-ui.field>
                        <x-ui.field label="Status" for="catalogue-active-{{ $item->id }}"><x-ui.select id="catalogue-active-{{ $item->id }}" name="is_active"><option value="1" @selected($item->is_active)>Active</option><option value="0" @selected(! $item->is_active)>Paused</option></x-ui.select></x-ui.field>
                    </div>
                    <x-ui.button type="submit" variant="secondary">Save card</x-ui.button>
                </form>
                <form method="POST" action="{{ route('admin.catalogue.image', $item) }}" enctype="multipart/form-data" class="mt-4 border-t border-line-soft pt-4">
                    @csrf
                    <label for="catalogue-image-{{ $item->id }}" class="mb-2 block text-meta font-semibold">Card image</label>
                    <input id="catalogue-image-{{ $item->id }}" type="file" name="image" accept="image/jpeg,image/png,image/webp" required class="input w-full text-meta">
                    <p class="mt-1 text-xs text-muted">JPG, PNG or WebP, up to 5 MB. Images are resized for fast loading.</p>
                    <x-ui.button type="submit" variant="secondary" class="mt-3">Upload image</x-ui.button>
                </form>
                <div class="mt-4 flex flex-wrap gap-2 border-t border-line-soft pt-4">
                    @if ($item->image_path)<form method="POST" action="{{ route('admin.catalogue.image.destroy', $item) }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="quiet">Use default image</x-ui.button></form>@endif
                    <form method="POST" action="{{ route('admin.catalogue.destroy', $item) }}">@csrf @method('DELETE')<x-ui.button type="submit" variant="quiet">Remove card</x-ui.button></form>
                </div>
            </div>
        </details>
    @endif
</article>
