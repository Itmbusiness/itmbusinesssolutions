/**
 * Lightweight GA4 conversion event dispatcher.
 * No-ops safely whenever gtag is absent (local dev, tests, or GA4 ID unset).
 */
export function trackEvent(eventName, params = {}) {
    if (typeof window === 'undefined' || typeof window.gtag !== 'function' || !eventName) {
        return;
    }

    window.gtag('event', eventName, {
        page_path: window.location.pathname,
        ...params,
    });
}

if (typeof window !== 'undefined') {
    window.itmTrack = trackEvent;

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;

        const target = event.target.closest('[data-analytics-event]');
        if (!(target instanceof HTMLElement)) return;

        const eventName = target.dataset.analyticsEvent;
        const label = target.dataset.analyticsLabel;

        trackEvent(eventName, label ? { label } : {});
    });

    document.addEventListener('submit', (event) => {
        if (!(event.target instanceof HTMLFormElement)) return;

        const formName = event.target.dataset.analyticsForm;
        if (!formName) return;

        trackEvent('quote_form_submit', { form_name: formName });
    });
}
