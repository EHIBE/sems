import { describe, expect, it } from 'vite-plus/test';
import { classesOf, elementsOf, render, textOf } from '../../testing/render';
import ThemeToggle from './ThemeToggle.vue';

describe('ThemeToggle', () => {
    it('is a labelled radio group with system, light and dark', async () => {
        const { html } = await render(ThemeToggle);
        const group = elementsOf(html, 'div')[0];
        const radios = elementsOf(html, 'button');

        expect(group?.get('role')).toBe('radiogroup');
        expect(group?.get('aria-label')).toBe('Theme');
        expect(radios.map((radio) => radio.get('value'))).toEqual([
            'system',
            'light',
            'dark',
        ]);
        expect(radios.map((radio) => radio.get('role'))).toEqual([
            'radio',
            'radio',
            'radio',
        ]);
        expect(textOf(html)).toBe('System Light Dark');
    });

    it('starts on the system preference', async () => {
        const { html } = await render(ThemeToggle);
        const radios = elementsOf(html, 'button');

        expect(radios.map((radio) => radio.get('aria-checked'))).toEqual([
            'true',
            'false',
            'false',
        ]);
    });

    it('keeps every option a 44 px target with an icon and text', async () => {
        const { html } = await render(ThemeToggle);

        for (const radio of elementsOf(html, 'button')) {
            expect(classesOf(radio)).toContain('min-h-tap');
            expect(classesOf(radio)).toContain('min-w-tap');
        }

        expect(elementsOf(html, 'svg')).toHaveLength(3);
        expect(
            elementsOf(html, 'svg').every(
                (icon) => icon.get('aria-hidden') === 'true',
            ),
        ).toBe(true);
    });

    it('shows the selection with a fill and a heavier weight', async () => {
        const { html } = await render(ThemeToggle);
        const classes = classesOf(elementsOf(html, 'button')[0]);

        expect(classes).toContain('data-[state=checked]:bg-primary');
        expect(classes).toContain('data-[state=checked]:font-semibold');
    });

    it('can show icons only while keeping the names for screen readers', async () => {
        const { html } = await render(ThemeToggle, { compact: true });

        expect(html.match(/<span class="sr-only">/g)).toHaveLength(3);
        expect(textOf(html)).toBe('System Light Dark');
    });

    it('accepts translated labels', async () => {
        const { html } = await render(ThemeToggle, {
            label: 'Tema',
            labels: { system: 'Sistema', dark: 'Madilim' },
        });

        expect(elementsOf(html, 'div')[0]?.get('aria-label')).toBe('Tema');
        expect(textOf(html)).toBe('Sistema Light Madilim');
    });
});
