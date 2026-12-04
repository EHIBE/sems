import { describe, expect, it } from 'vite-plus/test';
import { h } from 'vue';
import {
    classesOf,
    elementWith,
    elementsOf,
    render,
    textOf,
} from '../../testing/render';
import Wordmark from '../brand/Wordmark.vue';
import Button from '../button/Button.vue';
import ErrorState from '../feedback/ErrorState.vue';
import InstallGuide from '../feedback/InstallGuide.vue';
import InstallPrompt from '../feedback/InstallPrompt.vue';
import OfflineBanner from '../feedback/OfflineBanner.vue';
import OfflinePage from '../feedback/OfflinePage.vue';
import SkeletonRows from '../feedback/SkeletonRows.vue';
import AppShell from '../layout/AppShell.vue';
import Card from '../layout/Card.vue';
import EmptyState from '../layout/EmptyState.vue';
import LaneList from '../layout/LaneList.vue';
import LaneRow from '../layout/LaneRow.vue';
import PageHeader from '../layout/PageHeader.vue';
import ConfirmDialog from '../overlay/ConfirmDialog.vue';
import RankPlate from '../scoreboard/RankPlate.vue';
import { SEMS_WORDMARK } from '../brand/artwork';
import ScoreNumeral from '../scoreboard/ScoreNumeral.vue';
import SyncPill from '../status/SyncPill.vue';
import { syncPillStates } from '../status/syncPill';
import type { SyncPillState } from '../status/syncPill';

describe('Wordmark', () => {
    it('draws the SEMS wordmark from the shared artwork with an optional app label', async () => {
        const plain = await render(Wordmark);
        const labelled = await render(Wordmark, { label: 'Judge' });
        const svg = elementsOf(plain.html, 'svg')[0];
        const paths = elementsOf(plain.html, 'path');

        expect(svg?.get('role')).toBe('img');
        expect(svg?.get('aria-label')).toBe('SEMS');
        expect(svg?.get('viewBox')).toBe(SEMS_WORDMARK.viewBox);
        expect(paths.map((path) => path.get('d'))).toEqual([
            SEMS_WORDMARK.body,
            SEMS_WORDMARK.lead,
        ]);
        expect(plain.html).not.toContain('<rect');
        expect(textOf(plain.html)).toBe('');
        expect(textOf(labelled.html)).toBe('Judge');
    });

    it('scales with its size prop', async () => {
        const { html } = await render(Wordmark, { size: 'lg' });

        expect(html).toContain('text-3xl');
    });
});

describe('ScoreNumeral', () => {
    it('uses tabular numerals at the requested size', async () => {
        const { html } = await render(ScoreNumeral, {
            value: '87.5',
            size: 'xl',
        });

        expect(textOf(html)).toBe('87.5');
        expect(html).toContain('tabular-nums');
        expect(html).toContain('text-score-xl');
    });

    it('renders an optional unit and tone', async () => {
        const { html } = await render(ScoreNumeral, {
            value: 12,
            unit: 'pts',
            tone: 'accent',
        });

        expect(textOf(html)).toBe('12 pts');
        expect(html).toContain('text-score-md');
        expect(html).toContain('text-app-accent-text');
    });
});

describe('RankPlate', () => {
    it('is a squared plate with a spoken rank', async () => {
        const { html } = await render(RankPlate, { rank: 3 });
        const plate = elementWith(html, 'span', 'role', 'img');

        expect(plate?.get('aria-label')).toBe('Rank 3');
        expect(classesOf(plate)).toContain('rounded-sm');
        expect(classesOf(plate)).toContain('bg-plate');
        expect(classesOf(plate)).toContain('tabular-nums');
    });

    it('marks the leader with the app accent', async () => {
        const { html } = await render(RankPlate, {
            rank: 1,
            variant: 'leader',
        });

        expect(html).toContain('bg-app-accent');
        expect(html).toContain('data-variant="leader"');
    });

    it('marks a tie with a T and an outlined plate, not colour alone', async () => {
        const { html } = await render(RankPlate, { rank: 2, variant: 'tie' });

        expect(textOf(html)).toBe('T2');
        expect(html).toContain('aria-label="Tied for rank 2"');
        expect(html).toContain('bg-transparent');
    });

    it('accepts a custom label and the large size', async () => {
        const { html } = await render(RankPlate, {
            rank: 4,
            size: 'lg',
            label: 'Fourth place',
        });

        expect(html).toContain('aria-label="Fourth place"');
        expect(html).toContain('min-h-14');
    });
});

