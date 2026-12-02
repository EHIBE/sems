import {
    MAX_PERIOD_SCORE,
    type EventEntry,
    type EventRound,
    type PeriodSettings,
} from '@sems/api-client';
import type { EntryDraft, ResultDraft } from './draft';
import {
    parseRawScore,
    validateDraft,
    type DraftValidation,
    type EntryErrors,
    type ValidationOptions,
} from './validation';

export type MatchSideNumber = 1 | 2;
export type MatchOutcome = 'side_1' | 'side_2' | 'draw';

export type MatchReadiness =
    | { ready: true; entryIds: [number, number] }
    | { ready: false; waitingFor: string };

export const OUTCOME_REQUIRED = 'Pick who won, or choose Draw.';
export const BOTH_SIDES_REQUIRED = 'This match needs both sides.';

export const MATCH_OUTCOMES: readonly MatchOutcome[] = [
    'side_1',
    'side_2',
    'draw',
];

const RANKS: Record<MatchOutcome, [number, number]> = {
    side_1: [1, 2],
    side_2: [2, 1],
    draw: [1, 1],
};

export function isMatchRound(round: EventRound | null | undefined): boolean {
    return round?.format === 'match' && round.kind !== 'judged';
}

export function matchReadiness(round: EventRound): MatchReadiness {
    const sides = [...round.sides].sort(
        (left, right) => left.side - right.side,
    );
    const [one, two] = sides;

    if (one === undefined || two === undefined) {
        return { ready: false, waitingFor: 'both sides' };
    }

    if (one.entry_id === null) {
        return { ready: false, waitingFor: one.label };
    }

    if (two.entry_id === null) {
        return { ready: false, waitingFor: two.label };
    }

    return { ready: true, entryIds: [one.entry_id, two.entry_id] };
}

export function sideEntries(
    entries: readonly EventEntry[],
    entryIds: readonly [number, number],
): EventEntry[] {
    return entryIds.flatMap((id) => {
        const entry = entries.find((candidate) => candidate.id === id);

        return entry === undefined ? [] : [entry];
    });
}

export function walkoverSide(
    entries: readonly EntryDraft[],
): MatchSideNumber | null {
    const [one, two] = entries;

    if (one !== undefined && one.status !== 'competing') {
        return 1;
    }

    if (two !== undefined && two.status !== 'competing') {
        return 2;
    }

    return null;
}

export function matchOutcome(
    entries: readonly EntryDraft[],
): MatchOutcome | null {
    const [one, two] = entries;

    if (one === undefined || two === undefined) {
        return null;
    }

    const absent = walkoverSide(entries);

    if (absent !== null) {
        const present = absent === 1 ? two : one;

        return present.status === 'competing' && present.rank === 1
            ? absent === 1
                ? 'side_2'
                : 'side_1'
            : null;
    }

    const found = MATCH_OUTCOMES.find(
        (outcome) =>
            RANKS[outcome][0] === one.rank && RANKS[outcome][1] === two.rank,
    );

    return found ?? null;
}

export function winnerFromScores(
    first: string,
    second: string,
): MatchOutcome | null {
    const one = parseRawScore(first);
    const two = parseRawScore(second);

    if (
        !one.ok ||
        !two.ok ||
        one.value === null ||
        two.value === null ||
        one.value === two.value
    ) {
        return null;
    }

    return one.value > two.value ? 'side_1' : 'side_2';
}

function withOutcome(
    entries: readonly EntryDraft[],
    outcome: MatchOutcome | null,
): EntryDraft[] {
    return entries.map((entry, index) => ({
        ...entry,
        status: 'competing',
        rank: outcome === null ? null : (RANKS[outcome][index] ?? null),
    }));
}

function autoOutcome(entries: readonly EntryDraft[]): EntryDraft[] {
    return withOutcome(
        entries,
        winnerFromScores(
            entries[0]?.rawScore ?? '',
            entries[1]?.rawScore ?? '',
        ),
    );
}

export function setMatchScore(
    draft: ResultDraft,
    side: MatchSideNumber,
    text: string,
): ResultDraft {
    if (walkoverSide(draft.entries) !== null) {
        return draft;
    }

    const entries = draft.entries.map((entry, index) =>
        index === side - 1 ? { ...entry, rawScore: text } : entry,
    );

    return {
        ...draft,
        entries: draft.outcomePicked === true ? entries : autoOutcome(entries),
    };
}

