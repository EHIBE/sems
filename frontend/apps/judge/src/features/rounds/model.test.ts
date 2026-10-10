import type { JudgeMyScores, JudgeRound } from '@trackbase/api-client';
import { describe, expect, it } from 'vite-plus/test';
import {
    toAssignmentsModel,
    toRoundModel,
    toServerScores,
    UnusableRoundError,
} from './model';
import {
    entryProgressOf,
    nextIncompleteEntry,
    roundProgressOf,
} from './progress';

function round(overrides: Partial<JudgeRound> = {}): JudgeRound {
    return {
        id: 7,
        name: 'Talent Show',
        entries: [
            {
                id: 32,
                department_code: 'BC',
                department_name: 'Business',
                order: 2,
            },
            {
                id: 31,
                department_code: 'CEAT',
                department_name: 'Engineering',
                order: 1,
            },
        ],
        criteria: [
            { id: 1, name: 'Stage presence', weight: 30 },
            { id: 2, name: 'Technique', weight: 40 },
            { id: 3, name: 'Audience impact', weight: 30 },
        ],
        scale: { min: 0, max: 10, step: 0.5 },
        lock: { locked: false, locked_at: null },
        ...overrides,
    };
}

describe('the round model', () => {
    it('puts entries in order of performance and keeps exact integers', () => {
        const model = toRoundModel(round());

        expect(model.entries.map((entry) => entry.id)).toEqual([31, 32]);
        expect(model.entries[0]).toEqual({
            id: 31,
            code: 'CEAT',
            name: 'Engineering',
            order: 1,
        });
        expect(
            model.criteria.map((criterion) => criterion.weightHundredths),
        ).toEqual([3000, 4000, 3000]);
        expect(model.scale).toEqual({ minT: 0, maxT: 10_000, stepT: 500 });
        expect(model.locked).toBe(false);
        expect(model.lockedAt).toBeNull();
    });

    it('carries the lock time as a Manila ISO string', () => {
        const model = toRoundModel(
            round({
                lock: {
                    locked: true,
                    locked_at: new Date('2026-12-14T06:00:00Z'),
                },
            }),
        );

        expect(model.locked).toBe(true);
        expect(model.lockedAt).toBe('2026-12-14T14:00:00+08:00');
    });

    it('refuses a scale or a weight that is not exact', () => {
        expect(() =>
            toRoundModel(round({ scale: { min: 0, max: 10, step: 0 } })),
        ).toThrow(UnusableRoundError);
        expect(() =>
            toRoundModel(round({ scale: { min: 0, max: 10, step: 0.0001 } })),
        ).toThrow(UnusableRoundError);
        expect(() =>
            toRoundModel(
                round({ criteria: [{ id: 1, name: 'x', weight: 33.333 }] }),
            ),
        ).toThrow(UnusableRoundError);
    });
});

describe('the saved scores model', () => {
    it('reads values as thousandths keyed by entry and criterion', () => {
        const scores: JudgeMyScores = {
            scores: [
                { event_entry_id: 31, criterion_id: 1, value: 9 },
                { event_entry_id: 31, criterion_id: 2, value: 8.285 },
            ],
            revision: 3,
            locked: true,
        };

        expect(toServerScores(scores)).toEqual({
            revision: 3,
            locked: true,
            values: { '31:1': 9000, '31:2': 8285 },
        });
    });

    it('refuses a value that is not a whole number of thousandths', () => {
        expect(() =>
            toServerScores({
                scores: [
                    { event_entry_id: 31, criterion_id: 1, value: 8.2851 },
                ],
                revision: 1,
                locked: false,
            }),
        ).toThrow(UnusableRoundError);
    });
});

describe('the rounds model', () => {
    it('orders rounds by sequence', () => {
        const model = toAssignmentsModel({
            assignment_id: 5,
            event: { id: 42, name: 'Talent Show' },
            rounds: [
                { id: 8, name: 'Final', sequence: 2, locked: false },
                { id: 7, name: 'Semi', sequence: 1, locked: true },
            ],
        });

        expect(model.rounds.map((item) => item.id)).toEqual([7, 8]);
        expect(model.event).toEqual({ id: 42, name: 'Talent Show' });
        expect(model.assignmentId).toBe(5);
    });
});

describe('progress through a round', () => {
    const model = toRoundModel(round());

    it('counts what is scored per entry and in the round, from the judge own values only', () => {
        const values = {
            '31:1': 9000,
            '31:2': 8500,
            '31:3': 8500,
            '32:1': 5000,
        };
        const progress = roundProgressOf(model, values);
        const [first, second] = progress.entries;

        expect(first?.complete).toBe(true);
        expect(first?.total.tenths).toBe(865);
        expect(first?.position).toBe(1);
        expect(second?.scored).toBe(1);
        expect(second?.complete).toBe(false);
        expect(progress.completeEntries).toBe(1);
        expect(progress.missingScores).toBe(2);
        expect(progress.complete).toBe(false);
        expect(nextIncompleteEntry(progress)?.entry.id).toBe(32);
    });

    it('is complete only when every entry has every criterion', () => {
        const values: Record<string, number> = {};

        for (const entry of [31, 32]) {
            for (const criterion of [1, 2, 3]) {
                values[`${entry}:${criterion}`] = 7000;
            }
        }

        const progress = roundProgressOf(model, values);

        expect(progress.complete).toBe(true);
        expect(progress.missingScores).toBe(0);
        expect(nextIncompleteEntry(progress)).toBeNull();
    });

    it('is never complete for a round without entries or criteria', () => {
        expect(roundProgressOf({ ...model, entries: [] }, {}).complete).toBe(
            false,
        );
        expect(roundProgressOf({ ...model, criteria: [] }, {}).complete).toBe(
            false,
        );
    });

    it('ignores values of entries and criteria that are not in the round', () => {
        const entry = model.entries[0];

        if (entry === undefined) {
            throw new Error('The test round has no entries.');
        }

        const progress = entryProgressOf(
            model,
            { '31:1': 9000, '31:99': 1000, '99:1': 1000 },
            entry,
            1,
        );

        expect(progress.scored).toBe(1);
    });
});
