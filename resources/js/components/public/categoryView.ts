import type { CategoryView, Snapshot, StandingRow } from './types';

export const CATEGORY_PARAM = 'category';

export function categoryFromSearch(
    search: string,
    categories: CategoryView[],
): string | null {
    const wanted = new URLSearchParams(search).get(CATEGORY_PARAM);

    return categories.some((category) => category.name === wanted)
        ? wanted
        : null;
}

export function searchWithCategory(
    search: string,
    name: string | null,
): string {
    const params = new URLSearchParams(search);

    if (name === null) {
        params.delete(CATEGORY_PARAM);
    } else {
        params.set(CATEGORY_PARAM, name);
    }

    const query = params.toString();

    return query === '' ? '' : `?${query}`;
}

export function categoryStandings(
    snapshot: Snapshot,
    name: string | null,
): StandingRow[] | null {
    const category = snapshot.categories.find((item) => item.name === name);

    if (category === undefined) {
        return null;
    }

    const teams = new Map(
        snapshot.standings.map((row) => [row.team?.code, row.team]),
    );

    return category.rows.flatMap((row) => {
        const team = teams.get(row.code);

        return team === undefined || team === null
            ? []
            : [
                  {
                      rank: row.rank,
                      team,
                      points: row.points,
                      score_percent: null,
                      gold: 0,
                      silver: 0,
                      bronze: 0,
                      events_counted: 0,
                      tied: row.tied,
                  },
              ];
    });
}
