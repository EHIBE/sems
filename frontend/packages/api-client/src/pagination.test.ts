import { describe, expect, it } from 'vite-plus/test';
import {
    collectPages,
    dedupeById,
    iteratePages,
    type CursorPage,
} from './pagination';

type Row = { id: number };
type Page = CursorPage<Row>;

function pager(pages: Page[]): {
    fetchPage: (cursor: string | null) => Promise<Page>;
    cursors: Array<string | null>;
} {
    const cursors: Array<string | null> = [];

    return {
        cursors,
        fetchPage: (cursor) => {
            cursors.push(cursor);

            const page = pages[cursors.length - 1];

            return page === undefined
                ? Promise.reject(new Error('Too many pages requested.'))
                : Promise.resolve(page);
        },
    };
}

describe('iteratePages', () => {
    it('follows the cursor until it is null', async () => {
        const { fetchPage, cursors } = pager([
            { items: [{ id: 1 }], nextCursor: 'a' },
            { items: [{ id: 2 }], nextCursor: 'b' },
            { items: [{ id: 3 }], nextCursor: null },
        ]);
        const seen: number[] = [];

        for await (const page of iteratePages<Row, Page>(fetchPage)) {
            seen.push(...page.items.map((row) => row.id));
        }

        expect(seen).toEqual([1, 2, 3]);
        expect(cursors).toEqual([null, 'a', 'b']);
    });

    it('stops after max pages', async () => {
        const { fetchPage, cursors } = pager([
            { items: [{ id: 1 }], nextCursor: 'a' },
            { items: [{ id: 2 }], nextCursor: 'b' },
            { items: [{ id: 3 }], nextCursor: 'c' },
        ]);

        for await (const _page of iteratePages<Row, Page>(fetchPage, {
            maxPages: 2,
        })) {
            continue;
        }

        expect(cursors).toEqual([null, 'a']);
    });

    it('stops when the server repeats a cursor', async () => {
        const { fetchPage, cursors } = pager([
            { items: [{ id: 1 }], nextCursor: 'a' },
            { items: [{ id: 2 }], nextCursor: 'a' },
            { items: [{ id: 3 }], nextCursor: null },
        ]);

        for await (const _page of iteratePages<Row, Page>(fetchPage)) {
            continue;
        }

        expect(cursors).toEqual([null, 'a']);
    });

    it('does not fetch when the signal is already aborted', async () => {
        const { fetchPage, cursors } = pager([
            { items: [{ id: 1 }], nextCursor: null },
        ]);
        const controller = new AbortController();

        controller.abort();

        for await (const _page of iteratePages<Row, Page>(fetchPage, {
            signal: controller.signal,
        })) {
            continue;
        }

        expect(cursors).toEqual([]);
    });

    it('stops between pages when the signal aborts', async () => {
        const controller = new AbortController();
        const { fetchPage, cursors } = pager([
            { items: [{ id: 1 }], nextCursor: 'a' },
            { items: [{ id: 2 }], nextCursor: null },
        ]);

        for await (const _page of iteratePages<Row, Page>(fetchPage, {
            signal: controller.signal,
        })) {
            controller.abort();
        }

        expect(cursors).toEqual([null]);
    });

    it('passes a fetch failure to the consumer', async () => {
        const { fetchPage } = pager([]);

        await expect(collectPages<Row, Page>(fetchPage)).rejects.toThrow(
            'Too many pages requested.',
        );
    });
});

describe('collectPages', () => {
    it('gathers every item and says it is complete', async () => {
        const { fetchPage } = pager([
            { items: [{ id: 1 }, { id: 2 }], nextCursor: 'a' },
            { items: [{ id: 3 }], nextCursor: null },
        ]);
        const collected = await collectPages<Row, Page>(fetchPage);

        expect(collected.items.map((row) => row.id)).toEqual([1, 2, 3]);
        expect(collected.complete).toBe(true);
        expect(collected.last?.nextCursor).toBeNull();
    });

    it('says it is incomplete when the page limit is hit', async () => {
        const { fetchPage } = pager([
            { items: [{ id: 1 }], nextCursor: 'a' },
            { items: [{ id: 2 }], nextCursor: 'b' },
        ]);
        const collected = await collectPages<Row, Page>(fetchPage, {
            maxPages: 2,
        });

        expect(collected.complete).toBe(false);
        expect(collected.items).toHaveLength(2);
    });

    it('says it is incomplete when nothing was fetched', async () => {
        const controller = new AbortController();

        controller.abort();

        const collected = await collectPages<Row, Page>(pager([]).fetchPage, {
            signal: controller.signal,
        });

        expect(collected.complete).toBe(false);
        expect(collected.last).toBeNull();
        expect(collected.items).toEqual([]);
    });
});

describe('dedupeById', () => {
    it('keeps the last occurrence in its latest position', () => {
        expect(
            dedupeById([
                { id: 1, v: 'a' },
                { id: 2, v: 'b' },
                { id: 1, v: 'c' },
            ]),
        ).toEqual([
            { id: 2, v: 'b' },
            { id: 1, v: 'c' },
        ]);
    });

    it('returns an empty list for no input', () => {
        expect(dedupeById([])).toEqual([]);
    });
});
