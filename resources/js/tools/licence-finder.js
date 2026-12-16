import { trackEvent } from '../analytics.js';

export const LICENCE_CATEGORIES = {
    retail_office: {
        id: 'retail_office',
        label: 'Retail Shop / Commercial Office',
        authority: 'City of Harare (Shop Licences & Regulatory Services)',
        serviceSlug: 'harare-business-licence',
        ctaLabel: 'Let ITM Handle Your Harare Shop Licence Application',
        steps: [
            'Company Certificate of Incorporation, Form CR5 (registered office) & Form CR6 (directors)',
            'City of Harare Shop & Business Licence Application Form & Zoning / Development Permit verification',
            'Harare Fire Brigade Inspection & Fire Safety Clearance Certificate (serviced extinguishers & exits)',
            'Environmental Health / Premises Inspection Clearance',
            'Current ZIMRA TIN / ITF263 Tax Clearance Certificate (recommended for corporate trading)',
        ],
    },
    food_handling: {
        id: 'food_handling',
        label: 'Restaurant / Takeaway / Food Handling',
        authority: 'City of Harare (Shop Licences, Fire Brigade & Environmental Health)',
        serviceSlug: 'harare-business-licence',
        ctaLabel: 'Let ITM Handle Your Harare Food Premises Licence',
        steps: [
            'Company Certificate of Incorporation, Form CR5 & Form CR6',
            'City of Harare Shop Licence Application & Approved Commercial Food-Premises Zoning / Permit',
            'City Health Department Kitchen & Food Premises Inspection Approval (washbasins, grease trap, ventilation)',
            'Valid Food Handler Medical Certificates for kitchen and serving staff',
            'Harare Fire Brigade Clearance Certificate (kitchen fire suppression, gas safety & signage)',
        ],
    },
    warehouse_industrial: {
        id: 'warehouse_industrial',
        label: 'Warehouse / Light Industrial Premises',
        authority: 'City of Harare (Industrial Zoning, Fire & Environmental Health)',
        serviceSlug: 'harare-business-licence',
        ctaLabel: 'Let ITM Handle Your Harare Industrial Licence',
        steps: [
            'Company Certificate of Incorporation, Form CR5 & Form CR6',
            'Industrial Zoning / Change-of-Use Permit confirmation matching storage or manufacturing activity',
            'Harare Fire Brigade Industrial Safety Clearance & Emergency Evacuation Compliance',
            'Environmental Health & Waste / EMA Compliance Clearance (where industrial waste or chemicals apply)',
            'NSSA Employer Registration (if employing warehouse/factory staff)',
        ],
    },
    passenger_transport: {
        id: 'passenger_transport',
        label: 'Passenger Transport (Omnibus / Shuttle / Staff Bus)',
        authority: 'Ministry of Transport (Road Motor Transportation — RMT) & VID',
        serviceSlug: 'transport-operators-licence',
        ctaLabel: 'Let ITM Handle Your Passenger Transport Operator’s Licence',
        steps: [
            'Registered Company or PBC Documents (Certificate of Incorporation, CR5, CR6)',
            'Valid ZIMRA ITF263 Tax Clearance Certificate',
            'Ministry of Transport RMT Operator’s Licence Application & Route Authority Application',
            'Vehicle Registration Books (Blue Books) & Current VID Certificates of Fitness (COF)',
            'Comprehensive Passenger Liability Insurance & Commercial Driver Defensive Driving / Medicals',
        ],
    },
    freight_logistics: {
        id: 'freight_logistics',
        label: 'Freight / Haulage / Logistics Operator',
        authority: 'Ministry of Transport (Road Motor Transportation — RMT) & VID',
        serviceSlug: 'transport-operators-licence',
        ctaLabel: 'Let ITM Handle Your Freight Operator’s Licence Application',
        steps: [
            'Registered Company or PBC Documents (Certificate of Incorporation, CR5, CR6)',
            'Valid ZIMRA ITF263 Tax Clearance Certificate',
            'Ministry of Transport RMT Goods / Freight Operator’s Licence Application (plus cross-border permits if operating regionally)',
            'Vehicle Registration Books & Valid VID Certificates of Fitness (horses & trailers)',
            'Goods-in-Transit & Third-Party Commercial Fleet Insurance',
        ],
    },
};

