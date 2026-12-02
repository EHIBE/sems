import { describe, expect, it } from 'vite-plus/test';
import {
    assignment,
    at,
    eventDetail,
    round,
    version,
} from '../../testing/fixtures';
import { createChangeLookup } from '../events/changes';
import { buildHistoryRows } from './rows';

const lookup = createChangeLookup(
    [
        eventDetail({
            rounds: [
                round({
                    id: 8,
                    name: 'Group stage',
                    sequence: 1,
                    kind: 'informational',
                }),
            ],
        }),
    ],
    [assignment()],
);

describe('buildHistoryRows', () => {
    it('describes each result with names, status and summary', () => {
        const [row] = buildHistoryRows(
            [version({ state: 'approved' })],
            lookup,
        );

        expect(row).toMatchObject({
            title: 'Basketball',
            scope: 'Final ranking',
            versionNumber: 1,
            status: 'approved',
            summary: '1 BC, 2 CEAT, CEAS (Team A) forfeit',
        });
    });

    it('shows the score line of a match with period scores', () => {
        const [row] = buildHistoryRows(
            [
                version({
                    state: 'approved',
                    round_id: 8,
                    entries: [
                        {
                            event_entry_id: 13,
                            status: 'competing',
                            rank: 1,
                            raw_score: 2,
                            period_scores: [25, 22, 15],
                        },
                        {
                            event_entry_id: 11,
                            status: 'competing',
                            rank: 2,
                            raw_score: 1,
                            period_scores: [20, 25, 13],
                        },
                    ],
                }),
            ],
            lookup,
        );

        expect(row).toMatchObject({
            title: 'Basketball',
            scope: 'Group stage',
            summary: 'CEAS (Team A) 2 – 1 BC · 25-20, 22-25, 15-13',
        });
    });

    it('hides versions the volunteer never sees', () => {
        const rows = buildHistoryRows(
            [
                version({ id: 1, state: 'superseded' }),
                version({ id: 2, state: 'discarded' }),
                version({ id: 3, state: 'reopened' }),
                version({
                    id: 4,
                    state: 'rejected',
                    rejection_reason: 'Wrong order',
                }),
            ],
            lookup,
        );

        expect(rows.map((row) => row.id)).toEqual([4]);
        expect(rows[0]?.reason).toBe('Wrong order');
    });

    it('shows Corrected for a corrected approval', () => {
        const [row] = buildHistoryRows(
            [version({ state: 'approved', corrected: true })],
            lookup,
        );

        expect(row?.status).toBe('corrected');
    });

    it('lists the newest first and names rounds', () => {
        const rows = buildHistoryRows(
            [
                version({
                    id: 1,
                    submitted_at: at('2026-12-14T09:00:00+08:00'),
                    round_id: 8,
                }),
                version({
                    id: 2,
                    submitted_at: at('2026-12-14T11:00:00+08:00'),
                }),
            ],
            lookup,
        );

        expect(rows.map((row) => [row.id, row.scope])).toEqual([
            [2, 'Final ranking'],
            [1, 'Group stage'],
        ]);
    });

    it('falls back to the event number when the event is not cached', () => {
        const [row] = buildHistoryRows([version({ event_id: 99 })], lookup);

        expect(row?.title).toBe('Event 99');
        expect(row?.summary).toBe('1 Entry 11, 2 Entry 12, Entry 13 forfeit');
    });

    it('flags photos that have not arrived', () => {
        const [row] = buildHistoryRows(
            [version({ photos_pending: true })],
            lookup,
        );

        expect(row?.photosPending).toBe(true);
    });
});
