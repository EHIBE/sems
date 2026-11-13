export interface SheetCell {
    readonly row: number;
    readonly column: number;
}

export interface SheetSize {
    readonly rows: number;
    readonly columns: number;
}

export type SheetMove = 'up' | 'down' | 'left' | 'right';

export interface SheetKey {
    readonly key: string;
    readonly shiftKey: boolean;
    readonly caretAtStart: boolean;
    readonly caretAtEnd: boolean;
}

export function sheetMoveOf(input: SheetKey): SheetMove | null {
    switch (input.key) {
        case 'Enter':
            return input.shiftKey ? 'up' : 'down';
        case 'ArrowUp':
            return 'up';
        case 'ArrowDown':
            return 'down';
        case 'ArrowLeft':
            return input.caretAtStart ? 'left' : null;
        case 'ArrowRight':
            return input.caretAtEnd ? 'right' : null;
        default:
            return null;
    }
}

export function movedCell(
    from: SheetCell,
    move: SheetMove,
    size: SheetSize,
): SheetCell | null {
    const next = {
        up: { row: from.row - 1, column: from.column },
        down: { row: from.row + 1, column: from.column },
        left: { row: from.row, column: from.column - 1 },
        right: { row: from.row, column: from.column + 1 },
    }[move];

    const inside =
        next.row >= 0 &&
        next.row < size.rows &&
        next.column >= 0 &&
        next.column < size.columns;

    return inside ? next : null;
}

export function sheetCellId(roundId: number, cell: SheetCell): string {
    return `sheet-${roundId}-${cell.row}-${cell.column}`;
}
