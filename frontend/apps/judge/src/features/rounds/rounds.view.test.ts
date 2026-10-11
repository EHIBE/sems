import type { Pinia } from 'pinia';
import { describe, expect, it } from 'vite-plus/test';
import { FakeBackend, seedRound } from '../../testing/backend';
import {
    clean,
    createWorld,
    hasAttribute,
    renderPath,
    settle,
    tagsWith,
    type World,
} from '../../testing/world';
import { flowHeading, soleRoundTarget } from './present';
import { useRoundStore } from './useRoundStore';
import { useRoundsStore } from './useRoundsStore';

type RoundStore = ReturnType<typeof useRoundStore>;

const OWNER = 'judge:42:hys-j03';

function twoRounds(): FakeBackend {
    return new FakeBackend([
        seedRound(),
        seedRound({ id: 8, name: 'Final', sequence: 2 }),
    ]);
}

async function open(pinia: Pinia): Promise<RoundStore> {
    const round = useRoundStore(pinia);

    await round.load(7);
    await settle();

    return round;
}

function scoreEntry(
    round: RoundStore,
    entryId: number,
    thousandths: [number, number, number],
): void {
    round.setScore(entryId, 1, thousandths[0]);
    round.setScore(entryId, 2, thousandths[1]);
    round.setScore(entryId, 3, thousandths[2]);
}

function scoreAll(round: RoundStore, thousandths: number): void {
    for (const entryId of [31, 32, 33]) {
        scoreEntry(round, entryId, [thousandths, thousandths, thousandths]);
    }
}

function spinbuttons(html: string): string[] {
    return tagsWith(html, 'role="spinbutton"');
}

describe('rounds screen (SC-JDG-02)', () => {
    it('lists the judged rounds of the one event with their lock state', async () => {
        const backend = twoRounds();

        backend.lockExternally(7);

        const { html, text } = await renderPath(
            createWorld(backend),
            '/?list=1',
        );

        expect(text).toContain('My rounds');
        expect(text).toContain('Talent Show');
        expect(text).toContain('Round 1');
        expect(text).toContain('Round 2');
        expect(text).toContain('Final');
        expect(html).toContain('data-round="7"');
        expect(html).toContain('data-status="locked"');
        expect(text).toContain('Open');
        expect(html).toContain('aria-label="Judged rounds"');
        expect(html).toContain('aria-label="Main"');
        expect(html).toContain('aria-current="page"');
    });

    it('shows the connection and the sync state in the header', async () => {
        const { html } = await renderPath(createWorld(twoRounds()), '/?list=1');

        expect(html).toContain('data-link="unavailable"');
        expect(html).toMatch(
            /role="status" data-state="(synced|sending|queued)"/,
        );
    });

    it('opens on the one round when only one exists, unless the list was asked for', () => {
        const only = { id: 7, name: 'x', sequence: 1, locked: false };
        const second = { id: 8, name: 'y', sequence: 2, locked: false };

        expect(soleRoundTarget(false, [only])).toBe(7);
        expect(soleRoundTarget(true, [only])).toBeNull();
        expect(soleRoundTarget(false, [])).toBeNull();
        expect(soleRoundTarget(false, [only, second])).toBeNull();
    });

    it('says when the list is the copy saved on the device', async () => {
        const world = createWorld(twoRounds());

        await renderPath(world, '/?list=1');
        world.setOnline(false);

        const { html, text } = await renderPath(world, '/?list=1', {
            signedIn: false,
        });

        expect(html).toContain('data-testid="from-cache"');
        expect(text).toContain('This is the list saved on your device.');
        expect(text).toContain(
            'You are offline. Your scores are saved on this device.',
        );
    });

    it('explains an empty event', async () => {
        const { text } = await renderPath(
            createWorld(new FakeBackend([])),
            '/?list=1',
        );

        expect(text).toContain('No judged rounds yet');
    });

    it('explains a failure and offers another try', async () => {
        const world = createWorld(twoRounds());
        const { text } = await renderPath(world, '/?list=1', {
            prepare: async (pinia) => {
                const rounds = useRoundsStore(pinia);

                world.setOnline(false);
                await world.cache.remove('events', OWNER, 'assignments');
                rounds.reset();
                await rounds.load();
            },
        });

        expect(text).toContain(
            'Nothing is saved on this device for this screen yet.',
        );
        expect(text).toContain('Try again');
    });
});

