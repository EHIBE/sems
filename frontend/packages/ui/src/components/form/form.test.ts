import { describe, expect, it } from 'vite-plus/test';
import { h } from 'vue';
import { elementWith, elementsOf, render } from '../../testing/render';
import Checkbox from './Checkbox.vue';
import FormField from './FormField.vue';
import Input from './Input.vue';
import Label from './Label.vue';
import PasswordInput from './PasswordInput.vue';
import RadioGroup from './RadioGroup.vue';
import Select from './Select.vue';
import Stepper from './Stepper.vue';
import Switch from './Switch.vue';
import Textarea from './Textarea.vue';

const options = [
    { value: 'bc', label: 'BC Red Lions' },
    { value: 'ceat', label: 'CEAT Orange Foxes' },
    { value: 'chs', label: 'CHS White Wolves', disabled: true },
];

describe('PasswordInput', () => {
    it('starts hidden with a named eye button that is not pressed', async () => {
        const { html } = await render(PasswordInput, { modelValue: 'secret' });
        const input = elementsOf(html, 'input')[0];
        const toggle = elementWith(
            html,
            'button',
            'data-testid',
            'password-toggle',
        );

        expect(input?.get('type')).toBe('password');
        expect(toggle?.get('type')).toBe('button');
        expect(toggle?.get('aria-label')).toBe('Show password');
        expect(toggle?.get('aria-pressed')).toBe('false');
    });

    it('passes the field attributes to the input and keeps the value off the button', async () => {
        const { html } = await render(PasswordInput, {
            modelValue: 'secret',
            name: 'password',
            autocomplete: 'current-password',
            required: true,
            invalid: true,
        });
        const input = elementsOf(html, 'input')[0];
        const toggle = elementWith(
            html,
            'button',
            'data-testid',
            'password-toggle',
        );

        expect(input?.get('name')).toBe('password');
        expect(input?.get('autocomplete')).toBe('current-password');
        expect(input?.get('aria-invalid')).toBe('true');
        expect(input?.has('required')).toBe(true);
        expect(input?.get('spellcheck')).toBe('false');
        expect([...(toggle?.values() ?? [])].join(' ')).not.toContain('secret');
    });

    it('takes its id and error wiring from the FormField around it', async () => {
        const { html } = await render(
            FormField,
            { label: 'Password', error: 'Wrong password' },
            { default: () => h(PasswordInput, { modelValue: '' }) },
        );
        const input = elementsOf(html, 'input')[0];
        const label = elementsOf(html, 'label')[0];

        expect(input?.get('id')).toBe(label?.get('for'));
        expect(input?.get('aria-invalid')).toBe('true');
    });
});

describe('Input', () => {
    it('is a 44 px text input with its value', async () => {
        const { html } = await render(Input, { modelValue: 'Vic' });

        expect(html).toMatch(/^<input\b/);
        expect(html).toContain('type="text"');
        expect(html).toContain('value="Vic"');
        expect(html).toContain('min-h-tap');

        const input = elementsOf(html, 'input')[0];

        expect(input?.has('aria-invalid')).toBe(false);
        expect(input?.has('aria-describedby')).toBe(false);
    });

    it('passes native attributes through to the input', async () => {
        const { html } = await render(Input, {
            type: 'password',
            autocomplete: 'current-password',
            inputmode: 'numeric',
            placeholder: 'PIN',
            maxlength: 6,
            name: 'pin',
        });

        expect(html).toContain('type="password"');
        expect(html).toContain('autocomplete="current-password"');
        expect(html).toContain('inputmode="numeric"');
        expect(html).toContain('placeholder="PIN"');
        expect(html).toContain('maxlength="6"');
        expect(html).toContain('name="pin"');
    });

    it('flags an invalid or required input for assistive technology', async () => {
        const { html } = await render(Input, { invalid: true, required: true });

        expect(html).toContain('aria-invalid="true"');
        expect(html).toContain('required');
    });

    it('escapes a hostile value', async () => {
        const { html } = await render(Input, {
            modelValue: '"><script>alert(1)</script>',
        });

        expect(html).not.toContain('<script>');
        expect(html).toContain('&quot;&gt;&lt;script&gt;');
    });
});

