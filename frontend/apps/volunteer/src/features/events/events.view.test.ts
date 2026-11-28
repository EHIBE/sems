import {
    NetworkError,
    ProblemError,
    type VolunteerBucket,
    type Assignment,
    type VolunteerEvent,
} from '@sems/api-client';
import { describe, expect, it } from 'vite-plus/test';
import {
    assignedRound,
    assignment,
    at,
    eventDetail,
    latest,
    matchRound,
    round,
    version,
} from '../../testing/fixtures';
import { fakeGateway } from '../../testing/fakes';
import {
    clean,
    createWorld,
    inlineTextOf,
    renderPath,
    settle,
    signedInGateway,
} from '../../testing/world';
import { useEventStore } from './useEventStore';
import { useStatusStore } from './useStatusStore';

interface Data {
    assignments: Partial<Record<VolunteerBucket, Assignment[]>>;
    event: VolunteerEvent | Error;
    versions: ReturnType<typeof version>[];
    failAssignments: Error | null;
}

function gatewayFor(data: Partial<Data> = {}) {
    const state: Data = {
        assignments: { today: [assignment()], upcoming: [], finished: [] },
        event: eventDetail(),
        versions: [],
        failAssignments: null,
        ...data,
    };

    return {
        state,
        gateway: signedInGateway({
            volunteer: {
                assignments: async (query) => {
                    if (state.failAssignments !== null) {
                        throw state.failAssignments;
                    }

                    return state.assignments[query?.bucket ?? 'today'] ?? [];
                },
                event: async () => {
                    if (state.event instanceof Error) {
                        throw state.event;
                    }

                    return state.event;
                },
                history: async () => ({
                    items: state.versions,
                    nextCursor: null,
                    latest: at('2026-12-14T13:59:00+08:00'),
                }),
                changesSince: async () => ({
                    items: [],
                    latest: null,
                    complete: true,
                }),
            },
        }),
    };
}

async function loadEvent(
    world: ReturnType<typeof createWorld>,
    path = '/events/42',
) {
    return renderPath(world, path, {
        prepare: async (pinia) => {
            await useEventStore(pinia).load(42);
            await useStatusStore(pinia).loadVersions();
        },
    });
}