describe('entry list of a round (SC-JDG-03)', () => {
    it('shows the entries in order of performance with the judge own progress only', async () => {
        const { html, text } = await renderPath(createWorld(), '/rounds/7', {
            prepare: async (pinia) => {
                const round = await open(pinia);

                scoreEntry(round, 31, [9000, 8500, 8500]);
                scoreEntry(round, 32, [7000, 6000, 5000]);
                round.setScore(33, 1, 4000);
            },
        });

        expect(text).toContain('Talent Show');
        expect(text).toContain('Entries in order of performance');
        expect(text).toContain('2 of 3 entries scored');
        expect(text).toContain('Scored 86.5 / 100');
        expect(text).toContain('Scored 60.0 / 100');
        expect(text).toContain('1 of 3 scored');
        expect(text).toContain('Review and lock');
        const [review] = tagsWith(html, 'data-testid="to-review"');

        expect(review).toContain('w-full');
        expect(review).toContain('min-h-14');
        expect(review).toContain('max-w-full');
        expect(review).not.toContain('whitespace-nowrap');
        expect(html).toContain('role="progressbar"');
        expect(html).toContain('aria-valuenow="2"');
        expect(html).toContain('aria-valuemax="3"');

        const order = [...clean(html).matchAll(/data-entry="(\d+)"/g)].map(
            (match) => match[1],
        );

        expect(order).toEqual(['31', '32', '33']);
        expect(text).not.toMatch(/judges? locked|other judge|rank|standing/i);
    });

    it('starts every entry as not started', async () => {
        const { text } = await renderPath(createWorld(), '/rounds/7', {
            prepare: async (pinia) => {
                await open(pinia);
            },
        });

        expect(text.match(/Not started/g)).toHaveLength(3);
        expect(text).toContain('0 of 3 entries scored');
        expect(text).toContain('Your scores are saved.');
    });

    it('says when the round is the copy saved on the device', async () => {
        const world = createWorld();

        await renderPath(world, '/rounds/7', {
            prepare: async (pinia) => {
                await open(pinia);
            },
        });
        world.setOnline(false);

        const { html, text } = await renderPath(world, '/rounds/7', {
            signedIn: false,
            prepare: async (pinia) => {
                await open(pinia);
            },
        });

        expect(html).toContain('data-testid="from-cache"');
        expect(text).toContain(
            'This is the copy of the round saved on your device.',
        );
    });

    it('shows a loading card until the round is there', async () => {
        const { html } = await renderPath(createWorld(), '/rounds/7');

        expect(html).toContain('data-testid="round-loading"');
        expect(html).toContain('aria-busy="true"');
    });

    it('shows an error when the round cannot be loaded', async () => {
        const { text } = await renderPath(createWorld(), '/rounds/7', {
            prepare: async (pinia) => {
                await useRoundStore(pinia).load(99);
            },
        });

        expect(text).toContain('This round is not available to you any more.');
        expect(text).toContain('Try again');
    });

    it('shows the locked state and the way to the locked scores', async () => {
        const backend = new FakeBackend();

        backend.fillAll(7, 8000);
        backend.lockExternally(7);

        const { html, text } = await renderPath(
            createWorld(backend),
            '/rounds/7',
            {
                prepare: async (pinia) => {
                    await open(pinia);
                },
            },
        );

        expect(html).toContain('data-testid="phase-locked"');
        expect(text).toContain('Your scores for this round are locked');
        expect(text).toContain('My locked scores');
        expect(html).toContain('data-status="locked"');
    });

    it('names the queued lock when the device is offline', async () => {
        const world = createWorld();
        const { html, text } = await renderPath(world, '/rounds/7', {
            prepare: async (pinia) => {
                const round = await open(pinia);

                scoreAll(round, 8000);
                world.setOnline(false);
                round.requestLock();
                await round.confirmLock();
            },
        });

        expect(html).toContain('data-testid="phase-locking"');
        expect(text).toContain(
            'Your lock is saved on this device and is sent as soon as you are online.',
        );
        expect(text).toContain('Locking your scores');
        expect(text).toContain('waiting to be sent');
    });
});