describe('LaneList and LaneRow', () => {
    it('separates rows with lane rules and keeps list semantics', async () => {
        const { html } = await render(
            LaneList,
            { label: 'Standings' },
            {
                default: () => [
                    h(LaneRow, null, () => 'A'),
                    h(LaneRow, null, () => 'B'),
                ],
            },
        );
        const list = elementsOf(html, 'ul')[0];

        expect(list?.get('role')).toBe('list');
        expect(list?.get('aria-label')).toBe('Standings');
        expect(classesOf(list)).toContain('divide-y');
        expect(classesOf(list)).toContain('border-y');
        expect(html).not.toMatch(/divide-y-2|border-y-2/);
        expect(classesOf(list)).toContain('divide-lane');
        expect(html).not.toContain('shadow-card');
        expect(elementsOf(html, 'li')).toHaveLength(2);
    });

    it('renders leading and trailing slots around the content', async () => {
        const { html } = await render(
            LaneRow,
            {},
            {
                leading: () => 'L',
                default: () => 'Body',
                trailing: () => 'T',
            },
        );

        expect(textOf(html)).toBe('L Body T');
    });

    it('is interactive as a button and marks the active row', async () => {
        const { html } = await render(
            LaneRow,
            { as: 'button', type: 'button', active: true },
            { default: () => 'Row' },
        );
        const button = elementsOf(html, 'button')[0];

        expect(classesOf(button)).toContain('cursor-pointer');
        expect(classesOf(button)).toContain('min-h-tap');
        expect(classesOf(button)).toContain('bg-app-accent-soft');
        expect(button?.get('data-active')).toBe('true');
    });

    it('stays static for a plain row', async () => {
        const { html } = await render(LaneRow, {}, { default: () => 'Row' });

        expect(classesOf(elementsOf(html, 'div')[0])).not.toContain(
            'cursor-pointer',
        );
    });
});

describe('PageHeader', () => {
    it('shows a title and subtitle as an h2 by default', async () => {
        const { html } = await render(PageHeader, {
            title: 'Basketball',
            subtitle: 'Court 2',
        });

        expect(elementsOf(html, 'h2')).toHaveLength(1);
        expect(textOf(html)).toBe('Basketball Court 2');
    });

    it('can be the page h1 and hosts an action slot', async () => {
        const { html } = await render(
            PageHeader,
            { title: 'Today', level: 1 },
            { actions: () => h('button', 'Sync') },
        );

        expect(elementsOf(html, 'h1')).toHaveLength(1);
        expect(html).toContain('<button>Sync</button>');
    });

    it('renders a back link or a back button', async () => {
        const link = await render(PageHeader, {
            title: 'Event',
            backLabel: 'Back',
            backHref: '/events',
        });
        const button = await render(PageHeader, {
            title: 'Event',
            backLabel: 'Back',
        });

        expect(elementWith(link.html, 'a', 'href', '/events')).toBeDefined();
        expect(elementsOf(button.html, 'button')).toHaveLength(1);
        expect(classesOf(elementsOf(button.html, 'button')[0])).toContain(
            'min-h-tap',
        );
    });

    it('has no back control by default', async () => {
        const { html } = await render(PageHeader, { title: 'Event' });

        expect(elementsOf(html, 'button')).toHaveLength(0);
        expect(elementsOf(html, 'a')).toHaveLength(0);
    });
});

