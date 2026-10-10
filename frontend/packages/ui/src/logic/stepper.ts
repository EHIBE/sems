export interface StepperRules {
    min: number;
    max: number;
    step: number;
    decimals?: number;
}

export type StepperIssue =
    | 'empty'
    | 'not_a_number'
    | 'too_many_decimals'
    | 'below_min'
    | 'above_max'
    | 'off_step';

export interface StepperValidation {
    valid: boolean;
    issue: StepperIssue | null;
    value: number | null;
}

export interface StepperState {
    text: string;
    value: number | null;
    draft: number | null;
    issue: StepperIssue | null;
    touched: boolean;
}

export type StepperDirection = 1 | -1;

interface ResolvedRules {
    decimals: number;
    factor: number;
    minUnits: number;
    maxUnits: number;
    stepUnits: number;
    maxAlignedUnits: number;
}

export function countDecimals(value: number): number {
    if (!Number.isFinite(value)) {
        return 0;
    }

    const text = String(value);
    const exponent = /e-(\d+)$/i.exec(text);

    if (exponent !== null) {
        const mantissa = text.slice(0, exponent.index);
        const fraction = mantissa.split('.')[1] ?? '';

        return fraction.length + Number(exponent[1]);
    }

    return text.split('.')[1]?.length ?? 0;
}

export function resolveStepperDecimals(rules: StepperRules): number {
    if (rules.decimals !== undefined) {
        return rules.decimals;
    }

    return Math.max(
        countDecimals(rules.min),
        countDecimals(rules.max),
        countDecimals(rules.step),
    );
}

function resolveRules(rules: StepperRules): ResolvedRules {
    if (
        !Number.isFinite(rules.min) ||
        !Number.isFinite(rules.max) ||
        !Number.isFinite(rules.step)
    ) {
        throw new RangeError('Stepper min, max and step must be finite.');
    }

    if (rules.step <= 0) {
        throw new RangeError('Stepper step must be greater than zero.');
    }

    if (rules.min > rules.max) {
        throw new RangeError('Stepper min must not exceed max.');
    }

    const decimals = resolveStepperDecimals(rules);

    if (!Number.isInteger(decimals) || decimals < 0 || decimals > 6) {
        throw new RangeError(
            'Stepper decimals must be an integer from 0 to 6.',
        );
    }

    const isTooFine = [rules.min, rules.max, rules.step].some(
        (bound) => countDecimals(bound) > decimals,
    );

    if (isTooFine) {
        throw new RangeError(
            'Stepper min, max and step are finer than the decimals allow.',
        );
    }

    const factor = 10 ** decimals;
    const minUnits = Math.round(rules.min * factor);
    const maxUnits = Math.round(rules.max * factor);
    const stepUnits = Math.round(rules.step * factor);

    const maxAlignedUnits =
        minUnits + Math.floor((maxUnits - minUnits) / stepUnits) * stepUnits;

    return {
        decimals,
        factor,
        minUnits,
        maxUnits,
        stepUnits,
        maxAlignedUnits,
    };
}

function issueForUnits(
    units: number,
    rules: ResolvedRules,
): StepperIssue | null {
    if (units < rules.minUnits) {
        return 'below_min';
    }

    if (units > rules.maxUnits) {
        return 'above_max';
    }

    if ((units - rules.minUnits) % rules.stepUnits !== 0) {
        return 'off_step';
    }

    return null;
}

function validationFor(units: number, rules: ResolvedRules): StepperValidation {
    const issue = issueForUnits(units, rules);

    return { valid: issue === null, issue, value: units / rules.factor };
}

export function validateStepperValue(
    value: number | null,
    rules: StepperRules,
): StepperValidation {
    if (value === null) {
        return { valid: false, issue: 'empty', value: null };
    }

    if (!Number.isFinite(value)) {
        return { valid: false, issue: 'not_a_number', value: null };
    }

    const resolved = resolveRules(rules);

    if (countDecimals(value) > resolved.decimals) {
        return { valid: false, issue: 'too_many_decimals', value: null };
    }

    return validationFor(Math.round(value * resolved.factor), resolved);
}

export function parseStepperText(
    text: string,
    rules: StepperRules,
): StepperValidation {
    const resolved = resolveRules(rules);
    const trimmed = text.trim().replace(',', '.');

    if (trimmed === '') {
        return { valid: false, issue: 'empty', value: null };
    }

    const match = /^([+-]?)(\d*)(?:\.(\d*))?$/.exec(trimmed);
    const integerPart = match?.[2] ?? '';
    const fractionPart = match?.[3] ?? '';

    if (match === null || (integerPart === '' && fractionPart === '')) {
        return { valid: false, issue: 'not_a_number', value: null };
    }

    if (fractionPart.length > resolved.decimals) {
        return { valid: false, issue: 'too_many_decimals', value: null };
    }

    const sign = match[1] === '-' ? -1 : 1;
    const units =
        Number(integerPart === '' ? '0' : integerPart) * resolved.factor +
        Number(fractionPart.padEnd(resolved.decimals, '0') || '0');

    return validationFor(sign * units, resolved);
}

