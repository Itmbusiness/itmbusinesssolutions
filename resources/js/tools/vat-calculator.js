import { trackEvent } from '../analytics.js';
import { formatMoney } from './paye-nssa.js';

function round2(value) {
    return Math.round((Number(value) + Number.EPSILON) * 100) / 100;
}

export function calculateVat(rates, {
    amount = 0,
    currency = 'USD',
    mode = 'add',
    rateKey = 'standard',
}) {
    const safeAmount = Math.max(0, Number(amount) || 0);
    const rate = rateKey === 'legacy'
        ? Number(rates.vat?.legacy_rate ?? 0.15)
        : Number(rates.vat?.standard_rate ?? 0.155);

    let net = 0;
    let vat = 0;
    let gross = 0;

    if (mode === 'extract') {
        gross = round2(safeAmount);
        net = round2(safeAmount / (1 + rate));
        vat = round2(gross - net);
    } else {
        net = round2(safeAmount);
        vat = round2(net * rate);
        gross = round2(net + vat);
    }

    return {
        currency,
        mode,
        rate,
        ratePercent: round2(rate * 100),
        net,
        vat,
        gross,
    };
}

export function evaluateVatThreshold(rates, annualTurnover = 0, currency = 'USD') {
    const turnover = Math.max(0, Number(annualTurnover) || 0);
    const mandatory = currency === 'ZiG'
        ? Number(rates.vat?.mandatory_threshold_zig ?? 700000)
        : Number(rates.vat?.mandatory_threshold_usd ?? 25000);
    const approaching = currency === 'ZiG'
        ? Number(rates.vat?.approaching_threshold_zig ?? 560000)
        : Number(rates.vat?.approaching_threshold_usd ?? 20000);

    if (turnover <= 0) {
        return {
            status: 'none',
            mandatory,
            message: `Enter your estimated 12-month taxable turnover to check against the ${formatMoney(mandatory, currency)} compulsory ZIMRA VAT threshold.`,
        };
    }

    if (turnover >= mandatory) {
        return {
            status: 'mandatory',
            mandatory,
            message: `Estimated turnover (${formatMoney(turnover, currency)}) meets or exceeds the ${formatMoney(mandatory, currency)} ZIMRA threshold. Mandatory VAT Registration and Virtual Fiscalisation (FDMS) are required.`,
        };
    }

    if (turnover >= approaching) {
        return {
            status: 'approaching',
            mandatory,
            message: `Estimated turnover (${formatMoney(turnover, currency)}) is approaching the ${formatMoney(mandatory, currency)} threshold. Plan ahead for VAT registration and Virtual Fiscalisation to avoid back-dated penalties.`,
        };
    }

    return {
        status: 'below',
        mandatory,
        message: `Estimated turnover (${formatMoney(turnover, currency)}) is below the ${formatMoney(mandatory, currency)} compulsory threshold. Voluntary registration may still be considered if your B2B clients require fiscal tax invoices.`,
    };
}

export function buildVatSummary(calc, threshold) {
    return [
        'Tool: Zimbabwe VAT & Fiscalisation Calculator',
        `Rate Applied: ${calc.ratePercent}% (${calc.mode === 'extract' ? 'Extracted from VAT-Inclusive' : 'Added to VAT-Exclusive'})`,
        `Net Amount: ${formatMoney(calc.net, calc.currency)} | VAT: ${formatMoney(calc.vat, calc.currency)} | Gross Total: ${formatMoney(calc.gross, calc.currency)}`,
        `Turnover Check: ${threshold.message}`,
    ].join('\n');
}

