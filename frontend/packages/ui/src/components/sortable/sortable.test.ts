import { describe, expect, it } from 'vite-plus/test';
import { h } from 'vue';
import {
    classesOf,
    elementWith,
    elementsOf,
    render,
    textOf,
} from '../../testing/render';
import SortableList from './SortableList.vue';

interface Team {
    id: number;
    code: string;
}

const teams: Team[] = [
    { id: 1, code: 'BC' },
    { id: 2, code: 'CEAT' },
    { id: 3, code: 'CEAS' },
];

const props = {
    modelValue: teams,
    itemKey: (team: Team) => team.id,
    itemLabel: (team: Team) => team.code,
};

describe('SortableList', () => {
    it('is a named ordered list with one row per item in order', async () => {
        const { html } = await render(SortableList, props);
        const list = elementsOf(html, 'ol')[0];

        expect(list?.get('aria-label')).toBe('Reorderable list');
        expect(elementsOf(html, 'li')).toHaveLength(3);
        expect(textOf(html).replace(/Move [^ ]+ (up|down)/g, '')).toContain(
            '1 BC 2 CEAT 3 CEAS',
        );
    });

    it('offers a named up and down button for every item, so keyboard use is complete', async () => {
        const { html } = await render(SortableList, props);
        const labels = elementsOf(html, 'button').map((button) =>
            button.get('aria-label'),
        );

        expect(labels).toEqual([
            'Move BC up',
            'Move BC down',
            'Move CEAT up',
            'Move CEAT down',
            'Move CEAS up',
            'Move CEAS down',
        ]);
    });

    it('disables the impossible moves at both ends', async () => {
        const { html } = await render(SortableList, props);
        const disabled = elementsOf(html, 'button')
            .filter((button) => button.has('disabled'))
            .map((button) => button.get('aria-label'));

        expect(disabled).toEqual(['Move BC up', 'Move CEAS down']);
    });

    it('keeps the buttons and the drag handle 44 px', async () => {
        const { html } = await render(SortableList, props);
        const buttons = elementsOf(html, 'button');

        expect(
            buttons.every((button) => classesOf(button).includes('size-tap')),
        ).toBe(true);
        const handles = elementsOf(html, 'span').filter((span) =>
            classesOf(span).includes('cursor-grab'),
        );

        expect(handles).toHaveLength(3);
        expect(
            handles.every((handle) => classesOf(handle).includes('size-tap')),
        ).toBe(true);
        expect(
            handles.every((handle) => classesOf(handle).includes('touch-none')),
        ).toBe(true);
    });

    it('hides the pointer-only decoration from assistive technology', async () => {
        const { html } = await render(SortableList, props);
        const hidden = elementsOf(html, 'span').filter(
            (span) => span.get('aria-hidden') === 'true',
        );

        expect(hidden.length).toBeGreaterThanOrEqual(6);
    });

    it('has a polite live region for move announcements', async () => {
        const { html } = await render(SortableList, props);
        const region = elementWith(html, 'p', 'role', 'status');

        expect(region?.get('aria-live')).toBe('polite');
        expect(classesOf(region)).toContain('sr-only');
    });

    it('renders custom row content through the item slot', async () => {
        const { html } = await render(SortableList, props, {
            item: () => h('strong', 'custom'),
        });

        expect(html.match(/<strong>custom<\/strong>/g)).toHaveLength(3);
    });

    it('can hide the rank numbers and the drag handle', async () => {
        const { html } = await render(SortableList, {
            ...props,
            showRank: false,
            pointerDrag: false,
        });

        expect(html).not.toContain('rounded-full bg-primary');
        expect(html).not.toContain('cursor-grab');
    });

    it('disables every control and the handle when disabled', async () => {
        const { html } = await render(SortableList, {
            ...props,
            disabled: true,
        });

        expect(
            elementsOf(html, 'button').every((button) =>
                button.has('disabled'),
            ),
        ).toBe(true);
        expect(html).not.toContain('cursor-grab');
    });

    it('accepts translated labels', async () => {
        const { html } = await render(SortableList, {
            ...props,
            labels: {
                moveUp: (name: string) => `Itaas ${name}`,
                moveDown: (name: string) => `Ibaba ${name}`,
                list: 'Ranggo',
            },
        });

        expect(html).toContain('aria-label="Itaas BC"');
        expect(html).toContain('aria-label="Ibaba CEAS"');
        expect(html).toContain('aria-label="Ranggo"');
    });

    it('renders an empty list without buttons', async () => {
        const { html } = await render(SortableList, {
            ...props,
            modelValue: [],
        });

        expect(elementsOf(html, 'li')).toHaveLength(0);
        expect(elementsOf(html, 'button')).toHaveLength(0);
    });

    it('escapes item labels', async () => {
        const { html } = await render(SortableList, {
            ...props,
            modelValue: [{ id: 9, code: '<img src=x onerror=alert(1)>' }],
        });

        expect(html).not.toContain('<img');
    });
});
