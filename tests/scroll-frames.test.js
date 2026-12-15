import assert from 'node:assert/strict';
import { statSync } from 'node:fs';
import { test } from 'node:test';
import { frameAtProgress } from '../resources/js/scroll-frames.js';

test('the homepage process retains both endpoints within its frame and transfer budget', () => {
    const count = 160;
    const frames = new Set(Array.from({ length: 1001 }, (_, i) => frameAtProgress(i / 1000, count)));
    assert.equal(frameAtProgress(-1, count), 1);
    assert.equal(frameAtProgress(2, count), count);
    assert.deepEqual([...frames], [...frames].sort((a, b) => a - b));
    assert.equal(frames.size, 17);

    const bytes = [...frames].reduce((sum, frame) => {
        const name = String(frame).padStart(3, '0');
        return sum + statSync(new URL(`../public/images/frames/ezgif-frame-${name}.jpg`, import.meta.url)).size;
    }, 0);
    assert.ok(bytes < 2_000_000, `Sampled scene exceeds 2 MB: ${bytes} bytes`);
});
