import { trackEvent } from '../analytics.js';

function round2(value) {
    return Math.round((Number(value) + Number.EPSILON) * 100) / 100;
}

export function formatMoney(amount, currency = 'USD') {
    const num = round2(amount);
    const formatted = num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    return currency === 'ZiG' ? `ZiG ${formatted}` : `US$${formatted}`;
}

export function calculatePayroll(rates, {
    currency = 'USD',
    grossSalary = 0,
    taxableAllowances = 0,
    pensionDeduction = 0,
    medicalAidContribution = 0,
}) {
    const safeGross = Math.max(0, Number(grossSalary) || 0);
    const safeAllowances = Math.max(0, Number(taxableAllowances) || 0);
    const safePension = Math.max(0, Number(pensionDeduction) || 0);
    const safeMedical = Math.max(0, Number(medicalAidContribution) || 0);

    const totalGross = round2(safeGross + safeAllowances);

    const nssaCeiling = currency === 'ZiG'
        ? Number(rates.nssa?.ceiling_zig ?? 19600)
        : Number(rates.nssa?.ceiling_usd ?? 700);
    const nssaEmpRate = Number(rates.nssa?.employee_rate ?? 0.045);
    const nssaErRate = Number(rates.nssa?.employer_rate ?? 0.045);

    const insurableEarnings = Math.min(safeGross, nssaCeiling);
    const nssaEmployee = round2(insurableEarnings * nssaEmpRate);
    const nssaEmployer = round2(insurableEarnings * nssaErRate);

    const taxableIncome = round2(Math.max(0, totalGross - nssaEmployee - safePension));

    const brackets = rates.paye_monthly_brackets?.[currency] || rates.paye_monthly_brackets?.USD || [];
    let matchedBracket = brackets[0] || { rate: 0, deduct: 0 };
    for (const bracket of brackets) {
        const withinMax = bracket.max === null || bracket.max === undefined || taxableIncome <= bracket.max;
        if (taxableIncome >= bracket.min && withinMax) {
            matchedBracket = bracket;
            break;
        }
    }

    const grossPaye = round2(Math.max(0, taxableIncome * Number(matchedBracket.rate) - Number(matchedBracket.deduct)));
    const medicalCredit = round2(safeMedical * Number(rates.medical_aid_credit_rate ?? 0.5));
    const payeAfterCredits = round2(Math.max(0, grossPaye - medicalCredit));
    const aidsLevy = round2(payeAfterCredits * Number(rates.aids_levy_rate ?? 0.03));
    const totalTax = round2(payeAfterCredits + aidsLevy);

    const totalDeductions = round2(totalTax + nssaEmployee + safePension + safeMedical);
    const netPay = round2(Math.max(0, totalGross - totalDeductions));
    const totalEmployerCost = round2(totalGross + nssaEmployer);

    return {
        currency,
        grossSalary: safeGross,
        taxableAllowances: safeAllowances,
        totalGross,
        insurableEarnings,
        nssaCeiling,
        nssaEmployee,
        nssaEmployer,
        pensionDeduction: safePension,
        medicalAidContribution: safeMedical,
        medicalCredit,
        taxableIncome,
        marginalRatePercent: Math.round(Number(matchedBracket.rate) * 100),
        paye: payeAfterCredits,
        aidsLevy,
        totalTax,
        netPay,
        totalEmployerCost,
    };
}

export function buildPayrollSummary(result) {
    return [
        'Tool: ZIMRA PAYE & NSSA Payroll Calculator',
        `Currency: ${result.currency}`,
        `Total Gross Monthly Earnings: ${formatMoney(result.totalGross, result.currency)}`,
        `Estimated PAYE: ${formatMoney(result.paye, result.currency)} | 3% AIDS Levy: ${formatMoney(result.aidsLevy, result.currency)}`,
        `NSSA Employee: ${formatMoney(result.nssaEmployee, result.currency)} | NSSA Employer: ${formatMoney(result.nssaEmployer, result.currency)}`,
        `Estimated Net Take-Home Pay: ${formatMoney(result.netPay, result.currency)}`,
        'Requesting employer PAYE / NSSA P4 compliance support.',
    ].join('\n');
}

export function initPayeNssaCalculator(root) {
    const configEl = root.querySelector('[data-tax-rates]');
    if (!configEl) return;

    const rates = JSON.parse(configEl.textContent || '{}');
    const quoteBase = root.dataset.quoteUrl || '/request-a-quotation';
    const whatsappDigits = root.dataset.whatsappDigits || '';

    const grossInput = root.querySelector('input[name="gross_salary"]');
    const allowanceInput = root.querySelector('input[name="taxable_allowances"]');
    const pensionInput = root.querySelector('input[name="pension_deduction"]');
    const medicalInput = root.querySelector('input[name="medical_aid"]');

    const setOut = (key, text) => {
        const el = root.querySelector(`[data-output="${key}"]`);
        if (el) el.textContent = text;
    };

    const quoteCta = root.querySelector('[data-cta="quote"]');
    const whatsappCta = root.querySelector('[data-cta="whatsapp"]');
    let tracked = false;

    const render = (isUserInteraction = false) => {
        const currency = root.querySelector('input[name="payroll_currency"]:checked')?.value === 'ZiG' ? 'ZiG' : 'USD';

        const result = calculatePayroll(rates, {
            currency,
            grossSalary: grossInput?.value,
            taxableAllowances: allowanceInput?.value,
            pensionDeduction: pensionInput?.value,
            medicalAidContribution: medicalInput?.value,
        });

        setOut('total-gross', formatMoney(result.totalGross, currency));
        setOut('taxable-income', formatMoney(result.taxableIncome, currency));
        setOut('marginal-rate', `${result.marginalRatePercent}% band`);
        setOut('paye', formatMoney(result.paye, currency));
        setOut('aids-levy', formatMoney(result.aidsLevy, currency));
        setOut('nssa-employee', formatMoney(result.nssaEmployee, currency));
        setOut('nssa-employer', formatMoney(result.nssaEmployer, currency));
        setOut('net-pay', formatMoney(result.netPay, currency));
        setOut('employer-cost', formatMoney(result.totalEmployerCost, currency));
        setOut('nssa-ceiling-note', `NSSA ceiling applied: ${formatMoney(result.nssaCeiling, currency)}/month (4.5% employee + 4.5% employer).`);

        const summary = buildPayrollSummary(result);
        const params = new URLSearchParams({
            tool: 'zimra-paye-nssa-calculator',
            service: 'nssa-p4-returns',
            goal: 'employer-compliance',
            organisation_status: 'registered',
            summary,
        });

        if (quoteCta instanceof HTMLAnchorElement) {
            quoteCta.href = `${quoteBase}?${params.toString()}`;
        }
        if (whatsappCta instanceof HTMLAnchorElement && whatsappDigits) {
            const waText = `Hi ITM Business Solutions, I need help with monthly ZIMRA PAYE and NSSA P4 returns.\n\n${summary}`;
            whatsappCta.href = `https://wa.me/${whatsappDigits}?text=${encodeURIComponent(waText)}`;
        }

        if (isUserInteraction && result.totalGross > 0 && !tracked) {
            tracked = true;
            trackEvent('tool_calculation_complete', {
                tool: 'zimra-paye-nssa-calculator',
                currency,
            });
        }
    };

    root.addEventListener('input', () => render(true));
    root.addEventListener('change', () => render(true));
    render(false);
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-tool="zimra-paye-nssa-calculator"]').forEach((root) => {
        if (root instanceof HTMLElement) {
            initPayeNssaCalculator(root);
        }
    });
}