describe('home (SC-VOL-02)', () => {
    it("lists today's events with venue, time and badges", async () => {
        const { gateway } = gatewayFor();
        const { html, text } = await renderPath(createWorld(gateway), '/');

        expect(text).toContain('My events');
        expect(text).toContain('Basketball');
        expect(text).toContain('Sports');
        expect(text).toContain('Covered Area 1');
        expect(text).toContain('Sports, 14 Dec 2026');
        expect(text.match(/10:00/g)).toHaveLength(1);
        expect(text).toContain('Primary');
        expect(html).toContain('href="/events/42"');
        expect(html).toContain('aria-label="Today events"');
    });

    it('has the three tabs', async () => {
        const { gateway } = gatewayFor();
        const { html, text } = await renderPath(createWorld(gateway), '/');

        expect(text).toContain('Today Upcoming Finished');
        expect(html).toContain('role="tablist"');
        expect(html.match(/role="tab"/g)).toHaveLength(3);
    });

    it('says plainly when there is nothing today', async () => {
        const { gateway } = gatewayFor({
            assignments: { today: [], upcoming: [], finished: [] },
        });
        const { text } = await renderPath(createWorld(gateway), '/');

        expect(text).toContain('No events today');
    });

    it('shows one rehearsal banner and no extra chip when the edition is a rehearsal', async () => {
        const { gateway } = gatewayFor({
            assignments: {
                today: [assignment({ rehearsal: true })],
                upcoming: [],
                finished: [],
            },
        });
        const { html, text } = await renderPath(createWorld(gateway), '/');

        expect(html).toContain('data-banner="rehearsal"');
        expect(text).toContain('Rehearsal edition. Nothing here is official.');
        expect(text.match(/Rehearsal/g)).toHaveLength(1);
    });

    it('marks a locked event', async () => {
        const { gateway } = gatewayFor({
            assignments: {
                today: [assignment({ locked: true })],
                upcoming: [],
                finished: [],
            },
        });
        const { text } = await renderPath(createWorld(gateway), '/');

        expect(text).toContain('Locked');
    });

    it('flags an event whose schedule changed until it is opened (FR-VOL-019)', async () => {
        const first = gatewayFor();
        const world = createWorld(first.gateway);

        await renderPath(world, '/');

        first.state.assignments = {
            today: [
                assignment({ next_starts_at: at('2026-12-14T15:30:00+08:00') }),
            ],
            upcoming: [],
            finished: [],
        };

        const { text } = await renderPath(world, '/');

        expect(text).toContain('Schedule changed');
        expect(text).toContain('15:30');
        expect(text).toContain('Sports, 14 Dec 2026');
    });

    it('explains an error and offers to try again', async () => {
        const { gateway } = gatewayFor({
            failAssignments: new NetworkError('network', 'x'),
        });
        const { html, text } = await renderPath(createWorld(gateway), '/');

        expect(html).toContain('data-testid="list-error"');
        expect(text).toContain(
            'You are offline or the server cannot be reached.',
        );
        expect(text).toContain('Try again');
    });

    it('works offline from the saved lists (FR-VOL-014)', async () => {
        const { gateway } = gatewayFor();
        const world = createWorld(gateway);

        await renderPath(world, '/');

        world.online.set(false);

        const { html, text } = await renderPath(world, '/', {
            signedIn: false,
        });

        expect(text).toContain('Basketball');
        expect(text).toContain('Saved copy from');
        expect(html).toContain('data-banner="offline"');
        expect(text).toContain(
            'You are offline. Your work is saved on this device.',
        );
        const refresh = /<button[^>]*aria-label="Refresh the lists"[^>]*>/.exec(
            html,
        );

        expect(refresh?.[0]).toMatch(/\sdisabled(?=\s|=|>)/);
    });
});

describe('home with per-round assignments (SEMS-67)', () => {
    it('shows a round card with the matchup, day, time and venue that opens the round form', async () => {
        const { gateway } = gatewayFor({
            assignments: {
                today: [
                    assignment({
                        whole_event: false,
                        days: 'Day 1 to Day 5',
                        rounds: [assignedRound({ is_primary: true })],
                    }),
                ],
            },
        });
        const { html, text } = await renderPath(createWorld(gateway), '/');

        expect(html).toContain('href="/events/42/result/round-9"');
        expect(html).not.toContain('href="/events/42"');
        expect(inlineTextOf(html, 'round-name')).toBe('Round 1');
        expect(text).toContain('BC vs Winner of Round 1');
        expect(text).toContain('Day 1, 14 Dec 2026, 15:00 to 16:00');
        expect(text).toContain('Gym');
        expect(text).toContain('Day 1 to Day 5');
        expect(text).toContain('Primary');
    });

    it('lists the event card and the round cards by start time', async () => {
        const { gateway } = gatewayFor({
            assignments: {
                today: [
                    assignment({
                        rounds: [
                            assignedRound({
                                id: 3,
                                starts_at: at('2026-12-14T08:00:00+08:00'),
                            }),
                        ],
                    }),
                ],
            },
        });
        const { html } = await renderPath(createWorld(gateway), '/');

        expect(html.indexOf('data-round="3"')).toBeLessThan(
            html.indexOf('data-event="42"'),
        );
        expect(html).toContain('href="/events/42"');
    });
});

