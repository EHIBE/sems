import { Send } from 'lucide-vue-next';
import { describe, expect, it } from 'vite-plus/test';
import { h } from 'vue';
import {
    classesOf,
    elementWith,
    elementsOf,
    render,
    textOf,
} from '../../testing/render';
import AppShell from './AppShell.vue';
import BottomNavItem from './BottomNavItem.vue';
import Card from './Card.vue';
import EmptyState from './EmptyState.vue';
import List from './List.vue';
import ListItem from './ListItem.vue';

describe('AppShell', () => {
    it('provides the page landmarks and the single h1', async () => {
        const { html } = await render(
            AppShell,
            { title: 'Today', subtitle: 'Intramurals 2026' },
            { default: () => 'Event list' },
        );

        expect(elementsOf(html, 'header')).toHaveLength(1);
        expect(elementsOf(html, 'main')).toHaveLength(1);
        expect(elementsOf(html, 'h1')).toHaveLength(1);
        expect(html).toContain('>Today</h1>');
        expect(html).toContain('Intramurals 2026');
        expect(html).toContain('Event list');
    });

    it('lets keyboard users skip to the content', async () => {
        const { html } = await render(AppShell, { title: 'Today' });
        const link = elementWith(html, 'a', 'href', '#main-content');
        const main = elementWith(html, 'main', 'id', 'main-content');

        expect(link).toBeDefined();
        expect(main?.get('tabindex')).toBe('-1');
        expect(html).toContain('Skip to content');
        expect(classesOf(link)).toContain('sr-only');
        expect(classesOf(link)).toContain('focus:not-sr-only');
    });

    it('only renders the bottom navigation when it has items', async () => {
        const plain = await render(AppShell, { title: 'Today' });
        const withNav = await render(
            AppShell,
            { title: 'Today', navLabel: 'Sections' },
            { nav: () => 'items' },
        );

        expect(elementsOf(plain.html, 'nav')).toHaveLength(0);
        expect(elementsOf(withNav.html, 'nav')[0]?.get('aria-label')).toBe(
            'Sections',
        );
        expect(classesOf(elementsOf(withNav.html, 'nav')[0])).toContain(
            'sticky',
        );
        expect(withNav.html).toContain('safe-area-inset-bottom');
    });

    it('keeps the top bar and banners pinned together', async () => {
        const { html } = await render(
            AppShell,
            { title: 'Today' },
            {
                banners: () => h('p', 'Outbox: 3'),
                actions: () => h('button', 'Menu'),
                leading: () => h('a', 'Back'),
            },
        );
        const sticky = html.indexOf('sticky top-0');

        expect(sticky).toBeGreaterThan(-1);
        expect(html.indexOf('Outbox: 3')).toBeGreaterThan(
            html.indexOf('</header>'),
        );
        expect(html.indexOf('Outbox: 3')).toBeGreaterThan(sticky);
        expect(html).toContain('Menu');
        expect(html).toContain('Back');
    });

    it('includes the toast region unless turned off', async () => {
        const on = await render(AppShell, { title: 'Today' });
        const off = await render(AppShell, { title: 'Today', toasts: false });

        expect(
            elementWith(on.html, 'section', 'aria-label', 'Notifications'),
        ).toBeDefined();
        expect(
            elementWith(off.html, 'section', 'aria-label', 'Notifications'),
        ).toBeUndefined();
    });

    it('lifts the toasts above the bottom navigation', async () => {
        const { html } = await render(
            AppShell,
            { title: 'Today' },
            { nav: () => 'x' },
        );

        expect(
            classesOf(
                elementWith(html, 'section', 'aria-label', 'Notifications'),
            ),
        ).toContain('pb-20');
    });

    it('respects the notch and the 360 px gutter', async () => {
        const { html } = await render(AppShell, { title: 'Today' });

        expect(html).toContain('safe-area-inset-top');
        expect(classesOf(elementWith(html, 'main', 'id'))).toContain('px-4');
        expect(classesOf(elementWith(html, 'main', 'id'))).toContain(
            'max-w-3xl',
        );
    });

    it('turns the bottom navigation into a left rail from 768 px and fills the width from 1024 px', async () => {
        const { html } = await render(
            AppShell,
            { title: 'Today', navLabel: 'Main' },
            { nav: () => 'x' },
        );
        const navs = elementsOf(html, 'nav');
        const main = classesOf(elementWith(html, 'main', 'id'));

        expect(navs).toHaveLength(1);
        expect(navs[0]?.get('aria-label')).toBe('Main');
        expect(classesOf(navs[0])).toContain('sticky');
        expect(classesOf(navs[0])).toContain('bottom-0');
        expect(classesOf(navs[0])).toContain('md:static');
        expect(classesOf(navs[0])).toContain('md:col-start-2');
        expect(classesOf(navs[0])).toContain('md:border-r');
        expect(main).toContain('max-w-3xl');
        expect(main).toContain('md:col-start-3');
        expect(main).toContain('lg:px-10');
        expect(html).not.toContain('lg:max-w-6xl');
        expect(html).toContain(
            'md:grid-cols-[minmax(0,1fr)_15rem_minmax(0,57rem)_minmax(0,1fr)]',
        );
        expect(html).toContain('lg:grid-cols-[0_15rem_minmax(0,1fr)_0]');
        expect(html).toContain('lg:max-w-none');
        expect(
            classesOf(
                elementWith(html, 'section', 'aria-label', 'Notifications'),
            ),
        ).toContain('md:pb-4');
    });

    it('widens a page without navigation to 72rem and never adds a rail', async () => {
        const { html } = await render(AppShell, { title: 'Sign in' });
        const main = classesOf(elementWith(html, 'main', 'id'));

        expect(elementsOf(html, 'nav')).toHaveLength(0);
        expect(html).not.toContain('md:grid');
        expect(main).toContain('max-w-3xl');
        expect(main).toContain('lg:max-w-6xl');
        expect(main).toContain('lg:px-10');
    });

    it('wraps a long title to two lines instead of overflowing', async () => {
        const { html } = await render(AppShell, {
            title: 'A very long event title '.repeat(5),
        });

        expect(classesOf(elementsOf(html, 'h1')[0])).toContain('line-clamp-2');
    });
});

