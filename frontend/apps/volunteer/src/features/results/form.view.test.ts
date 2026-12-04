import type { VolunteerEvent } from '@sems/api-client';
import type { Pinia } from 'pinia';
import { describe, expect, it } from 'vite-plus/test';
import {
    assignment,
    at,
    eventDetail,
    latest,
    matchRound,
    round,
    version,
} from '../../testing/fixtures';
import {
    clean,
    createWorld,
    isDisabled,
    renderPath,
    runtimeOf,
    settle,
    signedInGateway,
    tagsWith,
    type RenderOptions,
    type Rendered,
    type World,
} from '../../testing/world';
import { useEventStore } from '../events/useEventStore';
import { useStatusStore } from '../events/useStatusStore';
import { buildQueuedCreate } from './payload';
import { emptyDraft, setRank } from './draft';
import { useResultFormStore, type OpenParams } from './useResultFormStore';

interface Setup {
    event?: VolunteerEvent;
    versions?: ReturnType<typeof version>[];
    locked?: boolean;
}

function worldWith(setup: Setup = {}): World {
    return createWorld(
        signedInGateway({
            volunteer: {
                assignments: async (query) =>
                    query?.bucket === 'today'
                        ? [assignment({ locked: setup.locked ?? false })]
                        : [],
                event: async () => setup.event ?? eventDetail(),
                history: async () => ({
                    items: setup.versions ?? [],
                    nextCursor: null,
                    latest: at('2026-12-14T13:59:00+08:00'),
                }),
                changesSince: async () => ({
                    items: [],
                    latest: null,
                    complete: true,
                }),
                submitResult: async () => version({ id: 700 }),
            },
        }),
    );
}

function params(overrides: Partial<OpenParams> = {}): OpenParams {
    return {
        eventId: 42,
        scope: 'final',
        fix: null,
        edit: false,
        resubmit: false,
        ...overrides,
    };
}

async function openForm(
    world: World,
    open: OpenParams,
    act: (
        form: ReturnType<typeof useResultFormStore>,
        pinia: Pinia,
    ) => Promise<void> | void = () => undefined,
    options: RenderOptions = {},
): Promise<Rendered> {
    const path = `/events/${open.eventId}/result/${open.scope}`;

    return renderPath(world, path, {
        ...options,
        prepare: async (pinia) => {
            await useEventStore(pinia).load(open.eventId);
            await useStatusStore(pinia).loadVersions();

            const form = useResultFormStore(pinia);

            await form.open(open);
            await act(form, pinia);
        },
    });
}

function rankAll(form: ReturnType<typeof useResultFormStore>): void {
    form.updateRank(11, 1);
    form.updateRank(12, 2);
    form.updateRank(13, 3);
}

