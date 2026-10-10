import { describe, expect, it } from 'vite-plus/test';
import { h } from 'vue';
import {
    classesOf,
    elementWith,
    elementsOf,
    render,
} from '../../testing/render';
import Tabs from './Tabs.vue';
import TabsContent from './TabsContent.vue';
import TabsList from './TabsList.vue';
import TabsTrigger from './TabsTrigger.vue';

async function renderTabs(
    value: string | undefined,
    extra: Record<string, unknown> = {},
) {
    return render(
        Tabs,
        { modelValue: value, ...extra },
        {
            default: () => [
                h(TabsList, { label: 'Event days' }, () => [
                    h(TabsTrigger, { value: 'today' }, () => 'Today'),
                    h(TabsTrigger, { value: 'upcoming' }, () => 'Upcoming'),
                    h(
                        TabsTrigger,
                        { value: 'finished', disabled: true },
                        () => 'Finished',
                    ),
                ]),
                h(TabsContent, { value: 'today' }, () => 'Today list'),
                h(TabsContent, { value: 'upcoming' }, () => 'Upcoming list'),
            ],
        },
    );
}

describe('Tabs', () => {
    it('exposes a named tablist with a tab per trigger', async () => {
        const { html } = await renderTabs('today');
        const list = elementWith(html, 'div', 'role', 'tablist');
        const tabs = elementsOf(html, 'button').filter(
            (button) => button.get('role') === 'tab',
        );

        expect(list?.get('aria-label')).toBe('Event days');
        expect(tabs).toHaveLength(3);
    });

    it('marks only the selected tab and shows only its panel', async () => {
        const { html } = await renderTabs('upcoming');
        const tabs = elementsOf(html, 'button');

        expect(tabs.map((tab) => tab.get('aria-selected'))).toEqual([
            'false',
            'true',
            'false',
        ]);
        expect(tabs.map((tab) => tab.get('data-state'))).toEqual([
            'inactive',
            'active',
            'inactive',
        ]);
        expect(html).toContain('Upcoming list');
        expect(html).not.toContain('Today list');
    });

    it('links each panel to its tab', async () => {
        const { html } = await renderTabs('today');
        const panel = elementWith(html, 'div', 'role', 'tabpanel');
        const selected = elementWith(html, 'button', 'aria-selected', 'true');

        expect(panel?.get('aria-labelledby')).toBe(selected?.get('id'));
    });

    it('uses a default value when uncontrolled', async () => {
        const { html } = await renderTabs(undefined, {
            defaultValue: 'upcoming',
        });

        expect(
            elementWith(html, 'button', 'aria-selected', 'true'),
        ).toBeDefined();
        expect(html).toContain('Upcoming list');
    });

    it('keeps every tab a 44 px target and shows the selection with more than colour', async () => {
        const { html } = await renderTabs('today');
        const tab = elementWith(html, 'button', 'role', 'tab');
        const classes = classesOf(tab);

        expect(classes).toContain('min-h-tap');
        expect(classes).toContain('min-w-tap');
        expect(classes).toContain('data-[state=active]:border-app-accent');
        expect(classes).toContain('data-[state=active]:font-semibold');
        expect(classes).toContain('border-b-4');
    });

    it('disables a tab', async () => {
        const { html } = await renderTabs('today');
        const disabled = elementsOf(html, 'button').filter((tab) =>
            tab.has('disabled'),
        );

        expect(disabled).toHaveLength(1);
    });

    it('lets the list scroll sideways instead of wrapping on a narrow phone', async () => {
        const { html } = await renderTabs('today');

        expect(
            classesOf(elementWith(html, 'div', 'role', 'tablist')),
        ).toContain('overflow-x-auto');
    });

    it('supports a vertical orientation', async () => {
        const { html } = await renderTabs('today', { orientation: 'vertical' });

        expect(
            elementWith(html, 'div', 'role', 'tablist')?.get(
                'aria-orientation',
            ),
        ).toBe('vertical');
    });
});
