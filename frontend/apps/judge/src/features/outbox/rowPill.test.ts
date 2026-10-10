import { describe, expect, it } from 'vitest';
import { rowPillOf } from './rowPill';

describe('row pill', () => {
    it.each([
        ['queued', 'queued', 'Queued'],
        ['sending', 'sending', 'Sending'],
        ['sent', 'synced', 'Sent'],
        ['failed', 'failed', 'Failed (retrying)'],
        ['needs_fix', 'conflict', 'Needs fix'],
    ] as const)('maps %s to %s', (state, pill, label) => {
        expect(rowPillOf(state)).toEqual({ state: pill, label });
    });
});