describe('result form (SC-VOL-04)', () => {
    it('ignores a load that finishes after a sign-out reset the form (OI-85)', async () => {
        await renderPath(worldWith(), '/', {
            prepare: async (pinia) => {
                const form = useResultFormStore(pinia);
                const opening = form.open(params());

                form.reset();
                await opening;

                expect(form.load).toBe('idle');
                expect(form.event).toBeNull();
                expect(form.draft).toBeNull();
            },
        });
    });

    it('adapts to the event: ranking first, one place pick per entry, statuses folded', async () => {
        const { html, text } = await openForm(worldWith(), params());

        expect(text).toContain('Final ranking');
        expect(text).toContain('Who competed');
        expect(text).toContain('Ranking');
        expect(text).toContain('Remarks');
        expect(text).toContain('Score sheet photos');
        expect(html.match(/data-place-entry="11"/g)).toHaveLength(3);
        expect(html).toContain('BC Red Lions, 1st place');
        expect(text).toContain('All 3 competing');
        expect(html).toContain('aria-controls="entry-statuses"');
        expect(html).toContain('aria-expanded="false"');
        expect(html).not.toContain('Status of CEAT Orange Foxes');
        expect(text.indexOf('Ranking')).toBeLessThan(
            text.indexOf('Who competed'),
        );
        expect(html).toContain('Pick a rank');
        expect(html).toContain('0 of 2000 characters');
    });

    it('has no bottom navigation, a back link and one h1', async () => {
        const { html } = await openForm(worldWith(), params());

        expect(html).not.toContain('aria-label="Main"');
        expect(html).toContain('data-testid="back"');
        expect(clean(html).match(/<h1/g)).toHaveLength(1);
    });

    it('splits into an entries pane and a sticky send pane on a laptop, both inside the one form', async () => {
        const { html } = await openForm(worldWith(), params());
        const [form] = tagsWith(html, 'data-testid="result-form"');
        const [entries] = tagsWith(html, 'data-pane="entries"');
        const [send] = tagsWith(html, 'data-pane="send"');
        const start = html.indexOf('data-testid="result-form"');

        expect(form).toContain('lg:grid-cols-[3fr_2fr]');
        expect(entries).toContain('contents');
        expect(send).toContain('contents');
        expect(send).toContain('lg:sticky');
        expect(start).toBeLessThan(html.indexOf('data-pane="entries"'));
        expect(html.indexOf('data-pane="entries"')).toBeLessThan(
            html.indexOf('data-pane="send"'),
        );
        expect(html.indexOf('data-pane="send"')).toBeLessThan(
            html.indexOf('type="submit"'),
        );
        expect(html.indexOf('type="submit"')).toBeLessThan(
            html.indexOf('</form>'),
        );
    });

    it('offers camera and gallery pickers with a keyboard-reachable fallback', async () => {
        const { html, text } = await openForm(worldWith(), params());

        expect(html).toContain('capture="environment"');
        expect(html).toContain('accept="image/*"');
        expect(text).toContain('Take a photo');
        expect(text).toContain('Choose a photo');
        expect(text).toContain('Up to 3 photos.');
    });

    it('uses the round when the URL names one', async () => {
        const world = worldWith({
            event: eventDetail({
                rounds: [
                    round({
                        id: 8,
                        name: 'Group stage',
                        sequence: 1,
                        kind: 'informational',
                    }),
                ],
            }),
        });
        const { text } = await openForm(world, params({ scope: 'round-8' }));

        expect(text).toContain('Group stage');
    });

    it('marks every problem after a failed review, in words', async () => {
        const { html, text } = await openForm(worldWith(), params(), (form) => {
            form.review();
        });

        expect(text).toContain(
            'Some entries need attention. They are marked below.',
        );
        expect(text).toContain('Pick a rank for this entry.');
        expect(html).toContain('aria-live="polite"');
    });

    it('marks a gap that nothing explains', async () => {
        const { text } = await openForm(worldWith(), params(), (form) => {
            form.updateRank(11, 1);
            form.updateRank(12, 2);
            form.updateRank(13, 5);
            form.review();
        });

        expect(text).toContain('These ranks leave a gap.');
    });

    it('accepts ties written 1, 2, 2', async () => {
        const { text } = await openForm(worldWith(), params(), (form) => {
            form.updateRank(11, 1);
            form.updateRank(12, 2);
            form.updateRank(13, 2);
            form.review();
        });

        expect(text).toContain('Check before you send');
    });

    it('moves an entry that did not compete out of the ranking', async () => {
        const { html } = await openForm(worldWith(), params(), (form) => {
            form.updateStatus(13, 'forfeit');
        });

        expect(html).toContain('BC Red Lions, 1st place');
        expect(html).not.toContain('CEAS Black Manta Rays, 1st place');
        expect(html).toContain(
            '2 of 3 competing. Not competing: CEAS (Team A) forfeit.',
        );
    });

    it('offers dragging with arrow buttons and a tie box in reorder mode', async () => {
        const { html, text } = await openForm(worldWith(), params(), (form) => {
            form.updateRankMode('reorder');
            rankAll(form);
        });

        expect(html).toContain('aria-label="Reorderable list"');
        expect(html).toContain('aria-label="Move BC Red Lions down"');
        expect(html).toContain('aria-label="Move CEAT Orange Foxes up"');
        expect(text.match(/Tied with the entry above/g)).toHaveLength(2);
        expect(html).toContain('data-rank="1"');
    });

    it('shows a tie as the same rank on both rows', async () => {
        const { html } = await openForm(worldWith(), params(), (form) => {
            form.updateRankMode('reorder');
            rankAll(form);
            form.updateTie(13, true);
        });

        expect(html.match(/data-rank="2"/g)).toHaveLength(2);
        expect(html).toContain('data-rank="1"');
    });

    it('offers to rank in the shown order while entries have no rank', async () => {
        const { text } = await openForm(worldWith(), params(), (form) => {
            form.updateRankMode('reorder');
        });

        expect(text).toContain('Rank in this order');
        expect(text).toContain('No rank yet');
    });

    it('keeps optional scores inside a disclosure', async () => {
        const { html, text } = await openForm(worldWith(), params());

        expect(html).toContain('<details');
        expect(text).toContain('Scores (optional)');
        expect(html).toContain('inputmode="decimal"');
    });

    it('shows photos that were added, with their size', async () => {
        const file = new File([new Uint8Array(10)], 'sheet.jpg', {
            type: 'image/jpeg',
        });
        const { text, html } = await openForm(
            worldWith(),
            params(),
            async (form) => {
                await form.addPhotos([file]);
            },
        );

        expect(text).toContain('Photo 1');
        expect(text).toContain('293 KB');
        expect(html).toContain('aria-label="Remove photo 1"');
    });

    it('stops at three photos', async () => {
        const file = new File([new Uint8Array(10)], 'sheet.jpg', {
            type: 'image/jpeg',
        });
        const { text } = await openForm(worldWith(), params(), async (form) => {
            await form.addPhotos([file, file, file, file]);
        });

        expect(text).toContain('You can attach at most 3 photos.');
    });
});