describe('Textarea', () => {
    it('renders rows and its content', async () => {
        const { html } = await render(Textarea, {
            modelValue: 'Late start',
            rows: 5,
        });

        expect(html).toMatch(/^<textarea\b/);
        expect(html).toContain('rows="5"');
        expect(html).toContain('>Late start</textarea>');
        expect(html).toContain('min-h-tap');
    });
});

describe('Label', () => {
    it('targets a control', async () => {
        const { html } = await render(
            Label,
            { for: 'name' },
            { default: () => 'Name' },
        );

        expect(html).toMatch(/^<label\b/);
        expect(html).toContain('for="name"');
        expect(html).toContain('Name');
        expect(html).not.toContain('sr-only');
    });

    it('marks a required field in text, not only with a symbol', async () => {
        const { html } = await render(
            Label,
            { for: 'name', required: true },
            { default: () => 'Name' },
        );

        expect(html).toContain('aria-hidden="true"');
        expect(html).toContain('<span class="sr-only"> (required)</span>');
    });

    it('can localise the required text', async () => {
        const { html } = await render(
            Label,
            { required: true, requiredLabel: 'kinakailangan' },
            { default: () => 'Pangalan' },
        );

        expect(html).toContain('(kinakailangan)');
    });
});

describe('FormField', () => {
    it('connects the label, control, hint and error', async () => {
        const { html } = await render(
            FormField,
            {
                label: 'Rank 1',
                hint: 'Pick the winner',
                error: 'Choose a team',
                id: 'rank1',
            },
            { default: () => h(Input) },
        );

        expect(html).toContain('<label for="rank1"');
        expect(html).toContain('id="rank1-label"');
        expect(html).toContain('id="rank1"');
        expect(html).toContain('aria-describedby="rank1-hint rank1-error"');
        expect(html).toContain('aria-invalid="true"');
        expect(html).toContain('id="rank1-hint"');
        expect(html).toContain('Pick the winner');
        expect(html).toContain('Choose a team');
    });

    it('announces errors through a live region that exists before the error does', async () => {
        const clean = await render(
            FormField,
            { label: 'Rank 1', id: 'rank1' },
            { default: () => h(Input) },
        );
        const failed = await render(
            FormField,
            { label: 'Rank 1', id: 'rank1', error: 'Choose a team' },
            { default: () => h(Input) },
        );

        expect(clean.html).toContain(
            '<div id="rank1-error" aria-live="polite">',
        );
        expect(elementsOf(clean.html, 'input')[0]?.has('aria-invalid')).toBe(
            false,
        );
        expect(
            elementsOf(clean.html, 'input')[0]?.has('aria-describedby'),
        ).toBe(false);
        expect(failed.html).toContain(
            '<div id="rank1-error" aria-live="polite"><p',
        );
    });

    it('shows an error with an icon and text, never colour alone', async () => {
        const { html } = await render(
            FormField,
            { label: 'Score', error: 'Use a value from 0 to 10' },
            { default: () => h(Input) },
        );

        expect(html).toMatch(/<svg[^>]*aria-hidden="true"[^>]*>/);
        expect(html).toContain('<span>Use a value from 0 to 10</span>');
    });

    it('treats an empty error string as no error', async () => {
        const { html } = await render(
            FormField,
            { label: 'Score', error: '' },
            { default: () => h(Input) },
        );

        expect(elementsOf(html, 'input')[0]?.has('aria-invalid')).toBe(false);
    });

    it('gives each field a distinct generated id', async () => {
        const first = await render(
            FormField,
            { label: 'A' },
            { default: () => h(Input) },
        );
        const both = await render({
            render: () => [
                h(FormField, { label: 'A' }, () => h(Input)),
                h(FormField, { label: 'B' }, () => h(Input)),
            ],
        });

        expect(first.html).toMatch(/for="field-[^"]+"/);
        const ids = Array.from(
            both.html.matchAll(/<label for="([^"]+)"/g),
            (match) => match[1],
        );

        expect(ids).toHaveLength(2);
        expect(new Set(ids).size).toBe(2);
    });

    it('marks required fields and hides the label visually on request', async () => {
        const { html } = await render(
            FormField,
            { label: 'Search', required: true, hideLabel: true },
            { default: () => h(Input) },
        );

        expect(html).toContain('sr-only');
        expect(html).toContain('(required)');
        expect(html).toContain('required');
    });

    it('renders a fieldset and legend for a group of controls', async () => {
        const { html } = await render(
            FormField,
            {
                label: 'Tie policy',
                group: true,
                hint: 'Applies to this event',
                id: 'tie',
            },
            {
                default: () =>
                    h(RadioGroup, {
                        options: [
                            { value: 'average', label: 'Average' },
                            { value: 'first', label: 'First' },
                        ],
                        modelValue: 'average',
                    }),
            },
        );

        expect(html).toMatch(/^<fieldset\b/);
        expect(html).toContain('<legend id="tie-label"');
        expect(html).toContain('aria-describedby="tie-hint"');
        expect(html).toContain('role="radiogroup"');
        expect(html).toContain('aria-labelledby="tie-label"');
        expect(html).not.toContain('<label for="tie"');
    });
});