export function setMatchOutcome(
    draft: ResultDraft,
    outcome: MatchOutcome,
): ResultDraft {
    return {
        ...draft,
        entries: withOutcome(draft.entries, outcome),
        outcomePicked: true,
        checked: false,
    };
}

export function setWalkover(
    draft: ResultDraft,
    absent: MatchSideNumber | null,
): ResultDraft {
    const entries: EntryDraft[] =
        absent === null
            ? autoOutcome(draft.entries)
            : draft.entries.map((entry, index) =>
                  index === absent - 1
                      ? {
                            ...entry,
                            status: 'forfeit',
                            rank: null,
                            rawScore: '',
                        }
                      : {
                            ...entry,
                            status: 'competing',
                            rank: 1,
                            rawScore: '',
                        },
              );

    return { ...draft, entries, outcomePicked: false, checked: false };
}

export interface PeriodRule {
    settings: PeriodSettings;
    deciding: boolean;
}

export interface PeriodTotals {
    problem: string | null;
    firstTotal: number;
    secondTotal: number;
    winnerSide: MatchSideNumber | null;
}

export interface ScoreLineSide {
    code: string;
    total: number | string;
    periods: readonly (number | string)[];
}

const PERIOD_SCORE_PATTERN = /^\d{1,3}$/;

function periodProblem(problem: string): PeriodTotals {
    return { problem, firstTotal: 0, secondTotal: 0, winnerSide: null };
}

function winnerOf(first: number, second: number): MatchSideNumber | null {
    if (first === second) {
        return null;
    }

    return first > second ? 1 : 2;
}

function sum(values: readonly number[]): number {
    return values.reduce((total, value) => total + value, 0);
}

function capitalized(text: string): string {
    return text.charAt(0).toUpperCase() + text.slice(1);
}

export function periodCount(
    settings: PeriodSettings,
    deciding: boolean,
): number {
    return deciding ? settings.final_count : settings.count;
}

function byPeriodsWon(
    settings: PeriodSettings,
    count: number,
    label: string,
    first: readonly number[],
    second: readonly number[],
): PeriodTotals {
    const majority = Math.floor(count / 2) + 1;
    const won: [number, number] = [0, 0];

    for (const [index, score] of first.entries()) {
        const other = second[index] ?? 0;
        const isExtra =
            index === count &&
            settings.extra_label !== null &&
            won[0] === won[1];

        if (Math.max(...won) >= majority || (index >= count && !isExtra)) {
            return periodProblem(
                `The match was already decided before ${label} ${index + 1}.`,
            );
        }

        if (score === other) {
            return periodProblem(
                `${isExtra ? (settings.extra_label ?? 'The extra period') : `${capitalized(label)} ${index + 1}`} needs a winner.`,
            );
        }

        won[score > other ? 0 : 1] += 1;
    }

    const [firstWon, secondWon] = won;
    const needsExtra =
        first.length === count &&
        firstWon === secondWon &&
        settings.extra_label !== null;

    if (
        (Math.max(firstWon, secondWon) < majority && first.length < count) ||
        needsExtra
    ) {
        return periodProblem(`Enter every ${label} played.`);
    }

    return {
        problem: null,
        firstTotal: firstWon,
        secondTotal: secondWon,
        winnerSide: winnerOf(firstWon, secondWon),
    };
}

function byTotal(
    settings: PeriodSettings,
    count: number,
    label: string,
    first: readonly number[],
    second: readonly number[],
): PeriodTotals {
    const played = first.length;
    const allowsExtra =
        settings.extra_label !== null &&
        sum(first.slice(0, count)) === sum(second.slice(0, count));

    if (played < count || played > count + (allowsExtra ? 1 : 0)) {
        return periodProblem(
            `Enter every ${label} played: ${count}${allowsExtra ? ` or ${count + 1}` : ''}.`,
        );
    }

    if (played > count && first[count] === second[count]) {
        return periodProblem(
            `${settings.extra_label ?? 'The extra period'} needs a winner.`,
        );
    }

    const firstTotal = sum(first);
    const secondTotal = sum(second);

    return {
        problem: null,
        firstTotal,
        secondTotal,
        winnerSide: winnerOf(firstTotal, secondTotal),
    };
}

