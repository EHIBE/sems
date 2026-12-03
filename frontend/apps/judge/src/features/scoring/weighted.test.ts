import { describe, expect, it } from 'vite-plus/test';
import { scaleOf, type Scale } from './scale';
import {
    formatMaximum,
    formatTenths,
    formatTotal,
    roundHalfUpDiv,
    weightedTotal,
    weightHundredthsOf,
    weightsAddUp,
    type WeightedCriterion,
} from './weighted';

function scaleFor(min: number, max: number, step: number): Scale {
    const scale = scaleOf({ min, max, step });

    if (scale === null) {
        throw new Error('The test scale is invalid.');
    }

    return scale;
}

const wireframe: WeightedCriterion[] = [
    { id: 1, weightHundredths: 3000 },
    { id: 2, weightHundredths: 4000 },
    { id: 3, weightHundredths: 3000 },
];

function valuesOf(
    ...pairs: Array<[number, number]>
): ReadonlyMap<number, number> {
    return new Map(pairs);
}

describe('weights', () => {
    it('are read as exact hundredths', () => {
        expect(weightHundredthsOf(30)).toBe(3000);
        expect(weightHundredthsOf(33.33)).toBe(3333);
        expect(weightHundredthsOf(0.01)).toBe(1);
    });

    it('are refused when they are not', () => {
        expect(weightHundredthsOf(33.333)).toBeNull();
        expect(weightHundredthsOf(0)).toBeNull();
        expect(weightHundredthsOf(-5)).toBeNull();
        expect(weightHundredthsOf(Number.NaN)).toBeNull();
    });
});

describe('weighted total', () => {
    it('reproduces the wireframe example: 9.0, 8.5 and 8.5 give 86.5', () => {
        const total = weightedTotal(
            wireframe,
            scaleFor(0, 10, 0.5),
            valuesOf([1, 9000], [2, 8500], [3, 8500]),
        );

        expect(total.numerator).toBe(86_500_000);
        expect(total.denominator).toBe(1_000_000);
        expect(total.tenths).toBe(865);
        expect(formatTotal(total)).toBe('86.5');
        expect(total.complete).toBe(true);
        expect(total.scored).toBe(3);
        expect(total.of).toBe(3);
    });

    it('is 100 for the top mark everywhere and 0 for the bottom mark', () => {
        const scale = scaleFor(0, 10, 0.5);

        expect(
            weightedTotal(
                wireframe,
                scale,
                valuesOf([1, 10_000], [2, 10_000], [3, 10_000]),
            ).tenths,
        ).toBe(1000);
        expect(
            weightedTotal(wireframe, scale, valuesOf([1, 0], [2, 0], [3, 0]))
                .tenths,
        ).toBe(0);
    });

    it('is a running total while criteria are still missing', () => {
        const total = weightedTotal(
            wireframe,
            scaleFor(0, 10, 0.5),
            valuesOf([1, 9000], [2, 8500]),
        );

        expect(total.complete).toBe(false);
        expect(total.scored).toBe(2);
        expect(formatTotal(total)).toBe('61.0');
    });

    it('is zero when nothing is scored and never complete without criteria', () => {
        const scale = scaleFor(0, 10, 0.5);

        expect(weightedTotal(wireframe, scale, valuesOf()).tenths).toBe(0);
        expect(weightedTotal([], scale, valuesOf()).complete).toBe(false);
    });

    it('rounds half up on one decimal, exactly', () => {
        const scale = scaleFor(0, 10, 0.125);
        const criteria: WeightedCriterion[] = [
            { id: 1, weightHundredths: 10_000 },
        ];

        expect(weightedTotal(criteria, scale, valuesOf([1, 8125])).tenths).toBe(
            813,
        );
        expect(
            formatTotal(weightedTotal(criteria, scale, valuesOf([1, 8125]))),
        ).toBe('81.3');
        expect(weightedTotal(criteria, scale, valuesOf([1, 8124])).tenths).toBe(
            812,
        );
        expect(weightedTotal(criteria, scale, valuesOf([1, 8126])).tenths).toBe(
            813,
        );
    });

    it('never drifts with weights that do not divide evenly', () => {
        const scale = scaleFor(0, 10, 0.5);
        const thirds: WeightedCriterion[] = [
            { id: 1, weightHundredths: 3333 },
            { id: 2, weightHundredths: 3333 },
            { id: 3, weightHundredths: 3334 },
        ];

        expect(
            weightedTotal(
                thirds,
                scale,
                valuesOf([1, 10_000], [2, 10_000], [3, 10_000]),
            ).tenths,
        ).toBe(1000);
        expect(
            weightedTotal(
                thirds,
                scale,
                valuesOf([1, 5000], [2, 5000], [3, 5000]),
            ).tenths,
        ).toBe(500);
    });

    it('divides by the scale maximum, not by a fixed ten', () => {
        const total = weightedTotal(
            [
                { id: 1, weightHundredths: 5000 },
                { id: 2, weightHundredths: 5000 },
            ],
            scaleFor(0, 100, 1),
            valuesOf([1, 90_000], [2, 80_000]),
        );

        expect(formatTotal(total)).toBe('85.0');
    });
});

