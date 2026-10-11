import { describe, expect, it } from 'vite-plus/test';
import {
    buildLockPayload,
    buildScoresChunks,
    lockCoalesceKey,
    parseQueuedLock,
    parseQueuedScores,
    scoresCoalesceKey,
    toSavePayload,
} from './payload';

describe('queued score batches', () => {
    it('are sorted by entry and criterion and carry thousandths', () => {
        const [chunk, ...rest] = buildScoresChunks(7, 2, 'Talent Show', {
            '32:1': 7500,
            '31:2': 8500,
            '31:1': 9000,
        });

        expect(rest).toEqual([]);
        expect(chunk?.index).toBe(0);
        expect(chunk?.payload).toEqual({
            round_id: 7,
            revision: 2,
            display: { round: 'Talent Show' },
            scores: [
                {
                    event_entry_id: 31,
                    criterion_id: 1,
                    value_thousandths: 9000,
                },
                {
                    event_entry_id: 31,
                    criterion_id: 2,
                    value_thousandths: 8500,
                },
                {
                    event_entry_id: 32,
                    criterion_id: 1,
                    value_thousandths: 7500,
                },
            ],
        });
    });

    it('are split below the server limit of 500 scores', () => {
        const values: Record<string, number> = {};

        for (let entry = 1; entry <= 6; entry += 1) {
            for (let criterion = 1; criterion <= 100; criterion += 1) {
                values[`${entry}:${criterion}`] = 500;
            }
        }

        const chunks = buildScoresChunks(7, 1, 'Big', values);

        expect(chunks.map((chunk) => chunk.index)).toEqual([0, 1]);
        expect(
            parseQueuedScores(chunks[0]?.payload ?? {})?.scores,
        ).toHaveLength(500);
        expect(
            parseQueuedScores(chunks[1]?.payload ?? {})?.scores,
        ).toHaveLength(100);
    });

    it('ignore keys that are not an entry and a criterion', () => {
        expect(
            buildScoresChunks(7, 1, 'x', { nope: 1, '1:2:3': 1, '0:1': 1 }),
        ).toEqual([]);
    });

    it('become the exact request body', () => {
        const chunk = buildScoresChunks(7, 3, 'x', { '31:1': 8285 })[0];
        const queued = parseQueuedScores(chunk?.payload ?? {});

        expect(queued).not.toBeNull();
        expect(queued === null ? null : toSavePayload(queued)).toEqual({
            revision: 3,
            scores: [{ event_entry_id: 31, criterion_id: 1, value: 8.285 }],
        });
    });

    it('are refused when the stored payload has an unexpected shape', () => {
        expect(parseQueuedScores({ round_id: 7 })).toBeNull();
        expect(
            parseQueuedScores({
                round_id: 7,
                revision: 1,
                display: { round: 'x' },
                scores: [],
            }),
        ).toBeNull();
        expect(
            parseQueuedScores({
                round_id: 7,
                revision: 1,
                display: { round: 'x' },
                scores: [
                    {
                        event_entry_id: 1,
                        criterion_id: 1,
                        value_thousandths: 1.5,
                    },
                ],
            }),
        ).toBeNull();
        expect(
            parseQueuedScores({
                round_id: 7,
                revision: 1,
                display: { round: 'x' },
                scores: [
                    {
                        event_entry_id: 1,
                        criterion_id: 1,
                        value_thousandths: 1,
                        rank: 1,
                    },
                ],
            }),
        ).toBeNull();
    });
});

describe('queued locks', () => {
    it('name the round and the revision, and nothing else', () => {
        const payload = buildLockPayload(7, 2, 'Talent Show');

        expect(payload).toEqual({
            round_id: 7,
            revision: 2,
            display: { round: 'Talent Show' },
        });
        expect(parseQueuedLock(payload)).toEqual(payload);
        expect(parseQueuedLock({ ...payload, total: 86.5 })).toBeNull();
        expect(
            parseQueuedLock({
                round_id: 0,
                revision: 1,
                display: { round: 'x' },
            }),
        ).toBeNull();
    });
});

describe('coalescing', () => {
    it('keeps one open batch per round, revision and chunk, and one lock per round', () => {
        expect(scoresCoalesceKey(7, 2, 0)).toBe('scores:7:2:0');
        expect(scoresCoalesceKey(7, 2, 1)).not.toBe(scoresCoalesceKey(7, 2, 0));
        expect(scoresCoalesceKey(7, 3, 0)).not.toBe(scoresCoalesceKey(7, 2, 0));
        expect(lockCoalesceKey(7)).toBe('lock:7');
    });
});
