import { describe, expect, it } from 'vite-plus/test';
import {
    canStepStepper,
    countDecimals,
    createStepperState,
    formatStepperValue,
    parseStepperText,
    resolveStepperDecimals,
    stepperCommitted,
    stepperIssueMessage,
    stepperStepped,
    stepperSynced,
    stepperTyped,
    stepStepperValue,
    validateStepperValue,
    visibleStepperIssue,
} from './stepper';
import type { StepperRules } from './stepper';

const halfPoints: StepperRules = { min: 0, max: 10, step: 0.5 };
const whole: StepperRules = { min: 0, max: 10, step: 1 };

describe('countDecimals', () => {
    it.each([
        [0, 0],
        [8, 0],
        [8.5, 1],
        [0.125, 3],
        [1e-7, 7],
        [1.5e-7, 8],
        [Number.NaN, 0],
        [Number.POSITIVE_INFINITY, 0],
    ])('counts the decimals of %s as %s', (value, expected) => {
        expect(countDecimals(value)).toBe(expected);
    });
});

describe('resolveStepperDecimals', () => {
    it('uses the most precise of min, max and step', () => {
        expect(resolveStepperDecimals(halfPoints)).toBe(1);
        expect(resolveStepperDecimals(whole)).toBe(0);
        expect(resolveStepperDecimals({ min: 0, max: 10, step: 0.125 })).toBe(
            3,
        );
    });

    it('honours an explicit decimals rule', () => {
        expect(resolveStepperDecimals({ ...whole, decimals: 2 })).toBe(2);
    });
});

describe('rules validation', () => {
    it.each([
        [{ min: 0, max: 10, step: 0 }, 'greater than zero'],
        [{ min: 0, max: 10, step: -1 }, 'greater than zero'],
        [{ min: 5, max: 1, step: 1 }, 'must not exceed'],
        [{ min: 0, max: Number.NaN, step: 1 }, 'finite'],
        [
            { min: 0, max: 10, step: 0.5, decimals: 0 },
            'finer than the decimals',
        ],
        [{ min: 0, max: 10, step: 1, decimals: 9 }, 'decimals must be'],
    ])('rejects the broken rules %j', (rules, message) => {
        expect(() => parseStepperText('1', rules)).toThrow(RangeError);
        expect(() => parseStepperText('1', rules)).toThrow(message);
    });
});

describe('validateStepperValue', () => {
    it('accepts values on the scale', () => {
        expect(validateStepperValue(0, halfPoints)).toEqual({
            valid: true,
            issue: null,
            value: 0,
        });
        expect(validateStepperValue(8.5, halfPoints).valid).toBe(true);
        expect(validateStepperValue(10, halfPoints).valid).toBe(true);
    });

    it.each([
        [null, 'empty'],
        [Number.NaN, 'not_a_number'],
        [Number.POSITIVE_INFINITY, 'not_a_number'],
        [-0.5, 'below_min'],
        [10.5, 'above_max'],
        [8.3, 'off_step'],
        [8.25, 'too_many_decimals'],
    ])('flags %s as %s', (value, issue) => {
        const result = validateStepperValue(value, halfPoints);

        expect(result.valid).toBe(false);
        expect(result.issue).toBe(issue);
    });

    it('checks the step from the minimum, not from zero', () => {
        const rules: StepperRules = { min: 1, max: 10, step: 3 };

        expect(validateStepperValue(4, rules).valid).toBe(true);
        expect(validateStepperValue(7, rules).valid).toBe(true);
        expect(validateStepperValue(3, rules).issue).toBe('off_step');
    });
});

