import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { buildCostEstimatorSummary, calculateEstimate } from '../resources/js/tools/cost-estimator.js';
import { buildNameSearchSummary, evaluateNameList, validateProposedName } from '../resources/js/tools/name-checker.js';
import { buildTenderSummary, evaluateTenderReadiness } from '../resources/js/tools/tender-readiness.js';

const estimatorConfig = JSON.parse(
    readFileSync(new URL('../resources/data/tools/cost-estimator.json', import.meta.url), 'utf8')
);

test('cost estimator sums ITM professional fees separately from statutory tariffs', () => {
    const estimate = calculateEstimate(estimatorConfig, {
        entityId: 'plc',
        addonIds: ['zimra-tin', 'praz'],
        locationId: 'diaspora',
    });

    assert.equal(estimate.professionalSubtotal, 310); // 150 + 50 + 110
    assert.equal(estimate.hasStartingPrice, false);
    assert.equal(estimate.knownStatutorySubtotal, 0);
    assert.equal(estimate.hasUnquotedStatutoryFees, true);
    assert.equal(estimate.location.id, 'diaspora');

    const summary = buildCostEstimatorSummary(estimate);
    assert.match(summary, /Private Limited Company/);
    assert.match(summary, /US\$310/);
    assert.match(summary, /Diaspora/);
});

test('cost estimator adds explicit numeric statutory fees when configured', () => {
    const customConfig = {
        entities: [
            { id: 'plc', label: 'PLC', professional_fee_usd: 150, statutory_fee_usd: 85, price_is_starting: false },
        ],
        addons: [
            { id: 'praz', label: 'PRAZ', professional_fee_usd: 110, statutory_fee_usd: 120, price_is_starting: false },
        ],
        founder_locations: [{ id: 'resident', label: 'Resident in Zimbabwe' }],
    };

    const estimate = calculateEstimate(customConfig, { entityId: 'plc', addonIds: ['praz'], locationId: 'resident' });
    assert.equal(estimate.professionalSubtotal, 260);
    assert.equal(estimate.knownStatutorySubtotal, 205);
    assert.equal(estimate.hasUnquotedStatutoryFees, false);
    assert.equal(estimate.combinedKnownTotal, 465);
});

test('tender readiness scorer accurately scores checked items and isolates missing gaps', () => {
    const empty = evaluateTenderReadiness([]);
    assert.equal(empty.score, 0);
    assert.equal(empty.total, 6);
    assert.equal(empty.missing.length, 6);

    const partial = evaluateTenderReadiness(['incorporation', 'cr6-cr5', 'itf263', 'profile-bank']);
    assert.equal(partial.score, 4);
    assert.equal(partial.percent, 67);
    assert.deepEqual(partial.missing.map((m) => m.id), ['nssa', 'praz']);

    const summary = buildTenderSummary(partial);
    assert.match(summary, /Readiness Score: 4\/6/);
    assert.match(summary, /NSSA Compliance Certificate/);
    assert.match(summary, /PRAZ eGP/);
});

test('company name checker flags restricted terms, short names, symbols and duplicates', () => {
    const restricted = validateProposedName('Zimbabwe National Logistics', 'plc', new Set());
    assert.equal(restricted.status, 'warning');
    assert.match(restricted.messages[0], /restricted term/i);
    assert.equal(restricted.formatted, 'Zimbabwe National Logistics (Private) Limited');

    const tooShort = validateProposedName('AB', 'plc', new Set());
    assert.equal(tooShort.status, 'error');

    const badSymbol = validateProposedName('Harare/Freight @ZW', 'pbc', new Set());
    assert.equal(badSymbol.status, 'error');

    const list = evaluateNameList(['Zambezi Precision Logistics', 'zambezi precision logistics (Pvt) Ltd', 'Kariba Solar Energy'], 'plc');
    assert.equal(list.filledCount, 3);
    assert.equal(list.results[0].status, 'pass');
    assert.equal(list.results[1].status, 'error'); // duplicate normalized core
    assert.equal(list.results[2].status, 'pass');

    const summary = buildNameSearchSummary(list, 'Solar EPC and logistics');
    assert.match(summary, /Zambezi Precision Logistics \(Private\) Limited/);
    assert.match(summary, /Solar EPC and logistics/);
});
