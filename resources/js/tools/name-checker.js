import { trackEvent } from '../analytics.js';

export const RESTRICTED_TERMS = [
    'zimbabwe',
    'national',
    'government',
    'royal',
    'bank',
    'banking',
    'reserve',
    'trust',
    'chartered',
    'authority',
    'ministry',
    'parliament',
    'republic',
    'municipal',
    'council',
];

const SUFFIX_PATTERNS = {
    plc: /(\(private\)\s*limited|\(pvt\)\s*ltd\.?|private\s+limited)$/i,
    pbc: /(\bpbc\b|private\s+business\s+corporation)$/i,
};

function stripSuffix(name) {
    return name
        .replace(/(\(private\)\s*limited|\(pvt\)\s*ltd\.?|private\s+limited|\bpbc\b|private\s+business\s+corporation)$/i, '')
        .trim();
}

export function validateProposedName(rawName, suffix = 'plc', seenNormalized = new Set()) {
    const trimmed = String(rawName || '').trim().replace(/\s+/g, ' ');
    if (trimmed === '') {
        return {
            status: 'empty',
            formatted: '',
            messages: [],
        };
    }

    const core = stripSuffix(trimmed);
    const normalized = core.toLowerCase();
    const warnings = [];
    const errors = [];

    if (core.length < 3) {
        errors.push('Name is too short — use at least 3 distinctive characters before the entity suffix.');
    }

    if (/[^a-zA-Z0-9\s&().,'\-]/.test(trimmed)) {
        errors.push('Avoid special symbols (e.g. @, #, !, /) — CIPZ accepts letters, numbers, &, hyphens and brackets.');
    }

    if (seenNormalized.has(normalized)) {
        errors.push('Duplicate of an earlier choice in your list.');
    }

    if (suffix === 'plc' && SUFFIX_PATTERNS.pbc.test(trimmed)) {
        warnings.push('Contains a PBC suffix while Private Limited is selected — suffix will be standardised to (Private) Limited.');
    } else if (suffix === 'pbc' && SUFFIX_PATTERNS.plc.test(trimmed)) {
        warnings.push('Contains a (Private) Limited suffix while PBC is selected — suffix will be standardised to PBC.');
    }

    const matchedRestricted = RESTRICTED_TERMS.filter((term) => new RegExp(`\\b${term}\\b`, 'i').test(core));
    if (matchedRestricted.length > 0) {
        warnings.push(`Contains restricted term(s): ${matchedRestricted.join(', ')}. CIPZ usually requires special Ministerial or regulatory clearance.`);
    }

    if (core.split(/\s+/).filter(Boolean).length === 1 && core.length < 6) {
        warnings.push('Single short word names have a higher chance of conflicting with existing registered entities — consider adding a second distinctive word.');
    }

    const suffixLabel = suffix === 'pbc' ? 'PBC' : '(Private) Limited';
    const formatted = core ? `${core} ${suffixLabel}` : trimmed;

    seenNormalized.add(normalized);

    if (errors.length > 0) {
        return { status: 'error', formatted, messages: [...errors, ...warnings] };
    }

    if (warnings.length > 0) {
        return { status: 'warning', formatted, messages: warnings };
    }

    return {
        status: 'pass',
        formatted,
        messages: ['Passes initial CIPZ format and restricted-word screening. Ready for official registry search.'],
    };
}

export function evaluateNameList(names, suffix = 'plc') {
    const seen = new Set();
    const results = names.map((name, index) => ({
        rank: index + 1,
        raw: String(name || '').trim(),
        ...validateProposedName(name, suffix, seen),
    }));

    const filled = results.filter((item) => item.status !== 'empty');
    const readyCount = filled.filter((item) => item.status === 'pass' || item.status === 'warning').length;

    return {
        suffix,
        results,
        filledCount: filled.length,
        readyCount,
    };
}

export function buildNameSearchSummary(evaluation, activity = '') {
    const entityLabel = evaluation.suffix === 'pbc' ? 'Private Business Corporation (PBC)' : 'Private Limited Company (PLC)';
    const lines = [
        'Tool: Company Name Pre-Check & Reservation',
        `Entity Structure: ${entityLabel}`,
    ];

    const cleanActivity = String(activity || '').trim();
    if (cleanActivity) {
        lines.push(`Core Business Activity: ${cleanActivity}`);
    }

    const filled = evaluation.results.filter((item) => item.status !== 'empty');
    if (filled.length > 0) {
        lines.push('Proposed Names (in order of preference):');
        filled.forEach((item, index) => {
            lines.push(`${index + 1}. ${item.formatted}`);
        });
    } else {
        lines.push('Proposed Names: To be provided with consultant.');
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

export function initNameChecker(root) {
    const quoteBase = root.dataset.quoteUrl || '/request-a-quotation';
    const whatsappDigits = root.dataset.whatsappDigits || '';

    const nameInputs = Array.from(root.querySelectorAll('input[data-name-slot]'));
    const activityInput = root.querySelector('input[name="business_activity"]');
    const countEl = root.querySelector('[data-output="count"]');
    const quoteCta = root.querySelector('[data-cta="quote"]');
    const whatsappCta = root.querySelector('[data-cta="whatsapp"]');

    let tracked = false;

    const render = (isUserInteraction = false) => {
        const suffixInput = root.querySelector('input[name="entity_suffix"]:checked');
        const suffix = suffixInput?.value === 'pbc' ? 'pbc' : 'plc';
        const evaluation = evaluateNameList(nameInputs.map((input) => input.value), suffix);

        evaluation.results.forEach((item, index) => {
            const feedbackEl = root.querySelector(`[data-name-feedback="${index}"]`);
            if (!feedbackEl) return;

            if (item.status === 'empty') {
                feedbackEl.innerHTML = '';
                return;
            }

            const badgeStyles = {
                pass: 'border-teal/30 bg-teal-100/45 text-navy',
                warning: 'border-gold/50 bg-gold/15 text-navy',
                error: 'border-problem/40 bg-problem-tint text-problem',
            };
            const badgeText = {
                pass: 'Pass',
                warning: 'Check warning',
                error: 'Needs revision',
            };

            feedbackEl.innerHTML = `
                <div class="mt-2 rounded-control border px-3 py-2 text-[13px] ${badgeStyles[item.status]}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold">${escapeHtml(badgeText[item.status])}</span>
                        <span class="font-mono text-[12px]">${escapeHtml(item.formatted)}</span>
                    </div>
                    <ul class="mt-1 flex flex-col gap-0.5">
                        ${item.messages.map((msg) => `<li>${escapeHtml(msg)}</li>`).join('')}
                    </ul>
                </div>
            `;
        });

        if (countEl) {
            countEl.textContent = `${evaluation.filledCount} of 5 proposed names entered`;
        }

        const firstReady = evaluation.results.find((item) => item.status === 'pass' || item.status === 'warning');
        const summary = buildNameSearchSummary(evaluation, activityInput?.value || '');
        const params = new URLSearchParams({
            tool: 'company-name-search',
            service: suffix === 'pbc' ? 'pbc-registration' : 'private-limited-company-registration',
            goal: 'start-a-business',
            organisation_status: 'not-registered',
            summary,
        });
        if (firstReady?.formatted) {
            params.set('organisation_name', firstReady.formatted);
        }

        if (quoteCta instanceof HTMLAnchorElement) {
            quoteCta.href = `${quoteBase}?${params.toString()}`;
        }
        if (whatsappCta instanceof HTMLAnchorElement && whatsappDigits) {
            const waText = `Hi ITM Business Solutions, please help me run an official CIPZ company name search.\n\n${summary}`;
            whatsappCta.href = `https://wa.me/${whatsappDigits}?text=${encodeURIComponent(waText)}`;
        }

        if (isUserInteraction && evaluation.filledCount > 0 && !tracked) {
            tracked = true;
            trackEvent('tool_calculation_complete', {
                tool: 'company-name-search',
                names_entered: evaluation.filledCount,
            });
        }
    };

    root.addEventListener('input', () => render(true));
    root.addEventListener('change', () => render(true));
    render(false);
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-tool="company-name-search"]').forEach((root) => {
        if (root instanceof HTMLElement) {
            initNameChecker(root);
        }
    });
}