describe('Select', () => {
    it('shows the selected option label on a 44 px combobox trigger', async () => {
        const { html } = await render(Select, { options, modelValue: 'ceat' });

        expect(html).toContain('role="combobox"');
        expect(html).toContain('aria-expanded="false"');
        expect(html).toContain('CEAT Orange Foxes');
        expect(html).toContain('min-h-tap');
        expect(html).not.toContain('text-fg-muted truncate');
    });

    it('shows the placeholder in the muted colour when nothing is selected', async () => {
        const { html } = await render(Select, {
            options,
            placeholder: 'Choose a team',
        });

        expect(html).toContain('Choose a team');
        expect(html).toContain('text-fg-muted');
    });

    it('does not show a label for a value that is no longer an option', async () => {
        const { html } = await render(Select, { options, modelValue: 'gone' });

        expect(html).toContain('Select an option');
    });

    it('puts passed attributes such as the accessible name on the trigger', async () => {
        const { html } = await render(Select, {
            options,
            'aria-label': 'Rank 1 team',
        });

        expect(html).toContain('aria-label="Rank 1 team"');
        expect(html).toMatch(/<button[^>]*aria-label="Rank 1 team"/);
    });

    it('is labelled by its FormField and reports errors', async () => {
        const { html } = await render(
            FormField,
            { label: 'Rank 1', error: 'Choose a team', id: 'r1' },
            { default: () => h(Select, { options }) },
        );

        expect(html).toContain('<label for="r1"');
        expect(html).toMatch(/<button[^>]*id="r1"/);
        expect(html).toContain('aria-invalid="true"');
        expect(html).toContain('aria-describedby="r1-error"');
    });

    it('lists every option with its state when open', async () => {
        const { teleported } = await render(Select, {
            options,
            modelValue: 'bc',
            defaultOpen: true,
        });

        expect(teleported).toContain('role="listbox"');
        expect(teleported.match(/role="option"/g)).toHaveLength(3);
        expect(teleported).toContain('BC Red Lions');
        expect(teleported).toContain('aria-selected="true"');
        expect(teleported).toContain('data-disabled');
        expect(teleported).toContain('min-h-tap');
    });

    it('stays closed by default', async () => {
        const { teleported } = await render(Select, { options });

        expect(teleported).not.toContain('role="listbox"');
    });

    it('escapes option labels from the server', async () => {
        const { teleported } = await render(Select, {
            options: [{ value: 'x', label: '<img src=x onerror=alert(1)>' }],
            defaultOpen: true,
        });

        expect(teleported).not.toContain('<img');
        expect(teleported).toContain('&lt;img');
    });
});

