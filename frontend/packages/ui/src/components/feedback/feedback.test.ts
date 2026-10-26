import { Plus } from 'lucide-vue-next';
import { describe, expect, it } from 'vite-plus/test';
import { h } from 'vue';
import { createToastStore } from '../../logic/toast';
import {
    classesOf,
    elementWith,
    elementsOf,
    render,
    textOf,
} from '../../testing/render';
import Alert from './Alert.vue';
import Banner from './Banner.vue';
import Skeleton from './Skeleton.vue';
import Spinner from './Spinner.vue';
import ToastRegion from './ToastRegion.vue';
import { bannerPresets } from './banner';
import type { BannerKind } from './banner';

describe('Alert', () => {
    it.each([
        ['danger', 'alert'],
        ['warning', 'alert'],
        ['info', 'status'],
        ['success', 'status'],
    ])('uses role %s -> %s', async (tone, role) => {
        const { html } = await render(
            Alert,
            { tone },
            { default: () => 'Message' },
        );

        expect(elementWith(html, 'div', 'role')?.get('role')).toBe(role);
        expect(elementWith(html, 'div', 'role')?.get('data-tone')).toBe(tone);
        expect(elementsOf(html, 'svg')[0]?.get('aria-hidden')).toBe('true');
        expect(html).toContain(`bg-${tone}-bg`);
    });

    it('shows a title, a body and actions', async () => {
        const { html } = await render(
            Alert,
            { tone: 'danger', title: 'Could not send' },
            {
                default: () => 'Check your connection',
                action: () => h('button', 'Retry'),
            },
        );

        expect(textOf(html)).toBe('Could not send Check your connection Retry');
        expect(html).toContain('font-bold');
    });

    it('defaults to an informational status', async () => {
        const { html } = await render(Alert, {}, { default: () => 'FYI' });

        expect(elementWith(html, 'div', 'role')?.get('role')).toBe('status');
    });
});

describe('Banner', () => {
    const kinds = Object.keys(bannerPresets) as BannerKind[];

    it.each(kinds)(
        'shows the %s preset with an icon and its message',
        async (kind) => {
            const { html } = await render(Banner, { kind });

            expect(elementWith(html, 'div', 'role')?.get('role')).toBe(
                'status',
            );
            expect(elementWith(html, 'div', 'role')?.get('data-kind')).toBe(
                kind,
            );
            expect(textOf(html)).toBe(bannerPresets[kind].message);
            expect(elementsOf(html, 'svg')[0]?.get('aria-hidden')).toBe('true');
            expect(html).toContain(`bg-${bannerPresets[kind].tone}-bg`);
        },
    );

    it('covers offline, update, rehearsal and maintenance', () => {
        expect(kinds.sort()).toEqual([
            'maintenance',
            'offline',
            'rehearsal',
            'update',
        ]);
    });

    it('takes a custom message, tone and icon for app-specific banners', async () => {
        const { html } = await render(
            Banner,
            { tone: 'warning', icon: Plus },
            { default: () => '3 items waiting to send' },
        );

        expect(textOf(html)).toBe('3 items waiting to send');
        expect(html).toContain('bg-warning-bg');
        expect(html).toContain('lucide-plus');
    });

    it('can replace the preset message with a prop', async () => {
        const { html } = await render(Banner, {
            kind: 'maintenance',
            message: 'Back at 14:00',
        });

        expect(textOf(html)).toBe('Back at 14:00');
    });

    it('renders an action such as Update next to the message', async () => {
        const { html } = await render(
            Banner,
            { kind: 'update' },
            { action: () => h('button', 'Update') },
        );

        expect(html).toContain('<button>Update</button>');
    });

    it('lines its content up with the shell column', async () => {
        const { html } = await render(Banner, { kind: 'rehearsal' });
        const column = elementsOf(html, 'div')[1];

        expect(classesOf(column)).toContain('max-w-3xl');
        expect(classesOf(column)).toContain('mx-auto');
        expect(classesOf(column)).toContain('px-4');
        expect(classesOf(column)).toContain('md:px-6');
    });

    it('stays a 44 px tall strip', async () => {
        const { html } = await render(Banner, { kind: 'offline' });

        expect(classesOf(elementWith(html, 'div', 'role'))).toContain(
            'min-h-tap',
        );
    });
});

