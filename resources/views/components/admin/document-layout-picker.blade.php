@props(['name' => 'layout', 'selected' => 'classic', 'idPrefix' => 'document'])

<fieldset class="document-layout-picker">
    <legend class="text-meta font-semibold">{{ __('Choose an A4 layout') }}</legend>
    <p class="card-meta mt-1">{{ __('The layout changes presentation only. Amounts, references and terms stay the same.') }}</p>
    <div class="mt-3 grid gap-3 sm:grid-cols-3">
        @foreach (\App\Support\Documents\DocumentLayout::options() as $key => $option)
            <label class="document-layout-option" for="{{ $idPrefix }}-layout-{{ $key }}">
                <span class="flex items-center gap-2">
                    <input id="{{ $idPrefix }}-layout-{{ $key }}" type="radio" name="{{ $name }}" value="{{ $key }}" @checked($selected === $key)>
                    <strong>{{ $option['label'] }}</strong>
                </span>
                <span class="document-layout-mini document-layout-mini-{{ $key }}" aria-hidden="true">
                    <span class="mini-head"></span><span class="mini-title"></span><span class="mini-rule"></span>
                    <span class="mini-row"></span><span class="mini-row"></span><span class="mini-row"></span><span class="mini-total"></span>
                </span>
                <span class="card-meta">{{ $option['description'] }}</span>
            </label>
        @endforeach
    </div>
</fieldset>
