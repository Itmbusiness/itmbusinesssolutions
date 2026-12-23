@props([
    'url' => null,
])

@if (filled($url))
    <div class="wa-float-wrap" aria-label="{{ __('Quick WhatsApp support') }}">
        <a
            href="{{ $url }}"
            target="_blank"
            rel="noopener"
            data-analytics-event="whatsapp_cta_click"
            data-analytics-label="floating-button"
            aria-label="{{ __('Chat with :app on WhatsApp', ['app' => config('app.name')]) }}"
            class="wa-float-btn group"
        >
            <span class="wa-float-ring wa-float-ring-1" aria-hidden="true"></span>
            <span class="wa-float-ring wa-float-ring-2" aria-hidden="true"></span>
            <span class="wa-float-label" aria-hidden="true">{{ __('Chat on WhatsApp') }}</span>
            <span class="wa-float-circle">
                <x-ui.icon name="whatsapp-logo" weight="fill" size="28px" />
            </span>
        </a>
    </div>
@endif
