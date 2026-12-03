import type { FetchLike } from '@sems/api-client';

export interface EntrySeed {
    id: number;
    code: string;
    name: string;
    order: number;
}

export interface CriterionSeed {
    id: number;
    name: string;
    weight: number;
    maximum?: number;
}

export interface ScaleSeed {
    min: number;
    max: number;
    step: number;
}

export interface RoundSeed {
    id: number;
    name: string;
    sequence: number;
    entries: EntrySeed[];
    criteria: CriterionSeed[];
    scale: ScaleSeed;
}

export interface RecordedRequest {
    method: string;
    path: string;
    body: unknown;
    authorization: string | null;
    idempotencyKey: string | null;
    credentials: RequestCredentials | undefined;
}

interface RoundState {
    seed: RoundSeed;
    revision: number;
    locked: boolean;
    lockedAt: string | null;
    scores: Map<number, Map<string, number>>;
}

export type Wire = Record<string, unknown>;

export const PROBLEM_BASE = 'https://sems.example/problems';
export const PIN = '482913';
export const HANDLE = 'HYS-J03';
export const EVENT_ID = 42;
export const ASSIGNMENT_ID = 5;
export const LOCK_SECONDS = 900;

export const ENTRIES: EntrySeed[] = [
    { id: 31, code: 'CEAT', name: 'Engineering', order: 1 },
    { id: 32, code: 'BC', name: 'Business College', order: 2 },
    { id: 33, code: 'CEAS', name: 'Arts and Sciences', order: 3 },
];

export const CRITERIA: CriterionSeed[] = [
    { id: 1, name: 'Stage presence', weight: 30 },
    { id: 2, name: 'Technique', weight: 40 },
    { id: 3, name: 'Audience impact', weight: 30 },
];

export function seedRound(overrides: Partial<RoundSeed> = {}): RoundSeed {
    return {
        id: 7,
        name: 'Talent Show',
        sequence: 1,
        entries: ENTRIES,
        criteria: CRITERIA,
        scale: { min: 0, max: 10, step: 0.5 },
        ...overrides,
    };
}

function json(
    body: unknown,
    status = 200,
    headers: Record<string, string> = {},
): Response {
    return new Response(JSON.stringify(body), {
        status,
        headers: { 'Content-Type': 'application/json', ...headers },
    });
}

export function problem(
    status: number,
    slug: string,
    detail: string,
    extra: Wire = {},
    headers: Record<string, string> = {},
): Response {
    return new Response(
        JSON.stringify({
            type: `${PROBLEM_BASE}/${slug}`,
            title: slug,
            status,
            detail,
            ...extra,
        }),
        {
            status,
            headers: { 'Content-Type': 'application/problem+json', ...headers },
        },
    );
}

function wireNumber(thousandths: number): number {
    return thousandths / 1000;
}

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

export class FakeBackend {
    token = 'token-1';
    online = true;
    now = '2026-12-14T14:00:00+08:00';
    notice = 'We collect only what the event needs.';
    eventName = 'Talent Show';
    assignmentId = ASSIGNMENT_ID;
    readonly requests: RecordedRequest[] = [];
    readonly rounds = new Map<number, RoundState>();
    readonly validTokens = new Set<string>();
    handle = HANDLE;
    leak: ((path: string, body: Wire) => Wire) | null = null;
    hold:
        | ((method: string, path: string) => Promise<Response | null> | null)
        | null = null;
    private failures: Array<() => Response> = [];
    private failedPins = new Map<string, number>();
    private pin = PIN;

    constructor(seeds: RoundSeed[] = [seedRound()]) {
        for (const seed of seeds) {
            this.rounds.set(seed.id, {
                seed,
                revision: 1,
                locked: false,
                lockedAt: null,
                scores: new Map([[1, new Map()]]),
            });
        }
    }

    failNext(...responses: Array<() => Response>): void {
        this.failures.push(...responses);
    }

