import type { Scale } from './scale';

export interface WeightedCriterion {
    readonly id: number;
    readonly weightHundredths: number;
}

export interface WeightedTotal {
    readonly numerator: number;
    readonly denominator: number;
    readonly tenths: number;
    readonly scored: number;
    readonly of: number;
    readonly complete: boolean;
}

const HUNDRED = 100;
const TENTH_FACTOR = 10;
const TOLERANCE = 1e-6;

export function weightHundredthsOf(weight: number): number | null {
    if (!Number.isFinite(weight) || weight <= 0) {
        return null;
    }

    const hundredths = Math.round(weight * HUNDRED);

    return Math.abs(weight * HUNDRED - hundredths) < TOLERANCE
        ? hundredths
        : null;
}

export function roundHalfUpDiv(numerator: number, denominator: number): number {
    const doubled = 2 * numerator + denominator;
    const divisor = 2 * denominator;

    return (doubled - (doubled % divisor)) / divisor;
}

export function weightedTotal(
    criteria: readonly WeightedCriterion[],
    scale: Scale,
    values: ReadonlyMap<number, number>,
): WeightedTotal {
    let numerator = 0;
    let scored = 0;

    for (const criterion of criteria) {
        const value = values.get(criterion.id);

        if (value === undefined) {
            continue;
        }

        numerator += value * criterion.weightHundredths;
        scored += 1;
    }

    return {
        numerator,
        denominator: scale.maxT * HUNDRED,
        tenths: roundHalfUpDiv(numerator, scale.maxT * TENTH_FACTOR),
        scored,
        of: criteria.length,
        complete: criteria.length > 0 && scored === criteria.length,
    };
}

export function formatTenths(tenths: number): string {
    return `${Math.floor(tenths / TENTH_FACTOR)}.${tenths % TENTH_FACTOR}`;
}

export function formatTotal(total: WeightedTotal): string {
    return formatTenths(total.tenths);
}
