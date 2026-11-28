import type { OutboxItem } from '@sems/offline-queue';
import { newItem, UUID_A, UUID_B } from '@sems/offline-queue/testing';
import { describe, expect, it } from 'vite-plus/test';
import { eventDetail, latest, round, version } from '../../testing/fixtures';
import { emptyDraft, setRank } from '../results/draft';
import { buildQueuedCreate } from '../results/payload';
import { versionToJson } from '../outbox/transport';
import {
    computeScopeState,
    parseScopeKey,
    scopeKey,
    scopeLabel,
    statusForVersion,
    type ScopeInput,
} from './scope';
import { scopesForEvent } from './scopes';

const NOW = new Date('2026-12-14T14:00:00+08:00');
const when = new Date('2026-12-14T13:59:00+08:00');
let seq = 0;

function queued(
    overrides: Partial<OutboxItem> = {},
    roundId: number | null = null,
): OutboxItem {
    seq += 1;

    const base = emptyDraft(42, roundId, eventDetail().entries);
    const entries = setRank(
        setRank(setRank(base.entries, 11, 1), 12, 2),
        13,
        3,
    );

    return {
        ...newItem({
            uuid: UUID_A,
            payload: buildQueuedCreate({
                uuid: UUID_A,
                draft: { ...base, entries },
                clientCreatedAt: when,
                photosExpected: 0,
                display: {
                    event: 'Basketball',
                    scope: 'Final ranking',
                    summary: '',
                },
            }),
            ...overrides,
        }),
        seq,
    };
}

function input(overrides: Partial<ScopeInput> = {}): ScopeInput {
    return {
        eventId: 42,
        roundId: null,
        label: 'Final ranking',
        judged: false,
        eventLocked: false,
        latest: null,
        versions: [],
        versionsLoaded: true,
        outbox: [],
        now: NOW,
        ...overrides,
    };
}

describe('scope keys', () => {
    it('round-trips the final ranking and rounds', () => {
        expect(scopeKey(null)).toBe('final');
        expect(scopeKey(7)).toBe('round-7');
        expect(parseScopeKey('final')).toEqual({ ok: true, roundId: null });
        expect(parseScopeKey('round-7')).toEqual({ ok: true, roundId: 7 });
    });

    it.each(['', 'round-', 'round-0', 'round-x', 'Final', 'round-7/'])(
        'rejects %j',
        (value) => {
            expect(parseScopeKey(value)).toEqual({ ok: false });
        },
    );

    it('names a round from the event and falls back to its number', () => {
        const rounds = [
            round({
                id: 7,
                name: 'Semifinal',
                sequence: 1,
                kind: 'informational' as const,
            }),
        ];

        expect(scopeLabel(null, rounds)).toBe('Final ranking');
        expect(scopeLabel(7, rounds)).toBe('Semifinal');
        expect(scopeLabel(9, rounds)).toBe('Round 9');
    });
});

describe('statusForVersion (volunteer-facing mapping)', () => {
    it.each([
        ['draft', false, 'draft'],
        ['submitted', false, 'sent'],
        ['under_review', false, 'under_review'],
        ['approved', false, 'approved'],
        ['approved', true, 'corrected'],
        ['locked', false, 'approved'],
        ['locked', true, 'corrected'],
        ['rejected', false, 'rejected'],
        ['reopened', false, null],
        ['superseded', false, null],
        ['discarded', false, null],
    ] as const)('%s (corrected %s) shows %s', (state, corrected, expected) => {
        expect(statusForVersion(state, corrected)).toBe(expected);
    });
});

