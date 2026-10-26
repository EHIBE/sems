import { readFileSync } from 'node:fs';
import { Lock } from 'lucide-vue-next';
import { describe, expect, it } from 'vite-plus/test';
import { h } from 'vue';
import {
    classesOf,
    elementWith,
    elementsOf,
    render,
    textOf,
} from '../../testing/render';
import { sourceFiles } from '../../testing/sources';
import Button from '../button/Button.vue';
import { buttonVariants } from '../button/button.variants';
import Alert from '../feedback/Alert.vue';
import Banner from '../feedback/Banner.vue';
import InstallPrompt from '../feedback/InstallPrompt.vue';
import FieldMessages from '../form/FieldMessages.vue';
import FormField from '../form/FormField.vue';
import Stepper from '../form/Stepper.vue';
import AppShell from '../layout/AppShell.vue';
import Card from '../layout/Card.vue';
import EmptyState from '../layout/EmptyState.vue';
import PageHeader from '../layout/PageHeader.vue';
import LaneRow from '../layout/LaneRow.vue';
import DepartmentChip from '../status/DepartmentChip.vue';
import ResultPath from '../status/ResultPath.vue';
import { resultPathSteps } from '../status/resultPath';
import { statusDefinitions } from '../status/status';
import SyncPill from '../status/SyncPill.vue';

describe('infield app band', () => {
    it('paints the header as the green infield band with light ink', async () => {
        const { html } = await render(AppShell, { title: 'Today' });
        const header = elementsOf(html, 'header')[0];

        expect(classesOf(header)).toContain('bg-infield');
        expect(classesOf(header)).toContain('text-infield-ink');
        expect(classesOf(header)).not.toContain('border-b-2');
    });

    it('keeps the brand and the sync pill inside 360 px by hiding the app label on narrow phones', async () => {
        const { html } = await render(
            AppShell,
            { title: 'Today', brand: true, appLabel: 'Volunteer' },
            {
                actions: () =>
                    h(SyncPill, {
                        state: 'queued',
                        label: '12 saved, offline',
                    }),
            },
        );
        const label = elementsOf(html, 'span').find((span) =>
            classesOf(span).includes('text-infield-muted'),
        );
        const actions = elementsOf(html, 'div').find((div) =>
            classesOf(div).includes('justify-end'),
        );

        expect(classesOf(label)).toContain('max-[25rem]:sr-only');
        expect(textOf(html)).toContain('Volunteer');
        expect(classesOf(actions)).toContain('min-w-0');
        expect(classesOf(actions)).not.toContain('shrink-0');
        expect(html).toContain('min-w-0 truncate');
    });
});

