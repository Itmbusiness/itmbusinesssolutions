import { trackEvent } from '../analytics.js';

export function formatUsd(amount) {
    const rounded = Math.round(Number(amount || 0) * 100) / 100;
    return Number.isInteger(rounded) ? `US$${rounded}` : `US$${rounded.toFixed(2)}`;
}

export function calculateEstimate(config, { entityId, addonIds = [], locationId = 'resident' }) {
    const entities = config.entities || [];
    const addons = config.addons || [];
    const locations = config.founder_locations || [];

    const entity = entities.find((item) => item.id === entityId) || entities[0];
    const selectedAddons = addons.filter((item) => addonIds.includes(item.id));
    const location = locations.find((item) => item.id === locationId) || locations[0] || null;

    const lineItems = [entity, ...selectedAddons].filter(Boolean).map((item) => {
        const professionalFee = Number(item.professional_fee_usd ?? item.fallback_professional_fee_usd ?? 0);
        const statutoryFee = item.statutory_fee_usd === null || item.statutory_fee_usd === undefined
            ? null
            : Number(item.statutory_fee_usd);

        return {
            id: item.id,
            label: item.label,
            serviceSlug: item.service_slug || null,
            professionalFee,
            priceIsStarting: Boolean(item.price_is_starting),
            statutoryFee,
            statutoryNote: item.statutory_note || 'Confirmed at quotation.',
        };
    });

    const professionalSubtotal = lineItems.reduce((sum, item) => sum + item.professionalFee, 0);
    const hasStartingPrice = lineItems.some((item) => item.priceIsStarting);

    const knownStatutoryItems = lineItems.filter((item) => item.statutoryFee !== null);
    const unknownStatutoryItems = lineItems.filter((item) => item.statutoryFee === null);
    const knownStatutorySubtotal = knownStatutoryItems.reduce((sum, item) => sum + item.statutoryFee, 0);

    return {
        entity,
        location,
        lineItems,
        professionalSubtotal,
        hasStartingPrice,
        knownStatutorySubtotal,
        hasUnquotedStatutoryFees: unknownStatutoryItems.length > 0,
        combinedKnownTotal: professionalSubtotal + knownStatutorySubtotal,
        turnaround: entity?.turnaround || 'Confirmed in your written quotation',
    };
}

export function buildCostEstimatorSummary(estimate) {
    const lines = [
        'Tool: Separated-Fee Cost Estimator',
        `Entity: ${estimate.entity?.label || 'Not selected'}`,
        `Founder Location: ${estimate.location?.label || 'Resident in Zimbabwe'}`,
    ];

    const addons = estimate.lineItems.slice(1);
    lines.push(
        addons.length > 0
            ? `Compliance Add-Ons: ${addons.map((item) => item.label).join(', ')}`
            : 'Compliance Add-Ons: None selected'
    );

    const profPrefix = estimate.hasStartingPrice ? 'From ' : '';
    lines.push(`Estimated ITM Professional Fees: ${profPrefix}${formatUsd(estimate.professionalSubtotal)}`);

    if (estimate.hasUnquotedStatutoryFees) {
        lines.push(
            estimate.knownStatutorySubtotal > 0
                ? `Estimated Statutory Fees: ${formatUsd(estimate.knownStatutorySubtotal)} + authority tariffs confirmed in written quote`
                : 'Estimated Statutory Fees: Official authority tariffs confirmed in written quote'
        );
    } else {
        lines.push(`Estimated Statutory Fees: ${formatUsd(estimate.knownStatutorySubtotal)}`);
    }

    return lines.join('\n');
}