describe('review before sending (SC-VOL-06, FR-VOL-007)', () => {
    async function review(
        world: World = worldWith(),
        options: RenderOptions = {},
    ) {
        return openForm(
            world,
            params(),
            (form) => {
                rankAll(form);
                form.updateRawScore(11, '78');
                form.updateRemarks('Match ended on time');
                form.review();
            },
            options,
        );
    }

    it('lists what will be sent and needs the confirmation before Send', async () => {
        const { html, text } = await review();

        expect(text).toContain('Check before you send');
        expect(text).toContain('1 BC Red Lions');
        expect(text).toContain('78');
        expect(text).toContain('Remarks: Match ended on time');
        expect(text).toContain(
            'I checked the names and ranks against the sheet',
        );
        expect(isDisabled(html, 'Send result')).toBe(true);
        expect(text).toContain('No photo of the score sheet is attached.');
    });

    it('enables Send once the box is ticked', async () => {
        const world = worldWith();
        const { html } = await openForm(world, params(), (form) => {
            rankAll(form);
            form.review();
            form.updateChecked(true);
        });

        expect(isDisabled(html, 'Send result')).toBe(false);
    });

    it('refuses to send without the confirmation', async () => {
        const world = worldWith();
        const { pinia } = await openForm(world, params(), (form) => {
            rankAll(form);
            form.review();
        });
        const form = useResultFormStore(pinia);

        expect(await form.send()).toBe(false);
        expect(form.submitError).toContain('Tick the box');
        expect(await runtimeOf(pinia).outbox.list()).toEqual([]);
    });

    it('says the work is saved when offline', async () => {
        const world = worldWith();

        await openForm(world, params());

        world.online.set(false);

        const { text } = await review(world, { signedIn: false });

        expect(text).toContain('You are offline. This is saved on your device');
    });

    it('queues the result and shows it as saved (FR-VOL-008)', async () => {
        const world = worldWith();
        const { pinia } = await openForm(world, params(), async (form) => {
            rankAll(form);
            form.review();
            form.updateChecked(true);
            expect(await form.send()).toBe(true);
        });
        const items = await runtimeOf(pinia).outbox.list();

        expect(items.map((item) => item.kind)).toEqual(['result']);
        expect(items[0]?.eventId).toBe(42);
    });

    it('shows the saved screen after sending', async () => {
        const world = worldWith();
        const { html, text } = await openForm(world, params(), async (form) => {
            rankAll(form);
            form.review();
            form.updateChecked(true);
            await form.send();
        });

        expect(html).toContain('data-testid="sent-heading"');
        expect(text).toContain('Sent to COA');
        expect(html).toContain('data-delivery="synced"');
        expect(text).not.toContain('cannot take');
        expect(text).toContain('You can change it for 10 minutes');
        expect(text).toContain('Back to the event');
        expect(text).toContain('Open the queue');
    });

    it('says the result waits on the phone, not that it was sent, when offline', async () => {
        const world = worldWith();
        const { html, text } = await openForm(world, params(), async (form) => {
            world.online.set(false);
            rankAll(form);
            form.review();
            form.updateChecked(true);
            await form.send();
        });

        expect(text).toContain(
            'Saved on this phone, sending when the signal is back',
        );
        expect(text).not.toContain('Sent to COA');
        expect(html).toContain('data-delivery="queued"');
    });

    it('keeps the work and says why when queuing fails', async () => {
        const world = worldWith();
        const { pinia, text } = await openForm(
            world,
            params(),
            async (form, created) => {
                rankAll(form);
                form.review();
                form.updateChecked(true);
                runtimeOf(created).submitDeps.outbox.enqueue = () =>
                    Promise.reject(new Error('disk is full'));
                await form.send();
            },
        );

        expect(text).toContain(
            'This could not be saved on the device. Try again.',
        );
        expect(useResultFormStore(pinia).draft?.entries).toHaveLength(3);
    });
});