describe('event detail (SC-VOL-03)', () => {
    it('offers only the assigned rounds, with their schedule and matchup, when the volunteer does not cover the whole event', async () => {
        const { gateway } = gatewayFor({
            event: eventDetail({
                whole_event: false,
                rounds: [matchRound()],
            }),
        });
        const { html, text } = await loadEvent(createWorld(gateway));

        expect(html).toContain('href="/events/42/result/round-9"');
        expect(text).not.toContain('Final ranking');
        expect(html).not.toContain('href="/events/42/result/final"');
        expect(text).toContain('BC Red Lions vs CEAT Orange Foxes');
        expect(text).toContain('Day 1, 14 Dec 2026, 15:00 to 16:00');
        expect(text).toContain('Gym');
    });

    it('shows when and where, the entries and the read-only points table', async () => {
        const { gateway } = gatewayFor();
        const { html, text } = await loadEvent(createWorld(gateway));

        expect(text).toContain('Basketball');
        expect(text).toContain('14 Dec 2026, 10:00 to 12:00');
        expect(text).toContain('Covered Area 1');
        expect(text).toContain('BC');
        expect(text).toContain('Red Lions');
        expect(text).toContain('CEAS');
        expect(text).toContain('Team A');
        expect(clean(html)).toContain(
            '<th scope="row" class="py-2 text-left font-normal">1st</th>',
        );
        expect(text).toContain('1st 10 2nd 8 3rd 6.5');
        expect(html).not.toContain('<input');
    });

    it('offers the final ranking and one form per round', async () => {
        const { gateway } = gatewayFor({
            event: eventDetail({
                rounds: [
                    round({
                        id: 8,
                        name: 'Group stage',
                        sequence: 1,
                        kind: 'informational',
                    }),
                    round({
                        id: 9,
                        name: 'Semifinal',
                        sequence: 2,
                        kind: 'informational',
                    }),
                ],
            }),
        });
        const { html, text } = await loadEvent(createWorld(gateway));

        expect(text).toContain('Group stage');
        expect(text).toContain('Semifinal');
        expect(text).toContain('Final ranking');
        expect(html).toContain('href="/events/42/result/round-8"');
        expect(html).toContain('href="/events/42/result/round-9"');
        expect(html).toContain('href="/events/42/result/final"');
        expect(html.indexOf('Group stage')).toBeLessThan(
            html.indexOf('Semifinal'),
        );
        expect(html.indexOf('Semifinal')).toBeLessThan(
            html.indexOf('Final ranking'),
        );
    });

    it('leaves a judged round to the judges', async () => {
        const { gateway } = gatewayFor({
            event: eventDetail({
                rounds: [
                    round({
                        id: 8,
                        name: 'Talent round',
                        sequence: 1,
                        kind: 'judged',
                    }),
                ],
            }),
        });
        const { html, text } = await loadEvent(createWorld(gateway));

        expect(text).toContain('Scored by the judges');
        expect(html).not.toContain('href="/events/42/result/round-8"');
    });

    it("shows COA's reason when a result was rejected, and offers a new version", async () => {
        const { gateway } = gatewayFor({
            event: eventDetail({
                latest: [
                    latest({
                        state: 'rejected',
                        version_number: 1,
                        rejection_reason: 'Rank 2 and 3 are swapped',
                    }),
                ],
            }),
            versions: [
                version({
                    state: 'rejected',
                    rejection_reason: 'Rank 2 and 3 are swapped',
                }),
            ],
        });
        const { html, text } = await loadEvent(createWorld(gateway));

        expect(text).toContain('Rejected');
        expect(text).toContain("COA's reason: Rank 2 and 3 are swapped");
        expect(html).toContain('resubmit=1');
        expect(text).toContain('Send a new version');
    });

    it('offers an edit with the time left inside the window (FR-VOL-012)', async () => {
        const { gateway } = gatewayFor({
            event: eventDetail({ latest: [latest()] }),
            versions: [
                version({ submitted_at: at('2026-12-14T13:55:00+08:00') }),
            ],
        });
        const { html, text } = await loadEvent(createWorld(gateway));

        expect(text).toContain('Sent');
        expect(text).toContain('You can still edit this for about 5 minutes.');
        expect(html).toContain('edit=1');
    });

    it('offers no edit after the window', async () => {
        const { gateway } = gatewayFor({
            event: eventDetail({ latest: [latest()] }),
            versions: [
                version({ submitted_at: at('2026-12-14T13:30:00+08:00') }),
            ],
        });
        const { html, text } = await loadEvent(createWorld(gateway));

        expect(text).not.toContain('You can still edit');
        expect(html).not.toContain('edit=1');
    });

    it('tells the volunteer when someone else already sent the result (FR-VOL-018)', async () => {
        const { gateway } = gatewayFor({
            event: eventDetail({
                latest: [latest({ state: 'approved', version_number: 4 })],
            }),
            versions: [],
        });
        const { html, text } = await loadEvent(createWorld(gateway));

        expect(html).toContain('data-testid="other-volunteer"');
        expect(text).toContain('Someone else already sent a result for this.');
    });

    it('does not offer entry on a locked event', async () => {
        const { gateway } = gatewayFor({
            assignments: {
                today: [assignment({ locked: true })],
                upcoming: [],
                finished: [],
            },
        });
        const { html, text } = await loadEvent(createWorld(gateway));

        expect(text).toContain('Event locked');
        expect(html).not.toContain('href="/events/42/result/final"');
    });

    it('announces a rehearsal event', async () => {
        const { gateway } = gatewayFor({
            event: eventDetail({ rehearsal: true }),
        });
        const { html, text } = await loadEvent(createWorld(gateway));

        expect(html).toContain('data-banner="rehearsal"');
        expect(html.match(/data-banner="rehearsal"/g)).toHaveLength(1);
        expect(text).toContain('Rehearsal edition. Nothing here is official.');
        expect(html).not.toContain('data-testid="rehearsal"');
    });

    it('links to the forfeit report', async () => {
        const { gateway } = gatewayFor();
        const { html, text } = await loadEvent(createWorld(gateway));

        expect(text).toContain('Report a forfeit');
        expect(html).toContain('href="/events/42/forfeit"');
        expect(html).toMatch(
            /href="\/events\/42\/forfeit"[^>]*border-app-accent-edge/,
        );
        expect(html).not.toMatch(
            /href="\/events\/42\/forfeit"[^>]*[\s"]w-full[\s"]/,
        );
    });

    it('has a back link and one h1', async () => {
        const { gateway } = gatewayFor();
        const { html } = await loadEvent(createWorld(gateway));

        expect(html).toContain('data-testid="back"');
        expect(clean(html).match(/<h1/g)).toHaveLength(1);
    });

    it('says when the event is no longer available to the volunteer', async () => {
        const { gateway } = gatewayFor({
            event: new ProblemError({
                type: 'x',
                title: 'x',
                status: 404,
                detail: '',
                endpoint: 'x',
            }),
        });
        const { html, text } = await loadEvent(createWorld(gateway));

        expect(html).toContain('data-testid="event-error"');
        expect(text).toContain(
            'This event or result is not available to you any more.',
        );
    });

    it('shows the saved copy when offline', async () => {
        const { gateway } = gatewayFor();
        const world = createWorld(gateway);

        await loadEvent(world);

        world.online.set(false);

        const { html, text } = await renderPath(world, '/events/42', {
            signedIn: false,
            prepare: async (pinia) => {
                await useEventStore(pinia).load(42);
            },
        });

        await settle();

        expect(text).toContain('Showing the copy saved on this device');
        expect(inlineTextOf(html, 'event-cache')).toMatch(
            /^Showing the copy saved on this device at [0-9].*[0-9][.]$/,
        );
        expect(inlineTextOf(html, 'event-cache')).not.toMatch(/ [,.]/);
        expect(text).toContain('Basketball');
    });
});

describe('the fake gateway guards unexpected calls', () => {
    it('rejects calls a test did not expect', async () => {
        await expect(fakeGateway().volunteer.history({})).rejects.toThrow(
            'Unexpected call',
        );
    });
});