describe('computeScopeState', () => {
    it('offers to enter a result when nothing exists', () => {
        const state = computeScopeState(input());

        expect(state).toMatchObject({
            status: 'not_submitted',
            canEnter: true,
            source: 'none',
        });
    });

    it('does not offer entry on a locked event', () => {
        const state = computeScopeState(input({ eventLocked: true }));

        expect(state).toMatchObject({
            status: 'event_locked',
            canEnter: false,
        });
    });

    it('leaves judged rounds to the judges', () => {
        const state = computeScopeState(input({ judged: true }));

        expect(state).toMatchObject({ status: 'automatic', canEnter: false });
    });

    it('shows what is waiting on the device before anything the server knows', () => {
        const state = computeScopeState(
            input({
                outbox: [queued()],
                latest: latest({ state: 'rejected', version_number: 1 }),
            }),
        );

        expect(state).toMatchObject({
            status: 'queued',
            source: 'device',
            queuedUuid: UUID_A,
            canEnter: false,
        });
    });

    it.each([
        ['sending', 'sending'],
        ['failed', 'failed_retrying'],
        ['needs_fix', 'needs_fix'],
    ] as const)('maps a %s item to %s', (itemState, status) => {
        const state = computeScopeState(
            input({
                outbox: [queued({ state: itemState, lastError: 'Reason' })],
            }),
        );

        expect(state.status).toBe(status);
    });

    it('keeps the reason of an item that needs a fix', () => {
        const state = computeScopeState(
            input({
                outbox: [
                    queued({
                        state: 'needs_fix',
                        lastError: 'Ranks have a gap',
                    }),
                ],
            }),
        );

        expect(state.reason).toBe('Ranks have a gap');
    });

    it('only looks at items of its own event and round', () => {
        const state = computeScopeState(
            input({
                roundId: 7,
                label: 'Round 1',
                outbox: [queued(), queued({ eventId: 99 }, 7)],
            }),
        );

        expect(state.status).toBe('not_submitted');
    });

    it('shows COA rejection with the reason and allows a new version', () => {
        const state = computeScopeState(
            input({
                latest: latest({
                    state: 'rejected',
                    version_number: 2,
                    rejection_reason: 'Rank 2 and 3 are swapped',
                }),
                versions: [version({ version_number: 2, state: 'rejected' })],
            }),
        );

        expect(state).toMatchObject({
            status: 'rejected',
            reason: 'Rank 2 and 3 are swapped',
            canResubmit: true,
            canEnter: false,
        });
    });

    it('reads Corrected from the cached version', () => {
        const state = computeScopeState(
            input({
                latest: latest({ state: 'approved', version_number: 3 }),
                versions: [
                    version({
                        version_number: 3,
                        state: 'approved',
                        corrected: true,
                    }),
                ],
            }),
        );

        expect(state.status).toBe('corrected');
    });

    it('allows an edit while the submission is inside the window', () => {
        const state = computeScopeState(
            input({
                latest: latest(),
                versions: [
                    version({
                        submitted_at: new Date('2026-12-14T13:55:00+08:00'),
                    }),
                ],
            }),
        );

        expect(state.status).toBe('sent');
        expect(state.edit).toMatchObject({ versionId: 502, versionNumber: 1 });
    });

    it('stops offering the edit once the window is over', () => {
        const state = computeScopeState(
            input({
                latest: latest(),
                versions: [
                    version({
                        submitted_at: new Date('2026-12-14T13:49:00+08:00'),
                    }),
                ],
            }),
        );

        expect(state.edit).toBeNull();
    });

    it('does not offer an edit once COA has opened the result', () => {
        const state = computeScopeState(
            input({
                latest: latest({ state: 'under_review' }),
                versions: [version({ state: 'under_review' })],
            }),
        );

        expect(state).toMatchObject({ status: 'under_review', edit: null });
    });

    it('offers an edit from a result that was just sent from this device', () => {
        const sent = queued({
            state: 'sent',
            sentAt: 1,
            response: versionToJson(
                version({
                    submitted_at: new Date('2026-12-14T13:58:00+08:00'),
                }),
            ),
        });
        const state = computeScopeState(input({ outbox: [sent] }));

        expect(state).toMatchObject({ status: 'sent', source: 'device' });
        expect(state.edit?.versionNumber).toBe(1);
    });

    it('tells the volunteer when someone else already sent the result', () => {
        const state = computeScopeState(
            input({
                latest: latest({ state: 'approved', version_number: 4 }),
                versions: [],
                versionsLoaded: true,
            }),
        );

        expect(state).toMatchObject({
            status: 'approved',
            submittedByOther: true,
            edit: null,
        });
    });

    it('does not guess before the history has loaded', () => {
        const state = computeScopeState(
            input({
                latest: latest({ state: 'approved', version_number: 4 }),
                versionsLoaded: false,
            }),
        );

        expect(state.submittedByOther).toBe(false);
    });

    it("does not call my own result someone else's", () => {
        const state = computeScopeState(
            input({
                latest: latest({ state: 'approved', version_number: 1 }),
                versions: [version({ state: 'approved' })],
            }),
        );

        expect(state.submittedByOther).toBe(false);
    });

    it('blocks new versions and edits on a locked event', () => {
        const state = computeScopeState(
            input({
                eventLocked: true,
                latest: latest({ state: 'rejected' }),
            }),
        );

        expect(state).toMatchObject({ canResubmit: false, edit: null });
    });
});

describe('scopesForEvent', () => {
    it('lists the rounds in order, then the final ranking', () => {
        const states = scopesForEvent({
            event: eventDetail({
                rounds: [
                    round({
                        id: 9,
                        name: 'Final round',
                        sequence: 2,
                        kind: 'informational',
                    }),
                    round({
                        id: 8,
                        name: 'Group stage',
                        sequence: 1,
                        kind: 'informational',
                    }),
                    round({
                        id: 10,
                        name: 'Judged round',
                        sequence: 3,
                        kind: 'judged',
                    }),
                ],
            }),
            locked: false,
            versions: [],
            versionsLoaded: true,
            outbox: [],
            now: NOW,
        });

        expect(states.map((state) => [state.key, state.status])).toEqual([
            ['round-8', 'not_submitted'],
            ['round-9', 'not_submitted'],
            ['round-10', 'automatic'],
            ['final', 'not_submitted'],
        ]);
    });
});

describe('uuid use', () => {
    it('does not mix up two queued results of different rounds', () => {
        const state = computeScopeState(
            input({
                roundId: 8,
                label: 'Group stage',
                outbox: [
                    queued({ uuid: UUID_A }, null),
                    queued({ uuid: UUID_B }, 8),
                ],
            }),
        );

        expect(state.queuedUuid).toBe(UUID_B);
    });
});
