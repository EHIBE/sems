export interface SortableLabels {
    moveUp: (name: string) => string;
    moveDown: (name: string) => string;
    dragHandle: (name: string) => string;
    moved: (name: string, position: number, total: number) => string;
    list: string;
}

export const defaultSortableLabels: SortableLabels = {
    moveUp: (name) => `Move ${name} up`,
    moveDown: (name) => `Move ${name} down`,
    dragHandle: (name) => `Drag ${name} to reorder`,
    moved: (name, position, total) =>
        `${name} moved to position ${position} of ${total}`,
    list: 'Reorderable list',
};

export function isValidIndex(length: number, index: number): boolean {
    return Number.isInteger(index) && index >= 0 && index < length;
}

export function moveItem<T>(
    items: readonly T[],
    from: number,
    to: number,
): T[] {
    const next = [...items];

    if (!isValidIndex(next.length, from) || !Number.isFinite(to)) {
        return next;
    }

    const target = Math.min(Math.max(Math.trunc(to), 0), next.length - 1);

    next.splice(target, 0, ...next.splice(from, 1));

    return next;
}

export function canMoveUp(length: number, index: number): boolean {
    return isValidIndex(length, index) && index > 0;
}

export function canMoveDown(length: number, index: number): boolean {
    return isValidIndex(length, index) && index < length - 1;
}

export function indexAtPoint(tops: readonly number[], y: number): number {
    let index = 0;

    tops.forEach((top, position) => {
        if (top <= y) {
            index = position;
        }
    });

    return index;
}
