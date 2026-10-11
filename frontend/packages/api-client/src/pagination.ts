export type CursorPage<Item> = {
    items: readonly Item[];
    nextCursor: string | null;
};

export type IteratePagesOptions = {
    maxPages?: number;
    signal?: AbortSignal;
};

export type CollectedPages<Item> = {
    items: Item[];
    complete: boolean;
};

export const DEFAULT_MAX_PAGES = 50;

export async function* iteratePages<Item, Page extends CursorPage<Item>>(
    fetchPage: (cursor: string | null) => Promise<Page>,
    options: IteratePagesOptions = {},
): AsyncGenerator<Page, void, undefined> {
    const maxPages = options.maxPages ?? DEFAULT_MAX_PAGES;
    const seen = new Set<string>();
    let cursor: string | null = null;

    for (let pageNumber = 0; pageNumber < maxPages; pageNumber += 1) {
        if (options.signal?.aborted === true) {
            return;
        }

        const page: Page = await fetchPage(cursor);

        yield page;

        if (page.nextCursor === null || seen.has(page.nextCursor)) {
            return;
        }

        seen.add(page.nextCursor);
        cursor = page.nextCursor;
    }
}

export async function collectPages<Item, Page extends CursorPage<Item>>(
    fetchPage: (cursor: string | null) => Promise<Page>,
    options: IteratePagesOptions = {},
): Promise<CollectedPages<Item> & { last: Page | null }> {
    const items: Item[] = [];
    let last: Page | null = null;

    for await (const page of iteratePages<Item, Page>(fetchPage, options)) {
        items.push(...page.items);
        last = page;
    }

    return { items, complete: last !== null && last.nextCursor === null, last };
}

export function dedupeById<Item extends { id: number }>(
    items: readonly Item[],
): Item[] {
    const byId = new Map<number, Item>();

    for (const item of items) {
        byId.delete(item.id);
        byId.set(item.id, item);
    }

    return Array.from(byId.values());
}
