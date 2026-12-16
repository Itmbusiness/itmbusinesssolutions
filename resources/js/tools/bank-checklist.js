import { trackEvent } from '../analytics.js';

export function buildBankChecklist({
    entityType = 'plc',
    signatoriesCount = 2,
    hasForeignDirectors = false,
}) {
    const count = Math.max(1, Math.min(10, Number(signatoriesCount) || 1));

    const entityDocs = {
        plc: [
            'Certificate of Incorporation (original + certified copy)',
            'Memorandum & Articles of Association',
            'Current Form CR5 (Registered Office Address)',
            'Current Form CR6 (List of Directors & Company Secretary)',
            'Form CR16 (Beneficial Ownership Register Declaration)',
            `Board Resolution to Open Corporate Bank Account specifying ${count} authorised ${count === 1 ? 'signatory' : 'signatories'} and signing mandate`,
        ],
        pbc: [
            'Certificate of Incorporation (PBC)',
            'PBC Incorporation Statement showing member percentage interests',
            'Updated CIPZ Registered Office & Member Particulars (if amended)',
            'Beneficial Ownership Declaration (Form CR16 where applicable)',
            `Members’ Resolution to Open Corporate Bank Account naming ${count} authorised ${count === 1 ? 'signatory' : 'signatories'}`,
        ],
        trust: [
            'Registered Notarial Deed of Trust (stamped by Zimbabwe Deeds Registry)',
            'Letters / Resolution of Trustees authorising account opening & naming signatories',
            'Beneficial Ownership / Trustee & Beneficiary Schedule',
        ],
        pvo: [
            'PVO Registration Certificate or Approved Association Constitution',
            'Founding / Executive Committee Minutes resolving to open the bank account',
            'List of Current Executive Committee Members & Authorised Signatories',
        ],
    };

    const taxAndBusinessDocs = [
        'ZIMRA Tax Identification Number (TIN) Confirmation & ITF263 Tax Clearance (if already issued)',
        'Proof of Business Physical Address (Signed Lease Agreement or Title Deeds + recent Utility Bill / Rates Statement)',
        'Professional Company Profile or Brief Business Activity Summary & Source-of-Funds Statement',
    ];

    const signatoryDocs = [
        `Certified National ID or Valid Passport copies for all ${count} ${count === 1 ? 'signatory / director' : 'signatories / directors'}`,
        `Proof of Personal Residential Address (not older than 3 months) for each signatory / director`,
        `2 Recent Passport-Size Photographs per signatory (plus personal contact details & email)`,
    ];

    if (hasForeignDirectors) {
        signatoryDocs.push(
            'Notarised / Apostilled Passport Copies & Foreign Proof of Residence for non-resident / foreign directors',
            'Bank Reference Letter from foreign director’s existing bank & Police Clearance (where requested by bank AML compliance)',
            'ZIDA / Immigration Permit documentation (if foreign nationals will reside or work locally in Zimbabwe)'
        );
    }

    return {
        entityType,
        signatoriesCount: count,
        hasForeignDirectors: Boolean(hasForeignDirectors),
        sections: [
            { title: '1. Entity & Governance Documents', items: entityDocs[entityType] || entityDocs.plc },
            { title: '2. Tax & Business Premises Proof', items: taxAndBusinessDocs },
            { title: '3. Directors, Beneficial Owners & Signatories KYC', items: signatoryDocs },
        ],
    };
}

