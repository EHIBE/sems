import { describe, expect, it } from 'vite-plus/test';
import { tones } from '../../lib/tone';
import {
    classesOf,
    elementWith,
    elementsOf,
    render,
    textOf,
} from '../../testing/render';
import Badge from './Badge.vue';
import DepartmentChip from './DepartmentChip.vue';
import StatusBadge from './StatusBadge.vue';
import SyncIndicator from './SyncIndicator.vue';
import { resultStatuses, statusDefinitions, statusLabel } from './status';
import { syncDefinitions, syncLabel } from './sync';
import type { SyncState } from './sync';

describe('status registry', () => {
    it('covers the volunteer-facing statuses of docs/11 with their exact labels', () => {
        expect(
            [
                'draft',
                'queued',
                'sent',
                'under_review',
                'approved',
                'corrected',
                'rejected',
                'needs_fix',
                'failed_retrying',
            ].map((status) =>
                statusLabel(status as (typeof resultStatuses)[number]),
            ),
        ).toEqual([
            'Draft',
            'Queued',
            'Sent',
            'Under review',
            'Approved',
            'Corrected',
            'Rejected',
            'Needs fix',
            'Failed (retrying)',
        ]);
    });

    it('defines a label, a tone and an icon for every status', () => {
        for (const status of resultStatuses) {
            const definition = statusDefinitions[status];

            expect(definition.label.length).toBeGreaterThan(0);
            expect(tones).toContain(definition.tone);
            expect(definition.icon).toBeDefined();
        }

        expect(Object.keys(statusDefinitions).sort()).toEqual(
            [...resultStatuses].sort(),
        );
    });

    it('never gives two statuses the same label or the same icon', () => {
        const labels = resultStatuses.map(
            (status) => statusDefinitions[status].label,
        );
        const icons = resultStatuses.map(
            (status) => statusDefinitions[status].icon,
        );

        expect(new Set(labels).size).toBe(labels.length);
        expect(new Set(icons).size).toBe(icons.length);
    });
});

describe('StatusBadge', () => {
    it.each(resultStatuses)(
        'shows text and a hidden icon for %s (UX-03)',
        async (status) => {
            const { html } = await render(StatusBadge, { status });
            const definition = statusDefinitions[status];

            expect(textOf(html)).toBe(definition.label);
            expect(elementsOf(html, 'svg')[0]?.get('aria-hidden')).toBe('true');
            expect(
                elementWith(html, 'span', 'data-status')?.get('data-status'),
            ).toBe(status);
            expect(html).toContain(`bg-${definition.tone}-bg`);
        },
    );

    it('keeps the status readable without its colour', async () => {
        const { html } = await render(StatusBadge, { status: 'needs_fix' });

        expect(textOf(html)).toBe('Needs fix');
        expect(html).toContain('border-current/40');
    });

    it('supports sizes and extra classes', async () => {
        const { html } = await render(StatusBadge, {
            status: 'approved',
            size: 'lg',
            class: 'shrink-0',
        });
        const classes = classesOf(elementWith(html, 'span', 'data-status'));

        expect(classes).toContain('text-base');
        expect(classes).toContain('shrink-0');
    });
});

describe('Badge', () => {
    it.each(tones)('uses the %s token pair', async (tone) => {
        const { html } = await render(
            Badge,
            { tone },
            { default: () => 'Label' },
        );

        expect(html).toContain(
            `text-${tone === 'accent' ? 'accent-soft' : tone}-ink`,
        );
        expect(textOf(html)).toBe('Label');
    });

    it('defaults to a neutral medium badge without an icon', async () => {
        const { html } = await render(Badge, {}, { default: () => 'New' });

        expect(html).toContain('bg-neutral-bg');
        expect(html).toContain('text-sm');
        expect(html).not.toContain('<svg');
    });
});

describe('DepartmentChip', () => {
    it('shows the short code and team name in the page foreground colour', async () => {
        const { html } = await render(DepartmentChip, {
            code: 'CEAT',
            name: 'Orange Foxes',
            colour: '#F26B0F',
        });

        expect(textOf(html)).toBe('CEAT Orange Foxes');
        expect(html).toContain('text-fg');
        expect(html).toContain('style="background-color:#f26b0f;"');
    });

    it('always outlines the swatch so white and yellow teams stay visible', async () => {
        const { html } = await render(DepartmentChip, {
            code: 'CHS',
            colour: '#FFFFFF',
        });
        const swatch = elementWith(html, 'span', 'style');

        expect(classesOf(swatch)).toContain('border-2');
        expect(classesOf(swatch)).toContain('border-border');
        expect(swatch?.get('aria-hidden')).toBe('true');
    });

    it('never applies a colour that is not a plain hex value', async () => {
        const { html } = await render(DepartmentChip, {
            code: 'XX',
            colour: 'red; background-image: url(https://evil.example/x)',
        });

        expect(html).not.toContain('style=');
        expect(html).not.toContain('evil.example');
        expect(html).toContain('bg-neutral-bg');
    });

    it('works without a name or a colour', async () => {
        const { html } = await render(DepartmentChip, { code: 'SHS' });

        expect(textOf(html)).toBe('SHS');
        expect(html).not.toContain('style=');
    });

    it('escapes a hostile name', async () => {
        const { html } = await render(DepartmentChip, {
            code: 'BC',
            name: '<script>alert(1)</script>',
        });

        expect(html).not.toContain('<script>');
    });
});

describe('SyncIndicator', () => {
    const states = Object.keys(syncDefinitions) as SyncState[];

    it.each(states)(
        'is a status region with text and an icon for %s',
        async (state) => {
            const { html } = await render(SyncIndicator, { state });

            expect(
                elementWith(html, 'span', 'role', 'status')?.get('data-state'),
            ).toBe(state);
            expect(textOf(html)).toBe(syncDefinitions[state].label);
            expect(elementsOf(html, 'svg')[0]?.get('aria-hidden')).toBe('true');
        },
    );

    it('shows how many items wait to send', async () => {
        const { html } = await render(SyncIndicator, {
            state: 'pending',
            pending: 3,
        });

        expect(textOf(html)).toBe('Waiting to send (3)');
        expect(syncLabel('pending', 0)).toBe('Waiting to send');
        expect(syncLabel('synced', 5)).toBe('All sent');
    });
});
