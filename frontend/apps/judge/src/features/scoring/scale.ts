export interface Scale {
    readonly minT: number;
    readonly maxT: number;
    readonly stepT: number;
}

export interface RawScale {
    readonly min: number;
    readonly max: number;
    readonly step: number;
}

export type TextIssue = 'empty' | 'not_a_number' | 'too_many_decimals';

export type RangeIssue = 'below_min' | 'above_max' | 'off_step';

export type ScoreIssue = TextIssue | RangeIssue;

export type ParsedScore =
    | { readonly ok: true; readonly thousandths: number }
    | { readonly ok: false; readonly issue: TextIssue };

export type ScoreCheck =
    | { readonly valid: true; readonly thousandths: number }
    | { readonly valid: false; readonly issue: ScoreIssue };

export interface StepperRules {
    readonly min: number;
    readonly max: number;
    readonly step: number;
    readonly decimals: number;
}

const THOUSAND = 1000;
const MAX_DECIMALS = 3;
const TOLERANCE = 1e-6;
const DECIMAL_TEXT = /^(\d*)(?:\.(\d*))?$/;

export function exactThousandths(value: number): number | null {
    if (!Number.isFinite(value) || value < 0) {
        return null;
    }

    const thousandths = Math.round(value * THOUSAND);

    return Math.abs(value * THOUSAND - thousandths) < TOLERANCE
        ? thousandths
        : null;
}

export function scaleOf(raw: RawScale): Scale | null {
    const minT = exactThousandths(raw.min);
    const maxT = exactThousandths(raw.max);
    const stepT = exactThousandths(raw.step);

    if (minT === null || maxT === null || stepT === null) {
        return null;
    }

    if (stepT <= 0 || maxT <= 0 || maxT < minT) {
        return null;
    }

    return { minT, maxT, stepT };
}

export function criterionScale(
    scale: Scale,
    maximum: number | undefined,
): Scale | null {
    if (maximum === undefined) {
        return scale;
    }

    const maxT = exactThousandths(maximum);

    return maxT === null || maxT <= scale.minT ? null : { ...scale, maxT };
}

export function parseScoreText(text: string): ParsedScore {
    const trimmed = text.trim().replace(',', '.');

    if (trimmed === '') {
        return { ok: false, issue: 'empty' };
    }

    const match = DECIMAL_TEXT.exec(trimmed);
    const whole = match?.[1] ?? '';
    const fraction = match?.[2] ?? '';

    if (match === null || (whole === '' && fraction === '')) {
        return { ok: false, issue: 'not_a_number' };
    }

    if (fraction.length > MAX_DECIMALS) {
        return { ok: false, issue: 'too_many_decimals' };
    }

    return {
        ok: true,
        thousandths:
            Number(whole === '' ? '0' : whole) * THOUSAND +
            Number(fraction.padEnd(MAX_DECIMALS, '0')),
    };
}

export function checkScore(
    thousandths: number,
    scale: Scale,
): RangeIssue | null {
    if (thousandths < scale.minT) {
        return 'below_min';
    }

    if (thousandths > scale.maxT) {
        return 'above_max';
    }

    return (thousandths - scale.minT) % scale.stepT === 0 ? null : 'off_step';
}

export function validateScoreText(text: string, scale: Scale): ScoreCheck {
    const parsed = parseScoreText(text);

    if (!parsed.ok) {
        return { valid: false, issue: parsed.issue };
    }

    const issue = checkScore(parsed.thousandths, scale);

    return issue === null
        ? { valid: true, thousandths: parsed.thousandths }
        : { valid: false, issue };
}

export function decimalsOf(scale: Scale): number {
    for (let decimals = 0; decimals < MAX_DECIMALS; decimals += 1) {
        const unit = 10 ** (MAX_DECIMALS - decimals);

        if (
            scale.minT % unit === 0 &&
            scale.maxT % unit === 0 &&
            scale.stepT % unit === 0
        ) {
            return decimals;
        }
    }

    return MAX_DECIMALS;
}

export function formatThousandths(
    thousandths: number,
    decimals: number,
): string {
    const whole = Math.floor(thousandths / THOUSAND);

    if (decimals <= 0) {
        return String(whole);
    }

    const fraction = String(thousandths % THOUSAND)
        .padStart(MAX_DECIMALS, '0')
        .slice(0, decimals);

    return `${whole}.${fraction}`;
}

export function formatScore(thousandths: number, scale: Scale): string {
    return formatThousandths(thousandths, decimalsOf(scale));
}

export function describeScale(scale: Scale): string {
    return `${formatScore(scale.minT, scale)} to ${formatScore(scale.maxT, scale)} in steps of ${formatScore(scale.stepT, scale)}`;
}

export function scaleMaximum(scale: Scale): string {
    return String(scale.maxT / THOUSAND);
}

export function scoreIssueMessage(
    issue: ScoreIssue,
    scale: Scale,
    criterionName?: string,
): string {
    switch (issue) {
        case 'empty':
            return 'Enter a score.';
        case 'not_a_number':
            return `Enter a number ${describeScale(scale)}.`;
        case 'too_many_decimals':
            return decimalsOf(scale) === 0
                ? 'Use a whole number.'
                : `Use at most ${decimalsOf(scale)} decimal ${decimalsOf(scale) === 1 ? 'place' : 'places'}.`;
        case 'below_min':
            return `The lowest score is ${formatScore(scale.minT, scale)}.`;
        case 'above_max':
            return criterionName === undefined
                ? `The highest score is ${formatScore(scale.maxT, scale)}.`
                : `The highest score for ${criterionName} is ${scaleMaximum(scale)}.`;
        case 'off_step':
            return `Use a score ${describeScale(scale)}.`;
    }
}

export function stepperRulesOf(scale: Scale): StepperRules {
    return {
        min: scale.minT / THOUSAND,
        max: scale.maxT / THOUSAND,
        step: scale.stepT / THOUSAND,
        decimals: decimalsOf(scale),
    };
}
