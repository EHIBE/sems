import { describe, expect, it } from 'vitest';
import {
    categoryFromSearch,
    categoryStandings,
    searchWithCategory,
} from './categoryView';
import { snapshotFixture, sportsCategory } from './fixtures';
import { parseSnapshot } from './snapshot';

describe('category view', () => {
    const snapshot = snapshotFixture({ categories: [sportsCategory()] });

    it('reads a known category from the address and nothing else', () => {
        expect(
            categoryFromSearch('?category=Sports', snapshot.categories),
        ).toBe('Sports');
        expect(
            categoryFromSearch('?category=<b>Sports</b>', snapshot.categories),
        ).toBeNull();
        expect(
            categoryFromSearch('?category=sports', snapshot.categories),
        ).toBeNull();
        expect(categoryFromSearch('?tv=1', snapshot.categories)).toBeNull();
        expect(categoryFromSearch('?category=Sports', [])).toBeNull();
    });

    it('writes the category into the address and keeps the other parameters', () => {
        expect(searchWithCategory('?tv=1', 'Socio-Cultural')).toBe(
            '?tv=1&category=Socio-Cultural',
        );
        expect(searchWithCategory('?category=Sports&tv=1', null)).toBe('?tv=1');
        expect(searchWithCategory('?category=Sports', null)).toBe('');
    });

    it('turns the category rows into lanes with the team of each code', () => {
        const rows = categoryStandings(snapshot, 'Sports');

        expect(
            rows?.map((row) => [
                row.team?.squad_name,
                row.rank,
                row.points,
                row.tied,
            ]),
        ).toEqual([
            ['Orange Foxes', 1, 18, false],
            ['Red Lions', 2, 15, true],
            ['Black Manta Rays', 2, 15, true],
            ['Yellow Tamaraws', 4, 6, false],
            ['White Wolves', 5, 0, false],
        ]);
        expect(rows?.every((row) => row.score_percent === null)).toBe(true);
    });

    it('gives no category view for all categories or an unknown name', () => {
        expect(categoryStandings(snapshot, null)).toBeNull();
        expect(categoryStandings(snapshot, 'Academic')).toBeNull();
    });

    it('parses the categories only while the standings are shown', () => {
        const document = JSON.parse(JSON.stringify(snapshot));

        expect(parseSnapshot(document)?.categories).toEqual([sportsCategory()]);
        expect(
            parseSnapshot({
                ...document,
                curtain: {
                    mode: 'anonymous',
                    headline: 'Who leads?',
                    message: null,
                    reveal_at: null,
                },
                standings: [],
            })?.categories,
        ).toEqual([]);
        expect(
            parseSnapshot({ ...document, categories: undefined })?.categories,
        ).toEqual([]);
        expect(
            parseSnapshot({
                ...document,
                categories: [{ name: 'Sports', rows: 'x' }],
            })?.categories,
        ).toEqual([]);
    });
});
