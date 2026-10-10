import { describe, expect, it } from 'vite-plus/test';
import {
    canMoveDown,
    canMoveUp,
    defaultSortableLabels,
    indexAtPoint,
    isValidIndex,
    moveItem,
} from './reorder';

describe('moveItem', () => {
    const ranks = ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'];

    it('moves an item down and up', () => {
        expect(moveItem(ranks, 0, 2)).toEqual([
            'CEAT',
            'CEAS',
            'BC',
            'SHS',
            'CHS',
        ]);
        expect(moveItem(ranks, 4, 1)).toEqual([
            'BC',
            'CHS',
            'CEAT',
            'CEAS',
            'SHS',
        ]);
        expect(moveItem(ranks, 1, 2)).toEqual([
            'BC',
            'CEAS',
            'CEAT',
            'SHS',
            'CHS',
        ]);
    });

    it('never mutates its input', () => {
        const input = [...ranks];

        moveItem(input, 0, 4);

        expect(input).toEqual(ranks);
    });

    it('returns an equal copy when nothing moves', () => {
        const same = moveItem(ranks, 2, 2);

        expect(same).toEqual(ranks);
        expect(same).not.toBe(ranks);
    });

    it('clamps the target into the list', () => {
        expect(moveItem(ranks, 2, -5)).toEqual([
            'CEAS',
            'BC',
            'CEAT',
            'SHS',
            'CHS',
        ]);
        expect(moveItem(ranks, 2, 99)).toEqual([
            'BC',
            'CEAT',
            'SHS',
            'CHS',
            'CEAS',
        ]);
        expect(moveItem(ranks, 0, 1.9)).toEqual([
            'CEAT',
            'BC',
            'CEAS',
            'SHS',
            'CHS',
        ]);
    });

    it('ignores an invalid source or target', () => {
        expect(moveItem(ranks, -1, 2)).toEqual(ranks);
        expect(moveItem(ranks, 5, 2)).toEqual(ranks);
        expect(moveItem(ranks, 1.5, 2)).toEqual(ranks);
        expect(moveItem(ranks, 1, Number.NaN)).toEqual(ranks);
        expect(moveItem([], 0, 0)).toEqual([]);
    });

    it('keeps duplicate values and object identity', () => {
        const first = { id: 1 };
        const second = { id: 2 };
        const moved = moveItem([first, second], 0, 1);

        expect(moved[0]).toBe(second);
        expect(moved[1]).toBe(first);
        expect(moveItem([1, 1, 2], 2, 0)).toEqual([2, 1, 1]);
    });
});

describe('index guards', () => {
    it('validates an index against a length', () => {
        expect(isValidIndex(3, 0)).toBe(true);
        expect(isValidIndex(3, 2)).toBe(true);
        expect(isValidIndex(3, 3)).toBe(false);
        expect(isValidIndex(3, -1)).toBe(false);
        expect(isValidIndex(3, 0.5)).toBe(false);
        expect(isValidIndex(0, 0)).toBe(false);
    });

    it('knows the ends of the list', () => {
        expect(canMoveUp(3, 0)).toBe(false);
        expect(canMoveUp(3, 1)).toBe(true);
        expect(canMoveDown(3, 2)).toBe(false);
        expect(canMoveDown(3, 1)).toBe(true);
        expect(canMoveUp(3, 9)).toBe(false);
        expect(canMoveDown(3, -1)).toBe(false);
        expect(canMoveUp(1, 0)).toBe(false);
        expect(canMoveDown(1, 0)).toBe(false);
    });
});

describe('indexAtPoint', () => {
    const tops = [100, 160, 220, 280];

    it('picks the row under the pointer', () => {
        expect(indexAtPoint(tops, 100)).toBe(0);
        expect(indexAtPoint(tops, 159)).toBe(0);
        expect(indexAtPoint(tops, 160)).toBe(1);
        expect(indexAtPoint(tops, 250)).toBe(2);
    });

    it('clamps above the first and below the last row', () => {
        expect(indexAtPoint(tops, 10)).toBe(0);
        expect(indexAtPoint(tops, 900)).toBe(3);
        expect(indexAtPoint([], 50)).toBe(0);
    });
});

describe('default labels', () => {
    it('name the item in every control', () => {
        expect(defaultSortableLabels.moveUp('BC')).toBe('Move BC up');
        expect(defaultSortableLabels.moveDown('BC')).toBe('Move BC down');
        expect(defaultSortableLabels.dragHandle('BC')).toBe(
            'Drag BC to reorder',
        );
        expect(defaultSortableLabels.moved('BC', 2, 5)).toBe(
            'BC moved to position 2 of 5',
        );
    });
});
