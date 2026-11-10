import { readFileSync } from 'node:fs';
import type { Pinia } from 'pinia';
import { DEFAULT_BRANDING } from '@sems/api-client';
import { afterEach, beforeEach, describe, expect, it } from 'vite-plus/test';
import { useRoundStore } from '../../features/rounds/useRoundStore';
import { FakeBackend, seedRound } from '../../testing/backend';
import { branding } from '../branding';
import { createWorld, renderPath, settle, tagsWith } from '../../testing/world';
import {
    captureInstallPrompt,
    resetInstallPrompt,
    useInstallPrompt,
    type InstallPromptEvent,
} from '../install';

async function openRound(
    pinia: Pinia,
): Promise<ReturnType<typeof useRoundStore>> {
    const round = useRoundStore(pinia);

    await round.load(7);
    await settle();

    return round;
}

describe('judge chrome states', () => {
    it('shows one sync pill with a link to the queue and the live state', async () => {
        const { html } = await renderPath(createWorld(), '/?list=1');

        expect(tagsWith(html, 'data-testid="sync-status"')).toHaveLength(1);
        expect(html.match(/role="status" data-state=/g)).toHaveLength(1);
        expect(html).toContain('href="/queue"');
        expect(html).toMatch(/data-state="(synced|sending|queued)"/);
        expect(html).toContain('data-link="unavailable"');
    });

    it('says the scores are saved while offline with items waiting', async () => {
        const world = createWorld();
        const { html, text } = await renderPath(world, '/queue', {
            prepare: async (pinia) => {
                const round = await openRound(pinia);

                world.setOnline(false);
                round.setScore(31, 1, 9000);
                world.scheduler.advance(1000);
                await settle();
            },
        });

        expect(text).toContain('Saved, waiting for signal');
        expect(html).toContain('data-kind="offline"');
        expect(text).toContain('You are offline.');
    });

    it('marks the wordmark with the judge app label on top level screens', async () => {
        const { html, text } = await renderPath(createWorld(), '/account');

        expect(html).toContain('aria-label="SEMS"');
        expect(text).toContain('Judge');
    });

    it('shows a progress dot per PIN digit on the sign-in screen', async () => {
        const { html } = await renderPath(createWorld(), '/login', {
            signedIn: false,
        });

        expect(html).toContain('data-testid="pin-progress"');
        expect(html.match(/size-3 rounded-full/g)).toHaveLength(6);
    });

    it('keeps the lock-out wording generic', async () => {
        const { text } = await renderPath(createWorld(), '/login', {
            signedIn: false,
        });

        expect(text).not.toMatch(/no such|does not exist|unknown handle/i);
    });

    it('states the scale once and the weight of every criterion once', async () => {
        const { text } = await renderPath(
            createWorld(),
            '/rounds/7/entries/31',
            {
                prepare: async (pinia) => {
                    await openRound(pinia);
                },
            },
        );

        expect(text).toContain('Scores from 0.0 to 10.0 in steps of 0.5.');
        expect(text.match(/in steps of 0\.5/g)).toHaveLength(1);
        expect(text).toContain('Counts for 30% of the total.');
        expect(text).toContain('Counts for 40% of the total.');
        expect(text).not.toContain('Allowed:');
    });

    it('shows the saved on this device state once a score is entered', async () => {
        const world = createWorld();
        const { text, html } = await renderPath(world, '/rounds/7', {
            prepare: async (pinia) => {
                const round = await openRound(pinia);

                world.setOnline(false);
                round.setScore(31, 1, 9000);
                world.scheduler.advance(1000);
                await settle();
            },
        });

        expect(text).toContain('Saved on this device');
        expect(html).toContain('data-testid="save-state"');
    });

    it('states what a lock does and who can undo it', async () => {
        const { overlays } = await renderPath(
            createWorld(),
            '/rounds/7/review',
            {
                prepare: async (pinia) => {
                    const round = await openRound(pinia);

                    for (const entryId of [31, 32, 33]) {
                        round.setScore(entryId, 1, 8000);
                        round.setScore(entryId, 2, 8000);
                        round.setScore(entryId, 3, 8000);
                    }

                    round.requestLock();
                },
            },
        );

        expect(overlays).toContain('This will:');
        expect(overlays).toContain('Lock all 3 entries in Talent Show.');
        expect(overlays).toContain('Make every score read-only.');
        expect(overlays).toContain(
            'Need the Commission on Audit (COA) to reopen the round if you must change anything.',
        );
        expect(overlays).toContain('Keep editing');
    });

    it('shows a locked round as read-only rows with a locked notice', async () => {
        const backend = new FakeBackend();

        backend.fillAll(7, 8500);
        backend.lockExternally(7);

        const { html, text } = await renderPath(
            createWorld(backend),
            '/rounds/7/review',
            {
                prepare: async (pinia) => {
                    await openRound(pinia);
                },
            },
        );

        expect(html).toContain('data-testid="phase-locked"');
        expect(text).toContain(
            'Only the Commission on Audit (COA) can reopen a round.',
        );
        expect(html).not.toContain('data-testid="lock-button"');
    });

    it('shows a designed empty state on the queue', async () => {
        const { text, html } = await renderPath(createWorld(), '/queue');

        expect(html).toContain('data-testid="queue-empty"');
        expect(text.match(/Nothing is waiting/g)).toHaveLength(1);
        expect(text).not.toContain(
            'New scores appear here until they are sent.',
        );
    });

    it('shows a designed empty state for a judge without rounds', async () => {
        const world = createWorld(new FakeBackend([]));
        const { text } = await renderPath(world, '/?list=1');

        expect(text).toContain('No judged rounds yet');
        expect(text).toContain('Check again in a moment');
    });

    it('lists open and locked rounds as lane rows', async () => {
        const backend = new FakeBackend([
            seedRound(),
            seedRound({ id: 8, name: 'Final', sequence: 2 }),
        ]);

        backend.lockExternally(8);

        const { html, text } = await renderPath(
            createWorld(backend),
            '/?list=1',
        );

        expect(html).toContain('divide-y');
        expect(html).not.toContain('divide-y-2');
        expect(text).toContain('Open');
        expect(text).toContain('Locked');
        expect(html).toContain('data-active="true"');
    });

    it('uses a branded not found screen', async () => {
        const { html, text } = await renderPath(createWorld(), '/no/such/page');

        expect(text).toContain('This page does not exist');
        expect(html).toContain('role="alert"');
    });
});