export function formatStepperValue(
    value: number | null,
    rules: StepperRules,
): string {
    const resolved = resolveRules(rules);

    if (value === null || !Number.isFinite(value)) {
        return '';
    }

    return (Math.round(value * resolved.factor) / resolved.factor).toFixed(
        resolved.decimals,
    );
}

export function canStepStepper(
    value: number | null,
    direction: StepperDirection,
    rules: StepperRules,
): boolean {
    if (value === null || !Number.isFinite(value)) {
        return true;
    }

    const resolved = resolveRules(rules);
    const units = Math.round(value * resolved.factor);

    return direction === 1
        ? units < resolved.maxAlignedUnits
        : units > resolved.minUnits;
}

export function stepStepperValue(
    value: number | null,
    direction: StepperDirection,
    rules: StepperRules,
): number {
    const resolved = resolveRules(rules);

    if (value === null || !Number.isFinite(value)) {
        return resolved.minUnits / resolved.factor;
    }

    const offset = Math.round(value * resolved.factor) - resolved.minUnits;
    const steps =
        direction === 1
            ? Math.floor(offset / resolved.stepUnits) + 1
            : Math.ceil(offset / resolved.stepUnits) - 1;
    const units = Math.min(
        Math.max(
            resolved.minUnits + steps * resolved.stepUnits,
            resolved.minUnits,
        ),
        resolved.maxAlignedUnits,
    );

    return units / resolved.factor;
}

export function stepperIssueMessage(
    issue: StepperIssue,
    rules: StepperRules,
): string {
    const decimals = resolveStepperDecimals(rules);
    const range = `from ${rules.min.toFixed(decimals)} to ${rules.max.toFixed(decimals)} in steps of ${rules.step.toFixed(decimals)}`;

    switch (issue) {
        case 'empty':
            return 'Enter a score.';
        case 'not_a_number':
            return `Enter a number ${range}.`;
        case 'too_many_decimals':
            return decimals === 0
                ? 'Use a whole number.'
                : `Use at most ${decimals} decimal place${decimals === 1 ? '' : 's'}.`;
        case 'below_min':
            return `The lowest allowed value is ${rules.min.toFixed(decimals)}.`;
        case 'above_max':
            return `The highest allowed value is ${rules.max.toFixed(decimals)}.`;
        case 'off_step':
            return `Use a value ${range}.`;
    }
}

export function createStepperState(
    value: number | null,
    rules: StepperRules,
): StepperState {
    return {
        text: formatStepperValue(value, rules),
        value,
        draft: value,
        issue: null,
        touched: false,
    };
}

export function stepperCurrent(state: StepperState): number | null {
    return state.value ?? state.draft;
}

export function stepperTyped(
    state: StepperState,
    text: string,
    rules: StepperRules,
): StepperState {
    const parsed = parseStepperText(text, rules);

    return {
        text,
        value: parsed.valid ? parsed.value : null,
        draft: parsed.value,
        issue: parsed.issue,
        touched: state.touched,
    };
}

export function stepperCommitted(
    state: StepperState,
    rules: StepperRules,
): StepperState {
    const parsed = parseStepperText(state.text, rules);

    if (parsed.valid) {
        return {
            text: formatStepperValue(parsed.value, rules),
            value: parsed.value,
            draft: parsed.value,
            issue: null,
            touched: true,
        };
    }

    return {
        text: state.text,
        value: null,
        draft: parsed.value,
        issue: parsed.issue,
        touched: true,
    };
}

export function stepperStepped(
    state: StepperState,
    direction: StepperDirection,
    rules: StepperRules,
): StepperState {
    const value = stepStepperValue(stepperCurrent(state), direction, rules);

    return {
        text: formatStepperValue(value, rules),
        value,
        draft: value,
        issue: null,
        touched: true,
    };
}

export function stepperSynced(
    state: StepperState,
    value: number | null,
    rules: StepperRules,
): StepperState {
    if (value === state.value) {
        return state;
    }

    return {
        text: formatStepperValue(value, rules),
        value,
        draft: value,
        issue: null,
        touched: state.touched,
    };
}

export function visibleStepperIssue(state: StepperState): StepperIssue | null {
    return state.touched ? state.issue : null;
}
