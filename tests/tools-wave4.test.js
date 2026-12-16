import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { buildBankChecklist } from '../resources/js/tools/bank-checklist.js';
import { buildIcsContent, generateComplianceSchedule } from '../resources/js/tools/compliance-calendar.js';
import { calculatePayroll } from '../resources/js/tools/paye-nssa.js';
import { calculateVat, evaluateVatThreshold } from '../resources/js/tools/vat-calculator.js';

const taxRates = JSON.parse(
    readFileSync(new URL('../resources/data/tools/tax-rates.json', import.meta.url), 'utf8')
);

test('ZIMRA PAYE and NSSA calculator applies 2026 USD & ZiG brackets, NSSA cap, medical credit, and 3% AIDS levy', () => {
    // Gross US$1,000 -> NSSA capped at US$700 * 4.5% = 31.50
    // Taxable income = 1000 - 31.50 = 968.50 (25% band, deduct 35)
    // PAYE = 968.50 * 0.25 - 35 = 207.125 -> 207.13
    // AIDS Levy = 207.13 * 0.03 = 6.21
    const usd = calculatePayroll(taxRates, { currency: 'USD', grossSalary: 1000 });
    assert.equal(usd.nssaEmployee, 31.5);
    assert.equal(usd.nssaEmployer, 31.5);
    assert.equal(usd.taxableIncome, 968.5);
    assert.equal(usd.paye, 207.13);
    assert.equal(usd.aidsLevy, 6.21);
    assert.equal(usd.netPay, 755.16);
    assert.equal(usd.totalEmployerCost, 1031.5);

    // Tax-free band (US$100)
    const low = calculatePayroll(taxRates, { currency: 'USD', grossSalary: 100 });
    assert.equal(low.paye, 0);
    assert.equal(low.aidsLevy, 0);
    assert.equal(low.nssaEmployee, 4.5);

    // Medical aid 50% credit reduces PAYE before AIDS Levy
    const withMed = calculatePayroll(taxRates, { currency: 'USD', grossSalary: 1000, medicalAidContribution: 100 });
    assert.equal(withMed.medicalCredit, 50);
    assert.equal(withMed.paye, 157.13);

    // ZiG table check
    const zig = calculatePayroll(taxRates, { currency: 'ZiG', grossSalary: 28000 });
    assert.equal(zig.nssaEmployee, 882); // capped at ZiG 19,600 * 4.5%
    assert.ok(zig.paye > 0);
    assert.ok(zig.aidsLevy > 0);
});

test('Zimbabwe VAT calculator supports 2026 15.5% standard rate, legacy 15% rate, and US$25,000 threshold check', () => {
    const add2026 = calculateVat(taxRates, { amount: 1000, currency: 'USD', mode: 'add', rateKey: 'standard' });
    assert.equal(add2026.ratePercent, 15.5);
    assert.equal(add2026.net, 1000);
    assert.equal(add2026.vat, 155);
    assert.equal(add2026.gross, 1155);

    const extract2026 = calculateVat(taxRates, { amount: 1155, currency: 'USD', mode: 'extract', rateKey: 'standard' });
    assert.equal(extract2026.net, 1000);
    assert.equal(extract2026.vat, 155);

    const legacy = calculateVat(taxRates, { amount: 1000, currency: 'USD', mode: 'add', rateKey: 'legacy' });
    assert.equal(legacy.ratePercent, 15);
    assert.equal(legacy.vat, 150);
    assert.equal(legacy.gross, 1150);

    assert.equal(evaluateVatThreshold(taxRates, 26000, 'USD').status, 'mandatory');
    assert.equal(evaluateVatThreshold(taxRates, 22000, 'USD').status, 'approaching');
    assert.equal(evaluateVatThreshold(taxRates, 12000, 'USD').status, 'below');
});

test('compliance calendar generates annual return, QPDs, monthly PAYE/NSSA/VAT, and valid .ics output', () => {
    const schedule = generateComplianceSchedule({
        entityType: 'plc',
        incorporationMonth: 7,
        registrations: ['qpds', 'paye', 'nssa', 'vat', 'praz', 'harare_licence'],
        year: 2027,
    });

    // 1 Annual Return + 4 QPDs + 1 Annual Income Tax + 12 PAYE/NSSA + 12 VAT + 1 PRAZ + 1 Harare = 32 events
    assert.equal(schedule.events.length, 32);
    assert.ok(schedule.events.some((e) => e.authority === 'CIPZ' && e.month === 7 && e.day === 21));
    assert.ok(schedule.events.some((e) => e.title.includes('4th QPD') && e.month === 12 && e.day === 20));

    const ics = buildIcsContent(schedule.events, 2027);
    assert.match(ics, /^BEGIN:VCALENDAR/);
    assert.match(ics, /DTSTART;VALUE=DATE:20270721/);
    assert.match(ics, /END:VCALENDAR$/);
});

test('corporate bank account checklist adds notarised foreign KYC when non-resident directors are present', () => {
    const localPlc = buildBankChecklist({ entityType: 'plc', signatoriesCount: 2, hasForeignDirectors: false });
    const foreignPlc = buildBankChecklist({ entityType: 'plc', signatoriesCount: 3, hasForeignDirectors: true });

    const localCount = localPlc.sections.reduce((n, s) => n + s.items.length, 0);
    const foreignCount = foreignPlc.sections.reduce((n, s) => n + s.items.length, 0);

    assert.ok(foreignCount > localCount);
    assert.ok(foreignPlc.sections[2].items.some((item) => /Notarised \/ Apostilled/i.test(item)));
    assert.ok(localPlc.sections[0].items.some((item) => /Form CR16/i.test(item)));
});
