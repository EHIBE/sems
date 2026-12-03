export const SLIDE_KINDS = [
    'standings',
    'latest_results',
    'upcoming_events',
    'sems_intro',
    'partners',
    'credits',
    'image',
] as const;

export type SlideKind = (typeof SLIDE_KINDS)[number];

export interface TvSlide {
    kind: SlideKind;
    imageUrl: string | null;
    imageAlt: string | null;
    durationMs: number;
}

export interface UpcomingSession {
    event: string;
    label: string | null;
    startsAt: string;
    endsAt: string | null;
    venue: string | null;
    isOpenToPublic: boolean;
}

export interface SlideContext {
    hasResults: boolean;
    failedImages: ReadonlySet<string>;
}

const MIN_MS = 5_000;
const MAX_MS = 120_000;

export const FALLBACK_SLIDE: TvSlide = {
    kind: 'standings',
    imageUrl: null,
    imageAlt: null,
    durationMs: 25_000,
};

function isKind(value: unknown): value is SlideKind {
    return SLIDE_KINDS.some((kind) => kind === value);
}

function text(value: unknown): string | null {
    return typeof value === 'string' && value.trim() !== '' ? value : null;
}

function parseSlide(raw: unknown): TvSlide | null {
    if (typeof raw !== 'object' || raw === null || Array.isArray(raw)) {
        return null;
    }

    const source = raw as Record<string, unknown>;
    const kind = source.kind;
    const durationMs = source.duration_ms;

    if (
        !isKind(kind) ||
        typeof durationMs !== 'number' ||
        !Number.isInteger(durationMs) ||
        durationMs < MIN_MS ||
        durationMs > MAX_MS
    ) {
        return null;
    }

    const imageUrl = text(source.image_url);
    const imageAlt = text(source.image_alt);

    if (kind === 'image' && (imageUrl === null || imageAlt === null)) {
        return null;
    }

    return kind === 'image'
        ? { kind, imageUrl, imageAlt, durationMs }
        : { kind, imageUrl: null, imageAlt: null, durationMs };
}

export function parseSlides(raw: unknown): TvSlide[] {
    const slides = (Array.isArray(raw) ? raw : [])
        .map(parseSlide)
        .filter((slide): slide is TvSlide => slide !== null);

    return slides.some((slide) => slide.kind === 'standings')
        ? slides
        : [FALLBACK_SLIDE, ...slides];
}

function parseSession(raw: unknown): UpcomingSession | null {
    if (typeof raw !== 'object' || raw === null || Array.isArray(raw)) {
        return null;
    }

    const source = raw as Record<string, unknown>;
    const event = text(source.event);
    const startsAt = text(source.starts_at);

    if (
        event === null ||
        startsAt === null ||
        Number.isNaN(Date.parse(startsAt)) ||
        typeof source.open_to_public !== 'boolean'
    ) {
        return null;
    }

    return {
        event,
        label: text(source.label),
        startsAt,
        endsAt: text(source.ends_at),
        venue: text(source.venue),
        isOpenToPublic: source.open_to_public,
    };
}

export function parseUpcoming(raw: unknown): UpcomingSession[] {
    return (Array.isArray(raw) ? raw : [])
        .map(parseSession)
        .filter((session): session is UpcomingSession => session !== null);
}

export function slideKey(slide: TvSlide): string {
    return slide.imageUrl === null
        ? slide.kind
        : `${slide.kind}:${slide.imageUrl}`;
}

export function playable(slides: TvSlide[], context: SlideContext): TvSlide[] {
    const shown = slides.filter((slide) => {
        if (slide.kind === 'latest_results') {
            return context.hasResults;
        }

        return (
            slide.imageUrl === null || !context.failedImages.has(slide.imageUrl)
        );
    });

    return shown.length > 0 ? shown : [FALLBACK_SLIDE];
}

export function stepIndex(
    list: TvSlide[],
    currentKey: string,
    currentIndex: number,
    direction: 1 | -1,
): number {
    const found = list.findIndex((slide) => slideKey(slide) === currentKey);
    const from =
        found === -1 ? currentIndex - (direction === 1 ? 1 : 0) : found;

    return (((from + direction) % list.length) + list.length) % list.length;
}
