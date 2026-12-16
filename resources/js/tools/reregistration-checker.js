import { trackEvent } from '../analytics.js';

export const REREGISTRATION_DOCUMENTS = [
    'Old Certificate of Incorporation (PLC or PBC)',
    'Latest Form CR6 (or legacy Form CR14 — List of Directors & Secretary)',
    'Current Form CR5 (Registered Office Address)',
    'Memorandum & Articles of Association (or PBC Incorporation Statement)',
    'Clear National ID or Passport copies for all current directors / members',
    'Share Register / member interest schedule & recent Annual Return records (if available)',
];

export function evaluateReregistration({ incorporatedBeforeFeb2020 = 'yes', completedElectronic = 'no' }) {
    if (incorporatedBeforeFeb2020 === 'yes' && completedElectronic === 'no') {
        return {
            status: 'action_required',
            badge: 'Action Required: Re-Registration Mandatory',
            headline: 'Your entity must complete electronic CIPZ re-registration before 20 April 2028.',
            explanation: 'Companies and PBCs incorporated before February 2020 under the old Companies Act must migrate onto the electronic CIPZ register under Statutory Instrument 76 of 2026 to avoid automatic deregistration and banking/tender disruptions.',
            documents: REREGISTRATION_DOCUMENTS,
            serviceSlug: 'company-re-registration',
            ctaLabel: 'Request Company Re-Registration Quote',
        };
    }

    if (incorporatedBeforeFeb2020 === 'yes' && completedElectronic === 'yes') {
        return {
            status: 'compliant',
            badge: 'Re-Registration Complete',
            headline: 'Your electronic CIPZ re-registration is already in place.',
            explanation: 'Because you already hold a new electronic CIPZ certificate, focus on keeping your Annual Returns, Form CR6 (directors), Form CR5 (office) and Form CR16 (Beneficial Ownership) up to date.',
            documents: [
                'Keep your electronic Certificate of Re-Registration safely filed',
                'Verify your CIPZ Annual Returns are filed within 21 days of your anniversary month',
                'Confirm your Form CR16 Beneficial Ownership declaration is on file',
            ],
            serviceSlug: 'annual-returns-filing',
            ctaLabel: 'Check Annual Returns & Compliance Support',
        };
    }

    if (incorporatedBeforeFeb2020 === 'no') {
        return {
            status: 'compliant',
            badge: 'No Re-Registration Required',
            headline: 'Entities registered from February 2020 onward are already on the electronic register.',
            explanation: 'Your company or PBC was incorporated under the current Companies and Other Business Entities Act. You do not need legacy re-registration—simply keep your Annual Returns, CR5, CR6 and CR16 filings current.',
            documents: [
                'Maintain annual CIPZ Annual Returns filing within 21 days of incorporation anniversary',
                'Update Form CR6 or CR5 promptly whenever directors or office addresses change',
                'Ensure Form CR16 (Beneficial Ownership Register) is lodged for bank KYC compliance',
            ],
            serviceSlug: 'annual-returns-filing',
            ctaLabel: 'Request Annual Returns or Secretarial Quote',
        };
    }

    return {
        status: 'verify',
        badge: 'Registry Verification Recommended',
        headline: 'Let ITM verify your company’s electronic CIPZ standing.',
        explanation: 'If you are unsure of your incorporation date or whether an agent completed electronic migration under S.I. 76 of 2026, ITM can verify your CIPZ record before the 20 April 2028 deadline and confirm in writing whether re-registration is needed.',
        documents: REREGISTRATION_DOCUMENTS,
        serviceSlug: 'company-re-registration',
        ctaLabel: 'Request CIPZ Status Check & Re-Registration Quote',
    };
}

export function buildReregistrationSummary(answers, result) {
    return [
        'Tool: Company Re-Registration Checker (S.I. 76 of 2026)',
        `Incorporated before Feb 2020: ${answers.incorporatedBeforeFeb2020}`,
        `Completed electronic CIPZ re-registration: ${answers.completedElectronic}`,
        `Diagnostic Result: ${result.badge}`,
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

export function initReregistrationChecker(root) {
    const quoteBase = root.dataset.quoteUrl || '/request-a-quotation';
    const whatsappDigits = root.dataset.whatsappDigits || '';

    const badgeEl = root.querySelector('[data-output="badge"]');
    const headlineEl = root.querySelector('[data-output="headline"]');
    const explanationEl = root.querySelector('[data-output="explanation"]');
    const docsEl = root.querySelector('[data-output="documents"]');
    const quoteCta = root.querySelector('[data-cta="quote"]');
    const quoteCtaLabel = root.querySelector('[data-cta="quote-label"]');
    const whatsappCta = root.querySelector('[data-cta="whatsapp"]');

    let tracked = false;

    const render = (isUserInteraction = false) => {
        const answers = {
            incorporatedBeforeFeb2020: root.querySelector('input[name="before_2020"]:checked')?.value || 'yes',
            completedElectronic: root.querySelector('input[name="completed_electronic"]:checked')?.value || 'no',
        };

        const result = evaluateReregistration(answers);

        if (badgeEl) {
            badgeEl.textContent = result.badge;
            badgeEl.className = 'inline-flex items-center rounded-full border px-3 py-1 text-[12px] font-semibold ' + (
                result.status === 'action_required'
                    ? 'border-problem/40 bg-problem-tint text-problem'
                    : (result.status === 'compliant'
                        ? 'border-teal/40 bg-teal-100/45 text-navy'
                        : 'border-gold/50 bg-gold/15 text-navy')
            );
        }
        if (headlineEl) headlineEl.textContent = result.headline;
        if (explanationEl) explanationEl.textContent = result.explanation;

        if (docsEl) {
            docsEl.innerHTML = result.documents.map((doc) => `
                <li class="flex gap-2.5 text-meta text-ink">
                    <span class="mt-0.5 text-teal" aria-hidden="true">•</span>
                    <span>${escapeHtml(doc)}</span>
                </li>
            `).join('');
        }

        const summary = buildReregistrationSummary(answers, result);
        const params = new URLSearchParams({
            tool: 'company-reregistration-checker',
            service: result.serviceSlug,
            goal: 'start-a-business',
            organisation_status: 'registered',
            summary,
        });

        if (quoteCta instanceof HTMLAnchorElement) {
            quoteCta.href = `${quoteBase}?${params.toString()}`;
        }
        if (quoteCtaLabel) {
            quoteCtaLabel.textContent = result.ctaLabel;
        }
        if (whatsappCta instanceof HTMLAnchorElement && whatsappDigits) {
            const waText = `Hi ITM Business Solutions, I just used your S.I. 76 of 2026 Company Re-Registration Checker.\n\n${summary}\n\nPlease advise with a written quotation.`;
            whatsappCta.href = `https://wa.me/${whatsappDigits}?text=${encodeURIComponent(waText)}`;
        }

        if (isUserInteraction && !tracked) {
            tracked = true;
            trackEvent('tool_calculation_complete', {
                tool: 'company-reregistration-checker',
                status: result.status,
            });
        }
    };

    root.addEventListener('change', () => render(true));
    render(false);
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-tool="company-reregistration-checker"]').forEach((root) => {
        if (root instanceof HTMLElement) {
            initReregistrationChecker(root);
        }
    });
}
