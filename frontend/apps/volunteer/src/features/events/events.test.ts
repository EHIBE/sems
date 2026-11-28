import { InMemoryCacheStore } from '@sems/offline-queue';
import { ManualClock } from '@sems/offline-queue/testing';
import type { ResultHistoryPage, ResultVersion } from '@sems/api-client';
import { describe, expect, it } from 'vite-plus/test';
import { createRepository } from '../../shared/repository';
import { fakeGateway } from '../../testing/fakes';
import {
    assignment,
    at,
    eventDetail,
    round,
    version,
} from '../../testing/fixtures';
import { createChangeLookup, toastForChange } from './changes';
import { createScheduleTracker, scheduleSignature } from './schedule';
import { createStatusSync } from './statusSync';

const OWNER = 'volunteer:7';

describe('schedule tracking (FR-VOL-019)', () => {
    function tracker() {
        const cache = new InMemoryCacheStore();

        return createScheduleTracker(cache, OWNER, new ManualClock());
    }

    it('does not flag an event the first time it is seen', async () => {
        const schedule = tracker();

        expect(await schedule.observe([assignment()])).toEqual([]);
        expect((await schedule.changedIds()).size).toBe(0);
    });

    it('flags an event whose time changed, until it is opened', async () => {
        const schedule = tracker();

        await schedule.observe([assignment()]);

        const changed = await schedule.observe([
            assignment({ next_starts_at: at('2026-12-14T15:00:00+08:00') }),
        ]);

        expect(changed).toEqual([42]);
        expect([...(await schedule.changedIds())]).toEqual([42]);

        await schedule.acknowledge(42);

        expect((await schedule.changedIds()).size).toBe(0);
    });

    it('flags a venue change and ignores an unchanged list', async () => {
        const schedule = tracker();

        await schedule.observe([assignment()]);

        expect(await schedule.observe([assignment()])).toEqual([]);
        expect(await schedule.observe([assignment({ venue: 'Gym' })])).toEqual([
            42,
        ]);
    });

    it('notices a change even when the event moves to another list', async () => {
        const schedule = tracker();

        await schedule.observe([assignment()]);

        expect(
            await schedule.observe([
                assignment({ next_starts_at: at('2026-12-20T10:00:00+08:00') }),
            ]),
        ).toEqual([42]);
    });

    it('builds a signature from time and venue', () => {
        expect(
            scheduleSignature(
                assignment({ next_starts_at: null, venue: null }),
            ),
        ).toBe('none|');
    });

    it("keeps one person's flags away from another", async () => {
        const cache = new InMemoryCacheStore();
        const mine = createScheduleTracker(cache, OWNER, new ManualClock());
        const theirs = createScheduleTracker(
            cache,
            'volunteer:8',
            new ManualClock(),
        );

        await mine.observe([assignment()]);
        await mine.observe([assignment({ venue: 'Gym' })]);

        expect((await theirs.changedIds()).size).toBe(0);
    });
});

function historyPage(
    items: ResultVersion[],
    latest: Date | null,
    nextCursor: string | null = null,
): ResultHistoryPage {
    return { items, nextCursor, latest };
}

function syncSetup(options: {
    pages?: ResultHistoryPage[];
    changes?: {
        items: ResultVersion[];
        latest: Date | null;
        complete: boolean;
    };
}) {
    const cache = new InMemoryCacheStore();
    const clock = new ManualClock();
    const calls = { history: 0, since: [] as Date[] };
    const pages = [...(options.pages ?? [])];
    const api = fakeGateway({
        volunteer: {
            history: async () => {
                calls.history += 1;

                return pages.shift() ?? historyPage([], null);
            },
            changesSince: async (since: Date) => {
                calls.since.push(since);

                return (
                    options.changes ?? {
                        items: [],
                        latest: null,
                        complete: true,
                    }
                );
            },
        },
    });
    const repo = createRepository({
        api,
        cache,
        clock,
        canFetch: () => true,
        owner: OWNER,
    });

    return {
        cache,
        calls,
        repo,
        sync: createStatusSync({ api, repo, cache, owner: OWNER, clock }),
    };
}

describe('status sync', () => {
    it('seeds the cache on the first run without announcing old results', async () => {
        const { sync, repo, calls } = syncSetup({
            pages: [
                historyPage(
                    [version({ id: 1 }), version({ id: 2, state: 'approved' })],
                    at('2026-12-14T13:00:00+08:00'),
                    'c2',
                ),
                historyPage(
                    [version({ id: 3, state: 'rejected' })],
                    at('2026-12-14T13:30:00+08:00'),
                ),
            ],
        });
        const result = await sync.refresh();

        expect(result.seeded).toBe(true);
        expect(result.changes).toEqual([]);
        expect(calls.history).toBe(2);
        expect(
            (await repo.versions())
                .map((item) => item.id)
                .sort((left, right) => left - right),
        ).toEqual([1, 2, 3]);
        expect(result.cursor?.toISOString()).toBe(
            at('2026-12-14T13:30:00+08:00').toISOString(),
        );
    });

    it('then asks only for what changed since the saved cursor (RT-04)', async () => {
        const { sync, calls } = syncSetup({
            pages: [
                historyPage(
                    [version({ id: 1 })],
                    at('2026-12-14T13:00:00+08:00'),
                ),
            ],
            changes: {
                items: [version({ id: 1, state: 'approved' })],
                latest: at('2026-12-14T13:40:00+08:00'),
                complete: true,
            },
        });

        await sync.refresh();

        const second = await sync.refresh();

        expect(calls.since.map((date) => date.toISOString())).toEqual([
            at('2026-12-14T13:00:00+08:00').toISOString(),
        ]);
        expect(second.seeded).toBe(false);
        expect(second.changes).toHaveLength(1);
        expect(second.changes[0]).toMatchObject({ previousState: 'submitted' });
        expect(second.changes[0]?.version.state).toBe('approved');
    });

    it('does not repeat a change that did not change the state', async () => {
        const same = version({ id: 1 });
        const { sync } = syncSetup({
            pages: [historyPage([same], at('2026-12-14T13:00:00+08:00'))],
            changes: {
                items: [same],
                latest: at('2026-12-14T13:01:00+08:00'),
                complete: true,
            },
        });

        await sync.refresh();

        expect((await sync.refresh()).changes).toEqual([]);
    });
});

describe('notifications for a status change', () => {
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

    function toast(overrides: Partial<ResultVersion>) {
        return toastForChange(
            { version: version(overrides), previousState: 'submitted' },
            lookup,
        );
    }

    it('says when COA opens a result', () => {
        expect(toast({ state: 'under_review' })).toMatchObject({
            tone: 'info',
            title: 'Basketball: Final ranking',
        });
    });

    it('celebrates an approval and a correction differently', () => {
        expect(toast({ state: 'approved' })?.description).toBe(
            'Approved by COA.',
        );
        expect(toast({ state: 'approved', corrected: true })?.description).toBe(
            'Corrected and approved by COA.',
        );
    });

    it('shows the rejection reason', () => {
        expect(
            toast({
                state: 'rejected',
                round_id: 8,
                rejection_reason: 'Swap rank 2 and 3',
            }),
        ).toMatchObject({
            tone: 'danger',
            title: 'Basketball: Group stage',
            description: 'Rejected: Swap rank 2 and 3',
        });
    });

    it('stays quiet about your own submission and about history states', () => {
        expect(toast({ state: 'submitted' })).toBeNull();
        expect(toast({ state: 'superseded' })).toBeNull();
    });
});
