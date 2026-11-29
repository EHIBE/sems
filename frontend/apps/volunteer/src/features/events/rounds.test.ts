import { describe, expect, it } from 'vite-plus/test';
import {
    assignedRound,
    assignment,
    at,
    eventDetail,
    matchRound,
} from '../../testing/fixtures';
import { dayLabel, homeCards, matchupOf, roundWhen } from './rounds';
import { scopesForEvent } from './scopes';

describe('round cards on home', () => {
    it('shows the event card only for the whole event and sorts every card by start, unknown last', () => {
        const cards = homeCards([
            assignment({
                id: 42,
                next_starts_at: at('2026-12-14T12:00:00+08:00'),
                rounds: [
                    assignedRound({
                        id: 1,
                        starts_at: at('2026-12-14T16:00:00+08:00'),
                    }),
                    assignedRound({ id: 2, starts_at: null }),
                ],
            }),
            assignment({
                id: 43,
                whole_event: false,
                rounds: [
                    assignedRound({
                        id: 3,
                        starts_at: at('2026-12-14T09:00:00+08:00'),
                    }),
                ],
            }),
        ]);

        expect(cards.map((card) => card.key)).toEqual([
            'round-3',
            'event-42',
            'round-1',
            'round-2',
        ]);
    });

    it('writes the day, the time range and the matchup', () => {
        expect(dayLabel('1.0')).toBe('Day 1');
        expect(dayLabel(null)).toBeNull();
        expect(roundWhen(assignedRound())).toBe(
            'Day 1, 14 Dec 2026, 15:00 to 16:00',
        );
        expect(
            matchupOf(matchRound().sides, eventDetail().entries).map(
                (side) => side.code,
            ),
        ).toEqual(['BC', 'CEAT']);
        expect(matchupOf(assignedRound().sides)[1]).toMatchObject({
            code: null,
            label: 'Winner of Round 1',
        });
    });
});

describe('scopes of a per-round assignment', () => {
    const base = {
        locked: false,
        versions: [],
        versionsLoaded: true,
        outbox: [],
        now: at('2026-12-14T14:00:00+08:00'),
    };

    it('leaves out the final ranking when the volunteer has only rounds', () => {
        const keys = scopesForEvent({
            ...base,
            event: eventDetail({ whole_event: false, rounds: [matchRound()] }),
        }).map((scope) => scope.key);

        expect(keys).toEqual(['round-9']);
    });

    it('keeps the final ranking for the whole event', () => {
        const scopes = scopesForEvent({
            ...base,
            event: eventDetail({ rounds: [matchRound()] }),
        });

        expect(scopes.map((scope) => scope.key)).toEqual(['round-9', 'final']);
        expect(scopes[0]?.round?.venue).toBe('Gym');
    });
});