describe('score entry (SC-JDG-04)', () => {
    it('shows the position, the criteria with weights, a stepper each and the running total', async () => {
        const { html, text } = await renderPath(
            createWorld(),
            '/rounds/7/entries/31',
            {
                prepare: async (pinia) => {
                    const round = await open(pinia);

                    scoreEntry(round, 31, [9000, 8500, 8500]);
                },
            },
        );

        expect(text).toContain('Entry 1 of 3');
        expect(text).toContain('CEAT');
        expect(text).toContain('Engineering');
        expect(text).toContain('Score 0.0 to 10.0 in steps of 0.5.');
        expect(text).toContain('Stage presence (30%)');
        expect(text).toContain('Technique (40%)');
        expect(text).toContain('Audience impact (30%)');
        expect(spinbuttons(html)).toHaveLength(3);
        expect(html).toContain('aria-valuemin="0"');
        expect(html).toContain('aria-valuemax="10"');
        expect(html).toContain('aria-valuetext="9.0"');
        expect(html).toContain('aria-valuetext="8.5"');
        expect(html).toContain('inputmode="decimal"');
        expect(clean(html)).toMatch(
            /data-testid="total-value"[^>]*><span>86\.5</,
        );
        expect(text).toContain('/ 100');
        expect(text).toContain('All criteria scored');
        expect(html).toContain('role="meter"');
        expect(html).toContain('aria-valuetext="86.5 out of 100"');
    });

    it('shows a running total while criteria are missing', async () => {
        const { html, text } = await renderPath(
            createWorld(),
            '/rounds/7/entries/32',
            {
                prepare: async (pinia) => {
                    const round = await open(pinia);

                    round.setScore(32, 1, 9000);
                    round.setScore(32, 2, 8500);
                },
            },
        );

        expect(clean(html)).toMatch(
            /data-testid="total-value"[^>]*><span>61\.0</,
        );
        expect(text).toContain('2 of 3 criteria scored');
    });

    it('links to the neighbours and ends with the review', async () => {
        const middle = await renderPath(createWorld(), '/rounds/7/entries/32', {
            prepare: async (pinia) => {
                await open(pinia);
            },
        });

        expect(middle.html).toContain('data-testid="previous-entry"');
        expect(middle.html).toContain('data-testid="next-entry"');
        expect(middle.html).toContain('/rounds/7/entries/31');
        expect(middle.html).toContain('/rounds/7/entries/33');

        const last = await renderPath(createWorld(), '/rounds/7/entries/33', {
            prepare: async (pinia) => {
                await open(pinia);
            },
        });

        expect(last.html).not.toContain('data-testid="next-entry"');
        expect(last.html).toContain('data-testid="to-review"');
        const [reviewAndLock] = tagsWith(
            last.html,
            'data-testid="review-and-lock"',
        );

        expect(reviewAndLock).toContain('w-full');
        expect(reviewAndLock).toContain('min-h-14');
        expect(last.text).toContain('Entry 3 of 3');
    });

    it('disables every stepper once the round is locked', async () => {
        const backend = new FakeBackend();

        backend.fillAll(7, 8000);
        backend.lockExternally(7);

        const { html, text } = await renderPath(
            createWorld(backend),
            '/rounds/7/entries/31',
            {
                prepare: async (pinia) => {
                    await open(pinia);
                },
            },
        );
        const inputs = spinbuttons(html);

        expect(inputs).toHaveLength(3);
        expect(inputs.every((input) => hasAttribute(input, 'disabled'))).toBe(
            true,
        );
        expect(text).toContain(
            'Your scores for this round are locked and cannot be changed.',
        );
    });

    it('leaves the steppers on while the round is open', async () => {
        const { html } = await renderPath(
            createWorld(),
            '/rounds/7/entries/31',
            {
                prepare: async (pinia) => {
                    await open(pinia);
                },
            },
        );

        const inputs = spinbuttons(html);

        expect(inputs).toHaveLength(3);
        expect(inputs.some((input) => hasAttribute(input, 'disabled'))).toBe(
            false,
        );
    });

    it('says when the entry is not part of the round', async () => {
        const { text } = await renderPath(
            createWorld(),
            '/rounds/7/entries/99',
            {
                prepare: async (pinia) => {
                    await open(pinia);
                },
            },
        );

        expect(text).toContain('This entry is not part of the round');
    });

    it('works at 360 px: one column and no fixed pixel widths', async () => {
        const { html } = await renderPath(
            createWorld(),
            '/rounds/7/entries/31',
            {
                prepare: async (pinia) => {
                    await open(pinia);
                },
            },
        );

        expect(html).toContain('max-w-3xl');
        expect(html).not.toMatch(/style="[^"]*width:\s*\d{3,}px/);
    });
});