describe('SyncPill', () => {
    const expected: Record<SyncPillState, string> = {
        queued: 'Waiting to send',
        sending: 'Sending',
        synced: 'Sent',
        failed: 'Not sent',
        conflict: 'Needs a decision',
    };

    it.each(syncPillStates)(
        'shows %s with an icon and plain text, never colour alone',
        async (state) => {
            const { html } = await render(SyncPill, { state });

            expect(textOf(html)).toBe(expected[state]);
            expect(elementsOf(html, 'svg')[0]?.get('aria-hidden')).toBe('true');
            expect(
                elementWith(html, 'span', 'role', 'status')?.get('data-state'),
            ).toBe(state);
        },
    );

    it('spins only while sending and honours reduced motion', async () => {
        const sending = await render(SyncPill, { state: 'sending' });
        const queued = await render(SyncPill, { state: 'queued' });

        expect(sending.html).toContain('animate-spin');
        expect(sending.html).toContain('motion-reduce:animate-none');
        expect(queued.html).not.toContain('animate-spin');
    });

    it('adds a count for several waiting items', async () => {
        const { html } = await render(SyncPill, { state: 'queued', count: 3 });

        expect(textOf(html)).toBe('Waiting to send (3)');
    });
});

describe('OfflineBanner', () => {
    it('shows the offline message and an action', async () => {
        const { html } = await render(
            OfflineBanner,
            {},
            { action: () => h('button', 'Details') },
        );

        expect(html).toContain('You are offline.');
        expect(html).toContain('data-kind="offline"');
        expect(html).toContain('<button>Details</button>');
    });

    it('renders nothing when online', async () => {
        const { html } = await render(OfflineBanner, { offline: false });

        expect(textOf(html)).toBe('');
    });
});

describe('InstallPrompt', () => {
    it('offers install and dismiss when the app can be installed', async () => {
        const { html } = await render(InstallPrompt, { canInstall: true });

        expect(textOf(html)).toContain('Install SEMS on this phone');
        expect(textOf(html)).toContain('Not now');
        expect(elementsOf(html, 'button')).toHaveLength(2);
    });

    it('carries a link to the install guide next to its buttons', async () => {
        const { html } = await render(
            InstallPrompt,
            { canInstall: true },
            { guide: () => h('a', { href: '/install' }, 'How to install') },
        );

        expect(elementWith(html, 'a', 'href', '/install')).toBeDefined();
        expect(textOf(html)).toContain('How to install');
    });

    it('renders nothing when the app cannot be installed', async () => {
        const { html } = await render(InstallPrompt, { canInstall: false });

        expect(elementsOf(html, 'button')).toHaveLength(0);
        expect(textOf(html)).toBe('');
    });
});

describe('ErrorState', () => {
    it('explains the problem and offers one primary action', async () => {
        const { html } = await render(ErrorState, {
            title: 'Could not load events',
            description: 'Check your signal and try again.',
            actionLabel: 'Try again',
        });

        expect(elementWith(html, 'div', 'role', 'alert')).toBeDefined();
        expect(textOf(html)).toBe(
            'Could not load events Check your signal and try again. Try again',
        );
        expect(elementsOf(html, 'button')).toHaveLength(1);
        expect(html).toContain('min-h-14');
    });

    it('shows no button without an action label', async () => {
        const { html } = await render(ErrorState, { title: 'Nothing here' });

        expect(elementsOf(html, 'button')).toHaveLength(0);
    });

    it('shows the busy state of its action', async () => {
        const { html } = await render(ErrorState, {
            title: 'Failed',
            actionLabel: 'Retry',
            actionLoading: true,
        });

        expect(html).toContain('aria-busy="true"');
    });
});

describe('OfflinePage', () => {
    it('is a full page with the wordmark, a plain explanation and one action', async () => {
        const { html } = await render(OfflinePage, { appLabel: 'Volunteer' });

        expect(elementsOf(html, 'main')).toHaveLength(1);
        expect(elementsOf(html, 'h1')).toHaveLength(1);
        expect(textOf(html)).toContain('You are offline');
        expect(html).toContain('aria-label="SEMS"');
        expect(textOf(html)).toContain('Volunteer');
        expect(textOf(html)).toContain('Try again');
        expect(elementsOf(html, 'button')).toHaveLength(1);
    });
});