describe('Checkbox', () => {
    it('exposes the checkbox role, state and its label', async () => {
        const checked = await render(Checkbox, {
            label: 'Report a forfeit',
            modelValue: true,
        });
        const unchecked = await render(Checkbox, {
            label: 'Report a forfeit',
            modelValue: false,
        });
        const mixed = await render(Checkbox, {
            label: 'Select all',
            modelValue: 'indeterminate',
        });

        expect(checked.html).toContain('role="checkbox"');
        expect(checked.html).toContain('aria-checked="true"');
        expect(checked.html).toContain('data-state="checked"');
        expect(unchecked.html).toContain('aria-checked="false"');
        expect(unchecked.html).toContain('data-state="unchecked"');
        expect(mixed.html).toContain('aria-checked="mixed"');
        expect(mixed.html).toContain('data-state="indeterminate"');
        expect(checked.html).toMatch(/<label for="(checkbox-[^"]+)"/);
    });

    it('ties the label to the control by id and keeps the target 44 px', async () => {
        const { html } = await render(Checkbox, {
            id: 'forfeit',
            label: 'Forfeit',
        });

        expect(html).toContain('id="forfeit"');
        expect(html).toContain('<label for="forfeit"');
        expect(html).toContain('size-tap');
        expect(html).toContain('min-h-tap');
    });

    it('shows a check or a minus so the state is not colour alone', async () => {
        const checked = await render(Checkbox, {
            label: 'A',
            modelValue: true,
        });
        const mixed = await render(Checkbox, {
            label: 'A',
            modelValue: 'indeterminate',
        });
        const unchecked = await render(Checkbox, {
            label: 'A',
            modelValue: false,
        });

        expect(checked.html).toContain('lucide-check');
        expect(mixed.html).toContain('lucide-minus');
        expect(unchecked.html).not.toContain('<svg');
    });

    it('describes itself with a description and reports invalid or disabled', async () => {
        const { html } = await render(Checkbox, {
            id: 'agree',
            label: 'I agree',
            description: 'Required to continue',
            invalid: true,
            disabled: true,
        });

        expect(html).toContain('aria-describedby="agree-description"');
        expect(html).toContain('id="agree-description"');
        expect(html).toContain('aria-invalid="true"');
        expect(html).toContain('disabled');
    });

    it('accepts label content from the slot', async () => {
        const { html } = await render(
            Checkbox,
            {},
            { default: () => 'Slot label' },
        );

        expect(html).toContain('Slot label');
    });
});

describe('Switch', () => {
    it('exposes the switch role and state with a check in the thumb when on', async () => {
        const on = await render(Switch, {
            label: 'Notify me',
            modelValue: true,
        });
        const off = await render(Switch, {
            label: 'Notify me',
            modelValue: false,
        });

        expect(on.html).toContain('role="switch"');
        expect(on.html).toContain('aria-checked="true"');
        expect(off.html).toContain('aria-checked="false"');
        expect(on.html).toContain('lucide-check');
        expect(on.html).toContain('Notify me');
        expect(on.html).toMatch(/<label for="(switch-[^"]+)"/);
    });

    it('keeps the 44 px target and supports a description', async () => {
        const { html } = await render(Switch, {
            id: 'live',
            label: 'Live updates',
            description: 'Shows new results as they arrive',
        });

        expect(html).toContain('h-tap');
        expect(html).toContain('aria-describedby="live-description"');
    });
});

describe('RadioGroup', () => {
    const choices = [
        { value: 'average', label: 'Average', description: 'Share the points' },
        { value: 'first', label: 'First come' },
    ];

    it('exposes a radiogroup with a named radio per option', async () => {
        const { html } = await render(RadioGroup, {
            options: choices,
            modelValue: 'average',
            label: 'Tie policy',
        });

        expect(html).toContain('role="radiogroup"');
        expect(html).toContain('aria-label="Tie policy"');
        expect(html.match(/role="radio"/g)).toHaveLength(2);
        expect(html).toContain('aria-checked="true"');
        expect(html).toContain('aria-checked="false"');
        expect(html).toContain('Share the points');
        expect(html).toMatch(/<label for="radio-[^"]+-0"/);
        expect(html).toMatch(/aria-describedby="radio-[^"]+-0-description"/);
    });

    it('lays out horizontally on request and reports invalid', async () => {
        const { html } = await render(RadioGroup, {
            options: choices,
            orientation: 'horizontal',
            invalid: true,
        });

        expect(html).toContain('aria-orientation="horizontal"');
        expect(html).toContain('flex-row');
        expect(html).toContain('aria-invalid="true"');
    });

    it('keeps each radio a 44 px target and disables single options', async () => {
        const { html } = await render(RadioGroup, {
            options: [
                { value: 'a', label: 'A' },
                { value: 'b', label: 'B', disabled: true },
            ],
        });

        expect(html).toContain('size-tap');
        expect(html).toContain('disabled');
    });
});

