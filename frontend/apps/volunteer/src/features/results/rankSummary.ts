import { plural } from '../../shared/format';
import type { EntryDraft } from './draft';
import { competingEntries, rankingViolations } from './ranking';
import { CLIENT_RANKING_POLICY } from './validation';

export interface RankingSummary {
    tone: 'neutral' | 'warning';
    text: string;
}

export function describeRanking(drafts: readonly EntryDraft[]): RankingSummary {
    const competing = competingEntries(drafts);

    if (competing.length === 0) {
        return { tone: 'neutral', text: 'No entry is competing.' };
    }

    const ranked = competing.filter((entry) => entry.rank !== null);

    if (ranked.length === 0) {
        return {
            tone: 'neutral',
            text: `Pick a rank for each of the ${competing.length} entries.`,
        };
    }

    if (rankingViolations(drafts, CLIENT_RANKING_POLICY).size > 0) {
        return {
            tone: 'warning',
            text: 'These ranks skip a number. Entries that tie share a rank and the next rank is skipped (1, 2, 2, 4). Move an entry to fix it.',
        };
    }

    const counts = new Map<number, number>();

    for (const entry of ranked) {
        if (entry.rank !== null) {
            counts.set(entry.rank, (counts.get(entry.rank) ?? 0) + 1);
        }
    }

    const shared = [...counts.entries()]
        .filter(([, count]) => count > 1)
        .sort((left, right) => left[0] - right[0])[0];

    if (shared !== undefined) {
        return {
            tone: 'neutral',
            text: `Rank ${shared[0]} is used by ${plural(shared[1], 'entry', 'entries')}. That counts as a tie. Move one entry if they did not tie.`,
        };
    }

    return {
        tone: 'neutral',
        text:
            ranked.length === competing.length
                ? 'Every entry has a rank.'
                : `${ranked.length} of ${competing.length} entries ranked.`,
    };
}
