import { describe, expect, it } from 'vite-plus/test';
import {
    checkScore,
    decimalsOf,
    exactThousandths,
    formatScore,
    formatThousandths,
    parseScoreText,
    scaleMaximum,
    scaleOf,
    criterionScale,
    scoreIssueMessage,
    stepperRulesOf,
    validateScoreText,
    type Scale,
    type ScoreIssue,
} from './scale';

function scaleFor(min: number, max: number, step: number): Scale {
    const scale = scaleOf({ min, max, step });

    if (scale === null) {
        throw new Error('The test scale is invalid.');
    }

    return scale;
}

describe('exact thousandths', () => {
    it('reads decimals without float drift', () => {
        expect(exactThousandths(0)).toBe(0);
        expect(exactThousandths(0.5)).toBe(500);
        expect(exactThousandths(8.285)).toBe(8285);
        expect(exactThousandths(0.1 + 0.2)).toBe(300);
        expect(exactThousandths(99999.999)).toBe(99_999_999);
    });

    it('refuses what is not a whole number of thousandths', () => {
        expect(exactThousandths(8.2851)).toBeNull();
        expect(exactThousandths(-1)).toBeNull();
        expect(exactThousandths(Number.NaN)).toBeNull();
        expect(exactThousandths(Number.POSITIVE_INFINITY)).toBeNull();
    });
});

describe('scale', () => {
    it('is built from the server numbers in integer thousandths', () => {
        expect(scaleOf({ min: 0, max: 10, step: 0.5 })).toEqual({
            minT: 0,
            maxT: 10_000,
            stepT: 500,
        });
    });

    it('is refused when it cannot be used', () => {
        expect(scaleOf({ min: 0, max: 10, step: 0 })).toBeNull();
        expect(scaleOf({ min: 5, max: 2, step: 1 })).toBeNull();
        expect(scaleOf({ min: 0, max: 0, step: 1 })).toBeNull();
        expect(scaleOf({ min: 0, max: 10, step: 0.0005 })).toBeNull();
        expect(scaleOf({ min: -1, max: 10, step: 1 })).toBeNull();
    });
});

describe('score text', () => {
    it.each([
        ['8', 8000],
        ['8.5', 8500],
        ['8,5', 8500],
        [' 9.125 ', 9125],
        ['.5', 500],
        ['8.', 8000],
        ['0', 0],
        ['007', 7000],
    ])('parses %j as %i thousandths', (text, expected) => {
        expect(parseScoreText(text)).toEqual({
            ok: true,
            thousandths: expected,
        });
    });

    it.each([
        ['', 'empty'],
        ['   ', 'empty'],
        ['abc', 'not_a_number'],
        ['8.5.1', 'not_a_number'],
        ['-1', 'not_a_number'],
        ['+1', 'not_a_number'],
        ['1e3', 'not_a_number'],
        ['.', 'not_a_number'],
        ['8.5001', 'too_many_decimals'],
        ['1,2,3', 'not_a_number'],
    ] as const)('refuses %j as %s', (text, issue) => {
        expect(parseScoreText(text)).toEqual({ ok: false, issue });
    });
});

describe('score validation matrix', () => {
    const half = scaleFor(0, 10, 0.5);
    const whole = scaleFor(0, 100, 1);
    const fine = scaleFor(0, 10, 0.125);
    const offset = scaleFor(1, 5, 0.5);

    const cases: ReadonlyArray<
        readonly [string, Scale, string, ScoreIssue | null]
    > = [
        ['half step, minimum', half, '0', null],
        ['half step, maximum', half, '10', null],
        ['half step, on step', half, '8.5', null],
        ['half step, off step', half, '8.3', 'off_step'],
        ['half step, above maximum', half, '10.5', 'above_max'],
        ['half step, just above maximum', half, '10.001', 'above_max'],
        ['half step, too many decimals', half, '8.5001', 'too_many_decimals'],
        ['half step, quarter', half, '8.25', 'off_step'],
        ['whole step, on step', whole, '86', null],
        ['whole step, half', whole, '86.5', 'off_step'],
        ['whole step, above maximum', whole, '101', 'above_max'],
        ['eighth step, on step', fine, '1.125', null],
        ['eighth step, off step', fine, '1.126', 'off_step'],
        ['offset minimum, below it', offset, '0.5', 'below_min'],
        ['offset minimum, at it', offset, '1', null],
        ['offset minimum, counted from it', offset, '1.5', null],
        ['offset minimum, maximum', offset, '5', null],
        ['empty', half, '', 'empty'],
        ['text', half, 'ten', 'not_a_number'],
    ];

    it.each(cases)('%s', (_name, scale, text, issue) => {
        const result = validateScoreText(text, scale);

        if (issue === null) {
            expect(result.valid).toBe(true);
        } else {
            expect(result).toEqual({ valid: false, issue });
        }
    });

    it('checks range before step, like the server', () => {
        expect(checkScore(10_250, half)).toBe('above_max');
        expect(checkScore(250, half)).toBe('off_step');
        expect(checkScore(500, offset)).toBe('below_min');
    });

    it('counts steps from the minimum with integers only', () => {
        const odd = scaleFor(0, 1, 0.1);

        for (let thousandths = 0; thousandths <= 1000; thousandths += 100) {
            expect(checkScore(thousandths, odd)).toBeNull();
        }

        expect(checkScore(300, odd)).toBeNull();
        expect(checkScore(350, odd)).toBe('off_step');
    });
});