describe('never losing work (UX-02)', () => {
    it('restores an unsent form when it is opened again', async () => {
        const world = worldWith();

        await openForm(world, params(), async (form) => {
            form.updateRank(11, 1);
            form.updateRemarks('Half done');
            form.flush();
            await settle();
        });

        const { text } = await openForm(world, params());

        expect(text).toContain('Your unsent entries from');
        expect(text).toContain('were restored');
    });
});

describe('opening the form from other places', () => {
    it('refuses to start a second result for something already on its way', async () => {
        const world = worldWith();
        const { html, text } = await openForm(
            world,
            params(),
            async (_form, pinia) => {
                const base = emptyDraft(42, null, eventDetail().entries);
                const entries = setRank(
                    setRank(setRank(base.entries, 11, 1), 12, 2),
                    13,
                    3,
                );

                await runtimeOf(pinia).outbox.enqueue({
                    kind: 'result',
                    eventId: 42,
                    payload: buildQueuedCreate({
                        uuid: '0f8fad5b-d9cb-469f-a165-70867728950e',
                        draft: { ...base, entries },
                        clientCreatedAt: new Date(),
                        photosExpected: 0,
                        display: {
                            event: 'Basketball',
                            scope: 'Final ranking',
                            summary: '',
                        },
                    }),
                });
                await useResultFormStore(pinia).open(params());
            },
        );

        expect(html).toContain('data-testid="form-error"');
        expect(text).toContain('A result is already on its way for this.');
    });

    it('does not open a judged round', async () => {
        const world = worldWith({
            event: eventDetail({
                rounds: [
                    round({
                        id: 8,
                        name: 'Talent',
                        sequence: 1,
                        kind: 'judged',
                    }),
                ],
            }),
        });
        const { text } = await openForm(world, params({ scope: 'round-8' }));

        expect(text).toContain('The judges score this round.');
    });

    it('does not open a round of another event or an unknown scope', async () => {
        const world = worldWith();
        const round = await openForm(world, params({ scope: 'round-99' }));
        const nonsense = await openForm(
            worldWith(),
            params({ scope: 'banana' }),
        );

        expect(round.text).toContain(
            'This round does not belong to the event.',
        );
        expect(nonsense.text).toContain('This result form does not exist.');
    });

    it("starts a new version from a rejected result, with COA's reason", async () => {
        const world = worldWith({
            event: eventDetail({
                latest: [
                    latest({
                        state: 'rejected',
                        rejection_reason: 'Swap rank 2 and 3',
                    }),
                ],
            }),
            versions: [
                version({
                    state: 'rejected',
                    rejection_reason: 'Swap rank 2 and 3',
                }),
            ],
        });
        const { html, text } = await openForm(
            world,
            params({ resubmit: true }),
        );

        expect(html).toContain('data-testid="rejection"');
        expect(text).toContain('COA sent this back');
        expect(text).toContain('Swap rank 2 and 3');
        expect(text).toContain('BC Red Lions');
        expect(html).toContain('BC Red Lions, 1st place');
    });

    it('will not resend something that was not sent back', async () => {
        const { text } = await openForm(
            worldWith(),
            params({ resubmit: true }),
        );

        expect(text).toContain('This result was not sent back');
    });

    it('edits a result that is still inside the edit window', async () => {
        const world = worldWith({
            event: eventDetail({ latest: [latest()] }),
            versions: [
                version({ submitted_at: at('2026-12-14T13:55:00+08:00') }),
            ],
        });
        const { text } = await openForm(world, params({ edit: true }));

        expect(text).toContain('Editing a sent result');
    });

    it('says the edit window has closed once it has', async () => {
        const world = worldWith({
            event: eventDetail({ latest: [latest()] }),
            versions: [
                version({ submitted_at: at('2026-12-14T13:30:00+08:00') }),
            ],
        });
        const { text } = await openForm(world, params({ edit: true }));

        expect(text).toContain(
            'The edit window has closed. Ask COA to correct the result.',
        );
    });

    it("opens an item that needs a fix with the server's words next to the entry", async () => {
        const world = worldWith();
        const queued = async (pinia: Pinia) => {
            const base = emptyDraft(42, null, eventDetail().entries);
            const entries = setRank(
                setRank(setRank(base.entries, 11, 1), 12, 2),
                13,
                5,
            );
            const runtime = runtimeOf(pinia);
            const item = await runtime.outbox.enqueue({
                uuid: '1b4e28ba-2fa1-41d2-883f-0016d3cca427',
                kind: 'result',
                eventId: 42,
                payload: buildQueuedCreate({
                    uuid: '1b4e28ba-2fa1-41d2-883f-0016d3cca427',
                    draft: { ...base, entries },
                    clientCreatedAt: new Date(),
                    photosExpected: 0,
                    display: {
                        event: 'Basketball',
                        scope: 'Final ranking',
                        summary: '',
                    },
                }),
            });

            await world.outboxStore.update(runtime.owner, item.uuid, {
                state: 'needs_fix',
                attempts: 1,
                lastError: 'Ranks must be a valid ordering with no gaps.',
                lastErrorDetails: {
                    category: 'validation',
                    status: 422,
                    errors: {
                        'entries.2.rank': [
                            'Ranks must be a valid ordering with no gaps.',
                        ],
                    },
                },
            });
        };
        const { html, text } = await openForm(
            world,
            params(),
            async (_form, pinia) => {
                await queued(pinia);
                await useResultFormStore(pinia).open(
                    params({ fix: '1b4e28ba-2fa1-41d2-883f-0016d3cca427' }),
                );
            },
        );

        expect(text).toContain('This needs a fix');
        expect(
            text.match(/Ranks must be a valid ordering with no gaps\./g)
                ?.length,
        ).toBeGreaterThanOrEqual(2);
        expect(html).toContain('role="alert"');
    });

    it('says when the queued item is gone', async () => {
        const { text } = await openForm(
            worldWith(),
            params({ fix: '1b4e28ba-2fa1-41d2-883f-0016d3cca427' }),
        );

        expect(text).toContain(
            'This queued result is no longer on the device.',
        );
    });

    it('shows a loading state before the event is here', async () => {
        const { html } = await renderPath(
            worldWith(),
            '/events/42/result/final',
        );

        expect(html).toContain('aria-busy="true"');
    });
});