describe('one hairline rule weight, no side stripes', () => {
    it('marks an active lane row with a tint and a 1 px ring, never a side stripe', async () => {
        const accent = await render(
            LaneRow,
            { active: true },
            { default: () => 'Row' },
        );
        const danger = await render(
            LaneRow,
            { active: true, tone: 'danger' },
            { default: () => 'Row' },
        );
        const accentRow = elementWith(accent.html, 'div', 'data-active');
        const dangerRow = elementWith(danger.html, 'div', 'data-active');

        expect(classesOf(accentRow)).toEqual(
            expect.arrayContaining([
                'bg-app-accent-soft',
                'ring-1',
                'ring-inset',
            ]),
        );
        expect(dangerRow?.get('data-tone')).toBe('danger');
        expect(classesOf(dangerRow)).toEqual(
            expect.arrayContaining(['bg-danger-bg', 'ring-danger']),
        );
        expect(accent.html).not.toMatch(/border-l-\d/);
    });

    it('draws an alert as a tinted box with a 1 px edge', async () => {
        const { html } = await render(
            Alert,
            { tone: 'danger', title: 'Not sent' },
            { default: () => 'Try again' },
        );
        const box = elementWith(html, 'div', 'role');

        expect(classesOf(box)).toContain('border');
        expect(classesOf(box)).toContain('bg-danger-bg');
        expect(html).not.toMatch(/border-l-\d|border-2/);
    });

    it('has no side stripes or tracked capitals anywhere in the kit', () => {
        for (const file of sourceFiles()) {
            const source = readFileSync(file, 'utf8');

            expect(source, file).not.toMatch(/border-[lr]-(?:[2-9]|\[)/);
            expect(source, file).not.toMatch(/\buppercase\b/);
            expect(source, file).not.toMatch(/tracking-(?:wide|wider|widest)/);
        }
    });
});

describe('disabled buttons in sunlight', () => {
    it('gives a disabled primary button a solid surface instead of fading it', async () => {
        const { html } = await render(
            Button,
            { disabled: true },
            { default: () => 'Send result' },
        );

        expect(html).toContain('disabled:not-aria-busy:bg-sunken');
        expect(html).toContain('disabled:not-aria-busy:text-fg-muted');
        expect(html).not.toContain('opacity-60');
    });

    it('never fades any variant', () => {
        for (const variant of [
            'primary',
            'secondary',
            'outline',
            'ghost',
            'danger',
            'link',
        ] as const) {
            expect(buttonVariants({ variant })).not.toContain('opacity');
        }
    });
});

describe('InstallPrompt compact row', () => {
    it('fits on one lane with install and dismiss', async () => {
        const { html } = await render(InstallPrompt, {
            canInstall: true,
            compact: true,
        });
        const section = elementWith(html, 'section', 'aria-label', 'Install');

        expect(section?.get('data-compact')).toBe('true');
        expect(textOf(html)).toContain('Install SEMS on this phone');
        expect(elementsOf(html, 'button')).toHaveLength(2);
        expect(html).not.toContain('min-h-14');
    });

    it('renders nothing compact when the app cannot be installed', async () => {
        const { html } = await render(InstallPrompt, {
            canInstall: false,
            compact: true,
        });

        expect(elementsOf(html, 'section')).toHaveLength(0);
    });
});

describe('ResultPath', () => {
    it('numbers the three checkpoints and marks the one in progress', async () => {
        const { html } = await render(ResultPath, {
            complete: 1,
            active: true,
        });
        const steps = elementsOf(html, 'li');

        expect(elementsOf(html, 'ol')[0]?.get('aria-label')).toBe(
            'Result path',
        );
        expect(steps.map((step) => step.get('data-state'))).toEqual([
            'complete',
            'active',
            'upcoming',
        ]);
        expect(textOf(html)).toContain('Sent, done');
        expect(textOf(html)).toContain('Verified, in progress');
        expect(textOf(html)).toContain('Released, not yet');
        expect(html).toContain('bg-lead');
    });

    it('leaves the next checkpoint outlined when nothing is in progress', () => {
        expect(resultPathSteps(2, false).map((step) => step.state)).toEqual([
            'complete',
            'complete',
            'upcoming',
        ]);
        expect(resultPathSteps(0, true).map((step) => step.state)).toEqual([
            'active',
            'upcoming',
            'upcoming',
        ]);
        expect(resultPathSteps(9, true).map((step) => step.state)).toEqual([
            'complete',
            'complete',
            'complete',
        ]);
    });
});

describe('DepartmentChip as a bib plate', () => {
    it('sets the code on a bib plate with four pin holes', async () => {
        const { html } = await render(DepartmentChip, {
            code: 'BC',
            name: 'Red Lions',
        });
        const plate = elementWith(html, 'span', 'data-bib');

        expect(classesOf(plate)).toContain('bg-bib');
        expect(classesOf(plate)).toContain('text-bib-ink');
        expect(classesOf(plate)).toContain('tabular-nums');
        expect(
            elementsOf(html, 'span').filter((span) =>
                classesOf(span).includes('size-1'),
            ),
        ).toHaveLength(4);
        expect(textOf(html)).toBe('BC Red Lions');
    });
});

describe('kit polish for sunlight and guest judges', () => {
    it('names the stepper group by a visible label instead of a second aria-label', async () => {
        const { html } = await render(Stepper, {
            min: 0,
            max: 10,
            label: 'Stage presence',
            labelledby: 'criterion-3-label',
        });
        const group = elementWith(html, 'div', 'role', 'group');

        expect(group?.get('aria-labelledby')).toBe('criterion-3-label');
        expect(group?.has('aria-label')).toBe(false);
        expect(
            elementWith(html, 'input', 'role', 'spinbutton')?.has('aria-label'),
        ).toBe(false);
        expect(html).toContain('aria-label="Increase Stage presence"');
    });

    it('takes the FormField label id when inside a field', async () => {
        const { html } = await render(
            FormField,
            { label: 'Stage presence', id: 'presence' },
            {
                default: () =>
                    h(Stepper, { min: 0, max: 10, label: 'Stage presence' }),
            },
        );
        const group = elementWith(html, 'div', 'role', 'group');

        expect(group?.get('aria-labelledby')).toBe('presence-label');
        expect(group?.has('aria-label')).toBe(false);
    });

    it('keeps its own aria-label when no visible label exists', async () => {
        const { html } = await render(Stepper, {
            min: 0,
            max: 10,
            label: 'Stage presence',
        });

        expect(
            elementWith(html, 'div', 'role', 'group')?.get('aria-label'),
        ).toBe('Stage presence');
    });

    it('sets hints at 16 px in the normal foreground and keeps errors red', async () => {
        const { html } = await render(FieldMessages, {
            hint: 'Between 0 and 10',
            hintId: 'h',
            error: 'Too high',
            errorId: 'e',
        });

        expect(classesOf(elementWith(html, 'p', 'id', 'h'))).toEqual(
            expect.arrayContaining(['text-fg', 'text-base']),
        );
        expect(html).toContain('text-danger');
    });

    it('writes the compact install description at 16 px in the foreground', async () => {
        const { html } = await render(InstallPrompt, {
            canInstall: true,
            compact: true,
        });
        const description = elementsOf(html, 'p').find(
            (p) =>
                classesOf(p).includes('text-base') &&
                !classesOf(p).includes('font-bold'),
        );

        expect(classesOf(description)).toContain('text-fg');
        expect(html).not.toContain('text-sm');
    });

    it('gives the secondary button a visible border with no transparent override', () => {
        const secondary = buttonVariants({ variant: 'secondary' }).split(' ');

        expect(secondary).toContain('border-border');
        expect(secondary).not.toContain('border-transparent');
        expect(buttonVariants({ variant: 'ghost' })).toContain(
            'border-transparent',
        );
    });

    it('shows Locked in a neutral tone with the lock icon', () => {
        expect(statusDefinitions.locked.tone).toBe('neutral');
        expect(statusDefinitions.locked.icon).toBe(Lock);
    });
});

describe('kit round two', () => {
    it('keeps the app label on narrow screens when the header has no sync pill', async () => {
        const { html } = await render(AppShell, {
            title: 'Sign in',
            brand: true,
            appLabel: 'Judge',
        });
        const label = elementsOf(html, 'span').find((span) =>
            classesOf(span).includes('text-infield-muted'),
        );

        expect(classesOf(label)).not.toContain('max-[25rem]:sr-only');
    });

    it('lets a long header title wrap to two lines', async () => {
        const { html } = await render(AppShell, { title: 'A long title' });

        expect(classesOf(elementsOf(html, 'h1')[0])).toContain('line-clamp-2');
    });

    it('drops the top rule of a lane card, empty state or error that follows a page header', async () => {
        const card = await render(Card, { title: 'Status' });
        const empty = await render(EmptyState, { title: 'Nothing' });
        const header = await render(PageHeader, { title: 'Rounds' });

        expect(card.html).toContain('[[data-page-header]+&amp;]:border-t-0');
        expect(empty.html).toContain('[[data-page-header]+&amp;]:border-t-0');
        expect(header.html).toContain('data-page-header');
    });

    it('marks rehearsal with an amber hatch while keeping its text and icon', async () => {
        const { html } = await render(Banner, { kind: 'rehearsal' });

        expect(html).toContain('repeating-linear-gradient');
        expect(html).toContain('text-accent-soft-ink');
        expect(textOf(html)).toBe(
            'Rehearsal edition. Nothing here is official.',
        );
        expect(elementsOf(html, 'svg')).toHaveLength(1);
    });

    it('draws no empty swatch ring when a department has no colour yet', async () => {
        const { html } = await render(DepartmentChip, { code: 'BC' });

        expect(html).not.toContain('size-3.5');
    });

    it('offers a danger outline button', () => {
        const classes = buttonVariants({ variant: 'danger-outline' });

        expect(classes).toContain('border-danger');
        expect(classes).toContain('text-danger-ink');
        expect(classes).toContain('bg-transparent');
    });
});
