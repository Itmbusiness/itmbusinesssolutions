import { trackEvent } from '../analytics.js';

export const TENDER_REQUIREMENTS = [
    {
        id: 'incorporation',
        label: 'Valid Certificate of Incorporation (Private Limited Company or PBC)',
        serviceSlug: 'private-limited-company-registration',
        action: 'Register a Private Limited Company (or PBC) with CIPZ.',
    },
    {
        id: 'cr6-cr5',
        label: 'Updated CR6 (List of Directors) & CR5 (Registered Office Address)',
        serviceSlug: 'company-re-registration',
        action: 'Update or file current CR5 and CR6 statutory company records.',
    },
    {
        id: 'itf263',
        label: 'Current ZIMRA ITF263 Tax Clearance Certificate',
        serviceSlug: 'tin-tax-clearance',
        action: 'Obtain or renew your ZIMRA TIN and ITF263 Tax Clearance Certificate.',
    },
    {
        id: 'nssa',
        label: 'Valid NSSA Compliance Certificate',
        serviceSlug: 'nssa-compliance-certificate',
        action: 'Register with NSSA and clear returns for a valid NSSA Compliance Certificate.',
    },
    {
        id: 'praz',
        label: 'Active PRAZ eGP Portal Account & Relevant Supplier Category',
        serviceSlug: 'praz-registration',
        action: 'Complete PRAZ eGP portal onboarding and category registration.',
    },
    {
        id: 'profile-bank',
        label: 'Professional Company Profile & Corporate Bank Account Details',
        serviceSlug: 'company-profile-design',
        action: 'Prepare a tender-ready Company Profile and corporate banking pack.',
    },
];

export function evaluateTenderReadiness(checkedIds = []) {
    const checkedSet = new Set(checkedIds);
    const total = TENDER_REQUIREMENTS.length;
    const completed = TENDER_REQUIREMENTS.filter((item) => checkedSet.has(item.id));
    const missing = TENDER_REQUIREMENTS.filter((item) => !checkedSet.has(item.id));
    const score = completed.length;
    const percent = Math.round((score / total) * 100);

    let statusLabel = 'Early Stage — Several Core Documents Missing';
    if (score === total) {
        statusLabel = 'Tender Ready — All 6 Core Statutory Documents in Place';
    } else if (score >= 4) {
        statusLabel = 'Almost Ready — Only a Few Gaps Left to Close';
    } else if (score >= 2) {
        statusLabel = 'In Progress — Key Statutory Clearances Needed';
    }

    return {
        score,
        total,
        percent,
        statusLabel,
        completed,
        missing,
    };
}

export function buildTenderSummary(result) {
    const lines = [
        'Tool: Tender & PRAZ Readiness Scorer',
        `Readiness Score: ${result.score}/${result.total} (${result.percent}%)`,
    ];

    if (result.missing.length === 0) {
        lines.push('Missing Items: None (all 6 core items checked). Seeking renewal or additional PRAZ category support.');
    } else {
        lines.push(`Missing Items (${result.missing.length}):`);
        result.missing.forEach((item, index) => {
            lines.push(`${index + 1}. ${item.label}`);
        });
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

export function initTenderReadiness(root) {
    const serviceDataEl = root.querySelector('[data-tender-services]');
    const serviceMap = serviceDataEl ? JSON.parse(serviceDataEl.textContent || '{}') : {};
    const quoteBase = root.dataset.quoteUrl || '/request-a-quotation';
    const whatsappDigits = root.dataset.whatsappDigits || '';
    const tenderPackageSlug = root.dataset.tenderPackage || '';

    const scoreEl = root.querySelector('[data-output="score"]');
    const statusEl = root.querySelector('[data-output="status"]');
    const barEl = root.querySelector('[data-output="bar"]');
    const missingListEl = root.querySelector('[data-output="missing-list"]');
    const quoteCta = root.querySelector('[data-cta="quote"]');
    const quoteCtaLabel = root.querySelector('[data-cta="quote-label"]');
    const whatsappCta = root.querySelector('[data-cta="whatsapp"]');

    let tracked = false;

    const render = (isUserInteraction = false) => {
        const checked = Array.from(root.querySelectorAll('input[name="tender_items[]"]:checked')).map((el) => el.value);
        const result = evaluateTenderReadiness(checked);

        if (scoreEl) {
            scoreEl.textContent = `${result.score}/${result.total}`;
        }
        if (statusEl) {
            statusEl.textContent = result.statusLabel;
        }
        if (barEl instanceof HTMLElement) {
            barEl.style.width = `${result.percent}%`;
            barEl.setAttribute('aria-valuenow', String(result.score));
        }

        if (missingListEl) {
            if (result.missing.length === 0) {
                missingListEl.innerHTML = `
                    <li class="rounded-control border border-teal/30 bg-teal-100/35 px-4 py-3 text-meta text-navy">
                        All 6 baseline requirements are checked. You can still request a written quotation for annual renewals, extra PRAZ categories, or vendor numbers.
                    </li>
                `;
            } else {
                missingListEl.innerHTML = result.missing.map((item) => {
                    const service = serviceMap[item.serviceSlug];
                    const linkHtml = service
                        ? `<a href="${escapeHtml(service.url)}" class="mt-1 inline-flex items-center gap-1 text-[13px] font-semibold text-teal hover:underline">${escapeHtml(service.name)}${service.price ? ` (${escapeHtml(service.price)})` : ''}</a>`
                        : '';

                    return `
                        <li class="rounded-control border border-line bg-page px-4 py-3">
                            <p class="text-meta font-semibold text-navy">${escapeHtml(item.label)}</p>
                            <p class="mt-0.5 text-[13px] text-muted">${escapeHtml(item.action)}</p>
                            ${linkHtml}
                        </li>
                    `;
                }).join('');
            }
        }

        const summary = buildTenderSummary(result);
        const params = new URLSearchParams({
            tool: 'tender-readiness',
            goal: 'tenders',
            organisation_status: checked.includes('incorporation') ? 'registered' : 'not-registered',
            summary,
        });
        if (tenderPackageSlug && result.missing.length >= 2) {
            params.set('package', tenderPackageSlug);
        } else if (result.missing.length === 1 && result.missing[0].serviceSlug) {
            params.set('service', result.missing[0].serviceSlug);
        }

        if (quoteCta instanceof HTMLAnchorElement) {
            quoteCta.href = `${quoteBase}?${params.toString()}`;
        }
        if (quoteCtaLabel) {
            quoteCtaLabel.textContent = result.missing.length > 0
                ? `Get a Custom Quote for Your Missing ${result.missing.length} ${result.missing.length === 1 ? 'Item' : 'Items'}`
                : 'Request PRAZ Renewal or Extra Category Quote';
        }
        if (whatsappCta instanceof HTMLAnchorElement && whatsappDigits) {
            const waText = `Hi ITM Business Solutions, I scored ${result.score}/${result.total} on your Tender & PRAZ Readiness Checker.\n\n${summary}\n\nPlease help me with a written quote.`;
            whatsappCta.href = `https://wa.me/${whatsappDigits}?text=${encodeURIComponent(waText)}`;
        }

        if (isUserInteraction && !tracked) {
            tracked = true;
            trackEvent('tool_calculation_complete', {
                tool: 'tender-readiness',
                score: result.score,
            });
        }
    };

    root.addEventListener('change', () => render(true));
    render(false);
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-tool="tender-readiness"]').forEach((root) => {
        if (root instanceof HTMLElement) {
            initTenderReadiness(root);
        }
    });
}
