import { Plus } from 'lucide-vue-next';
import { describe, expect, it } from 'vite-plus/test';
import { h } from 'vue';
import { render } from '../../testing/render';
import Button from './Button.vue';
import IconButton from './IconButton.vue';

describe('Button', () => {
    it('renders a native button with type=button and a 44 px minimum target', async () => {
        const { html } = await render(Button, {}, { default: () => 'Save' });

        expect(html).toMatch(/^<button\b/);
        expect(html).toContain('type="button"');
        expect(html).toContain('min-h-tap');
        expect(html).toContain('min-w-tap');
        expect(html).toContain('>Save<');
    });

    it('applies variants and lets the caller class win a conflict', async () => {
        const { html } = await render(
            Button,
            { variant: 'danger', size: 'lg', block: true, class: 'px-2' },
            { default: () => 'Delete' },
        );

        expect(html).toContain('bg-danger');
        expect(html).toContain('text-danger-fg');
        expect(html).toContain('min-h-14');
        expect(html).toContain('w-full');
        expect(html).toContain('px-2');
        expect(html).not.toContain('px-6');
    });

    it('uses the submit type only on a native button', async () => {
        const submit = await render(
            Button,
            { type: 'submit' },
            { default: () => 'Go' },
        );
        const anchor = await render(
            Button,
            { as: 'a', type: 'submit', href: '/x' },
            { default: () => 'Go' },
        );

        expect(submit.html).toContain('type="submit"');
        expect(anchor.html).toMatch(/^<a\b/);
        expect(anchor.html).not.toContain('type=');
        expect(anchor.html).toContain('href="/x"');
    });

    it('disables a native button and marks other elements aria-disabled', async () => {
        const native = await render(
            Button,
            { disabled: true },
            { default: () => 'Go' },
        );
        const anchor = await render(
            Button,
            { as: 'a', disabled: true, href: '/x' },
            { default: () => 'Go' },
        );

        expect(native.html).toContain('disabled');
        expect(native.html).not.toMatch(/\saria-disabled=/);
        expect(anchor.html).toContain('aria-disabled="true"');
        expect(anchor.html).not.toMatch(/\sdisabled[\s>=]/);
    });

    it('shows a decorative spinner and a screen reader label while loading', async () => {
        const { html } = await render(
            Button,
            { loading: true, loadingLabel: 'Sending' },
            { default: () => 'Send' },
        );

        expect(html).toContain('aria-busy="true"');
        expect(html).toContain('disabled');
        expect(html).toContain('animate-spin');
        expect(html).toContain('motion-reduce:animate-none');
        expect(html).toContain('<span class="sr-only">Sending</span>');
    });

    it('renders its single child when asChild is set', async () => {
        const { html } = await render(
            Button,
            { asChild: true },
            { default: () => h('a', { href: '/y' }, 'Link') },
        );

        expect(html).toContain('<a ');
        expect(html).not.toContain('<button');
        expect(html).not.toContain('type=');
        expect(html).toContain('href="/y"');
        expect(html).toContain('min-h-tap');
    });
});

describe('IconButton', () => {
    it('names the button with its label and hides the icon', async () => {
        const { html } = await render(IconButton, {
            label: 'Add entry',
            icon: Plus,
        });

        expect(html).toContain('aria-label="Add entry"');
        expect(html).toContain('aria-hidden="true"');
        expect(html).toContain('size-tap');
        expect(html).toContain('<svg');
    });

    it('exposes the toggle state through aria-pressed only when it is a toggle', async () => {
        const plain = await render(IconButton, { label: 'Add', icon: Plus });
        const off = await render(IconButton, {
            label: 'Bold',
            icon: Plus,
            pressed: false,
        });
        const on = await render(IconButton, {
            label: 'Bold',
            icon: Plus,
            pressed: true,
        });

        expect(plain.html).not.toContain('aria-pressed');
        expect(off.html).toContain('aria-pressed="false"');
        expect(on.html).toContain('aria-pressed="true"');
    });

    it('uses the large target size on request', async () => {
        const { html } = await render(IconButton, {
            label: 'Add',
            icon: Plus,
            size: 'lg',
        });

        expect(html).toContain('size-14');
    });
});