describe('review and lock (SC-JDG-05, SC-JDG-06)', () => {
    it('lists every score, the totals and what is missing, and keeps the lock button off', async () => {
        const { html, text } = await renderPath(
            createWorld(),
            '/rounds/7/review',
            {
                prepare: async (pinia) => {
                    const round = await open(pinia);

                    scoreEntry(round, 31, [9000, 8500, 8500]);
                    round.setScore(32, 1, 7000);
                },
            },
        );

        expect(text).toContain('Review and lock');
        expect(text).toContain('5 scores are still missing');
        expect(html).toContain('data-testid="missing"');
        expect(html).toContain('data-score="31:1"');
        expect(html).toContain('data-missing="32:2"');
        expect(text).toContain('Not scored');
        expect(text).toContain('86.5');
        expect(text).toContain('Change scores');
        const [button] = tagsWith(html, 'data-testid="lock-button"');

        expect(button).toBeDefined();
        expect(hasAttribute(button ?? '', 'disabled')).toBe(true);
    });

    it('says there is nothing to lock when the round has no entries', async () => {
        const backend = new FakeBackend([seedRound({ entries: [] })]);
        const { html, text } = await renderPath(
            createWorld(backend),
            '/rounds/7/review',
            {
                prepare: async (pinia) => {
                    await open(pinia);
                },
            },
        );
        const [button] = tagsWith(html, 'data-testid="lock-button"');

        expect(html).toContain('data-testid="nothing-to-score"');
        expect(text).toContain('nothing to lock');
        expect(hasAttribute(button ?? '', 'disabled')).toBe(true);
    });

    it('turns the lock button on when every score is in', async () => {
        const { html, text } = await renderPath(
            createWorld(),
            '/rounds/7/review',
            {
                prepare: async (pinia) => {
                    scoreAll(await open(pinia), 8000);
                },
            },
        );

        const [button] = tagsWith(html, 'data-testid="lock-button"');

        expect(button).toBeDefined();
        expect(hasAttribute(button ?? '', 'disabled')).toBe(false);
        expect(text).toContain('Lock and submit');
        expect(html).not.toContain('data-testid="missing"');
    });

    it('opens a confirmation that spells out what a lock means', async () => {
        const { overlays } = await renderPath(
            createWorld(),
            '/rounds/7/review',
            {
                prepare: async (pinia) => {
                    const round = await open(pinia);

                    scoreAll(round, 8000);
                    round.requestLock();
                },
            },
        );

        expect(overlays).toContain('Lock this round?');
        expect(overlays).toContain(
            'After you lock, you cannot change these scores. Only COA can reopen a round.',
        );
        expect(overlays).toContain('Keep editing');
    });

    it('keeps the confirmation closed until the judge asks for it', async () => {
        const { overlays } = await renderPath(
            createWorld(),
            '/rounds/7/review',
            {
                prepare: async (pinia) => {
                    scoreAll(await open(pinia), 8000);
                },
            },
        );

        expect(overlays).not.toContain('Lock this round?');
    });

    it('shows the locked scores read-only', async () => {
        const backend = new FakeBackend();

        backend.fillAll(7, 8500);
        backend.lockExternally(7);

        const { html, text } = await renderPath(
            createWorld(backend),
            '/rounds/7/review',
            {
                prepare: async (pinia) => {
                    await open(pinia);
                },
            },
        );

        expect(text).toContain('My locked scores');
        expect(text).toMatch(/Locked .*2026/);
        expect(html).toContain('data-testid="locked-at"');
        expect(html).not.toContain('data-testid="lock-button"');
        expect(text).not.toContain('Change scores');
        expect(html).toContain('data-score="31:1"');
        expect(html).not.toContain('data-missing');
        expect(text).toContain('85.0');
    });

    it('shows a refused lock with the reason and a way to lock again', async () => {
        const world = createWorld();
        const { html, text } = await renderPath(world, '/rounds/7/review', {
            prepare: async (pinia) => {
                const round = await open(pinia);

                scoreAll(round, 8000);
                world.backend.addEntry(7, {
                    id: 34,
                    code: 'SHS',
                    name: 'Senior High',
                    order: 4,
                });
                round.requestLock();
                await round.confirmLock();
                world.scheduler.advance(1000);
                await settle();
            },
        });

        expect(html).toContain('data-testid="phase-lock-failed"');
        expect(text).toContain('The lock was refused');
        expect(text).toContain('3 scores are still missing.');
        expect(text).toContain('Change scores');
    });

    it('names the heading after the flow', () => {
        expect(
            flowHeading({ state: 'locked', phase: 'locked', complete: true }),
        ).toBe('My locked scores');
        expect(
            flowHeading({ state: 'locking', phase: 'locking', complete: true }),
        ).toBe('Locking your scores');
        expect(
            flowHeading({ state: 'ready', phase: 'open', complete: true }),
        ).toBe('Review and lock');
    });
});

