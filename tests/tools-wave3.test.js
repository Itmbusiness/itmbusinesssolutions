import assert from 'node:assert/strict';
import { test } from 'node:test';
import { buildLicenceChecklist, buildLicenceSummary } from '../resources/js/tools/licence-finder.js';
import { buildReregistrationSummary, evaluateReregistration } from '../resources/js/tools/reregistration-checker.js';
import { buildStructureComparisonRows, recommendStructure } from '../resources/js/tools/structure-finder.js';

test('structure finder recommends PLC, PBC, Trust, and PVO based on founder inputs', () => {
    const plc = recommendStructure({
        purpose: 'profit',
        ownership: 'investors_growth',
        tenders: 'tenders_credit',
        overhead: 'full_governance',
    });
    assert.equal(plc.recommended.id, 'plc');
    assert.equal(plc.runnerUp.id, 'pbc');
    assert.equal(buildStructureComparisonRows(plc.recommended, plc.runnerUp).length, 5);

    const pbc = recommendStructure({
        purpose: 'profit',
        ownership: 'solo_small',
        tenders: 'local_trading',
        overhead: 'low_overhead',
    });
    assert.equal(pbc.recommended.id, 'pbc');
    assert.equal(pbc.runnerUp.id, 'plc');

    const trust = recommendStructure({ purpose: 'family_assets' });
    assert.equal(trust.recommended.id, 'trust');

    const pvo = recommendStructure({ purpose: 'non_profit' });
    assert.equal(pvo.recommended.id, 'pvo');
});

test('re-registration checker flags mandatory S.I. 76 of 2026 filing for pre-2020 unmigrated companies', () => {
    const urgent = evaluateReregistration({ incorporatedBeforeFeb2020: 'yes', completedElectronic: 'no' });
    assert.equal(urgent.status, 'action_required');
    assert.match(urgent.headline, /20 April 2028/);
    assert.equal(urgent.serviceSlug, 'company-re-registration');
    assert.ok(urgent.documents.length >= 5);

    const migrated = evaluateReregistration({ incorporatedBeforeFeb2020: 'yes', completedElectronic: 'yes' });
    assert.equal(migrated.status, 'compliant');
    assert.equal(migrated.serviceSlug, 'annual-returns-filing');

    const newAct = evaluateReregistration({ incorporatedBeforeFeb2020: 'no', completedElectronic: 'no' });
    assert.equal(newAct.status, 'compliant');

    const unsure = evaluateReregistration({ incorporatedBeforeFeb2020: 'unsure', completedElectronic: 'unsure' });
    assert.equal(unsure.status, 'verify');

    const summary = buildReregistrationSummary({ incorporatedBeforeFeb2020: 'yes', completedElectronic: 'no' }, urgent);
    assert.match(summary, /S\.I\. 76 of 2026/);
});

test('licence finder tailors checklists by category and leased vs owned premises', () => {
    const foodLeased = buildLicenceChecklist({ categoryId: 'food_handling', premisesStatus: 'leased' });
    assert.equal(foodLeased.category.serviceSlug, 'harare-business-licence');
    assert.match(foodLeased.checklist[0], /Lease Agreement/i);
    assert.ok(foodLeased.checklist.some((item) => /Food Handler/i.test(item)));

    const freightOwned = buildLicenceChecklist({ categoryId: 'freight_logistics', premisesStatus: 'owned' });
    assert.equal(freightOwned.category.serviceSlug, 'transport-operators-licence');
    assert.match(freightOwned.checklist[0], /Title Deeds/i);
    assert.ok(freightOwned.checklist.some((item) => /VID Certificates of Fitness/i.test(item)));

    const summary = buildLicenceSummary(freightOwned);
    assert.match(summary, /Freight \/ Haulage/);
    assert.match(summary, /Owned Premises/);
});
