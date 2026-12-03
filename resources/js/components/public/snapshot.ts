import type {
    AwardWinner,
    CategoryRow,
    CategoryView,
    ColorTokens,
    Curtain,
    HistoryDay,
    HistoryPoint,
    Team,
    RankLine,
    RecentResult,
    ScoringMethod,
    Snapshot,
    StandingRow,
} from './types';

export const CORRECTION_NOTE_HOURS = 24;
export const FRESH_RELEASE_MINUTES = 30;

const MANILA = 'Asia/Manila';

type UnknownRecord = Record<string, unknown>;

function isRecord(value: unknown): value is UnknownRecord {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function text(record: UnknownRecord, key: string): string | null {
    const value = record[key];

    return typeof value === 'string' ? value : null;
}

function whole(record: UnknownRecord, key: string): number | null {
    const value = record[key];

    return typeof value === 'number' && Number.isInteger(value) ? value : null;
}

function finite(record: UnknownRecord, key: string): number | null {
    const value = record[key];

    return typeof value === 'number' && Number.isFinite(value) ? value : null;
}

function flag(record: UnknownRecord, key: string): boolean | null {
    const value = record[key];

    return typeof value === 'boolean' ? value : null;
}

function nullableText(
    record: UnknownRecord,
    key: string,
): string | null | undefined {
    const value = record[key];

    if (value === null) {
        return null;
    }

    return typeof value === 'string' ? value : undefined;
}

function isMoment(value: string): boolean {
    return !Number.isNaN(Date.parse(value));
}

function parseColors(value: unknown): ColorTokens | null {
    if (!isRecord(value)) {
        return null;
    }

    const fill = nullableText(value, 'fill');
    const textColor = nullableText(value, 'text');
    const outline = nullableText(value, 'outline');

    if (
        fill === undefined ||
        textColor === undefined ||
        outline === undefined
    ) {
        return null;
    }

    return { fill, text: textColor, outline };
}

const TEAM_LOGO = /^\/images\/teams\/[a-z0-9-]+\.webp$/;

function parseTeam(value: unknown): Team | null {
    if (!isRecord(value)) {
        return null;
    }

    const code = text(value, 'code');
    const name = text(value, 'name');
    const squadName = text(value, 'squad_name') ?? text(value, 'team_name');
    const colors = parseColors(value.colors);

    if (
        code === null ||
        name === null ||
        squadName === null ||
        colors === null
    ) {
        return null;
    }

    const logo = text(value, 'logo');

    return {
        code,
        name,
        squad_name: squadName,
        colors,
        logo: logo !== null && TEAM_LOGO.test(logo) ? logo : null,
    };
}

function optionalFinite(
    record: UnknownRecord,
    key: string,
): number | null | undefined {
    if (record[key] === undefined || record[key] === null) {
        return null;
    }

    return finite(record, key) ?? undefined;
}

function parseScoringMethod(value: unknown): ScoringMethod | null {
    if (value === undefined) {
        return 'accumulated';
    }

    return value === 'accumulated' || value === 'percentage' ? value : null;
}

function parseRow(value: unknown, anonymous: boolean): StandingRow | null {
    if (!isRecord(value)) {
        return null;
    }

    if (anonymous && value.team !== null) {
        return null;
    }

    const team = anonymous ? null : parseTeam(value.team ?? value.department);
    const rank = whole(value, 'rank');
    const points = finite(value, 'points');
    const scorePercent = optionalFinite(value, 'score_percent');
    const gold = whole(value, 'gold');
    const silver = whole(value, 'silver');
    const bronze = whole(value, 'bronze');
    const events = whole(value, 'events_counted');
    const tied = flag(value, 'tied');

    if (
        (team === null && !anonymous) ||
        rank === null ||
        points === null ||
        scorePercent === undefined ||
        gold === null ||
        silver === null ||
        bronze === null ||
        events === null ||
        tied === null
    ) {
        return null;
    }

    return {
        rank,
        team,
        points,
        score_percent: scorePercent,
        gold,
        silver,
        bronze,
        events_counted: events,
        tied,
    };
}

function parseRanks(value: unknown): RankLine[] | null {
    if (!Array.isArray(value)) {
        return null;
    }

    const ranks: RankLine[] = [];

    for (const item of value) {
        if (!isRecord(item)) {
            return null;
        }

        const rank = whole(item, 'rank');
        const code = text(item, 'code');

        if (rank === null || code === null) {
            return null;
        }

        ranks.push({ rank, code });
    }

    return ranks;
}

function parseRecent(value: unknown): RecentResult | null {
    if (!isRecord(value)) {
        return null;
    }

    const event = text(value, 'event');
    const category = text(value, 'category');
    const releasedAt = text(value, 'released_at');
    const corrected = flag(value, 'corrected');
    const ranks = parseRanks(value.ranks);
    const previous = parseRanks(value.previous_ranks);

    if (
        event === null ||
        category === null ||
        releasedAt === null ||
        !isMoment(releasedAt) ||
        corrected === null ||
        ranks === null ||
        previous === null
    ) {
        return null;
    }

    return {
        event,
        category,
        ranks,
        released_at: releasedAt,
        corrected,
        previous_ranks: previous,
    };
}

function parseList<T>(
    value: unknown,
    parse: (item: unknown) => T | null,
): T[] | null {
    if (!Array.isArray(value)) {
        return null;
    }

    const items: T[] = [];

    for (const item of value) {
        const parsed = parse(item);

        if (parsed === null) {
            return null;
        }

        items.push(parsed);
    }

    return items;
}

const DAY = /^\d{4}-\d{2}-\d{2}$/;

function parseHistoryPoint(value: unknown): HistoryPoint | null {
    if (!isRecord(value)) {
        return null;
    }

    const code = text(value, 'code');
    const points = finite(value, 'points');

    return code === null || points === null ? null : { code, points };
}

function parseHistoryDay(value: unknown): HistoryDay | null {
    if (!isRecord(value)) {
        return null;
    }

    const day = text(value, 'day');
    const points = parseList(value.points, parseHistoryPoint);

    return day === null || !DAY.test(day) || points === null
        ? null
        : { day, points };
}

function parseAward(value: unknown): AwardWinner | null {
    if (!isRecord(value)) {
        return null;
    }

    const award = text(value, 'award');
    const event = text(value, 'event');
    const code = nullableText(value, 'code');
    const name = nullableText(value, 'name');
    const points = finite(value, 'points');
    const awardedOn = text(value, 'awarded_on');

    if (
        award === null ||
        event === null ||
        code === undefined ||
        name === undefined ||
        points === null ||
        awardedOn === null ||
        !DAY.test(awardedOn)
    ) {
        return null;
    }

    return { award, event, code, name, points, awarded_on: awardedOn };
}

function parseCategoryRow(value: unknown): CategoryRow | null {
    if (!isRecord(value)) {
        return null;
    }

    const code = text(value, 'code');
    const points = finite(value, 'points');
    const rank = whole(value, 'rank');
    const tied = flag(value, 'tied');

    return code === null || points === null || rank === null || tied === null
        ? null
        : { code, points, rank, tied };
}

function parseCategory(value: unknown): CategoryView | null {
    if (!isRecord(value)) {
        return null;
    }

    const name = text(value, 'name');
    const color = text(value, 'color');
    const rows = parseList(value.rows, parseCategoryRow);

    return name === null ||
        name.trim() === '' ||
        color === null ||
        rows === null
        ? null
        : { name, color, rows };
}

function parseNotes(value: unknown): string[] | null {
    return parseList(value, (item) => (typeof item === 'string' ? item : null));
}

function parseCurtain(value: unknown): Curtain | null | undefined {
    if (value === undefined || value === null) {
        return null;
    }

    if (!isRecord(value)) {
        return undefined;
    }

    const mode = value.mode;
    const headline = text(value, 'headline');
    const message = nullableText(value, 'message');
    const revealAt = nullableText(value, 'reveal_at');

    if (
        (mode !== 'curtain' && mode !== 'anonymous') ||
        headline === null ||
        message === undefined ||
        revealAt === undefined ||
        (revealAt !== null && !isMoment(revealAt))
    ) {
        return undefined;
    }

    const followUrl = followLink(value.follow_url);

    return followUrl === null
        ? { mode, headline, message, reveal_at: revealAt }
        : {
              mode,
              headline,
              message,
              reveal_at: revealAt,
              follow_url: followUrl,
          };
}

const FOLLOW_HOSTS = ['facebook.com', 'www.facebook.com', 'fb.me'];

function followLink(value: unknown): string | null {
    if (typeof value !== 'string' || value.length > 255) {
        return null;
    }

    try {
        const url = new URL(value);

        return url.protocol === 'https:' &&
            FOLLOW_HOSTS.includes(url.hostname) &&
            url.username === '' &&
            url.password === '' &&
            url.port === ''
            ? url.href
            : null;
    } catch {
        return null;
    }
}

export function parseSnapshot(value: unknown): Snapshot | null {
    if (!isRecord(value) || !isRecord(value.edition)) {
        return null;
    }

    const editionName = text(value.edition, 'name');
    const editionYear = whole(value.edition, 'year');
    const generatedAt = text(value, 'generated_at');
    const version = whole(value, 'version');
    const final = flag(value, 'final');
    const method = parseScoringMethod(value.scoring_method);
    const curtain = parseCurtain(value.curtain);

    if (curtain === undefined) {
        return null;
    }

    const anonymous = curtain?.mode === 'anonymous';
    const standings = parseList(value.standings, (item) =>
        parseRow(item, anonymous),
    );
    const recent = parseList(value.recent, parseRecent);
    const notes = parseNotes(value.notes);

    if (
        editionName === null ||
        editionYear === null ||
        generatedAt === null ||
        !isMoment(generatedAt) ||
        version === null ||
        final === null ||
        method === null ||
        standings === null ||
        recent === null ||
        notes === null
    ) {
        return null;
    }

    if (
        method === 'percentage' &&
        standings.some((row) => row.score_percent === null)
    ) {
        return null;
    }

    return {
        edition: { name: editionName, year: editionYear },
        generated_at: generatedAt,
        version,
        final,
        scoring_method: method,
        standings: curtain?.mode === 'curtain' ? [] : standings,
        recent,
        awards:
            curtain?.mode === 'curtain'
                ? []
                : (parseList(value.awards ?? [], parseAward) ?? []),
        history:
            curtain === null
                ? (parseList(value.history, parseHistoryDay) ?? [])
                : [],
        categories:
            curtain === null
                ? (parseList(value.categories ?? [], parseCategory) ?? [])
                : [],
        notes: curtain === null ? notes : [],
        curtain,
    };
}

export function isNewer(
    candidate: Snapshot,
    current: Snapshot | null,
): boolean {
    if (current === null) {
        return true;
    }

    if (
        candidate.edition.year !== current.edition.year ||
        candidate.edition.name !== current.edition.name
    ) {
        return true;
    }

    return candidate.version >= current.version;
}

export function formatPoints(points: number): string {
    return points.toFixed(1);
}

export function awardPointsText(points: number): string | null {
    return points > 0 ? `+${formatPoints(points)} points` : null;
}

export function scoreDecimals(method: ScoringMethod): number {
    return method === 'percentage' ? 2 : 1;
}

export function standingValue(row: StandingRow, method: ScoringMethod): number {
    return method === 'percentage' ? (row.score_percent ?? 0) : row.points;
}

export function roundScore(value: number, method: ScoringMethod): number {
    const factor = 10 ** scoreDecimals(method);

    return Math.round(value * factor) / factor;
}

export function formatScore(value: number, method: ScoringMethod): string {
    return value.toFixed(scoreDecimals(method));
}

export function scoreWithUnit(value: number, method: ScoringMethod): string {
    return method === 'percentage'
        ? `${formatScore(value, method)} percent`
        : `${formatScore(value, method)} points`;
}

export function raceSummary(
    rows: StandingRow[],
    method: ScoringMethod = 'accumulated',
): string {
    const leaders = rows.filter((row) => row.rank === 1);
    const chaser = rows.find((row) => row.rank !== 1);

    if (leaders.length === 0 || rows.some((row) => row.team === null)) {
        return '';
    }

    if (leaders.length > 1) {
        return `${leaders.map((row) => row.team?.squad_name).join(' and ')} are level on ${scoreWithUnit(standingValue(leaders[0], method), method)}.`;
    }

    const leader = leaders[0];

    if (chaser === undefined) {
        return `${leader.team?.squad_name} have ${scoreWithUnit(standingValue(leader, method), method)}.`;
    }

    const margin = roundScore(
        standingValue(leader, method) - standingValue(chaser, method),
        method,
    );
    const unit = method === 'percentage' ? 'percentage points' : 'points';

    return `${leader.team?.squad_name} lead ${chaser.team?.squad_name} by ${formatScore(margin, method)} ${unit}.`;
}

export function isFreshRelease(iso: string, nowMs: number): boolean {
    const released = Date.parse(iso);
    const age = nowMs - released;

    return (
        !Number.isNaN(released) &&
        age >= 0 &&
        age < FRESH_RELEASE_MINUTES * 60_000
    );
}

export function manilaDay(date: Date): string {
    return new Intl.DateTimeFormat('en-CA', {
        timeZone: MANILA,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(date);
}

function manilaClock(date: Date): string {
    return new Intl.DateTimeFormat('en-GB', {
        timeZone: MANILA,
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    }).format(date);
}

function manilaDate(date: Date): string {
    return new Intl.DateTimeFormat('en-US', {
        timeZone: MANILA,
        month: 'short',
        day: 'numeric',
    }).format(date);
}

export function formatClock(iso: string): string {
    const date = new Date(iso);

    return Number.isNaN(date.getTime()) ? '' : manilaClock(date);
}

export function formatStamp(iso: string, nowMs: number): string {
    const date = new Date(iso);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    if (manilaDay(date) === manilaDay(new Date(nowMs))) {
        return manilaClock(date);
    }

    return `${manilaDate(date)}, ${manilaClock(date)}`;
}

export function previousRanksFor(
    result: RecentResult,
    nowMs: number,
    windowHours: number = CORRECTION_NOTE_HOURS,
): RankLine[] {
    if (!result.corrected || result.previous_ranks.length === 0) {
        return [];
    }

    const releasedMs = Date.parse(result.released_at);

    if (Number.isNaN(releasedMs)) {
        return [];
    }

    return nowMs - releasedMs < windowHours * 3_600_000
        ? result.previous_ranks
        : [];
}

export function describeRanks(ranks: RankLine[]): string {
    return ranks.map((line) => `${line.rank} ${line.code}`).join(', ');
}

export function plural(
    count: number,
    singular: string,
    pluralForm: string = `${singular}s`,
): string {
    return `${count} ${count === 1 ? singular : pluralForm}`;
}

export const STALE_AFTER_MS = 120_000;

export function formatAgo(thenMs: number, nowMs: number): string {
    const seconds = Math.max(0, Math.round((nowMs - thenMs) / 1000));

    if (seconds < 60) {
        return `${seconds} s ago`;
    }

    if (seconds < 3600) {
        return `${Math.floor(seconds / 60)} min ago`;
    }

    return `${Math.floor(seconds / 3600)} h ago`;
}

export function staleMinutes(
    nowMs: number,
    lastCheckedMs: number | null,
    thresholdMs: number = STALE_AFTER_MS,
): number | null {
    if (lastCheckedMs === null || nowMs - lastCheckedMs < thresholdMs) {
        return null;
    }

    return Math.floor((nowMs - lastCheckedMs) / 60_000);
}

export function movementFor(
    previous: Snapshot | null,
    current: Snapshot,
): Record<string, number> {
    const moved: Record<string, number> = {};

    if (previous === null || previous.edition.year !== current.edition.year) {
        return moved;
    }

    const before: Record<string, number> = {};

    for (const row of previous.standings) {
        if (row.team !== null) {
            before[row.team.code] = row.rank;
        }
    }

    for (const row of current.standings) {
        const was = row.team === null ? undefined : before[row.team.code];

        if (row.team !== null && was !== undefined && was !== row.rank) {
            moved[row.team.code] = was - row.rank;
        }
    }

    return moved;
}

export function revealCountdown(iso: string, nowMs: number): string {
    const minutes = Math.ceil((Date.parse(iso) - nowMs) / 60_000);

    if (Number.isNaN(minutes) || minutes <= 0) {
        return 'Revealing shortly';
    }

    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    if (hours === 0) {
        return `In ${plural(rest, 'minute')}`;
    }

    return rest === 0
        ? `In ${plural(hours, 'hour')}`
        : `In ${plural(hours, 'hour')} ${plural(rest, 'minute')}`;
}

export function ordinal(rank: number): string {
    const tens = rank % 100;

    if (tens >= 11 && tens <= 13) {
        return `${rank}th`;
    }

    const suffix = { 1: 'st', 2: 'nd', 3: 'rd' }[rank % 10] ?? 'th';

    return `${rank}${suffix}`;
}
