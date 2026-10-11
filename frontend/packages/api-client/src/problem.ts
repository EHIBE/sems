import { z } from 'zod';
import { ProblemError, problemSlugForStatus, type FieldErrors } from './errors';

const DAY_SECONDS = 86_400;
const HTTP_DATE =
    /^(?:Mon|Tue|Wed|Thu|Fri|Sat|Sun), \d{2} (?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec) \d{4} \d{2}:\d{2}:\d{2} GMT$/;
const BLANK_TYPE = 'about:blank';
const KNOWN_MEMBERS: ReadonlySet<string> = new Set([
    'type',
    'title',
    'status',
    'detail',
    'errors',
]);

const fieldErrorsSchema = z.record(z.string(), z.array(z.string()));

const problemBodySchema = z.looseObject({
    type: z.string().optional(),
    title: z.string().optional(),
    detail: z.string().optional(),
    errors: fieldErrorsSchema.optional().catch(undefined),
});

export function parseRetryAfter(
    header: string | null,
    now: Date,
): number | null {
    if (header === null) {
        return null;
    }

    const value = header.trim();

    if (/^\d+$/.test(value)) {
        return Math.min(Number(value), DAY_SECONDS);
    }

    if (!HTTP_DATE.test(value)) {
        return null;
    }

    const at = Date.parse(value);

    if (Number.isNaN(at)) {
        return null;
    }

    const seconds = Math.ceil((at - now.getTime()) / 1000);

    return Math.min(Math.max(seconds, 0), DAY_SECONDS);
}

function titleForStatus(status: number): string {
    switch (problemSlugForStatus(status)) {
        case 'unauthenticated':
            return 'Unauthenticated';
        case 'forbidden':
            return 'Forbidden';
        case 'not-found':
            return 'Not found';
        case 'payload-too-large':
            return 'Payload too large';
        case 'unsupported-media-type':
            return 'Unsupported media type';
        case 'validation-failed':
            return 'Validation failed';
        case 'rate-limited':
            return 'Too many requests';
        case 'server-error':
            return 'Server error';
        default:
            return `HTTP ${String(status)}`;
    }
}

function extensionsOf(body: Record<string, unknown>): Record<string, unknown> {
    const extensions: Record<string, unknown> = {};

    for (const [key, value] of Object.entries(body)) {
        if (!KNOWN_MEMBERS.has(key)) {
            extensions[key] = value;
        }
    }

    return extensions;
}

function retryAfterExtension(
    extensions: Record<string, unknown>,
): number | null {
    const value = extensions['retry_after'];

    return typeof value === 'number' && Number.isFinite(value) && value >= 0
        ? Math.min(Math.floor(value), DAY_SECONDS)
        : null;
}

export type ProblemSource = {
    status: number;
    endpoint: string;
    body: unknown;
    retryAfterHeader: string | null;
    now: Date;
};

export function problemFromResponse(source: ProblemSource): ProblemError {
    const retryAfterHeader = parseRetryAfter(
        source.retryAfterHeader,
        source.now,
    );
    const parsed = problemBodySchema.safeParse(source.body);

    if (!parsed.success) {
        return new ProblemError({
            type: BLANK_TYPE,
            title: titleForStatus(source.status),
            status: source.status,
            detail: '',
            endpoint: source.endpoint,
            retryAfterSeconds: retryAfterHeader,
        });
    }

    const body = parsed.data;
    const extensions = extensionsOf(body);
    const errors: FieldErrors = body.errors ?? {};

    return new ProblemError({
        type: body.type ?? BLANK_TYPE,
        title: body.title ?? titleForStatus(source.status),
        status: source.status,
        detail: body.detail ?? '',
        endpoint: source.endpoint,
        errors,
        extensions,
        retryAfterSeconds: retryAfterHeader ?? retryAfterExtension(extensions),
    });
}

export function localUnauthenticated(endpoint: string): ProblemError {
    return new ProblemError({
        type: BLANK_TYPE,
        title: 'Unauthenticated',
        status: 401,
        detail: 'There is no signed-in session.',
        endpoint,
    });
}