describe('parseStepperText', () => {
    it('parses plain, padded and comma decimals without float drift', () => {
        expect(parseStepperText('8.5', halfPoints)).toEqual({
            valid: true,
            issue: null,
            value: 8.5,
        });
        expect(parseStepperText('  9  ', halfPoints).value).toBe(9);
        expect(parseStepperText('7,5', halfPoints).value).toBe(7.5);
        expect(parseStepperText('+3.', halfPoints).value).toBe(3);
        expect(parseStepperText('.5', halfPoints).value).toBe(0.5);
        expect(
            parseStepperText('0.3', { min: 0, max: 1, step: 0.1 }).value,
        ).toBe(0.3);
        expect(
            parseStepperText('0.7', { min: 0, max: 1, step: 0.1 }).valid,
        ).toBe(true);
    });

    it.each([
        ['', 'empty'],
        ['   ', 'empty'],
        ['abc', 'not_a_number'],
        ['-', 'not_a_number'],
        ['.', 'not_a_number'],
        ['1.2.3', 'not_a_number'],
        ['1,2,3', 'not_a_number'],
        ['5e1', 'not_a_number'],
        ['8.25', 'too_many_decimals'],
        ['-1', 'below_min'],
        ['11', 'above_max'],
        ['8.3', 'off_step'],
        ['8.5', 'ok'],
    ])('classifies "%s"', (text, expected) => {
        const result = parseStepperText(text, halfPoints);

        if (expected === 'ok') {
            expect(result.valid).toBe(true);

            return;
        }

        expect(result.issue).toBe(expected);
        expect(result.valid).toBe(false);
    });

    it('rejects an off-step value that fits the decimals', () => {
        expect(parseStepperText('8.2', halfPoints).issue).toBe('off_step');
        expect(parseStepperText('8.2', halfPoints).value).toBe(8.2);
    });

    it('rejects decimals when the scale is whole numbers', () => {
        expect(parseStepperText('8.5', whole).issue).toBe('too_many_decimals');
        expect(parseStepperText('8', whole).valid).toBe(true);
    });

    it('handles the three decimal raw score scale exactly', () => {
        const raw: StepperRules = { min: 0, max: 100, step: 0.001 };

        expect(parseStepperText('12.345', raw).value).toBe(12.345);
        expect(parseStepperText('12.3456', raw).issue).toBe(
            'too_many_decimals',
        );
    });
});

describe('formatStepperValue', () => {
    it('always shows the scale precision', () => {
        expect(formatStepperValue(9, halfPoints)).toBe('9.0');
        expect(formatStepperValue(8.5, halfPoints)).toBe('8.5');
        expect(formatStepperValue(7, whole)).toBe('7');
        expect(formatStepperValue(null, halfPoints)).toBe('');
        expect(formatStepperValue(Number.NaN, halfPoints)).toBe('');
    });
});

describe('stepStepperValue', () => {
    it('adds and subtracts one step without float drift', () => {
        const tenths: StepperRules = { min: 0, max: 1, step: 0.1 };

        expect(stepStepperValue(0.1, 1, tenths)).toBe(0.2);
        expect(stepStepperValue(0.2, 1, tenths)).toBe(0.3);
        expect(stepStepperValue(0.7, 1, tenths)).toBe(0.8);
        expect(stepStepperValue(0.3, -1, tenths)).toBe(0.2);
    });

    it('clamps at the ends', () => {
        expect(stepStepperValue(10, 1, halfPoints)).toBe(10);
        expect(stepStepperValue(0, -1, halfPoints)).toBe(0);
    });

    it('starts from the minimum when there is no value yet', () => {
        expect(stepStepperValue(null, 1, halfPoints)).toBe(0);
        expect(stepStepperValue(null, -1, halfPoints)).toBe(0);
        expect(stepStepperValue(null, 1, { min: 1, max: 5, step: 1 })).toBe(1);
    });

    it('snaps an off-step value to the next aligned step', () => {
        expect(stepStepperValue(8.3, 1, halfPoints)).toBe(8.5);
        expect(stepStepperValue(8.3, -1, halfPoints)).toBe(8);
        expect(stepStepperValue(8.5, -1, halfPoints)).toBe(8);
    });

    it('never lands above the last aligned step', () => {
        const rules: StepperRules = { min: 0, max: 10, step: 3 };

        expect(stepStepperValue(9, 1, rules)).toBe(9);
        expect(stepStepperValue(6, 1, rules)).toBe(9);
        expect(
            validateStepperValue(stepStepperValue(7, 1, rules), rules).valid,
        ).toBe(true);
    });

    it('recovers from values outside the range', () => {
        expect(stepStepperValue(-5, 1, halfPoints)).toBe(0);
        expect(stepStepperValue(50, -1, halfPoints)).toBe(10);
    });
});

describe('canStepStepper', () => {
    it('allows both directions when empty', () => {
        expect(canStepStepper(null, 1, halfPoints)).toBe(true);
        expect(canStepStepper(null, -1, halfPoints)).toBe(true);
    });

    it('blocks the ends', () => {
        expect(canStepStepper(10, 1, halfPoints)).toBe(false);
        expect(canStepStepper(9.5, 1, halfPoints)).toBe(true);
        expect(canStepStepper(0, -1, halfPoints)).toBe(false);
        expect(canStepStepper(0.5, -1, halfPoints)).toBe(true);
    });

    it('treats the last aligned step as the end', () => {
        expect(canStepStepper(9, 1, { min: 0, max: 10, step: 3 })).toBe(false);
    });
});

