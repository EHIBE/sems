import { describe, expect, it } from 'vite-plus/test';
import { movedCell, sheetCellId, sheetMoveOf, type SheetKey } from './sheet';

function key(name: string, overrides: Partial<SheetKey> = {}): SheetKey {
    return {
        key: name,
        shiftKey: false,
        caretAtStart: true,
        caretAtEnd: true,
        ...overrides,
    };
}

describe('score sheet keyboard', () => {
    it('moves down on Enter and up on Shift+Enter like a spreadsheet', () => {
        expect(sheetMoveOf(key('Enter'))).toBe('down');
        expect(sheetMoveOf(key('Enter', { shiftKey: true }))).toBe('up');
        expect(sheetMoveOf(key('ArrowDown'))).toBe('down');
        expect(sheetMoveOf(key('ArrowUp'))).toBe('up');
    });

    it('moves across only when the caret is at the edge of the typed value', () => {
        expect(sheetMoveOf(key('ArrowLeft'))).toBe('left');
        expect(sheetMoveOf(key('ArrowRight'))).toBe('right');
        expect(sheetMoveOf(key('ArrowLeft', { caretAtStart: false }))).toBe(
            null,
        );
        expect(sheetMoveOf(key('ArrowRight', { caretAtEnd: false }))).toBe(
            null,
        );
    });

    it('leaves Tab and typing to the browser', () => {
        expect(sheetMoveOf(key('Tab'))).toBe(null);
        expect(sheetMoveOf(key('8'))).toBe(null);
        expect(sheetMoveOf(key('Escape'))).toBe(null);
    });

    it('stays inside the sheet', () => {
        const size = { rows: 5, columns: 3 };

        expect(movedCell({ row: 0, column: 0 }, 'down', size)).toEqual({
            row: 1,
            column: 0,
        });
        expect(movedCell({ row: 4, column: 2 }, 'right', size)).toBe(null);
        expect(movedCell({ row: 4, column: 2 }, 'down', size)).toBe(null);
        expect(movedCell({ row: 0, column: 0 }, 'up', size)).toBe(null);
        expect(movedCell({ row: 0, column: 0 }, 'left', size)).toBe(null);
        expect(
            movedCell({ row: 27, column: 1 }, 'up', {
                rows: 28,
                columns: 4,
            }),
        ).toEqual({ row: 26, column: 1 });
    });

    it('names each cell by round, row and column', () => {
        expect(sheetCellId(7, { row: 2, column: 1 })).toBe('sheet-7-2-1');
    });
});