export function buildLicenceChecklist({ categoryId = 'retail_office', premisesStatus = 'leased' }) {
    const category = LICENCE_CATEGORIES[categoryId] || LICENCE_CATEGORIES.retail_office;

    const premisesItem = premisesStatus === 'owned'
        ? 'Copy of Title Deeds (or Agreement of Sale) + Current City of Harare Rates Clearance / Utility Bill for your operating premises or depot'
        : 'Signed Commercial Lease Agreement (stating permitted business use) + Landlord Rates Clearance / Utility Bill for your operating premises or depot';

    return {
        category,
        premisesStatus,
        checklist: [premisesItem, ...category.steps],
    };
}

export function buildLicenceSummary(result) {
    return [
        'Tool: Harare Shop & Transport Licence Requirement Finder',
        `Business Category: ${result.category.label}`,
        `Premises Status: ${result.premisesStatus === 'owned' ? 'Owned Premises' : 'Leased Premises'}`,
        `Primary Authority: ${result.category.authority}`,
        'Requesting written separated-fee quotation for licence preparation and submission support.',
    ].join('\n');
}

function escapeHtml(text) {
    return String(text)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

export function initLicenceFinder(root) {
    const quoteBase = root.dataset.quoteUrl || '/request-a-quotation';
    const whatsappDigits = root.dataset.whatsappDigits || '';

    const authorityEl = root.querySelector('[data-output="authority"]');
    const checklistEl = root.querySelector('[data-output="checklist"]');
    const quoteCta = root.querySelector('[data-cta="quote"]');
    const quoteCtaLabel = root.querySelector('[data-cta="quote-label"]');
    const whatsappCta = root.querySelector('[data-cta="whatsapp"]');
    const printBtn = root.querySelector('[data-action="print"]');

    let tracked = false;

    const render = (isUserInteraction = false) => {
        const categoryId = root.querySelector('input[name="licence_category"]:checked')?.value || 'retail_office';
        const premisesStatus = root.querySelector('input[name="premises_status"]:checked')?.value || 'leased';

        const result = buildLicenceChecklist({ categoryId, premisesStatus });

        if (authorityEl) {
            authorityEl.textContent = result.category.authority;
        }

        if (checklistEl) {
            checklistEl.innerHTML = result.checklist.map((item, index) => `
                <li class="flex items-start gap-3 rounded-control border border-line bg-page px-4 py-3">
                    <input type="checkbox" id="licence-step-${index}" class="mt-1 size-4 flex-none accent-teal">
                    <label for="licence-step-${index}" class="cursor-pointer text-meta text-ink">${escapeHtml(item)}</label>
                </li>
            `).join('');
        }

        const summary = buildLicenceSummary(result);
        const params = new URLSearchParams({
            tool: 'business-licence-finder-harare',
            service: result.category.serviceSlug,
            goal: 'start-a-business',
            organisation_status: 'registered',
            summary,
        });

        if (quoteCta instanceof HTMLAnchorElement) {
            quoteCta.href = `${quoteBase}?${params.toString()}`;
        }
        if (quoteCtaLabel) {
            quoteCtaLabel.textContent = result.category.ctaLabel;
        }
        if (whatsappCta instanceof HTMLAnchorElement && whatsappDigits) {
            const waText = `Hi ITM Business Solutions, I just used your Harare & Transport Licence Finder.\n\n${summary}`;
            whatsappCta.href = `https://wa.me/${whatsappDigits}?text=${encodeURIComponent(waText)}`;
        }

        if (isUserInteraction && !tracked) {
            tracked = true;
            trackEvent('tool_calculation_complete', {
                tool: 'business-licence-finder-harare',
                category: result.category.id,
            });
        }
    };

    root.addEventListener('change', (event) => {
        if (event.target instanceof HTMLInputElement && (event.target.name === 'licence_category' || event.target.name === 'premises_status')) {
            render(true);
        }
    });

    if (printBtn) {
        printBtn.addEventListener('click', () => window.print());
    }

    render(false);
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-tool="business-licence-finder-harare"]').forEach((root) => {
        if (root instanceof HTMLElement) {
            initLicenceFinder(root);
        }
    });
}
