<button
    type="button"
    data-theme-toggle
    {{ $attributes->class('theme-toggle') }}
    aria-label="{{ __('Toggle colour theme') }}"
    title="{{ __('Toggle colour theme') }}"
>
    <i class="ph ph-moon theme-icon-light" aria-hidden="true"></i>
    <i class="ph ph-sun theme-icon-dark" aria-hidden="true"></i>
    <span class="theme-label-light">{{ __('Dark mode') }}</span>
    <span class="theme-label-dark">{{ __('Light mode') }}</span>
</button>