describe('every judge screen', () => {
    const paths = [
        '/?list=1',
        '/rounds/7',
        '/rounds/7/entries/31',
        '/rounds/7/review',
        '/queue',
        '/account',
    ];

    function render(world: World, path: string) {
        return renderPath(world, path, {
            prepare: async (pinia) => {
                await useRoundsStore(pinia).load();
                await open(pinia);
            },
        });
    }

    it.each(paths)(
        'has one h1, a main landmark, a skip link and a labelled nav (%s)',
        async (path) => {
            const { html } = await render(createWorld(), path);

            expect(html.match(/<h1/g)).toHaveLength(1);
            expect(html).toContain('<main');
            expect(html).toContain('Skip to content');
            expect(html).toContain('aria-label="Main"');
            expect(html).not.toContain('innerHTML');
        },
    );

    it.each(paths)(
        'never shows a rank, a standing or another judge (%s)',
        async (path) => {
            const { text } = await render(createWorld(), path);

            expect(text).not.toMatch(
                /\brank(s|ed|ing)?\b|standings?|other judges?|judges locked|verified|approved/i,
            );
        },
    );

    it.each(paths)(
        'keeps tap targets and text sizes fit for a phone (%s)',
        async (path) => {
            const { html } = await render(createWorld(), path);

            expect(html).not.toMatch(/text-\[(\d|1[0-3])px\]/);
            expect(html).toContain('min-h');
        },
    );
});