    callsTo(method: string, pattern: RegExp): RecordedRequest[] {
        return this.requests.filter(
            (request) =>
                request.method === method && pattern.test(request.path),
        );
    }

    stateOf(roundId: number): RoundState {
        const state = this.rounds.get(roundId);

        if (state === undefined) {
            throw new Error(`The test round ${roundId} does not exist.`);
        }

        return state;
    }

    valuesAt(roundId: number): Map<string, number> {
        const state = this.stateOf(roundId);

        return state.scores.get(state.revision) ?? new Map();
    }

    fillAll(roundId: number, thousandths: number): void {
        const state = this.stateOf(roundId);
        const values = this.valuesAt(roundId);

        for (const entry of state.seed.entries) {
            for (const criterion of state.seed.criteria) {
                values.set(`${entry.id}:${criterion.id}`, thousandths);
            }
        }

        state.scores.set(state.revision, values);
    }

    addEntry(roundId: number, entry: EntrySeed): void {
        const state = this.stateOf(roundId);

        state.seed = { ...state.seed, entries: [...state.seed.entries, entry] };
    }

    lockExternally(roundId: number): void {
        const state = this.stateOf(roundId);

        state.locked = true;
        state.lockedAt = this.now;
    }

    unlock(roundId: number): void {
        const state = this.stateOf(roundId);
        const copy = new Map(state.scores.get(state.revision) ?? []);

        state.locked = false;
        state.lockedAt = null;
        state.revision += 1;
        state.scores.set(state.revision, copy);
    }

    readonly fetch: FetchLike = async (input, init) => {
        const method = (init.method ?? 'GET').toUpperCase();
        const path = input.split('?')[0] ?? input;
        const headers = new Headers(init.headers);
        const body: unknown =
            typeof init.body === 'string' ? JSON.parse(init.body) : undefined;

        this.requests.push({
            method,
            path,
            body,
            authorization: headers.get('Authorization'),
            idempotencyKey: headers.get('Idempotency-Key'),
            credentials: init.credentials,
        });

        if (!this.online) {
            throw new TypeError('Failed to fetch');
        }

        const failure = this.failures.shift();
        const response =
            failure === undefined
                ? this.route(method, path, body, headers.get('Authorization'))
                : failure();
        const release = this.hold === null ? null : this.hold(method, path);
        const replacement = release === null ? null : await release;

        if (replacement !== null) {
            return replacement;
        }

        return failure === undefined ? this.leaked(path, response) : response;
    };

    private async leaked(path: string, response: Response): Promise<Response> {
        if (this.leak === null || !response.ok) {
            return response;
        }

        const parsed: unknown = await response.json();

        if (!isRecord(parsed)) {
            return response;
        }

        return json(this.leak(path, parsed));
    }

    private authorised(authorization: string | null): boolean {
        const match =
            authorization === null ? null : /^Bearer (.+)$/.exec(authorization);
        const token = match?.[1];

        return token !== undefined && this.validTokens.has(token);
    }

    private route(
        method: string,
        path: string,
        body: unknown,
        authorization: string | null,
    ): Response {
        if (method === 'POST' && path === '/api/v1/auth/judge/login') {
            return this.login(body);
        }

        if (method === 'GET' && path === '/api/v1/privacy-notice') {
            return json({ notice: this.notice });
        }

        if (!this.authorised(authorization)) {
            return problem(
                401,
                'unauthenticated',
                'Authentication is required.',
            );
        }

        if (method === 'POST' && path === '/api/v1/auth/logout') {
            const token = authorization?.slice('Bearer '.length) ?? '';

            this.validTokens.delete(token);

            return new Response(null, { status: 204 });
        }

        if (method === 'GET' && path === '/api/v1/judge/assignments') {
            return this.assignments();
        }

        const match =
            /^\/api\/v1\/judge\/rounds\/(\d+)(\/my-scores|\/scores|\/lock)?$/.exec(
                path,
            );

        if (match === null) {
            return problem(
                404,
                'not-found',
                'The requested record was not found.',
            );
        }

        const state = this.rounds.get(Number(match[1]));

        if (state === undefined) {
            return problem(404, 'not-found', 'The round was not found.');
        }

        return this.roundRoute(method, match[2] ?? '', state, body);
    }

