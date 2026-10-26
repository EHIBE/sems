import { readFileSync } from 'node:fs';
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
import InstallPrompt from '../feedback/InstallPrompt.vue';
import AppShell from '../layout/AppShell.vue';
import LaneRow from '../layout/LaneRow.vue';
import DepartmentChip from '../status/DepartmentChip.vue';
import ResultPath from '../status/ResultPath.vue';
import { resultPathSteps } from '../status/resultPath';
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