describe('SkeletonRows', () => {
    it('announces loading once and hides the placeholder rows', async () => {
        const { html } = await render(SkeletonRows, { rows: 3 });

        expect(elementWith(html, 'div', 'role', 'status')).toBeDefined();
        expect(textOf(html)).toBe('Loading');
        expect(html.match(/aria-hidden="true"/g)).toHaveLength(3);
        expect(html).toContain('motion-reduce:animate-none');
    });

    it('can drop the plates and set a label', async () => {
        const { html } = await render(SkeletonRows, {
            rows: 2,
            plates: false,
            label: 'Loading scores',
        });

        expect(textOf(html)).toBe('Loading scores');
        expect(html).not.toContain('size-11');
    });
});

describe('ConfirmDialog', () => {
    it('states the consequences and offers a primary and a cancel action', async () => {
        const { teleported } = await render(ConfirmDialog, {
            open: true,
            title: 'Submit this result?',
            confirmLabel: 'Submit result',
            consequences: [
                'Send the scores to COA for verification',
                'Lock your entry',
            ],
        });

        expect(teleported).toContain('Submit this result?');
        expect(teleported).toContain('This will:');
        expect(teleported).toContain('Lock your entry');
        expect(teleported).toContain('Submit result');
        expect(teleported).toContain('Cancel');
        expect(teleported).toContain('bg-app-accent');
    });

    it('uses the danger style for destructive actions', async () => {
        const { teleported } = await render(ConfirmDialog, {
            open: true,
            title: 'Discard entry?',
            confirmLabel: 'Discard',
            destructive: true,
        });

        expect(teleported).toContain('bg-danger');
        expect(teleported).not.toContain('This will:');
    });

    it('shows a busy confirm and locks cancel while sending', async () => {
        const { teleported } = await render(ConfirmDialog, {
            open: true,
            title: 'Send?',
            confirmLabel: 'Send',
            busy: true,
        });

        expect(teleported).toContain('aria-busy="true"');
        expect(teleported).toContain('disabled');
    });

    it('renders nothing while closed', async () => {
        const { teleported } = await render(ConfirmDialog, {
            open: false,
            title: 'Hidden',
            confirmLabel: 'OK',
        });

        expect(teleported).not.toContain('Hidden');
    });
});

describe('restyled kit', () => {
    it('makes the primary button follow the app accent with a tactile press', async () => {
        const { html } = await render(
            Button,
            { size: 'lg' },
            { default: () => 'Submit' },
        );

        expect(html).toContain('bg-app-accent');
        expect(html).toContain('text-app-accent-ink');
        expect(html).toContain('active:scale-[0.97]');
        expect(html).toContain('motion-reduce:active:scale-100');
        expect(html).toContain('min-h-14');
    });

    it('lets the shell show the wordmark with an app label', async () => {
        const { html } = await render(AppShell, {
            title: 'Today',
            brand: true,
            appLabel: 'Judge',
        });

        expect(html).toContain('aria-label="SEMS"');
        expect(textOf(html)).toContain('Judge');
        expect(elementsOf(html, 'h1')).toHaveLength(1);
    });

    it('keeps the raised card available', async () => {
        const { html } = await render(Card, { variant: 'raised' });

        expect(html).toContain('shadow-card');
    });

    it('puts an instruction under the empty state title', async () => {
        const { html } = await render(
            EmptyState,
            { title: 'No events yet' },
            { instruction: () => 'Pull down to refresh' },
        );

        expect(textOf(html)).toBe('No events yet Pull down to refresh');
    });
});

describe('InstallGuide', () => {
    it('walks Android and iPhone users through installing, with the iOS notification note', async () => {
        const { html } = await render(InstallGuide, { appName: 'SEMS Judge' });
        const text = textOf(html);

        expect(elementsOf(html, 'h2')).toHaveLength(2);
        expect(elementsOf(html, 'ol')).toHaveLength(2);
        expect(text).toContain('Android phone');
        expect(text).toContain('Install app');
        expect(text).toContain('Add to Home screen');
        expect(text).toContain('iPhone or iPad');
        expect(text).toContain('Add to Home Screen');
        expect(text).toContain('iOS 16.4 or later');
        expect(text).toContain('Open SEMS Judge from the new icon');
    });
});