export function buildBankChecklistSummary(result) {
    const labels = {
        plc: 'Private Limited Company (PLC)',
        pbc: 'Private Business Corporation (PBC)',
        trust: 'Family / General Trust',
        pvo: 'PVO / Association',
    };

    return [
        'Tool: Corporate Bank Account Checklist Generator (Zimbabwe)',
        `Entity Type: ${labels[result.entityType] || result.entityType}`,
        `Authorised Signatories: ${result.signatoriesCount}`,
        `Non-Resident / Foreign Directors: ${result.hasForeignDirectors ? 'Yes' : 'No'}`,
        'Requesting assistance preparing missing TIN, CR5/CR6/CR16, Board Resolution or Company Profile to get bank-ready.',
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

export function initBankChecklist(root) {
    const quoteBase = root.dataset.quoteUrl || '/request-a-quotation';
    const whatsappDigits = root.dataset.whatsappDigits || '';

    const signatoriesInput = root.querySelector('input[name="signatories_count"]');
    const outputEl = root.querySelector('[data-output="sections"]');
    const totalEl = root.querySelector('[data-output="total-items"]');
    const printBtn = root.querySelector('[data-action="print"]');
    const quoteCta = root.querySelector('[data-cta="quote"]');
    const whatsappCta = root.querySelector('[data-cta="whatsapp"]');

    let tracked = false;

    const render = (isUserInteraction = false) => {
        const entityType = root.querySelector('input[name="bank_entity"]:checked')?.value || 'plc';
        const signatoriesCount = Number(signatoriesInput?.value || 2);
        const hasForeignDirectors = root.querySelector('input[name="foreign_directors"]:checked')?.value === 'yes';

        const result = buildBankChecklist({ entityType, signatoriesCount, hasForeignDirectors });
        const totalItems = result.sections.reduce((sum, s) => sum + s.items.length, 0);

        if (totalEl) {
            totalEl.textContent = `${totalItems} KYC documents prepared for your banking pack`;
        }

        if (outputEl) {
            let itemIdx = 0;
            outputEl.innerHTML = result.sections.map((section) => `
                <div class="mt-5 first:mt-0">
                    <h3 class="text-meta font-semibold uppercase tracking-[0.12em] text-teal">${escapeHtml(section.title)}</h3>
                    <ul class="mt-2.5 flex flex-col gap-2">
                        ${section.items.map((item) => {
                            itemIdx += 1;
                            return `
                                <li class="flex items-start gap-3 rounded-control border border-line bg-page px-4 py-3">
                                    <input type="checkbox" id="bank-kyc-${itemIdx}" class="mt-1 size-4 flex-none accent-teal">
                                    <label for="bank-kyc-${itemIdx}" class="cursor-pointer text-meta text-ink">${escapeHtml(item)}</label>
                                </li>
                            `;
                        }).join('')}
                    </ul>
                </div>
            `).join('');
        }

        const summary = buildBankChecklistSummary(result);
        const params = new URLSearchParams({
            tool: 'corporate-bank-account-checklist-zimbabwe',
            service: 'tin-tax-clearance',
            goal: 'start-a-business',
            organisation_status: 'registered',
            summary,
        });

        if (quoteCta instanceof HTMLAnchorElement) {
            quoteCta.href = `${quoteBase}?${params.toString()}`;
        }
        if (whatsappCta instanceof HTMLAnchorElement && whatsappDigits) {
            const waText = `Hi ITM Business Solutions, I need help getting our corporate bank account documents ready.\n\n${summary}`;
            whatsappCta.href = `https://wa.me/${whatsappDigits}?text=${encodeURIComponent(waText)}`;
        }

        if (isUserInteraction && !tracked) {
            tracked = true;
            trackEvent('tool_calculation_complete', {
                tool: 'corporate-bank-account-checklist-zimbabwe',
                entity: entityType,
                foreign_directors: hasForeignDirectors,
            });
        }
    };

    if (printBtn) {
        printBtn.addEventListener('click', () => window.print());
    }

    root.addEventListener('change', (event) => {
        if (event.target instanceof HTMLInputElement && ['bank_entity', 'signatories_count', 'foreign_directors'].includes(event.target.name)) {
            render(true);
        }
    });
    root.addEventListener('input', (event) => {
        if (event.target instanceof HTMLInputElement && event.target.name === 'signatories_count') {
            render(true);
        }
    });

    render(false);
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-tool="corporate-bank-account-checklist-zimbabwe"]').forEach((root) => {
        if (root instanceof HTMLElement) {
            initBankChecklist(root);
        }
    });
}
