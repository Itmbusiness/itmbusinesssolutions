import { trackEvent } from '../analytics.js';

export const STRUCTURES = {
    plc: {
        id: 'plc',
        name: 'Private Limited Company (PLC)',
        shortName: 'Private Limited (PLC)',
        serviceSlug: 'private-limited-company-registration',
        goal: 'start-a-business',
        itmFee: 'US$150',
        ownership: 'Shareholders (1–50) with transferable shares & directors',
        investors: 'High — built for equity investors, co-founders and share classes',
        tenders: 'Preferred by major corporate buyers, parastatals and banks',
        overhead: 'Structured annual returns, CR5/CR6/CR16 and share register',
        liability: 'Full separate legal personality & limited liability',
    },
    pbc: {
        id: 'pbc',
        name: 'Private Business Corporation (PBC)',
        shortName: 'PBC',
        serviceSlug: 'pbc-registration',
        goal: 'start-a-business',
        itmFee: 'US$110',
        ownership: '1–20 natural-person members holding percentage interests',
        investors: 'Limited — no formal share capital or corporate shareholders',
        tenders: 'Accepted for eligible PRAZ categories; smaller corporate profile',
        overhead: 'Lower — simpler statutory upkeep for solo & family SMEs',
        liability: 'Separate legal personality & limited liability',
    },
    trust: {
        id: 'trust',
        name: 'Family / General Trust',
        shortName: 'Trust',
        serviceSlug: 'family-trust-registration',
        goal: 'organisations-trusts',
        itmFee: 'From US$300–US$350',
        ownership: 'Founder, Trustees and Beneficiaries governed by Notarial Deed',
        investors: 'Not for equity raising — built for stewardship & holding assets',
        tenders: 'Not suited for commercial tenders (use a PLC trading subsidiary)',
        overhead: 'Trustee governance & Deeds Registry amendments when trustees change',
        liability: 'Ring-fenced trust assets held separately from personal estates',
    },
    pvo: {
        id: 'pvo',
        name: 'PVO / Association',
        shortName: 'PVO / Association',
        serviceSlug: 'pvo-registration',
        goal: 'organisations-trusts',
        itmFee: 'From US$200–US$350',
        ownership: 'Members / Executive Committee with non-profit constitution',
        investors: 'Donor, grant & membership funding (no profit distribution)',
        tenders: 'Eligible for NGO/donor grants & social-sector partnerships',
        overhead: 'Constitutional governance & PVO Board / regulatory compliance',
        liability: 'Structured non-profit legal governance framework',
    },
};

export function recommendStructure({
    purpose = 'profit',
    ownership = 'solo_small',
    tenders = 'local_trading',
    overhead = 'low_overhead',
}) {
    if (purpose === 'family_assets') {
        return {
            recommended: STRUCTURES.trust,
            runnerUp: STRUCTURES.plc,
            reasons: [
                'Designed specifically for multi-generational family asset protection and clear succession stewardship.',
                'Separates long-term property or investment holdings from personal estate or commercial trading risks.',
                'Registered via Notarial Deed of Trust at the Zimbabwe Deeds Registry with trustee governance rules.',
            ],
        };
    }

    if (purpose === 'non_profit') {
        return {
            recommended: STRUCTURES.pvo,
            runnerUp: STRUCTURES.trust,
            reasons: [
                'Purpose-built for charitable, community, advocacy or membership organisations that do not distribute profits.',
                'Aligns with Zimbabwe’s Private Voluntary Organisations regulatory framework and donor governance expectations.',
                'Provides a formal constitution and committee structure required for institutional grants and banking.',
            ],
        };
    }

    // Profit-driven business: weighted scoring between PLC and PBC.
    let plcScore = 0;
    let pbcScore = 0;

    if (ownership === 'investors_growth') {
        plcScore += 3;
    } else {
        pbcScore += 2;
    }

    if (tenders === 'tenders_credit') {
        plcScore += 3;
    } else {
        pbcScore += 1;
    }

    if (overhead === 'full_governance') {
        plcScore += 2;
    } else {
        pbcScore += 2;
    }

    if (plcScore >= pbcScore) {
        const reasons = [
            'Supports formal share capital, multiple shareholders and future equity investment without converting structures later.',
            tenders === 'tenders_credit'
                ? 'Strongly preferred by government procuring entities (PRAZ), corporate supply chains and commercial banks.'
                : 'Gives your business the strongest institutional credibility as revenue and staff grow.',
            'Provides clear corporate governance (CR5, CR6, CR16 and Share Register) with ITM registration support from US$150.',
        ];

        return {
            recommended: STRUCTURES.plc,
            runnerUp: STRUCTURES.pbc,
            reasons,
        };
    }

    return {
        recommended: STRUCTURES.pbc,
        runnerUp: STRUCTURES.plc,
        reasons: [
            'Ideal for solo founders or small family teams seeking limited liability with lower annual secretarial overhead.',
            'Faster, lower-cost entry point (ITM registration fee US$110) with simpler member percentage ownership.',
            'Still qualifies for ZIMRA TIN, ITF263 Tax Clearance, corporate banking and eligible PRAZ categories—and can convert to a PLC later if you scale.',
        ],
    };
}