describe('stepperIssueMessage', () => {
    it('describes every issue in plain words', () => {
        expect(stepperIssueMessage('empty', halfPoints)).toBe('Enter a score.');
        expect(stepperIssueMessage('not_a_number', halfPoints)).toBe(
            'Enter a number from 0.0 to 10.0 in steps of 0.5.',
        );
        expect(stepperIssueMessage('below_min', halfPoints)).toBe(
            'The lowest allowed value is 0.0.',
        );
        expect(stepperIssueMessage('above_max', halfPoints)).toBe(
            'The highest allowed value is 10.0.',
        );
        expect(stepperIssueMessage('off_step', halfPoints)).toBe(
            'Use a value from 0.0 to 10.0 in steps of 0.5.',
        );
        expect(stepperIssueMessage('too_many_decimals', halfPoints)).toBe(
            'Use at most 1 decimal place.',
        );
        expect(stepperIssueMessage('too_many_decimals', whole)).toBe(
            'Use a whole number.',
        );
        expect(
            stepperIssueMessage('too_many_decimals', {
                min: 0,
                max: 1,
                step: 0.001,
            }),
        ).toBe('Use at most 3 decimal places.');
    });
});

describe('the input state machine', () => {
    it('starts from the model value', () => {
        expect(createStepperState(8.5, halfPoints)).toEqual({
            text: '8.5',
            value: 8.5,
            draft: 8.5,
            issue: null,
            touched: false,
        });
        expect(createStepperState(null, halfPoints).text).toBe('');
    });

    it('publishes a valid typed value and a null for anything else', () => {
        const start = createStepperState(null, halfPoints);
        const valid = stepperTyped(start, '8.5', halfPoints);
        const typo = stepperTyped(valid, '8.7', halfPoints);
        const empty = stepperTyped(typo, '', halfPoints);

        expect(valid.value).toBe(8.5);
        expect(valid.issue).toBeNull();
        expect(typo.value).toBeNull();
        expect(typo.text).toBe('8.7');
        expect(typo.draft).toBe(8.7);
        expect(typo.issue).toBe('off_step');
        expect(stepperTyped(valid, '8.2', halfPoints).value).toBeNull();
        expect(empty.issue).toBe('empty');
    });

    it('hides the issue until the field has been committed or stepped', () => {
        const typed = stepperTyped(
            createStepperState(null, halfPoints),
            'abc',
            halfPoints,
        );

        expect(typed.issue).toBe('not_a_number');
        expect(visibleStepperIssue(typed)).toBeNull();
        expect(visibleStepperIssue(stepperCommitted(typed, halfPoints))).toBe(
            'not_a_number',
        );
    });

    it('normalises the text on commit', () => {
        const typed = stepperTyped(
            createStepperState(null, halfPoints),
            '9',
            halfPoints,
        );
        const committed = stepperCommitted(typed, halfPoints);

        expect(committed.text).toBe('9.0');
        expect(committed.value).toBe(9);
        expect(committed.touched).toBe(true);
    });

    it('keeps the bad text and a null value on a failed commit', () => {
        const typed = stepperTyped(
            createStepperState(8, halfPoints),
            '11',
            halfPoints,
        );
        const committed = stepperCommitted(typed, halfPoints);

        expect(committed.text).toBe('11');
        expect(committed.value).toBeNull();
        expect(committed.issue).toBe('above_max');
    });

    it('steps from the current value and clears an issue', () => {
        const typed = stepperTyped(
            createStepperState(8, halfPoints),
            '8.3',
            halfPoints,
        );
        const stepped = stepperStepped(
            stepperCommitted(typed, halfPoints),
            1,
            halfPoints,
        );

        expect(stepped.value).toBe(8.5);
        expect(stepped.text).toBe('8.5');
        expect(stepped.issue).toBeNull();
        expect(stepped.touched).toBe(true);
        expect(
            stepperStepped(createStepperState(8, halfPoints), 1, halfPoints)
                .text,
        ).toBe('8.5');
    });

    it('follows an outside change but keeps typed text it caused itself', () => {
        const typed = stepperTyped(
            createStepperState(8, halfPoints),
            'abc',
            halfPoints,
        );

        expect(stepperSynced(typed, null, halfPoints)).toBe(typed);
        expect(stepperSynced(typed, 6, halfPoints)).toEqual({
            text: '6.0',
            value: 6,
            draft: 6,
            issue: null,
            touched: false,
        });
        expect(
            stepperSynced(createStepperState(8, halfPoints), null, halfPoints)
                .text,
        ).toBe('');
    });
});
