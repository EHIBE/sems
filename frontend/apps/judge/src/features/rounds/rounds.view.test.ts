import type { Pinia } from 'pinia';
import { describe, expect, it } from 'vite-plus/test';
import { FakeBackend, problem, seedRound } from '../../testing/backend';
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

    it('lets the judge score every entry on one sheet like a spreadsheet', async () => {
        const { html, text } = await renderPath(createWorld(), '/rounds/7', {
            prepare: async (pinia) => {
                const round = await open(pinia);

                scoreEntry(round, 31, [9000, 8500, 8500]);
                round.setScore(32, 2, 7500);
            },
        });

        expect(html).toContain('data-testid="score-sheet"');
        expect(html).toContain('aria-label="Score sheet for Talent Show"');

        const cells = tagsWith(html, 'data-cell=');

        expect(cells).toHaveLength(9);
        expect(
            cells.every((cell) => cell.includes('inputmode="decimal"')),
        ).toBe(true);
        expect(tagsWith(html, 'data-cell="31:1"')[0]).toContain('value="9.0"');
        expect(tagsWith(html, 'data-cell="32:2"')[0]).toContain('value="7.5"');
        expect(tagsWith(html, 'data-cell="33:3"')[0]).not.toMatch(/value="\d/);
        expect(tagsWith(html, 'data-cell="31:1"')[0]).toContain(
            'id="sheet-7-0-0"',
        );
        expect(tagsWith(html, 'data-cell="33:3"')[0]).toContain(
            'id="sheet-7-2-2"',
        );
        expect(text).toContain('Your total');
        expect(text).toContain('Scored 86.5 / 100');
        expect(text).toContain('1 of 3 scored');
        expect(text).toContain('Enter moves down, Tab moves across');
        expect(text).not.toMatch(/judges? locked|other judge|rank|standing/i);
    });

    it('shows the sheet read only once the round is locked', async () => {
        const backend = new FakeBackend();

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

        const cells = tagsWith(html, 'data-cell=');

        expect(cells).toHaveLength(9);
        expect(cells.every((cell) => hasAttribute(cell, 'readonly'))).toBe(
            true,
        );
        expect(text).toContain('Your scores are shown read only.');
    });

    it('scales to a sheet of twenty-eight entries', async () => {
        const entries = Array.from({ length: 28 }, (_, index) => ({
            id: 100 + index,
            code: `C${index + 1}`,
            name: `Booth ${index + 1}`,
            order: index + 1,
        }));
        const backend = new FakeBackend([seedRound({ entries })]);

        const { html } = await renderPath(createWorld(backend), '/rounds/7', {
            prepare: async (pinia) => {
                await open(pinia);
            },
        });

        expect(tagsWith(html, 'data-cell=')).toHaveLength(28 * 3);
        expect(html).toContain('id="sheet-7-27-2"');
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
        expect(text).toContain('Scores from 0.0 to 10.0 in steps of 0.5.');
        expect(text).toContain('Stage presence');
        expect(text).toContain('Counts for 40% of the total.');
        expect(text).not.toContain('(30%)');
        expect(html).not.toContain('data-testid="weights-notice"');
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
        expect(middle.text).toContain('Previous entry');
        expect(middle.text).toContain('Next entry');
        expect(middle.html).not.toContain('data-testid="review-and-lock"');
        expect(tagsWith(middle.html, 'data-testid="back"')[0]).toContain(
            'href="/rounds/7"',
        );
        expect(middle.text).toContain('All entries');

        const last = await renderPath(createWorld(), '/rounds/7/entries/33', {
            prepare: async (pinia) => {
                await open(pinia);
            },
        });

        expect(last.html).not.toContain('data-testid="next-entry"');
        expect(last.html).not.toContain('data-testid="to-review"');
        expect(last.text).toContain('Review and lock the round');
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

describe('the real maximum of a round', () => {
    function weighted(weights: [number, number, number]): FakeBackend {
        return new FakeBackend([
            seedRound({
                criteria: [
                    { id: 1, name: 'Stage presence', weight: weights[0] },
                    { id: 2, name: 'Technique', weight: weights[1] },
                    { id: 3, name: 'Audience impact', weight: weights[2] },
                ],
            }),
        ]);
    }

    async function shoot(
        weights: [number, number, number],
        path: string,
    ): Promise<{ html: string; text: string }> {
        return renderPath(createWorld(weighted(weights)), path, {
            prepare: async (pinia) => {
                scoreEntry(await open(pinia), 31, [10_000, 10_000, 10_000]);
            },
        });
    }

    it('scores against 100 with no notice when the weights add up to 100', async () => {
        const entry = await shoot([30, 40, 30], '/rounds/7/entries/31');
        const review = await shoot([30, 40, 30], '/rounds/7/review');
        const list = await shoot([30, 40, 30], '/rounds/7');

        expect(entry.text).toContain('/ 100');
        expect(entry.html).toContain('aria-valuemax="100"');
        expect(entry.html).toContain('aria-valuetext="100.0 out of 100"');
        expect(entry.html).toMatch(/width:\s*100%/);
        expect(entry.html).not.toContain('data-testid="weights-notice"');
        expect(review.text).toContain('100.0 / 100');
        expect(review.html).not.toContain('data-testid="weights-notice"');
        expect(list.text).toContain('Scored 100.0 / 100');
    });

    it('scores against 90 and says so when the weights add up to 90', async () => {
        const entry = await shoot([30, 30, 30], '/rounds/7/entries/31');
        const review = await shoot([30, 30, 30], '/rounds/7/review');
        const list = await shoot([30, 30, 30], '/rounds/7');
        const notice =
            'These criteria weights add up to 90%, not 100%. Tell the event staff.';

        expect(clean(entry.html)).toMatch(
            /data-testid="total-value"[^>]*><span>90\.0<\/span><span[^>]*>\/ 90</,
        );
        expect(entry.html).toContain('aria-valuemax="90"');
        expect(entry.html).toContain('aria-valuetext="90.0 out of 90"');
        expect(entry.html).toMatch(/width:\s*100%/);
        expect(entry.text).toContain(notice);
        expect(entry.text).not.toContain('/ 100');
        expect(review.text).toContain('90.0 / 90');
        expect(review.text).toContain(notice);
        expect(list.text).toContain('Scored 90.0 / 90');
    });

    it('scores against 110 and says so when the weights add up to 110', async () => {
        const entry = await shoot([40, 40, 30], '/rounds/7/entries/31');
        const review = await shoot([40, 40, 30], '/rounds/7/review');

        expect(entry.text).toContain('/ 110');
        expect(entry.html).toContain('aria-valuetext="110.0 out of 110"');
        expect(entry.text).toContain(
            'These criteria weights add up to 110%, not 100%. Tell the event staff.',
        );
        expect(review.text).toContain('110.0 / 110');
        expect(review.html).toContain('data-testid="weights-notice"');
    });
});

describe('a round scored out of the weight', () => {
    function outOfWeight(): FakeBackend {
        return new FakeBackend([
            seedRound({
                criteria: [
                    { id: 1, name: 'Stage presence', weight: 30, maximum: 30 },
                    { id: 2, name: 'Technique', weight: 40, maximum: 40 },
                    { id: 3, name: 'Audience impact', weight: 30, maximum: 30 },
                ],
                scale: { min: 0, max: 100, step: 0.5 },
            }),
        ]);
    }

    it('heads each sheet column with its own maximum and sums the total', async () => {
        const { html, text } = await renderPath(
            createWorld(outOfWeight()),
            '/rounds/7',
            {
                prepare: async (pinia) => {
                    scoreEntry(await open(pinia), 31, [27_000, 34_000, 25_500]);
                },
            },
        );

        expect(text).toContain('Score each criterion out of its weight.');
        expect(text).toMatch(/Technique\s+Out of 40 · 40% of total/);
        expect(text).toMatch(/Stage presence\s+Out of 30 · 30% of total/);
        expect(text).toContain('Scored 86.5 / 100');
        expect(html).toContain('out of 40, 40% of total');
    });

    it('labels each field out of its weight on the entry screen', async () => {
        const { text } = await renderPath(
            createWorld(outOfWeight()),
            '/rounds/7/entries/31',
            {
                prepare: async (pinia) => {
                    await open(pinia);
                },
            },
        );

        expect(text).toContain('Technique (out of 40)');
        expect(text).toContain('Stage presence (out of 30)');
        expect(text).toContain('Score each criterion out of its weight.');
        expect(text).toContain('Scores from 0 in steps of 0.5.');
    });

    it('shows each score out of its weight on the review', async () => {
        const { text } = await renderPath(
            createWorld(outOfWeight()),
            '/rounds/7/review',
            {
                prepare: async (pinia) => {
                    scoreEntry(await open(pinia), 31, [27_000, 34_000, 25_500]);
                },
            },
        );

        expect(text).toMatch(/34\.0\s*\/40/);
        expect(text).toMatch(/Technique\s+Out of 40/);
    });

    it('keeps a hostile criterion name as text on the sheet and the entry screen', async () => {
        const hostile = '<img src=x onerror=alert(1)>';
        const world = (): FakeBackend =>
            new FakeBackend([
                seedRound({
                    criteria: [
                        { id: 1, name: hostile, weight: 60, maximum: 60 },
                        { id: 2, name: 'Technique', weight: 40, maximum: 40 },
                    ],
                    scale: { min: 0, max: 100, step: 0.5 },
                }),
            ]);

        for (const path of ['/rounds/7', '/rounds/7/entries/31']) {
            const { html } = await renderPath(createWorld(world()), path, {
                prepare: async (pinia) => {
                    await open(pinia);
                },
            });

            expect(html).toContain('&lt;img src=x onerror=alert(1)&gt;');
            expect(html).not.toContain('<img src=x');
        }
    });
});

describe('score entry for screen readers', () => {
    async function entry(): Promise<{ html: string; text: string }> {
        return renderPath(createWorld(), '/rounds/7/entries/31', {
            prepare: async (pinia) => {
                scoreEntry(await open(pinia), 31, [9000, 8500, 8500]);
            },
        });
    }

    it('names each score once, from its visible label', async () => {
        const { html } = await entry();
        const inputs = spinbuttons(html);
        const labels = tagsWith(clean(html), '<label');

        expect(inputs).toHaveLength(3);
        expect(inputs.some((input) => hasAttribute(input, 'aria-label'))).toBe(
            false,
        );

        for (const input of inputs) {
            const id = /\sid="([^"]+)"/.exec(input)?.[1] ?? '';

            expect(labels.some((label) => label.includes(`for="${id}"`))).toBe(
                true,
            );
        }

        expect(html).not.toMatch(/role="group" aria-label=/);
        expect(html).toContain('aria-label="Increase Stage presence"');
        expect(html).toContain('aria-label="Decrease Technique"');
        expect(html).not.toMatch(/aria-label="(In|De)crease[^"]*%/);
    });

    it('announces only the total value politely', async () => {
        const { html } = await entry();
        const [section] = tagsWith(html, 'data-testid="weighted-total"');
        const [live] = tagsWith(html, 'data-testid="total-live"');

        expect(section).not.toContain('aria-live');
        expect(live).toContain('aria-live="polite"');
        expect(clean(html)).toMatch(
            /data-testid="total-live"[^>]*>\s*Your total 86\.5 out of 100\s*</,
        );
    });

    it('keeps one save line by the total and no waiting banner while online', async () => {
        const world = createWorld();
        const { html, text } = await renderPath(world, '/rounds/7/entries/31', {
            prepare: async (pinia) => {
                const round = await open(pinia);

                round.setScore(31, 1, 9000);
            },
        });

        expect(tagsWith(html, 'data-testid="save-state"')).toHaveLength(1);
        expect(text).toContain('Your scores are saved.');
        expect(html).not.toContain('data-banner="outbox"');
        expect(tagsWith(html, 'data-testid="sync-status"')).toHaveLength(1);
        expect(html.match(/role="status" data-state=/g)).toHaveLength(1);
    });

    it('leaves a failing send to the header pill alone on the score sheet', async () => {
        const world = createWorld();
        const { html } = await renderPath(world, '/rounds/7/entries/31', {
            prepare: async (pinia) => {
                const round = await open(pinia);

                world.backend.failNext(() =>
                    problem(
                        503,
                        'server-error',
                        'An unexpected error occurred.',
                    ),
                );
                round.setScore(31, 1, 9000);
                world.scheduler.advance(1000);
                await settle();
            },
        });
        const [pill] = tagsWith(html, 'role="status" data-state="failed"');

        expect(html).not.toContain('data-testid="save-state"');
        expect(tagsWith(html, 'data-banner=')).toHaveLength(0);
        expect(html).not.toContain('data-banner="outbox"');
        expect(html.match(/role="status" data-state=/g)).toHaveLength(1);
        expect(pill).toBeDefined();
        expect(pill).toContain('data-tone="warning"');
        expect(pill).toContain('bg-warning-bg');
        expect(pill).not.toContain('bg-danger-bg');
        expect(html).toContain('lucide-rotate-cw');
        expect(html).not.toContain('lucide-circle-x');
    });

    it('keeps the failing-send banner with Send now off the score sheet only', async () => {
        const world = createWorld();
        const { html, text } = await renderPath(world, '/rounds/7/review', {
            prepare: async (pinia) => {
                const round = await open(pinia);

                world.backend.failNext(() =>
                    problem(
                        503,
                        'server-error',
                        'An unexpected error occurred.',
                    ),
                );
                round.setScore(31, 1, 9000);
                world.scheduler.advance(1000);
                await settle();
            },
        });

        expect(html).toContain('data-banner="outbox"');
        expect(text).toContain('Send now');
    });

    it('heads the sheet with the bib and squad name, then the position', async () => {
        const { html, text } = await renderPath(
            createWorld(),
            '/rounds/7/entries/32',
            {
                prepare: async (pinia) => {
                    await open(pinia);
                },
            },
        );
        const sheet = clean(html);

        expect(sheet).toMatch(
            /<h2[^>]*>(?:(?!<\/h2>).)*data-bib(?:(?!<\/h2>).)*Business College(?:(?!<\/h2>).)*<\/h2>/s,
        );
        expect(sheet).not.toMatch(/<h2[^>]*>[^<]*Entry 2 of 3/);
        expect(text).toContain('Entry 2 of 3. Scores from 0.0 to 10.0');
        expect(sheet.indexOf('data-testid="entry-name"')).toBeLessThan(
            sheet.indexOf('data-testid="entry-position"'),
        );
    });

    it('keeps the saved-copy notice off the score sheet', async () => {
        const world = createWorld();

        await renderPath(world, '/rounds/7/entries/31', {
            prepare: async (pinia) => {
                await open(pinia);
            },
        });
        world.setOnline(false);

        const { html } = await renderPath(world, '/rounds/7/entries/31', {
            signedIn: false,
            prepare: async (pinia) => {
                await open(pinia);
            },
        });

        expect(html).toContain('data-testid="criteria"');
        expect(html).not.toContain('data-testid="from-cache"');
    });

    it('puts the criteria beside a sticky total pane on a laptop and shows nothing extra', async () => {
        const { html } = await renderPath(
            createWorld(),
            '/rounds/7/entries/31',
            {
                prepare: async (pinia) => {
                    await open(pinia);
                },
            },
        );
        const [panes] = tagsWith(html, 'data-testid="entry-panes"');
        const [total] = tagsWith(html, 'data-pane="total"');

        expect(panes).toContain('lg:grid-cols-[2fr_1fr]');
        expect(tagsWith(html, 'data-pane="criteria"')[0]).toContain('contents');
        expect(total).toContain('contents');
        expect(total).toContain('lg:sticky');
        expect(html.indexOf('data-testid="criteria"')).toBeLessThan(
            html.indexOf('data-pane="total"'),
        );
        expect(tagsWith(html, 'data-testid="criteria"')).toHaveLength(1);
    });

    it('sets each criterion as one row with its weight beside the name', async () => {
        const { html, text } = await renderPath(
            createWorld(),
            '/rounds/7/entries/31',
            {
                prepare: async (pinia) => {
                    await open(pinia);
                },
            },
        );
        const weights = tagsWith(html, 'data-testid="criterion-weight"');

        expect(weights).toHaveLength(3);
        expect(text).toMatch(/Stage presence\s+Out of 10 · 30% of total/);
        expect(text).toMatch(/Technique\s+Out of 10 · 40% of total/);
        expect(html).toContain('grid-cols-[minmax(0,1fr)_auto]');
        expect(html.match(/size-14 p-0/g)?.length).toBeGreaterThanOrEqual(6);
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
        const next = tagsWith(html, 'data-next="true"');

        expect(next).toHaveLength(1);
        expect(next[0]).toContain('bg-app-accent');
        expect(next[0]).toContain('/rounds/7/entries/32');
        expect(text).toContain('Score BC next');
        expect(text.match(/Change scores/g)).toHaveLength(1);
        expect(text).toMatch(/Score CEAS(?! next)/);
        const missingChips = tagsWith(html, 'data-missing=');

        expect(missingChips.length).toBeGreaterThan(0);
        expect(
            missingChips.every(
                (chip) =>
                    !chip.includes('bg-warning') &&
                    !chip.includes('bg-app-accent'),
            ),
        ).toBe(true);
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
            'After you lock, you cannot change these scores.',
        );
        expect(overlays.split('Commission on Audit (COA)').length - 1).toBe(1);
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
        expect(text).toMatch(/Round locked .*2026/);
        expect(html).toContain('data-testid="locked-at"');
        expect(text).toContain(
            'Your scores went to the tabulation table. You are done with this round.',
        );
        expect(tagsWith(html, 'data-testid="back-to-rounds"')).toHaveLength(1);
        expect(tagsWith(html, 'data-testid="back-to-rounds"')[0]).toContain(
            'href="/?list=1"',
        );
        expect(html).not.toMatch(/data-tone="success"/);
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
