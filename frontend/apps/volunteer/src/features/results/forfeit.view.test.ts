import { describe, expect, it } from 'vite-plus/test';
import { assignment, eventDetail } from '../../testing/fixtures';
import {
    createWorld,
    isDisabled,
    renderPath,
    runtimeOf,
    signedInGateway,
    type World,
} from '../../testing/world';
import { useEventStore } from '../events/useEventStore';
import { useForfeitStore, validateForfeit } from './useForfeitStore';

function worldWith(): World {
    return createWorld(
        signedInGateway({
            volunteer: {
                assignments: async (query) =>
                    query?.bucket === 'today' ? [assignment()] : [],
                event: async () => eventDetail(),
                history: async () => ({
                    items: [],
                    nextCursor: null,
                    latest: null,
                }),
                changesSince: async () => ({
                    items: [],
                    latest: null,
                    complete: true,
                }),
                reportForfeit: async () => ({
                    id: 77,
                    event_id: 42,
                    event_entry_id: 13,
                    reason: 'x',
                    status: 'reported',
                    created_at: new Date(),
                }),
            },
        }),
    );
}

async function openForfeit(
    world: World,
    act: (
        forfeit: ReturnType<typeof useForfeitStore>,
    ) => Promise<void> | void = () => undefined,
) {
    return renderPath(world, '/events/42/forfeit', {
        prepare: async (pinia) => {
            await useEventStore(pinia).load(42);

            const forfeit = useForfeitStore(pinia);

            await forfeit.open(42);
            await act(forfeit);
        },
    });
}

describe('forfeit report (SC-VOL-09, FR-VOL-013)', () => {
    it('ignores a load that finishes after a sign-out reset the report (OI-85)', async () => {
        await renderPath(worldWith(), '/', {
            prepare: async (pinia) => {
                const forfeit = useForfeitStore(pinia);
                const opening = forfeit.open(42);

                forfeit.reset();
                await opening;

                expect(forfeit.load).toBe('idle');
                expect(forfeit.event).toBeNull();
                expect(forfeit.draft).toBeNull();
            },
        });
    });

    it('asks for the team, a reason and an optional photo', async () => {
        const { html, text } = await openForfeit(worldWith());

        expect(text).toContain('Report a forfeit');
        expect(text).toContain('Which team?');
        expect(text).toContain('Reason');
        expect(text).toContain('Photo (optional)');
        expect(text).toContain('Up to 1 photo.');
        expect(text).toContain('Choose the team');
        expect(html).toContain('<textarea');
        expect(html).toContain('capture="environment"');
    });

    it('marks what is missing after a failed attempt, in words', async () => {
        const { text } = await openForfeit(worldWith(), async (forfeit) => {
            await forfeit.send();
        });

        expect(text).toContain('Choose the team.');
        expect(text).toContain('Write at least 3 characters.');
    });

    it('queues the report and says Sent to COA once the outbox delivered it', async () => {
        const world = worldWith();
        const { html, pinia, text } = await openForfeit(
            world,
            async (forfeit) => {
                forfeit.chooseEntry(13);
                forfeit.writeReason('Team did not show up');
                expect(await forfeit.send()).toBe(true);
            },
        );
        const items = await runtimeOf(pinia).outbox.list();

        expect(html).toContain('data-testid="forfeit-sent-heading"');
        expect(text).toContain('Sent to COA');
        expect(text).toContain('COA has your report.');
        expect(html).toContain('data-delivery="synced"');
        expect(items.map((item) => item.kind)).toEqual(['forfeit']);
        expect(items[0]?.eventId).toBe(42);
    });

    it('says the report waits on the phone when there is no signal', async () => {
        const world = worldWith();
        const { html, text } = await openForfeit(world, async (forfeit) => {
            world.online.set(false);
            forfeit.chooseEntry(13);
            forfeit.writeReason('Team did not show up');
            await forfeit.send();
        });

        expect(text).toContain(
            'Saved on this phone, sending when the signal is back',
        );
        expect(text).not.toContain('Sent to COA');
        expect(html).toContain('data-delivery="queued"');
        expect(html).not.toContain('data-state="sending"');
    });

    it('attaches the optional photo as a second item', async () => {
        const world = worldWith();
        const file = new File([new Uint8Array(10)], 'p.jpg', {
            type: 'image/jpeg',
        });
        const { pinia } = await openForfeit(world, async (forfeit) => {
            forfeit.chooseEntry(13);
            forfeit.writeReason('Team did not show up');
            await forfeit.attachPhoto(file);
            await forfeit.send();
        });
        const items = await runtimeOf(pinia).outbox.list();

        expect(items.map((item) => item.kind)).toEqual([
            'forfeit',
            'forfeit_attachment',
        ]);
    });

    it('keeps a half-written report for next time', async () => {
        const world = worldWith();

        await openForfeit(world, async (forfeit) => {
            forfeit.chooseEntry(12);
            forfeit.writeReason('Late');
            forfeit.flush();
        });

        const { html, text } = await openForfeit(world);

        expect(text).toContain('Late');
        expect(html).toContain('Late');
    });

    it('says when the event cannot be opened', async () => {
        const { html } = await renderPath(worldWith(), '/events/42/forfeit');

        expect(html).toContain('aria-busy="true"');
    });

    it('has a submit button that is usable and a back link', async () => {
        const { html } = await openForfeit(worldWith());

        expect(isDisabled(html, 'Send forfeit report')).toBe(false);
        expect(html).toContain('data-testid="back"');
    });
});

describe('validateForfeit', () => {
    const draft = {
        eventId: 42,
        entryId: 13,
        reason: 'Team did not show',
        photo: null,
    };

    it('accepts a team and a reason of 3 to 1000 characters', () => {
        expect(validateForfeit(draft)).toEqual({ entry: null, reason: null });
        expect(validateForfeit({ ...draft, reason: 'abc' }).reason).toBeNull();
        expect(
            validateForfeit({ ...draft, reason: 'x'.repeat(1000) }).reason,
        ).toBeNull();
    });

    it('counts the reason after trimming and by characters', () => {
        expect(validateForfeit({ ...draft, reason: '  ab  ' }).reason).toBe(
            'Write at least 3 characters.',
        );
        expect(
            validateForfeit({ ...draft, reason: '\u{1F600}'.repeat(3) }).reason,
        ).toBeNull();
        expect(
            validateForfeit({ ...draft, reason: 'x'.repeat(1001) }).reason,
        ).toBe('Write at most 1000 characters.');
    });

    it('needs a team', () => {
        expect(validateForfeit({ ...draft, entryId: null }).entry).toBe(
            'Choose the team.',
        );
    });
});