describe('Stepper', () => {
    const rules = { min: 0, max: 10, step: 0.5, label: 'Stage presence' };

    it('is a spinbutton with its range, value and text', async () => {
        const { html } = await render(Stepper, { ...rules, modelValue: 8.5 });

        expect(html).toContain('role="spinbutton"');
        expect(html).toContain('aria-valuemin="0"');
        expect(html).toContain('aria-valuemax="10"');
        expect(html).toContain('aria-valuenow="8.5"');
        expect(html).toContain('aria-valuetext="8.5"');
        expect(html).toContain('aria-label="Stage presence"');
        expect(html).toContain('value="8.5"');
    });

    it('shows the scale precision', async () => {
        const { html } = await render(Stepper, { ...rules, modelValue: 9 });

        expect(html).toContain('value="9.0"');
    });

    it('opens the decimal keypad for fractional scales and the numeric one for whole ones', async () => {
        const fractional = await render(Stepper, { ...rules, modelValue: 1 });
        const whole = await render(Stepper, { min: 1, max: 5, modelValue: 2 });

        expect(fractional.html).toContain('inputmode="decimal"');
        expect(whole.html).toContain('inputmode="numeric"');
    });

    it('has named 44 px increase and decrease buttons', async () => {
        const { html } = await render(Stepper, { ...rules, modelValue: 5 });

        expect(html).toContain('aria-label="Decrease Stage presence"');
        expect(html).toContain('aria-label="Increase Stage presence"');
        expect(html.match(/size-tap/g)?.length).toBeGreaterThanOrEqual(2);
        expect(html).toContain('min-h-tap');
    });

    it('lets the caller name the buttons', async () => {
        const { html } = await render(Stepper, {
            min: 0,
            max: 5,
            incrementLabel: 'More',
            decrementLabel: 'Less',
            modelValue: 2,
        });

        expect(html).toContain('aria-label="More"');
        expect(html).toContain('aria-label="Less"');
    });

    it('disables a button at the end of the range', async () => {
        const top = await render(Stepper, { ...rules, modelValue: 10 });
        const bottom = await render(Stepper, { ...rules, modelValue: 0 });
        const middle = await render(Stepper, { ...rules, modelValue: 5 });

        const isDisabled = (html: string, label: string): boolean | undefined =>
            elementWith(html, 'button', 'aria-label', label)?.has('disabled');

        expect(isDisabled(top.html, 'Increase Stage presence')).toBe(true);
        expect(isDisabled(top.html, 'Decrease Stage presence')).toBe(false);
        expect(isDisabled(bottom.html, 'Decrease Stage presence')).toBe(true);
        expect(isDisabled(bottom.html, 'Increase Stage presence')).toBe(false);
        expect(isDisabled(middle.html, 'Increase Stage presence')).toBe(false);
        expect(isDisabled(middle.html, 'Decrease Stage presence')).toBe(false);
    });

    it('starts empty with no aria-valuenow and both buttons enabled', async () => {
        const { html } = await render(Stepper, { ...rules });

        expect(html).toContain('value=""');
        expect(html).not.toContain('aria-valuenow');
        expect(html).not.toContain('aria-valuetext');
        expect(
            elementsOf(html, 'button').some((button) => button.has('disabled')),
        ).toBe(false);
    });

    it('disables everything when disabled', async () => {
        const { html } = await render(Stepper, {
            ...rules,
            modelValue: 5,
            disabled: true,
        });

        expect(
            elementsOf(html, 'button').every((button) =>
                button.has('disabled'),
            ),
        ).toBe(true);
        expect(
            elementWith(html, 'input', 'role', 'spinbutton')?.has('disabled'),
        ).toBe(true);
    });

    it('uses the large size for score entry', async () => {
        const { html } = await render(Stepper, {
            ...rules,
            modelValue: 5,
            size: 'lg',
        });

        expect(html).toContain('size-14');
        expect(html).toContain('h-14');
        expect(html).toContain('text-2xl');
    });

    it('is named by its FormField and shows the field error', async () => {
        const { html } = await render(
            FormField,
            { label: 'Technique (40%)', id: 'tech', error: 'Score required' },
            { default: () => h(Stepper, { min: 0, max: 10, step: 0.5 }) },
        );

        expect(html).toContain('<label for="tech"');
        expect(html).toContain('id="tech"');
        expect(html).toContain('aria-invalid="true"');
        expect(html).toContain('aria-describedby="tech-error"');
        expect(html).toContain('Score required');
    });

    it('rejects an impossible scale instead of rendering it', async () => {
        await expect(render(Stepper, { min: 5, max: 1 })).rejects.toThrow(
            RangeError,
        );
    });
});