export function periodTotals(
    settings: PeriodSettings,
    deciding: boolean,
    first: readonly number[],
    second: readonly number[],
): PeriodTotals {
    const count = periodCount(settings, deciding);
    const label = settings.label.toLowerCase();

    if (first.length !== second.length) {
        return periodProblem(
            `Both sides need a score for every ${label} played.`,
        );
    }

    if (
        [...first, ...second].some(
            (score) =>
                !Number.isInteger(score) ||
                score < 0 ||
                score > MAX_PERIOD_SCORE,
        )
    ) {
        return periodProblem(
            `Each score must be from 0 to ${MAX_PERIOD_SCORE}.`,
        );
    }

    return settings.winner_rule === 'most_periods_won'
        ? byPeriodsWon(settings, count, label, first, second)
        : byTotal(settings, count, label, first, second);
}

export function periodName(rule: PeriodRule, index: number): string {
    const count = periodCount(rule.settings, rule.deciding);

    return index >= count && rule.settings.extra_label !== null
        ? rule.settings.extra_label
        : `${rule.settings.label} ${index + 1}`;
}

export function maxPeriods(rule: PeriodRule): number {
    return (
        periodCount(rule.settings, rule.deciding) +
        (rule.settings.extra_label === null ? 0 : 1)
    );
}

function minPeriods(rule: PeriodRule): number {
    const count = periodCount(rule.settings, rule.deciding);

    return rule.settings.winner_rule === 'most_periods_won'
        ? Math.floor(count / 2) + 1
        : count;
}

export function periodRows(entries: readonly EntryDraft[]): number {
    return Math.max(
        entries[0]?.periodScores?.length ?? 0,
        entries[1]?.periodScores?.length ?? 0,
    );
}

export function usesPeriods(
    rule: PeriodRule | null,
    entries: readonly EntryDraft[],
): rule is PeriodRule {
    return (
        rule !== null && entries.length === 2 && walkoverSide(entries) === null
    );
}

export function draftPeriodTotals(
    rule: PeriodRule,
    entries: readonly EntryDraft[],
): PeriodTotals {
    const rows = periodRows(entries);
    const texts = [0, 1].map((side) =>
        Array.from(
            { length: rows },
            (_value, index) =>
                entries[side]?.periodScores?.[index]?.trim() ?? '',
        ),
    );
    const blank = Array.from({ length: rows }, (_value, index) => index).find(
        (index) => texts.some((side) => side[index] === ''),
    );

    if (blank !== undefined) {
        return periodProblem(
            `Enter both scores for ${periodName(rule, blank)}.`,
        );
    }

    if (texts.flat().some((text) => !PERIOD_SCORE_PATTERN.test(text))) {
        return periodProblem(
            `Each score must be from 0 to ${MAX_PERIOD_SCORE}.`,
        );
    }

    const [first = [], second = []] = texts.map((side) => side.map(Number));

    return periodTotals(rule.settings, rule.deciding, first, second);
}

export function outcomeOfTotals(totals: PeriodTotals): MatchOutcome | null {
    if (totals.problem !== null) {
        return null;
    }

    if (totals.winnerSide === null) {
        return 'draw';
    }

    return totals.winnerSide === 1 ? 'side_1' : 'side_2';
}

export function outcomeDiffers(
    rule: PeriodRule | null,
    entries: readonly EntryDraft[],
): boolean {
    if (!usesPeriods(rule, entries)) {
        return false;
    }

    const derived = outcomeOfTotals(draftPeriodTotals(rule, entries));
    const chosen = matchOutcome(entries);

    return derived !== null && chosen !== null && derived !== chosen;
}

export function differsMessage(rule: PeriodRule): string {
    return `The result differs from the ${rule.settings.label.toLowerCase()} scores. Give the reason in the remarks.`;
}

function withPeriodTotals(draft: ResultDraft, rule: PeriodRule): ResultDraft {
    const totals = draftPeriodTotals(rule, draft.entries);
    const scored = draft.entries.map((entry, index) => ({
        ...entry,
        rawScore:
            totals.problem === null
                ? String(index === 0 ? totals.firstTotal : totals.secondTotal)
                : '',
    }));

    return {
        ...draft,
        entries:
            draft.outcomePicked === true
                ? scored
                : withOutcome(scored, outcomeOfTotals(totals)),
    };
}

