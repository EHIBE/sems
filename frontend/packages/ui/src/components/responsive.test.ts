import { describe, expect, it } from 'vite-plus/test';
import { render } from '../testing/render';
import Banner from './feedback/Banner.vue';
import ToastRegion from './feedback/ToastRegion.vue';
import Button from './button/Button.vue';
import { buttonVariants } from './button/button.variants';
import AppShell from './layout/AppShell.vue';
import BottomNavItem from './layout/BottomNavItem.vue';
import { laneRowClasses } from './layout/lane';
import Dialog from './overlay/Dialog.vue';
import { overlayContentVariants } from './overlay/overlay.variants';
import SyncPill from './status/SyncPill.vue';

describe('responsive class contracts', () => {
    it('lets a long button label wrap and never grow past its container', async () => {
        const { html } = await render(
            Button,
            { size: 'lg', block: true },
            { default: () => 'Review and lock' },
        );

        expect(html).toContain('max-w-full');
        expect(html).toContain('break-words');
        expect(html).toContain('min-h-14');
        expect(html).toContain('touch-manipulation');
        expect(html).not.toContain('whitespace-nowrap');
        expect(buttonVariants({ size: 'md' })).toContain('min-h-tap');
    });

    it('keeps lane rows shrinkable', () => {
        expect(laneRowClasses).toContain('min-w-0');
        expect(laneRowClasses).toContain('break-words');
    });

    it('wraps banner text and its action', async () => {
        const { html } = await render(
            Banner,
            { message: 'A very long message' },
            { action: () => 'Retry' },
        );

        expect(html).toContain('flex-wrap');
        expect(html).toContain('break-words');
        expect(html).not.toContain('shrink-0 items-center');
    });

    it('applies safe-area insets, gutters and a nav-aware toast offset in the shell', async () => {
        const { html } = await render(
            AppShell,
            { title: 'Rounds' },
            { nav: () => 'Nav' },
        );

        expect(html).toContain('min-h-dvh');
        expect(html).not.toContain('h-screen');
        expect(html).toContain('env(safe-area-inset-bottom)');
        expect(html).toContain('env(safe-area-inset-left)');
        expect(html).toContain('md:px-6');
        expect(html).toContain('max-w-3xl');
        expect(html).toContain('pb-[calc(5rem+env(safe-area-inset-bottom))]');
        expect(html).toContain('pb-20');
    });

    it('keeps the toast region inside the viewport', async () => {
        const { html } = await render(ToastRegion);

        expect(html).toContain('env(safe-area-inset-bottom)');
        expect(html).toContain('w-full');
    });

    it('scrolls overlays inside the viewport', () => {
        const centre = overlayContentVariants({ placement: 'center' });
        const bottom = overlayContentVariants({ placement: 'bottom' });

        expect(centre).toContain('overflow-y-auto');
        expect(centre).toContain('max-h-[85dvh]');
        expect(centre).toContain('max-height:30rem');
        expect(bottom).toContain('max-h-[90dvh]');
        expect(bottom).toContain('env(safe-area-inset-bottom)');
    });

    it('stacks dialog footer buttons full width on phones', async () => {
        const { teleported } = await render(
            Dialog,
            { open: true, title: 'Sure?' },
            { footer: () => 'Buttons' },
        );

        expect(teleported).toContain('flex-col-reverse');
        expect(teleported).toContain('[&amp;&gt;*]:w-full');
        expect(teleported).toContain('sm:flex-row');
    });

    it('keeps bottom nav labels and the sync pill on one line', async () => {
        const nav = await render(BottomNavItem, {
            label: 'Account',
            icon: 'span',
        });
        const pill = await render(SyncPill, { state: 'synced' });

        expect(nav.html).toContain('truncate');
        expect(nav.html).toContain('min-w-tap');
        expect(pill.html).toContain('whitespace-nowrap');
    });
});
