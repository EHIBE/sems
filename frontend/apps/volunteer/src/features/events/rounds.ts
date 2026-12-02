import type {
    Assignment,
    AssignmentRound,
    EventEntry,
    RoundSide,
} from '@sems/api-client';
import { formatSessionRange } from '../../shared/format';
import { entryCode } from '../results/draft';

export type HomeCard =
    | { kind: 'event'; key: string; startsAt: Date | null; item: Assignment }
    | {
          kind: 'round';
          key: string;
          startsAt: Date | null;
          item: Assignment;
          round: AssignmentRound;
      };

export interface MatchupSide {
    side: number;
    entryId: number | null;
    code: string | null;
    name: string | null;
    label: string;
}

export interface RoundSchedule {
    day: string | null;
    starts_at: Date | null;
    ends_at: Date | null;
}

export function homeCards(items: readonly Assignment[]): HomeCard[] {
    const cards = items.flatMap((item): HomeCard[] => [
        ...(item.whole_event
            ? [
                  {
                      kind: 'event' as const,
                      key: `event-${item.id}`,
                      startsAt: item.next_starts_at,
                      item,
                  },
              ]
            : []),
        ...item.rounds.map((round) => ({
            kind: 'round' as const,
            key: `round-${round.id}`,
            startsAt: round.starts_at,
            item,
            round,
        })),
    ]);

    return cards
        .map((card, index) => ({ card, index }))
        .sort((left, right) => {
            const a = left.card.startsAt?.getTime() ?? Infinity;
            const b = right.card.startsAt?.getTime() ?? Infinity;

            return a === b ? left.index - right.index : a - b;
        })
        .map(({ card }) => card);
}

export function dayLabel(day: string | null): string | null {
    if (day === null || day.trim() === '') {
        return null;
    }

    const value = Number(day);

    return `Day ${Number.isFinite(value) ? String(value) : day.trim()}`;
}

export function roundWhen(round: RoundSchedule): string {
    const range = formatSessionRange(round.starts_at, round.ends_at);
    const day = dayLabel(round.day);

    return day === null ? range : `${day}, ${range}`;
}

export function matchupOf(
    sides: readonly RoundSide[],
    entries: readonly EventEntry[] = [],
): MatchupSide[] {
    return [...sides]
        .sort((left, right) => left.side - right.side)
        .map((side) => {
            const entry =
                side.entry_id === null
                    ? undefined
                    : entries.find(
                          (candidate) => candidate.id === side.entry_id,
                      );

            return {
                side: side.side,
                entryId: side.entry_id,
                code: entry === undefined ? side.team_code : entryCode(entry),
                name: entry?.squad_name ?? null,
                label: side.label,
            };
        });
}