describe('Skeleton', () => {
    it('is hidden from assistive technology and respects reduced motion', async () => {
        const { html } = await render(Skeleton);
        const skeleton = elementsOf(html, 'div')[0];

        expect(skeleton?.get('aria-hidden')).toBe('true');
        expect(classesOf(skeleton)).toContain('motion-reduce:animate-none');
    });

    it('renders several lines with a shorter last line', async () => {
        const { html } = await render(Skeleton, { lines: 3 });

        expect(elementsOf(html, 'div')).toHaveLength(4);
        expect(html.match(/w-2\/3/g)).toHaveLength(1);
    });

    it('accepts sizing classes', async () => {
        const { html } = await render(Skeleton, { class: 'h-10 w-24' });

        expect(html).toContain('h-10');
        expect(html).not.toContain('h-4');
    });
});

describe('Spinner', () => {
    it('is a labelled status by default', async () => {
        const { html } = await render(Spinner);
        const wrapper = elementWith(html, 'span', 'role', 'status');

        expect(wrapper).toBeDefined();
        expect(html).toContain('<span class="sr-only">Loading</span>');
        expect(html).toContain('animate-spin');
        expect(html).toContain('motion-reduce:animate-none');
    });

    it('accepts a custom label and size', async () => {
        const { html } = await render(Spinner, {
            label: 'Sending result',
            size: 'lg',
        });

        expect(html).toContain('Sending result');
        expect(html).toContain('size-8');
    });

    it('can be purely decorative inside another control', async () => {
        const { html } = await render(Spinner, { decorative: true });

        expect(html).not.toContain('role=');
        expect(html).not.toContain('sr-only');
        expect(elementsOf(html, 'span')[0]?.get('aria-hidden')).toBe('true');
    });
});

describe('ToastRegion', () => {
    it('renders a labelled live region even when empty so later toasts are announced', async () => {
        const store = createToastStore();
        const { html } = await render(ToastRegion, { store });
        const list = elementsOf(html, 'ol')[0];

        expect(
            elementWith(html, 'section', 'aria-label')?.get('aria-label'),
        ).toBe('Notifications');
        expect(list?.get('aria-live')).toBe('polite');
        expect(elementsOf(html, 'li')).toHaveLength(0);
    });

    it('shows each toast with its tone, text and a named dismiss button', async () => {
        const store = createToastStore();

        store.push({
            tone: 'success',
            title: 'Result sent',
            description: 'Basketball final',
        });
        store.push({ tone: 'danger', title: 'Could not send' });

        const { html } = await render(ToastRegion, {
            store,
            dismissLabel: 'Close message',
        });
        const items = elementsOf(html, 'li');

        expect(items.map((item) => item.get('role'))).toEqual([
            'status',
            'alert',
        ]);
        expect(items.map((item) => item.get('data-tone'))).toEqual([
            'success',
            'danger',
        ]);
        expect(textOf(html)).toContain('Result sent Basketball final');
        expect(textOf(html)).toContain('Could not send');
        expect(
            elementsOf(html, 'button').filter(
                (b) => b.get('aria-label') === 'Close message',
            ),
        ).toHaveLength(2);
    });

    it('escapes toast text from the server', async () => {
        const store = createToastStore();

        store.push({
            title: '<img src=x onerror=alert(1)>',
            description: '<script>x</script>',
        });

        const { html } = await render(ToastRegion, { store });

        expect(html).not.toContain('<img');
        expect(html).not.toContain('<script>');
    });

    it('never blocks taps on the content behind the empty region', async () => {
        const { html } = await render(ToastRegion, {
            store: createToastStore(),
        });

        expect(classesOf(elementWith(html, 'section', 'aria-label'))).toContain(
            'pointer-events-none',
        );
    });
});