export function initVatCalculator(root) {
    const configEl = root.querySelector('[data-tax-rates]');
    if (!configEl) return;

    const rates = JSON.parse(configEl.textContent || '{}');
    const quoteBase = root.dataset.quoteUrl || '/request-a-quotation';
    const whatsappDigits = root.dataset.whatsappDigits || '';

    const amountInput = root.querySelector('input[name="vat_amount"]');
    const turnoverInput = root.querySelector('input[name="annual_turnover"]');
    const thresholdBox = root.querySelector('[data-output="threshold-box"]');
    const thresholdText = root.querySelector('[data-output="threshold-text"]');
    const copyBtn = root.querySelector('[data-action="copy-vat"]');
    const quoteCta = root.querySelector('[data-cta="quote"]');
    const whatsappCta = root.querySelector('[data-cta="whatsapp"]');

    const setOut = (key, text) => {
        const el = root.querySelector(`[data-output="${key}"]`);
        if (el) el.textContent = text;
    };

    let lastCalc = null;
    let tracked = false;

    const render = (isUserInteraction = false) => {
        const currency = root.querySelector('input[name="vat_currency"]:checked')?.value === 'ZiG' ? 'ZiG' : 'USD';
        const mode = root.querySelector('input[name="vat_mode"]:checked')?.value === 'extract' ? 'extract' : 'add';
        const rateKey = root.querySelector('input[name="vat_rate"]:checked')?.value === 'legacy' ? 'legacy' : 'standard';

        const calc = calculateVat(rates, {
            amount: amountInput?.value,
            currency,
            mode,
            rateKey,
        });
        const threshold = evaluateVatThreshold(rates, turnoverInput?.value, currency);
        lastCalc = calc;

        setOut('net', formatMoney(calc.net, currency));
        setOut('vat', formatMoney(calc.vat, currency));
        setOut('gross', formatMoney(calc.gross, currency));
        setOut('rate-label', `${calc.ratePercent}% VAT`);

        if (thresholdText) thresholdText.textContent = threshold.message;
        if (thresholdBox) {
            thresholdBox.className = 'mt-5 rounded-control border p-4 text-meta ' + (
                threshold.status === 'mandatory'
                    ? 'border-problem/40 bg-problem-tint text-problem'
                    : (threshold.status === 'approaching'
                        ? 'border-gold/50 bg-gold/15 text-navy'
                        : 'border-line bg-page text-ink')
            );
        }

        const summary = buildVatSummary(calc, threshold);
        const params = new URLSearchParams({
            tool: 'zimbabwe-vat-calculator',
            service: threshold.status === 'mandatory' ? 'virtual-fiscalisation' : 'vat-registration',
            goal: 'tax-compliance',
            organisation_status: 'registered',
            summary,
        });

        if (quoteCta instanceof HTMLAnchorElement) {
            quoteCta.href = `${quoteBase}?${params.toString()}`;
        }
        if (whatsappCta instanceof HTMLAnchorElement && whatsappDigits) {
            const waText = `Hi ITM Business Solutions, I would like a written quotation for VAT Registration and Virtual Fiscalisation.\n\n${summary}`;
            whatsappCta.href = `https://wa.me/${whatsappDigits}?text=${encodeURIComponent(waText)}`;
        }

        if (isUserInteraction && calc.gross > 0 && !tracked) {
            tracked = true;
            trackEvent('tool_calculation_complete', {
                tool: 'zimbabwe-vat-calculator',
                currency,
                mode,
            });
        }
    };

    if (copyBtn instanceof HTMLButtonElement) {
        copyBtn.addEventListener('click', async () => {
            if (!lastCalc) return;
            const text = `Net: ${formatMoney(lastCalc.net, lastCalc.currency)} | VAT (${lastCalc.ratePercent}%): ${formatMoney(lastCalc.vat, lastCalc.currency)} | Gross: ${formatMoney(lastCalc.gross, lastCalc.currency)}`;
            try {
                await navigator.clipboard.writeText(text);
                const original = copyBtn.textContent;
                copyBtn.textContent = 'Copied!';
                setTimeout(() => {
                    copyBtn.textContent = original;
                }, 1600);
            } catch {
                // Clipboard unavailable in insecure contexts; ignore gracefully.
            }
        });
    }

    root.addEventListener('input', () => render(true));
    root.addEventListener('change', () => render(true));
    render(false);
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-tool="zimbabwe-vat-calculator"]').forEach((root) => {
        if (root instanceof HTMLElement) {
            initVatCalculator(root);
        }
    });
}