describe('BottomNavItem', () => {
    it('is a 44 px link with an icon, a text label and no current page by default', async () => {
        const { html } = await render(BottomNavItem, {
            label: 'Outbox',
            icon: Send,
            href: '/outbox',
        });
        const link = elementsOf(html, 'a')[0];

        expect(link?.get('href')).toBe('/outbox');
        expect(link?.has('aria-current')).toBe(false);
        expect(textOf(html)).toBe('Outbox');
        expect(elementsOf(html, 'svg')[0]?.get('aria-hidden')).toBe('true');
        expect(classesOf(link)).toContain('min-w-tap');
        expect(classesOf(link)).toContain('min-h-16');
    });

    it('marks the current page with aria-current and a top bar, not colour alone', async () => {
        const { html } = await render(BottomNavItem, {
            label: 'Today',
            icon: Send,
            active: true,
            href: '/',
        });
        const link = elementsOf(html, 'a')[0];

        expect(link?.get('aria-current')).toBe('page');
        expect(classesOf(link)).toContain('border-app-accent');
        expect(classesOf(link)).toContain('font-bold');
    });

    it('shows a count badge such as the outbox size', async () => {
        const { html } = await render(BottomNavItem, {
            label: 'Outbox',
            icon: Send,
            badge: 3,
            href: '/outbox',
        });

        expect(textOf(html)).toBe('3 Outbox');
        expect(html).toContain('bg-accent');
    });

    it('becomes a full-width rail row with an accent outline, an end badge and an untruncated label from 1024 px', async () => {
        const { html } = await render(BottomNavItem, {
            label: 'Unsent scores',
            icon: Send,
            active: true,
            badge: 2,
            href: '/queue',
        });
        const link = classesOf(elementsOf(html, 'a')[0]);

        expect(link).toContain('flex-col');
        expect(link).toContain('border-t-4');
        expect(link).toContain('md:flex-row');
        expect(link).toContain('md:border');
        expect(link).toContain('md:min-h-12');
        expect(html).toContain('md:ml-auto');
        expect(html).toContain('md:whitespace-normal');
        expect(elementsOf(html, 'a')[0]?.get('aria-current')).toBe('page');
    });

    it('can render a different element or component', async () => {
        const { html } = await render(BottomNavItem, {
            label: 'Menu',
            icon: Send,
            as: 'button',
        });

        expect(elementsOf(html, 'button')).toHaveLength(1);
    });
});