function withRowCount(draft: ResultDraft, rows: number): ResultDraft {
    return {
        ...draft,
        entries: draft.entries.map((entry, index) =>
            index > 1
                ? entry
                : {
                      ...entry,
                      periodScores: Array.from(
                          { length: rows },
                          (_value, row) => entry.periodScores?.[row] ?? '',
                      ),
                  },
        ),
    };
}

export function withPeriodRows(
    draft: ResultDraft,
    rule: PeriodRule | null,
): ResultDraft {
    if (!usesPeriods(rule, draft.entries)) {
        return draft;
    }

    return withPeriodTotals(
        withRowCount(
            draft,
            Math.min(
                maxPeriods(rule),
                Math.max(periodRows(draft.entries), minPeriods(rule)),
            ),
        ),
        rule,
    );
}

export function setPeriodScore(
    draft: ResultDraft,
    rule: PeriodRule,
    side: MatchSideNumber,
    index: number,
    text: string,
): ResultDraft {
    if (!usesPeriods(rule, draft.entries)) {
        return draft;
    }

    const entries = draft.entries.map((entry, position) =>
        position === side - 1
            ? {
                  ...entry,
                  periodScores: (entry.periodScores ?? []).map((score, row) =>
                      row === index ? text : score,
                  ),
              }
            : entry,
    );

    return withPeriodTotals({ ...draft, entries }, rule);
}

export function addPeriod(draft: ResultDraft, rule: PeriodRule): ResultDraft {
    const rows = periodRows(draft.entries);

    return !usesPeriods(rule, draft.entries) || rows >= maxPeriods(rule)
        ? draft
        : withPeriodTotals(withRowCount(draft, rows + 1), rule);
}

export function removePeriod(
    draft: ResultDraft,
    rule: PeriodRule,
): ResultDraft {
    const rows = periodRows(draft.entries);

    return !usesPeriods(rule, draft.entries) || rows <= 1
        ? draft
        : withPeriodTotals(withRowCount(draft, rows - 1), rule);
}

export function scoreLine(
    sides: readonly [ScoreLineSide, ScoreLineSide],
): string {
    const [first, second] = sides;
    const periods = first.periods.map(
        (score, index) => `${score}-${second.periods[index] ?? ''}`,
    );
    const line = `${first.code} ${first.total} – ${second.total} ${second.code}`;

    return periods.length === 0 ? line : `${line} · ${periods.join(', ')}`;
}

export function withPickedFlag(
    draft: ResultDraft,
    rule: PeriodRule | null = null,
): ResultDraft {
    if (draft.outcomePicked !== undefined) {
        return draft;
    }

    const outcome = matchOutcome(draft.entries);
    const scored = usesPeriods(rule, draft.entries)
        ? outcomeOfTotals(draftPeriodTotals(rule, draft.entries))
        : winnerFromScores(
              draft.entries[0]?.rawScore ?? '',
              draft.entries[1]?.rawScore ?? '',
          );

    return {
        ...draft,
        outcomePicked:
            walkoverSide(draft.entries) === null &&
            outcome !== null &&
            outcome !== scored,
    };
}

export function validateMatch(
    draft: ResultDraft,
    options: ValidationOptions & { periods?: PeriodRule | null } = {},
): DraftValidation {
    const base = validateDraft(draft, options);
    const entries: Record<number, EntryErrors> = {};
    const rule = options.periods ?? null;
    const problem = usesPeriods(rule, draft.entries)
        ? draftPeriodTotals(rule, draft.entries).problem
        : null;

    for (const entry of draft.entries) {
        const rawScore = base.errors.entries[entry.entryId]?.rawScore;

        if (rawScore !== undefined) {
            entries[entry.entryId] = { rawScore };
        }
    }

    const form =
        draft.entries.length !== 2
            ? [BOTH_SIDES_REQUIRED]
            : problem !== null
              ? [problem]
              : matchOutcome(draft.entries) === null
                ? [OUTCOME_REQUIRED]
                : [];
    const remarks =
        base.errors.remarks ??
        (rule !== null &&
        outcomeDiffers(rule, draft.entries) &&
        draft.remarks.trim() === ''
            ? differsMessage(rule)
            : null);
    const errors = { ...base.errors, form, entries, remarks };

    return {
        ok:
            form.length === 0 &&
            Object.keys(entries).length === 0 &&
            errors.remarks === null &&
            errors.photos === null,
        errors,
        warnings: base.warnings,
    };
}