describe('install prompt', () => {
    beforeEach(() => {
        resetInstallPrompt();
    });

    it('stays hidden until the browser offers an install', () => {
        const prompt = useInstallPrompt();

        expect(prompt.canInstall.value).toBe(false);
    });

    it('captures the browser event and installs on request', async () => {
        const listeners = new Map<string, (event: Event) => void>();
        let prompted = 0;

        captureInstallPrompt({
            addEventListener: (type, listener) => {
                listeners.set(type, listener);
            },
        });

        const event = Object.assign(new Event('beforeinstallprompt'), {
            prompt: () => {
                prompted += 1;

                return Promise.resolve();
            },
            userChoice: Promise.resolve({ outcome: 'accepted' as const }),
        }) satisfies InstallPromptEvent;

        listeners.get('beforeinstallprompt')?.(event);

        const prompt = useInstallPrompt();

        expect(prompt.canInstall.value).toBe(true);

        await prompt.install();

        expect(prompted).toBe(1);
        expect(prompt.canInstall.value).toBe(false);
    });

    it('offers the install as a compact row on Account only', async () => {
        const listeners = new Map<string, (event: Event) => void>();

        captureInstallPrompt({
            addEventListener: (type, listener) => {
                listeners.set(type, listener);
            },
        });
        listeners.get('beforeinstallprompt')?.(
            Object.assign(new Event('beforeinstallprompt'), {
                prompt: () => Promise.resolve(),
                userChoice: Promise.resolve({ outcome: 'accepted' as const }),
            }),
        );

        const account = await renderPath(createWorld(), '/account');
        const home = await renderPath(createWorld(), '/?list=1');

        expect(account.html).toContain('aria-label="Install"');
        expect(account.html).toContain('data-compact="true"');
        expect(account.text).toContain('Install SEMS Judge');
        expect(home.html).not.toContain('aria-label="Install"');
    });

    it('stays hidden after the judge says not now', () => {
        const listeners = new Map<string, (event: Event) => void>();

        captureInstallPrompt({
            addEventListener: (type, listener) => {
                listeners.set(type, listener);
            },
        });
        listeners.get('beforeinstallprompt')?.(
            Object.assign(new Event('beforeinstallprompt'), {
                prompt: () => Promise.resolve(),
                userChoice: Promise.resolve({ outcome: 'dismissed' as const }),
            }),
        );

        const prompt = useInstallPrompt();

        prompt.dismiss();

        expect(prompt.canInstall.value).toBe(false);
    });

    it('links the judge icons through the app base path', () => {
        const index = readFileSync(
            new URL('../../../index.html', import.meta.url),
            'utf8',
        );

        expect(index).toContain('data-app="judge"');
        expect(index).toContain('href="%BASE_URL%favicon.svg?v=3"');
        expect(index).toContain('href="%BASE_URL%favicon.ico?v=3"');
        expect(index).toContain(
            'href="%BASE_URL%apple-touch-icon-180x180.png?v=3"',
        );
        expect(index).not.toMatch(/href="\/(?:judge\/)?favicon/);
    });
});

describe('judge chrome branding', () => {
    const nddu = branding.value;

    afterEach(() => {
        branding.value = nddu;
    });

    it('names the branded tabulator on the locked notice', async () => {
        branding.value = {
            ...nddu,
            panels: {
                ...nddu.panels,
                tabulator: {
                    label: 'RAD',
                    name: 'Results Audit Desk',
                    description: '',
                    logo_url: null,
                },
            },
        };
        const backend = new FakeBackend();

        backend.fillAll(7, 8500);
        backend.lockExternally(7);

        const { text } = await renderPath(
            createWorld(backend),
            '/rounds/7/review',
            {
                prepare: async (pinia) => {
                    await openRound(pinia);
                },
            },
        );

        expect(text).toContain(
            'Only the Results Audit Desk (RAD) can reopen a round.',
        );
        expect(text).not.toContain('COA');
    });

    it('falls back to the generic tabulator name without branding', async () => {
        branding.value = DEFAULT_BRANDING;
        const backend = new FakeBackend();

        backend.fillAll(7, 8500);
        backend.lockExternally(7);

        const { text } = await renderPath(
            createWorld(backend),
            '/rounds/7/review',
            {
                prepare: async (pinia) => {
                    await openRound(pinia);
                },
            },
        );

        expect(text).toContain('Only the Tabulator can reopen a round.');
    });
});
