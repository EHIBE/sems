import type { Scale } from './scale';

export interface WeightedCriterion {
    readonly id: number;
    readonly weightHundredths: number;
    readonly scale?: Scale;
}

export interface WeightedTotal {
    readonly numerator: number;
    readonly denominator: number;
    readonly tenths: number;
    readonly scored: number;
    readonly of: number;
    readonly complete: boolean;
    readonly maxTenths: number;
    readonly weightHundredths: number;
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

function greatestCommonDivisor(left: number, right: number): number {
    return right === 0 ? left : greatestCommonDivisor(right, left % right);
}

export function criterionMaximum(
    criterion: WeightedCriterion,
    scale: Scale,
): number {
    return (criterion.scale ?? scale).maxT;
}

export function commonMaximum(
    criteria: readonly WeightedCriterion[],
    scale: Scale,
): number {
    const maximums = new Set(
        criteria.map((criterion) => criterionMaximum(criterion, scale)),
    );

    if (maximums.size <= 1) {
        return maximums.values().next().value ?? scale.maxT;
    }

    return criteria.reduce((common, criterion) => {
        const maximum = criterionMaximum(criterion, scale);
        const reduced =
            maximum /
            greatestCommonDivisor(criterion.weightHundredths, maximum);

        return (common / greatestCommonDivisor(common, reduced)) * reduced;
    }, 1);
}

function coefficient(
    criterion: WeightedCriterion,
    scale: Scale,
    common: number,
): number {
    const maximum = criterionMaximum(criterion, scale);
    const divisor = greatestCommonDivisor(criterion.weightHundredths, maximum);

    return (
        (criterion.weightHundredths / divisor) * ((common * divisor) / maximum)
    );
}

export function weightedTotal(
    criteria: readonly WeightedCriterion[],
    scale: Scale,
    values: ReadonlyMap<number, number>,
): WeightedTotal {
    const common = commonMaximum(criteria, scale);
    let numerator = 0;
    let maxNumerator = 0;
    let scored = 0;
    let weightHundredths = 0;

    for (const criterion of criteria) {
        const weight = coefficient(criterion, scale, common);

        weightHundredths += criterion.weightHundredths;
        maxNumerator += weight * criterionMaximum(criterion, scale);

        const value = values.get(criterion.id);

        if (value === undefined) {
            continue;
        }

        numerator += value * weight;
        scored += 1;
    }

    return {
        numerator,
        denominator: common * HUNDRED,
        tenths: roundHalfUpDiv(numerator, common * TENTH_FACTOR),
        scored,
        of: criteria.length,
        complete: criteria.length > 0 && scored === criteria.length,
        maxTenths: roundHalfUpDiv(maxNumerator, common * TENTH_FACTOR),
        weightHundredths,
    };
}

export function formatTenths(tenths: number): string {
    return `${Math.floor(tenths / TENTH_FACTOR)}.${tenths % TENTH_FACTOR}`;
}

export function formatTotal(total: WeightedTotal): string {
    return formatTenths(total.tenths);
}

export function formatMaximum(total: WeightedTotal): string {
    return total.maxTenths % TENTH_FACTOR === 0
        ? String(total.maxTenths / TENTH_FACTOR)
        : formatTenths(total.maxTenths);
}

export function weightsAddUp(total: WeightedTotal): boolean {
    return total.of === 0 || total.weightHundredths === HUNDRED * HUNDRED;
}