describe('match result form (SEMS-67)', () => {
    const matchEvent = () =>
        eventDetail({ whole_event: false, rounds: [matchRound()] });

    it('shows the two sides, scores, outcome and walkover instead of the ranking', async () => {
        const { html, text } = await openForm(
            worldWith({ event: matchEvent() }),
            params({ scope: 'round-9' }),
            (form) => {
                form.updateMatchScore(1, '3');
                form.updateMatchScore(2, '1');
            },
        );

        expect(html).toContain('data-testid="match-form"');
        expect(text).toContain('BC Red Lions vs CEAT Orange Foxes');
        expect(text).toContain('Did both sides play?');
        expect(text).toContain('Score for BC Red Lions (optional)');
        expect(text).toContain('Filled in from the higher score.');
        expect(text).toContain('Draw');
        expect(text).not.toContain('How do you want to rank?');
        expect(text).not.toContain('Who competed');
        expect(html).toContain('Score sheet photos');
    });

    it('names the sides Home and Away, or Government and Opposition for a debate', async () => {
        const home = await openForm(
            worldWith({ event: matchEvent() }),
            params({ scope: 'round-9' }),
        );
        const debate = await openForm(
            worldWith({
                event: {
                    ...matchEvent(),
                    side_labels: {
                        first: 'Government',
                        second: 'Opposition',
                    },
                },
            }),
            params({ scope: 'round-9' }),
        );

        expect(home.text).toContain(
            'Home is BC Red Lions. Away is CEAT Orange Foxes.',
        );
        expect(debate.text).toContain(
            'Government is BC Red Lions. Opposition is CEAT Orange Foxes.',
        );
    });

    it('asks who won before review', async () => {
        const { text } = await openForm(
            worldWith({ event: matchEvent() }),
            params({ scope: 'round-9' }),
            (form) => {
                expect(form.review()).toBe(false);
            },
        );

        expect(text).toContain('Pick who won, or choose Draw.');
    });

    it('queues exactly the two side entries for a walkover', async () => {
        const { pinia } = await openForm(
            worldWith({ event: matchEvent() }),
            params({ scope: 'round-9' }),
            async (form) => {
                form.updateWalkover(2);
                form.updateRemarks('CEAT did not show');
                expect(form.review()).toBe(true);
                form.updateChecked(true);
                expect(await form.send()).toBe(true);
            },
        );
        const [item] = await runtimeOf(pinia).outbox.list();

        expect(item?.payload).toMatchObject({
            op: 'create',
            round_id: 9,
            remarks: 'CEAT did not show',
            entries: [
                {
                    event_entry_id: 11,
                    status: 'competing',
                    rank: 1,
                    raw_score: null,
                },
                {
                    event_entry_id: 12,
                    status: 'forfeit',
                    rank: null,
                    raw_score: null,
                },
            ],
        });
    });

    it('queues a draw only when chosen, with the scores', async () => {
        const { pinia } = await openForm(
            worldWith({ event: matchEvent() }),
            params({ scope: 'round-9' }),
            async (form) => {
                form.updateMatchScore(1, '0.5');
                form.updateMatchScore(2, '0.5');
                expect(form.review()).toBe(false);
                form.updateMatchOutcome('draw');
                expect(form.review()).toBe(true);
                form.updateChecked(true);
                await form.send();
            },
        );
        const [item] = await runtimeOf(pinia).outbox.list();

        expect(item?.payload['entries']).toEqual([
            {
                event_entry_id: 11,
                status: 'competing',
                rank: 1,
                raw_score: 0.5,
            },
            {
                event_entry_id: 12,
                status: 'competing',
                rank: 1,
                raw_score: 0.5,
            },
        ]);
    });

    it('takes the set scores, derives the match score and queues both', async () => {
        const event = eventDetail({
            whole_event: false,
            rounds: [matchRound({ is_deciding_match: true })],
            periods: {
                label: 'Set',
                count: 3,
                final_count: 5,
                extra_label: null,
                winner_rule: 'most_periods_won',
            },
        });
        const { html, text, pinia } = await openForm(
            worldWith({ event }),
            params({ scope: 'round-9' }),
            async (form) => {
                ['25', '25', '25'].forEach((score, index) => {
                    form.updatePeriodScore(1, index, score);
                    form.updatePeriodScore(2, index, '20');
                });
                expect(form.review()).toBe(true);
                form.backToForm();
            },
        );

        expect(html).toContain('data-testid="period-scores"');
        expect(html).toContain('inputmode="numeric"');
        expect(text).toContain('Set 3');
        expect(text).toContain('Add Set 4');
        expect(text).toContain('BC 3 – 0 CEAT');
        expect(text).not.toContain('Score for BC Red Lions (optional)');

        const form = useResultFormStore(pinia);

        form.updateMatchOutcome('side_2');
        expect(form.review()).toBe(false);
        expect(form.validation?.errors.remarks).toBe(
            'The result differs from the set scores. Give the reason in the remarks.',
        );
        form.updateMatchOutcome('side_1');
        expect(form.review()).toBe(true);
        form.updateChecked(true);
        expect(await form.send()).toBe(true);

        const [item] = await runtimeOf(pinia).outbox.list();

        expect(item?.payload['entries']).toEqual([
            {
                event_entry_id: 11,
                status: 'competing',
                rank: 1,
                raw_score: 3,
                period_scores: [25, 25, 25],
            },
            {
                event_entry_id: 12,
                status: 'competing',
                rank: 2,
                raw_score: 0,
                period_scores: [20, 20, 20],
            },
        ]);
    });

    it('waits for an unresolved side instead of opening the form', async () => {
        const { html, text } = await openForm(
            worldWith({
                event: eventDetail({
                    rounds: [
                        matchRound({
                            sides: [
                                {
                                    side: 1,
                                    entry_id: 11,
                                    team_code: null,
                                    label: 'BC',
                                },
                                {
                                    side: 2,
                                    entry_id: null,
                                    team_code: null,
                                    label: 'Winner of Round 1',
                                },
                            ],
                        }),
                    ],
                }),
            }),
            params({ scope: 'round-9' }),
        );

        expect(html).toContain('data-testid="match-waiting"');
        expect(text).toContain('This match waits for Winner of Round 1');
        expect(html).not.toContain('data-testid="result-form"');
    });

    it('does not open the final ranking for a volunteer without the whole event', async () => {
        const { text } = await openForm(
            worldWith({ event: matchEvent() }),
            params(),
        );

        expect(text).toContain('The final ranking is not assigned to you.');
    });

    it('restores a saved match draft with the side entries only', async () => {
        const world = worldWith({ event: matchEvent() });

        await openForm(world, params({ scope: 'round-9' }), async (form) => {
            form.updateMatchOutcome('side_2');
            form.flush();
            await settle();
        });

        const { pinia, text } = await openForm(
            world,
            params({ scope: 'round-9' }),
        );
        const form = useResultFormStore(pinia);

        expect(text).toContain('were restored');
        expect(form.draft?.entries.map((entry) => entry.rank)).toEqual([2, 1]);
        expect(form.draft?.outcomePicked).toBe(true);
    });
});