    private roundRoute(
        method: string,
        suffix: string,
        state: RoundState,
        body: unknown,
    ): Response {
        if (method === 'GET' && suffix === '') {
            return json(this.roundWire(state));
        }

        if (method === 'GET' && suffix === '/my-scores') {
            return json(this.scoresWire(state));
        }

        if (method === 'PUT' && suffix === '/scores') {
            return this.save(state, body);
        }

        if (method === 'POST' && suffix === '/lock') {
            return this.lock(state);
        }

        return problem(404, 'not-found', 'The requested record was not found.');
    }

    private login(body: unknown): Response {
        const handle =
            isRecord(body) && typeof body['handle'] === 'string'
                ? body['handle'].trim().toUpperCase()
                : '';
        const pin =
            isRecord(body) && typeof body['pin'] === 'string'
                ? body['pin']
                : '';
        const failures = this.failedPins.get(handle) ?? 0;

        if (failures >= 5) {
            return this.lockedOut();
        }

        if (handle !== this.handle.toUpperCase() || pin !== this.pin) {
            this.failedPins.set(handle, failures + 1);

            return failures + 1 >= 5
                ? this.lockedOut()
                : problem(
                      401,
                      'unauthenticated',
                      'The credentials are invalid.',
                  );
        }

        this.failedPins.set(handle, 0);

        const token = `token-${this.validTokens.size + 1}-${this.requests.length}`;

        this.validTokens.add(token);
        this.token = token;

        return json({
            token,
            expires_at: '2026-12-15T05:59:59+08:00',
            abilities: [`judge:event:${EVENT_ID}`],
            judge: {
                handle: this.handle,
                name: 'Judge Reyes',
                assignment_id: this.assignmentId,
            },
        });
    }

    private lockedOut(): Response {
        return problem(
            429,
            'rate-limited',
            'Too many attempts. Try again later.',
            { retry_after: LOCK_SECONDS },
            { 'Retry-After': String(LOCK_SECONDS) },
        );
    }

    private assignments(): Response {
        return json({
            assignment_id: this.assignmentId,
            event: { id: EVENT_ID, name: this.eventName },
            rounds: [...this.rounds.values()]
                .map((state) => ({
                    id: state.seed.id,
                    name: state.seed.name,
                    sequence: state.seed.sequence,
                    locked: state.locked,
                }))
                .sort((left, right) => left.sequence - right.sequence),
        });
    }

    private roundWire(state: RoundState): Wire {
        return {
            id: state.seed.id,
            name: state.seed.name,
            entries: state.seed.entries.map((entry) => ({
                id: entry.id,
                team_code: entry.code,
                team_name: entry.name,
                order: entry.order,
            })),
            criteria: state.seed.criteria,
            scale: state.seed.scale,
            lock: { locked: state.locked, locked_at: state.lockedAt },
        };
    }

    private scoresWire(state: RoundState): Wire {
        const values =
            state.scores.get(state.revision) ?? new Map<string, number>();
        const scores = [...values.entries()]
            .map(([key, thousandths]) => {
                const [entry = '0', criterion = '0'] = key.split(':');

                return {
                    event_entry_id: Number(entry),
                    criterion_id: Number(criterion),
                    value: wireNumber(thousandths),
                };
            })
            .sort(
                (left, right) =>
                    left.event_entry_id - right.event_entry_id ||
                    left.criterion_id - right.criterion_id,
            );

        return { scores, revision: state.revision, locked: state.locked };
    }