function escapeHtml(text) {
    return String(text)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

export function initCostEstimator(root) {
    const configScript = root.querySelector('[data-cost-estimator-config]');
    if (!configScript) return;

    const config = JSON.parse(configScript.textContent || '{}');
    const quoteBase = root.dataset.quoteUrl || '/request-a-quotation';
    const whatsappDigits = root.dataset.whatsappDigits || '';

    const breakdownBody = root.querySelector('[data-output="breakdown"]');
    const profTotalEl = root.querySelector('[data-output="professional-total"]');
    const statTotalEl = root.querySelector('[data-output="statutory-total"]');
    const combinedTotalEl = root.querySelector('[data-output="combined-total"]');
    const turnaroundEl = root.querySelector('[data-output="turnaround"]');
    const locationNoteEl = root.querySelector('[data-output="location-note"]');
    const quoteCta = root.querySelector('[data-cta="quote"]');
    const whatsappCta = root.querySelector('[data-cta="whatsapp"]');

    let tracked = false;

    const render = (isUserInteraction = false) => {
        const entityInput = root.querySelector('input[name="entity"]:checked');
        const locationInput = root.querySelector('input[name="location"]:checked');
        const addonInputs = Array.from(root.querySelectorAll('input[name="addons[]"]:checked'));

        const estimate = calculateEstimate(config, {
            entityId: entityInput?.value,
            addonIds: addonInputs.map((input) => input.value),
            locationId: locationInput?.value || 'resident',
        });

        if (breakdownBody) {
            breakdownBody.innerHTML = estimate.lineItems.map((item) => {
                const profText = `${item.priceIsStarting ? 'From ' : ''}${formatUsd(item.professionalFee)}`;
                const statText = item.statutoryFee === null
                    ? 'Confirmed in quote'
                    : (item.statutoryFee === 0 ? 'US$0 (None)' : formatUsd(item.statutoryFee));

                return `
                    <tr>
                        <th scope="row" class="font-medium text-navy">
                            <div>${escapeHtml(item.label)}</div>
                            <p class="mt-0.5 text-[12px] font-normal text-muted">${escapeHtml(item.statutoryNote)}</p>
                        </th>
                        <td class="whitespace-nowrap font-semibold text-navy">${escapeHtml(profText)}</td>
                        <td class="whitespace-nowrap text-muted">${escapeHtml(statText)}</td>
                    </tr>
                `;
            }).join('');
        }

        const prefix = estimate.hasStartingPrice ? 'From ' : '';
        if (profTotalEl) {
            profTotalEl.textContent = `${prefix}${formatUsd(estimate.professionalSubtotal)}`;
        }
        if (statTotalEl) {
            statTotalEl.textContent = estimate.hasUnquotedStatutoryFees
                ? (estimate.knownStatutorySubtotal > 0
                    ? `${formatUsd(estimate.knownStatutorySubtotal)} + confirmed tariffs`
                    : 'Confirmed in written quote')
                : formatUsd(estimate.knownStatutorySubtotal);
        }
        if (combinedTotalEl) {
            combinedTotalEl.textContent = estimate.hasUnquotedStatutoryFees
                ? `${prefix}${formatUsd(estimate.combinedKnownTotal)} + statutory tariffs`
                : `${prefix}${formatUsd(estimate.combinedKnownTotal)}`;
        }
        if (turnaroundEl) {
            turnaroundEl.textContent = estimate.turnaround;
        }
        if (locationNoteEl && estimate.location) {
            locationNoteEl.textContent = estimate.location.note || '';
        }

        const summary = buildCostEstimatorSummary(estimate);
        const params = new URLSearchParams({
            tool: 'cost-estimator',
            goal: 'start-a-business',
            organisation_status: 'not-registered',
            summary,
        });
        if (estimate.entity?.service_slug) {
            params.set('service', estimate.entity.service_slug);
        }

        if (quoteCta instanceof HTMLAnchorElement) {
            quoteCta.href = `${quoteBase}?${params.toString()}`;
        }

        if (whatsappCta instanceof HTMLAnchorElement && whatsappDigits) {
            const waText = `Hi ITM Business Solutions, I just used your Separated-Fee Cost Estimator.\n\n${summary}\n\nPlease send my written separated-fee quotation.`;
            whatsappCta.href = `https://wa.me/${whatsappDigits}?text=${encodeURIComponent(waText)}`;
        }

        if (isUserInteraction && !tracked) {
            tracked = true;
            trackEvent('tool_calculation_complete', {
                tool: 'cost-estimator',
                entity: estimate.entity?.id || 'unknown',
            });
        }
    };

    root.addEventListener('change', () => render(true));
    render(false);
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-tool="cost-estimator"]').forEach((root) => {
        if (root instanceof HTMLElement) {
            initCostEstimator(root);
        }
    });
}
