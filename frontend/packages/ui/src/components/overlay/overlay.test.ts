import { describe, expect, it } from 'vite-plus/test';
import { h } from 'vue';
import { elementWith, elementsOf, render } from '../../testing/render';
import Dialog from './Dialog.vue';
import Sheet from './Sheet.vue';

describe('Dialog', () => {
    it('renders nothing while closed', async () => {
        const { html, teleported } = await render(Dialog, {
            open: false,
            title: 'Reopen result',
        });

        expect(teleported).not.toContain('role="dialog"');
        expect(html).not.toContain('Reopen result');
    });

    it('is a labelled and described dialog when open', async () => {
        const { teleported } = await render(
            Dialog,
            {
                open: true,
                title: 'Unlock round',
                description: 'The judge can edit again.',
            },
            { default: () => 'Body text', footer: () => 'Footer actions' },
        );
        const dialog = elementWith(teleported, 'div', 'role', 'dialog');
        const title = teleported.match(
            /<h2 id="([^"]+)"[^>]*>[\s\S]*?Unlock round/,
        );
        const description = teleported.match(
            /<p id="([^"]+)"[^>]*>[\s\S]*?The judge can edit again\./,
        );

        expect(dialog).toBeDefined();
        expect(title?.[1]).toBeDefined();
        expect(description?.[1]).toBeDefined();
        expect(dialog?.get('aria-labelledby')).toBe(title?.[1]);
        expect(dialog?.get('aria-describedby')).toBe(description?.[1]);
        expect(teleported).toContain('Body text');
        expect(teleported).toContain('Footer actions');
    });

    it('does not point aria-describedby at a missing description', async () => {
        const { teleported } = await render(Dialog, {
            open: true,
            title: 'Confirm',
        });
        const dialog = elementWith(teleported, 'div', 'role', 'dialog');

        expect(dialog?.has('aria-describedby')).toBe(false);
        expect(dialog?.has('aria-labelledby')).toBe(true);
    });

    it('offers a named 44 px close button and can hide it', async () => {
        const shown = await render(Dialog, { open: true, title: 'T' });
        const named = await render(Dialog, {
            open: true,
            title: 'T',
            closeLabel: 'Isara',
        });
        const hidden = await render(Dialog, {
            open: true,
            title: 'T',
            hideClose: true,
        });

        expect(
            elementWith(shown.teleported, 'button', 'aria-label', 'Close'),
        ).toBeDefined();
        expect(shown.teleported).toContain('size-tap');
        expect(
            elementWith(named.teleported, 'button', 'aria-label', 'Isara'),
        ).toBeDefined();
        expect(elementsOf(hidden.teleported, 'button')).toHaveLength(0);
    });

    it('covers the page with a scrim and uses the dialog elevation', async () => {
        const { teleported } = await render(Dialog, { open: true, title: 'T' });

        expect(teleported).toContain('bg-scrim');
        expect(teleported).toContain('shadow-dialog');
        expect(teleported).toContain('bg-surface-raised');
    });

    it('centres on the screen by default', async () => {
        const { teleported } = await render(Dialog, { open: true, title: 'T' });

        expect(teleported).toContain('top-1/2');
        expect(teleported).toContain('max-w-md');
    });

    it.each([
        ['bottom', 'bottom-0'],
        ['top', 'top-0'],
        ['left', 'left-0'],
        ['right', 'right-0'],
    ])('places a %s panel at the edge', async (placement, edge) => {
        const { teleported } = await render(Dialog, {
            open: true,
            title: 'T',
            placement,
        });

        expect(teleported).toContain(edge);
        expect(teleported).not.toContain('top-1/2');
    });

    it('renders its trigger in place and keeps the content out of it', async () => {
        const { html, teleported } = await render(
            Dialog,
            { title: 'T' },
            {
                trigger: () => h('button', { type: 'button' }, 'Open'),
                default: () => 'Body',
            },
        );
        const trigger = elementWith(html, 'button', 'aria-haspopup');

        expect(html).toContain('Open');
        expect(trigger?.get('aria-haspopup')).toBe('dialog');
        expect(trigger?.get('aria-expanded')).toBe('false');
        expect(teleported).not.toContain('Body');
    });

    it('escapes a hostile title', async () => {
        const { teleported } = await render(Dialog, {
            open: true,
            title: '<img src=x onerror=alert(1)>',
        });

        expect(teleported).not.toContain('<img');
        expect(teleported).toContain('&lt;img');
    });

    it('lets the caller extend the panel classes', async () => {
        const { teleported } = await render(Dialog, {
            open: true,
            title: 'T',
            class: 'max-w-lg',
        });

        expect(teleported).toContain('max-w-lg');
        expect(teleported).not.toContain('max-w-md');
    });
});

describe('Sheet', () => {
    it('opens from the bottom by default with the dialog semantics', async () => {
        const { teleported } = await render(
            Sheet,
            { open: true, title: 'Filters' },
            { default: () => 'Sheet body' },
        );

        expect(elementWith(teleported, 'div', 'role', 'dialog')).toBeDefined();
        expect(teleported).toContain('bottom-0');
        expect(teleported).toContain('rounded-t-card');
        expect(teleported).toContain('safe-area-inset-bottom');
        expect(teleported).toContain('Sheet body');
    });

    it.each([
        ['left', 'left-0'],
        ['right', 'right-0'],
        ['top', 'top-0'],
    ])('slides in from the %s', async (side, edge) => {
        const { teleported } = await render(Sheet, {
            open: true,
            title: 'T',
            side,
        });

        expect(teleported).toContain(edge);
    });

    it('forwards the trigger, footer, description and close label', async () => {
        const closed = await render(
            Sheet,
            { title: 'T' },
            { trigger: () => h('button', { type: 'button' }, 'Menu') },
        );
        const open = await render(
            Sheet,
            {
                open: true,
                title: 'T',
                description: 'Pick one',
                closeLabel: 'Close menu',
            },
            { footer: () => 'Done' },
        );

        expect(closed.html).toContain('Menu');
        expect(open.teleported).toContain('Pick one');
        expect(open.teleported).toContain('Done');
        expect(
            elementWith(open.teleported, 'button', 'aria-label', 'Close menu'),
        ).toBeDefined();
    });
});