describe('formatting', () => {
    it('shows as many decimals as the scale needs', () => {
        expect(decimalsOf(scaleFor(0, 10, 0.5))).toBe(1);
        expect(decimalsOf(scaleFor(0, 100, 1))).toBe(0);
        expect(decimalsOf(scaleFor(0, 10, 0.125))).toBe(3);
        expect(decimalsOf(scaleFor(0, 10, 0.25))).toBe(2);
        expect(formatScore(9000, scaleFor(0, 10, 0.5))).toBe('9.0');
        expect(formatScore(8500, scaleFor(0, 10, 0.5))).toBe('8.5');
        expect(formatScore(86_000, scaleFor(0, 100, 1))).toBe('86');
        expect(formatThousandths(1125, 3)).toBe('1.125');
        expect(formatThousandths(5, 3)).toBe('0.005');
    });

    it('describes the scale and each issue in plain words', () => {
        const half = scaleFor(0, 10, 0.5);

        expect(scoreIssueMessage('off_step', half)).toBe(
            'Use a score 0.0 to 10.0 in steps of 0.5.',
        );
        expect(scoreIssueMessage('above_max', half)).toBe(
            'The highest score is 10.0.',
        );
        expect(scoreIssueMessage('below_min', half)).toBe(
            'The lowest score is 0.0.',
        );
        expect(scoreIssueMessage('empty', half)).toBe('Enter a score.');
        expect(scoreIssueMessage('too_many_decimals', half)).toBe(
            'Use at most 1 decimal place.',
        );
        expect(
            scoreIssueMessage('too_many_decimals', scaleFor(0, 100, 1)),
        ).toBe('Use a whole number.');
        expect(scoreIssueMessage('not_a_number', half)).toContain(
            'Enter a number',
        );
    });

    it('hands the stepper exact rules', () => {
        expect(stepperRulesOf(scaleFor(0, 10, 0.5))).toEqual({
            min: 0,
            max: 10,
            step: 0.5,
            decimals: 1,
        });
    });

    it('names the scale maximum without trailing zeros', () => {
        expect(scaleMaximum(scaleFor(0, 10, 0.5))).toBe('10');
        expect(scaleMaximum(scaleFor(1, 7.5, 0.25))).toBe('7.5');
    });

    it('gives a criterion scored out of its weight its own maximum', () => {
        const round = scaleFor(0, 100, 0.5);
        const technique = criterionScale(round, 40);

        expect(technique).toEqual({ minT: 0, maxT: 40_000, stepT: 500 });
        expect(criterionScale(round, undefined)).toBe(round);
        expect(criterionScale(round, 0)).toBeNull();
        expect(criterionScale(round, 33.3333)).toBeNull();

        if (technique === null) {
            throw new Error('The criterion scale is invalid.');
        }

        expect(validateScoreText('40', technique)).toEqual({
            valid: true,
            thousandths: 40_000,
        });
        expect(validateScoreText('40.5', technique)).toEqual({
            valid: false,
            issue: 'above_max',
        });
        expect(validateScoreText('8.3', technique)).toEqual({
            valid: false,
            issue: 'off_step',
        });
        expect(scoreIssueMessage('above_max', technique, 'Technique')).toBe(
            'The highest score for Technique is 40.',
        );
        expect(stepperRulesOf(technique).max).toBe(40);
    });
});