describe('the real maximum', () => {
    const scale = scaleFor(0, 10, 0.5);

    function weightsOf(...weights: number[]): WeightedCriterion[] {
        return weights.map((weight, index) => ({
            id: index + 1,
            weightHundredths: weight * 100,
        }));
    }

    function full(criteria: WeightedCriterion[]): ReadonlyMap<number, number> {
        return new Map(criteria.map((criterion) => [criterion.id, scale.maxT]));
    }

    it.each([
        [[30, 40, 30], 1000, '100', true],
        [[30, 30, 30], 900, '90', false],
        [[40, 40, 30], 1100, '110', false],
    ] as const)(
        'is what full marks reach when the weights are %j',
        (weights, maxTenths, label, addsUp) => {
            const criteria = weightsOf(...weights);
            const empty = weightedTotal(criteria, scale, new Map());
            const top = weightedTotal(criteria, scale, full(criteria));

            expect(empty.maxTenths).toBe(maxTenths);
            expect(top.tenths).toBe(maxTenths);
            expect(formatMaximum(empty)).toBe(label);
            expect(weightsAddUp(empty)).toBe(addsUp);
        },
    );

    it('keeps a tenth when the weights do not end in a whole point', () => {
        const total = weightedTotal(
            [{ id: 1, weightHundredths: 9950 }],
            scale,
            new Map(),
        );

        expect(formatMaximum(total)).toBe('99.5');
        expect(weightsAddUp(total)).toBe(false);
    });

    it('does not warn about a round with no criteria', () => {
        expect(weightsAddUp(weightedTotal([], scale, new Map()))).toBe(true);
    });
});

describe('rounding helpers', () => {
    it('rounds half up for non-negative integers', () => {
        expect(roundHalfUpDiv(5, 10)).toBe(1);
        expect(roundHalfUpDiv(4, 10)).toBe(0);
        expect(roundHalfUpDiv(15, 10)).toBe(2);
        expect(roundHalfUpDiv(14, 10)).toBe(1);
        expect(roundHalfUpDiv(0, 7)).toBe(0);
        expect(roundHalfUpDiv(86_500_000, 100_000)).toBe(865);
    });

    it('formats tenths', () => {
        expect(formatTenths(0)).toBe('0.0');
        expect(formatTenths(865)).toBe('86.5');
        expect(formatTenths(1000)).toBe('100.0');
        expect(formatTenths(7)).toBe('0.7');
    });
});

describe('weighted total out of the weight', () => {
    const round = scaleFor(0, 100, 0.5);
    const outOfWeight: WeightedCriterion[] = [
        { id: 1, weightHundredths: 4000, scale: scaleFor(0, 40, 0.5) },
        { id: 2, weightHundredths: 3500, scale: scaleFor(0, 35, 0.5) },
        { id: 3, weightHundredths: 2500, scale: scaleFor(0, 25, 0.5) },
    ];

    it('sums 34, 28 and 20 out of 40, 35 and 25 into 82.0', () => {
        const total = weightedTotal(
            outOfWeight,
            round,
            valuesOf([1, 34000], [2, 28000], [3, 20000]),
        );

        expect(formatTotal(total)).toBe('82.0');
        expect(formatMaximum(total)).toBe('100');
        expect(total.complete).toBe(true);
    });

    it('matches 8.5, 8 and 8 on a 0 to 10 scale', () => {
        const tenScale: WeightedCriterion[] = outOfWeight.map(
            ({ id, weightHundredths }) => ({ id, weightHundredths }),
        );

        expect(
            weightedTotal(
                tenScale,
                scaleFor(0, 10, 0.5),
                valuesOf([1, 8500], [2, 8000], [3, 8000]),
            ).tenths,
        ).toBe(820);
    });

    it('scores a weight of 0.01 out of 0.01', () => {
        const total = weightedTotal(
            [
                { id: 1, weightHundredths: 1, scale: scaleFor(0, 0.01, 0.01) },
                {
                    id: 2,
                    weightHundredths: 9999,
                    scale: scaleFor(0, 99.99, 0.01),
                },
            ],
            round,
            valuesOf([1, 10], [2, 50000]),
        );

        expect(total.tenths).toBe(500);
        expect(formatMaximum(total)).toBe('100');
    });

    it('keeps the shared maximum when every criterion has the same one', () => {
        const total = weightedTotal(
            [
                { id: 1, weightHundredths: 5000, scale: scaleFor(0, 50, 0.5) },
                { id: 2, weightHundredths: 5000, scale: scaleFor(0, 50, 0.5) },
            ],
            round,
            valuesOf([1, 40000], [2, 30000]),
        );

        expect(total.denominator).toBe(5_000_000);
        expect(total.tenths).toBe(700);
    });
});
