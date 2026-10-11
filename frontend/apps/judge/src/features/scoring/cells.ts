export interface CellRef {
    readonly entryId: number;
    readonly criterionId: number;
}

export type CellValues = Readonly<Record<string, number>>;

export function cellKey(entryId: number, criterionId: number): string {
    return `${entryId}:${criterionId}`;
}

export function parseCellKey(key: string): CellRef | null {
    const [entry, criterion, extra] = key.split(':');

    if (entry === undefined || criterion === undefined || extra !== undefined) {
        return null;
    }

    const entryId = Number(entry);
    const criterionId = Number(criterion);

    if (
        !Number.isInteger(entryId) ||
        !Number.isInteger(criterionId) ||
        entryId < 1 ||
        criterionId < 1
    ) {
        return null;
    }

    return { entryId, criterionId };
}

export function mergeCells(
    base: CellValues,
    overlay: CellValues,
): Record<string, number> {
    return { ...base, ...overlay };
}

export function cellsOfEntry(
    values: CellValues,
    entryId: number,
    criterionIds: readonly number[],
): Map<number, number> {
    const cells = new Map<number, number>();

    for (const criterionId of criterionIds) {
        const value = values[cellKey(entryId, criterionId)];

        if (value !== undefined) {
            cells.set(criterionId, value);
        }
    }

    return cells;
}

export function differingCells(
    candidate: CellValues,
    reference: CellValues,
): Record<string, number> {
    const differing: Record<string, number> = {};

    for (const [key, value] of Object.entries(candidate)) {
        if (reference[key] !== value) {
            differing[key] = value;
        }
    }

    return differing;
}