    private save(state: RoundState, body: unknown): Response {
        if (!isRecord(body)) {
            return problem(
                422,
                'validation-failed',
                'The scores cannot be saved.',
                {
                    errors: {
                        revision: ['The revision field is required.'],
                        scores: ['The scores field is required.'],
                    },
                },
            );
        }

        const revision = body['revision'];
        const scores = body['scores'];

        if (
            typeof revision !== 'number' ||
            !Array.isArray(scores) ||
            scores.length === 0
        ) {
            return problem(
                422,
                'validation-failed',
                'The scores cannot be saved.',
                {
                    errors: { scores: ['Send at least one score.'] },
                },
            );
        }

        if (state.locked) {
            return problem(
                409,
                'round-locked',
                'This round is locked for you. Ask COA to unlock it.',
                {
                    revision: state.revision,
                },
            );
        }

        if (revision < state.revision) {
            return problem(
                409,
                'round-locked',
                'This round is locked for you. Ask COA to unlock it.',
                {
                    revision,
                },
            );
        }

        if (revision > state.revision) {
            return problem(
                422,
                'validation-failed',
                'The scores cannot be saved.',
                {
                    errors: {
                        revision: ['The revision is ahead of the server.'],
                    },
                },
            );
        }

        const errors = this.validate(state, scores);

        if (Object.keys(errors).length > 0) {
            return problem(
                422,
                'validation-failed',
                'The scores cannot be saved.',
                { errors },
            );
        }

        const values =
            state.scores.get(state.revision) ?? new Map<string, number>();

        for (const score of scores) {
            if (isRecord(score)) {
                values.set(
                    `${String(score['event_entry_id'])}:${String(score['criterion_id'])}`,
                    Math.round(Number(score['value']) * 1000),
                );
            }
        }

        state.scores.set(state.revision, values);

        return json(this.scoresWire(state));
    }

    private validate(
        state: RoundState,
        scores: unknown[],
    ): Record<string, string[]> {
        const errors: Record<string, string[]> = {};
        const { min, max, step } = state.seed.scale;
        const minT = Math.round(min * 1000);
        const maxT = Math.round(max * 1000);
        const stepT = Math.round(step * 1000);

        scores.forEach((score, index) => {
            const row = isRecord(score) ? score : {};
            const value = Number(row['value']);
            const thousandths = Math.round(value * 1000);

            if (
                !state.seed.entries.some(
                    (entry) => entry.id === row['event_entry_id'],
                )
            ) {
                errors[`scores.${index}.event_entry_id`] = [
                    'This entry is not part of the round.',
                ];
            }

            if (
                !state.seed.criteria.some(
                    (criterion) => criterion.id === row['criterion_id'],
                )
            ) {
                errors[`scores.${index}.criterion_id`] = [
                    'This criterion is not part of the event.',
                ];
            }

            if (
                !Number.isFinite(value) ||
                Math.abs(value * 1000 - thousandths) > 1e-6
            ) {
                errors[`scores.${index}.value`] = [
                    'The value must be a number from 0 with at most three decimals.',
                ];
            } else if (thousandths < minT || thousandths > maxT) {
                errors[`scores.${index}.value`] = [
                    `The value must be from ${min} to ${max}.`,
                ];
            } else if ((thousandths - minT) % stepT !== 0) {
                errors[`scores.${index}.value`] = [
                    `The value must be a multiple of ${step} counted from ${min}.`,
                ];
            }
        });

        return errors;
    }

    private lock(state: RoundState): Response {
        if (state.locked) {
            return json({
                locked: true,
                revision: state.revision,
                locked_at: state.lockedAt,
            });
        }

        const expected = state.seed.entries.length * state.seed.criteria.length;
        const have = (state.scores.get(state.revision) ?? new Map()).size;

        if (have < expected) {
            const missing = expected - have;

            return problem(
                422,
                'validation-failed',
                'The round cannot be locked yet.',
                {
                    errors: {
                        scores: [
                            missing === 1
                                ? 'One score is still missing.'
                                : `${missing} scores are still missing.`,
                        ],
                    },
                },
            );
        }

        state.locked = true;
        state.lockedAt = this.now;

        return json({
            locked: true,
            revision: state.revision,
            locked_at: state.lockedAt,
        });
    }
}