export function buildStructureComparisonRows(recommended, runnerUp) {
    return [
        { criterion: 'Ownership & Control', primary: recommended.ownership, secondary: runnerUp.ownership },
        { criterion: 'Investor & Funding Fit', primary: recommended.investors, secondary: runnerUp.investors },
        { criterion: 'Tenders & Bank Credibility', primary: recommended.tenders, secondary: runnerUp.tenders },
        { criterion: 'Ongoing Secretarial Upkeep', primary: recommended.overhead, secondary: runnerUp.overhead },
        { criterion: 'ITM Registration Fee', primary: recommended.itmFee, secondary: runnerUp.itmFee },
    ];
}

export function buildStructureSummary(answers, outcome) {
    return [
        'Tool: PBC vs. Private Limited vs. Trust Decision Helper',
        `Recommended Structure: ${outcome.recommended.name}`,
        `Runner-Up Compared: ${outcome.runnerUp.name}`,
        `Purpose: ${answers.purpose}`,
        `Ownership & Scale: ${answers.ownership}`,
        `Tenders & Bank Plans: ${answers.tenders}`,
        `Governance Preference: ${answers.overhead}`,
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

export function initStructureFinder(root) {
    const quoteBase = root.dataset.quoteUrl || '/request-a-quotation';
    const whatsappDigits = root.dataset.whatsappDigits || '';

    const titleEl = root.querySelector('[data-output="recommended-title"]');
    const feeEl = root.querySelector('[data-output="recommended-fee"]');
    const reasonsEl = root.querySelector('[data-output="reasons"]');
    const primaryHeaderEl = root.querySelector('[data-output="col-primary"]');
    const secondaryHeaderEl = root.querySelector('[data-output="col-secondary"]');
    const comparisonBodyEl = root.querySelector('[data-output="comparison-body"]');
    const quoteCta = root.querySelector('[data-cta="quote"]');
    const quoteCtaLabel = root.querySelector('[data-cta="quote-label"]');
    const whatsappCta = root.querySelector('[data-cta="whatsapp"]');

    let tracked = false;

    const render = (isUserInteraction = false) => {
        const answers = {
            purpose: root.querySelector('input[name="purpose"]:checked')?.value || 'profit',
            ownership: root.querySelector('input[name="ownership"]:checked')?.value || 'solo_small',
            tenders: root.querySelector('input[name="tenders"]:checked')?.value || 'tenders_credit',
            overhead: root.querySelector('input[name="overhead"]:checked')?.value || 'low_overhead',
        };

        const outcome = recommendStructure(answers);
        const rows = buildStructureComparisonRows(outcome.recommended, outcome.runnerUp);

        if (titleEl) titleEl.textContent = outcome.recommended.name;
        if (feeEl) feeEl.textContent = `ITM baseline fee: ${outcome.recommended.itmFee} (statutory fees separate)`;
        if (primaryHeaderEl) primaryHeaderEl.textContent = outcome.recommended.shortName;
        if (secondaryHeaderEl) secondaryHeaderEl.textContent = outcome.runnerUp.shortName;

        if (reasonsEl) {
            reasonsEl.innerHTML = outcome.reasons.map((reason) => `
                <li class="flex gap-2.5 text-meta text-ink">
                    <span class="mt-0.5 text-teal" aria-hidden="true">✓</span>
                    <span>${escapeHtml(reason)}</span>
                </li>
            `).join('');
        }

        if (comparisonBodyEl) {
            comparisonBodyEl.innerHTML = rows.map((row) => `
                <tr>
                    <th scope="row" class="font-semibold text-navy">${escapeHtml(row.criterion)}</th>
                    <td class="text-meta text-ink">${escapeHtml(row.primary)}</td>
                    <td class="text-meta text-muted">${escapeHtml(row.secondary)}</td>
                </tr>
            `).join('');
        }

        const summary = buildStructureSummary(answers, outcome);
        const params = new URLSearchParams({
            tool: 'business-structure-finder',
            service: outcome.recommended.serviceSlug,
            goal: outcome.recommended.goal,
            organisation_status: 'not-registered',
            summary,
        });

        if (quoteCta instanceof HTMLAnchorElement) {
            quoteCta.href = `${quoteBase}?${params.toString()}`;
        }
        if (quoteCtaLabel) {
            quoteCtaLabel.textContent = `Start Your ${outcome.recommended.shortName} Registration`;
        }
        if (whatsappCta instanceof HTMLAnchorElement && whatsappDigits) {
            const waText = `Hi ITM Business Solutions, your Structure Finder recommended ${outcome.recommended.name} for me.\n\n${summary}\n\nPlease send a written separated-fee quote.`;
            whatsappCta.href = `https://wa.me/${whatsappDigits}?text=${encodeURIComponent(waText)}`;
        }

        if (isUserInteraction && !tracked) {
            tracked = true;
            trackEvent('tool_calculation_complete', {
                tool: 'business-structure-finder',
                recommendation: outcome.recommended.id,
            });
        }
    };

    root.addEventListener('change', () => render(true));
    render(false);
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-tool="business-structure-finder"]').forEach((root) => {
        if (root instanceof HTMLElement) {
            initStructureFinder(root);
        }
    });
}