describe('Card', () => {
    it('renders a titled section with a description, body and footer', async () => {
        const { html } = await render(
            Card,
            {
                as: 'section',
                title: 'Basketball',
                description: 'Final ranking',
                titleLevel: 2,
                variant: 'raised',
            },
            {
                default: () => 'Body',
                footer: () => 'Footer',
                actions: () => h('button', 'Edit'),
            },
        );

        expect(elementsOf(html, 'section')).toHaveLength(1);
        expect(elementsOf(html, 'h2')).toHaveLength(1);
        expect(html).toContain('Final ranking');
        expect(html).toContain('Body');
        expect(html).toContain('Footer');
        expect(html).toContain('<button>Edit</button>');
        expect(html).toContain('shadow-card');
        expect(html).toContain('rounded-card');
    });

    it('defaults to the lane look without a shadow or rounded box', async () => {
        const { html } = await render(Card, { title: 'Status' });

        expect(classesOf(elementsOf(html, 'div')[0])).toContain('border-y');
        expect(html).not.toContain('border-y-2');
        expect(html).toContain('border-lane');
        expect(html).not.toContain('shadow-card');
        expect(html).not.toContain('rounded-card');
    });

    it('defaults to an h3 inside a div and omits empty regions', async () => {
        const { html } = await render(Card, { title: 'Status' });

        expect(elementsOf(html, 'div')).not.toHaveLength(0);
        expect(elementsOf(html, 'h3')).toHaveLength(1);
        expect(html).not.toContain('pt-3');
    });

    it('can drop its padding for edge-to-edge content', async () => {
        const { html } = await render(
            Card,
            { padded: false },
            { default: () => 'Table' },
        );

        expect(html).not.toMatch(/class="[^"]*\sp-4\b/);
    });

    it('escapes a hostile title', async () => {
        const { html } = await render(Card, {
            title: '<b onmouseover=alert(1)>x</b>',
        });

        expect(html).not.toContain('<b ');
    });
});

describe('List and ListItem', () => {
    it('is a list with an accessible name', async () => {
        const { html } = await render(
            List,
            { label: 'Today events' },
            {
                default: () => [
                    h(ListItem, null, () => 'A'),
                    h(ListItem, null, () => 'B'),
                ],
            },
        );
        const list = elementsOf(html, 'ul')[0];

        expect(list?.get('role')).toBe('list');
        expect(list?.get('aria-label')).toBe('Today events');
        expect(elementsOf(html, 'li')).toHaveLength(2);
    });

    it('supports an ordered list', async () => {
        const { html } = await render(
            List,
            { as: 'ol' },
            { default: () => h(ListItem, null, () => 'A') },
        );

        expect(elementsOf(html, 'ol')).toHaveLength(1);
    });

    it('makes a static row at least 44 px tall without a hover state', async () => {
        const { html } = await render(ListItem, {}, { default: () => 'Row' });
        const row = elementsOf(html, 'div')[0];

        expect(classesOf(row)).toContain('min-h-tap');
        expect(classesOf(row)).not.toContain('cursor-pointer');
    });

    it('makes a button row interactive and keeps native attributes on the control', async () => {
        const { html } = await render(
            ListItem,
            { as: 'button', type: 'button', 'aria-label': 'Open Basketball' },
            { default: () => 'Basketball' },
        );
        const li = elementsOf(html, 'li')[0];
        const button = elementsOf(html, 'button')[0];

        expect(li?.has('aria-label')).toBe(false);
        expect(button?.get('aria-label')).toBe('Open Basketball');
        expect(button?.get('type')).toBe('button');
        expect(classesOf(button)).toContain('cursor-pointer');
        expect(classesOf(button)).toContain('min-h-tap');
    });

    it('wraps a link child when asChild is set', async () => {
        const { html } = await render(
            ListItem,
            { asChild: true },
            { default: () => h('a', { href: '/events/1' }, 'Basketball') },
        );

        expect(elementWith(html, 'a', 'href', '/events/1')).toBeDefined();
        expect(classesOf(elementsOf(html, 'a')[0])).toContain(
            'hover:bg-sunken',
        );
    });
});

describe('EmptyState', () => {
    it('explains the empty list and offers actions', async () => {
        const { html } = await render(
            EmptyState,
            {
                title: 'No events today',
                description: 'Check Upcoming for later events.',
            },
            { default: () => h('button', 'Show upcoming') },
        );

        expect(textOf(html)).toBe(
            'No events today Check Upcoming for later events. Show upcoming',
        );
        expect(elementsOf(html, 'svg')[0]?.get('aria-hidden')).toBe('true');
    });

    it('takes a custom icon', async () => {
        const { html } = await render(EmptyState, {
            title: 'Empty',
            icon: Send,
        });

        expect(html).toContain('lucide-send');
        expect(html).not.toContain('lucide-inbox');
    });
});
