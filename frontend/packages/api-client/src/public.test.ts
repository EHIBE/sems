import { describe, expect, it } from 'vite-plus/test';
import { BROADCASTING_AUTH_PATH, routes } from './index';
import { createApiClient, type ApiClient } from './client';
import {
    ProblemError,
    ResponseShapeError,
    isNotFound,
    isRetryable,
    retryAfterSecondsOf,
} from './errors';
import { createMemoryTokenProvider } from './token';
import {
    createFakeFetch,
    htmlResponse,
    jsonResponse,
    problemResponse,
    type FakeFetch,
    type Responder,
} from './testing/fakeFetch';
import { TOKEN, publicStandingsJson } from './testing/fixtures';

function build(...responders: Responder[]): {
    client: ApiClient;
    fake: FakeFetch;
} {
    const fake = createFakeFetch(...responders);
    const client = createApiClient({
        tokens: createMemoryTokenProvider(TOKEN),
        fetch: fake.fetch,
    });

    return { client, fake };
}

async function failureOf(run: Promise<unknown>): Promise<unknown> {
    try {
        await run;
    } catch (error) {
        return error;
    }

    throw new Error('Expected the call to fail.');
}

describe('the exported routes', () => {
    it('gives the apps the URLs of the generated routes', () => {
        expect(routes.volunteerLogin().url).toBe(
            '/api/v1/auth/volunteer/login',
        );
        expect(routes.judgeLogin().url).toBe('/api/v1/auth/judge/login');
        expect(routes.me().url).toBe('/api/v1/me');
        expect(routes.assignments().url).toBe('/api/v1/volunteer/assignments');
        expect(routes.showVolunteerEvent(42).url).toBe(
            '/api/v1/volunteer/events/42',
        );
        expect(routes.judgeRound(7).url).toBe('/api/v1/judge/rounds/7');
        expect(routes.judgeSaveScores(7).url).toBe(
            '/api/v1/judge/rounds/7/scores',
        );
        expect(routes.judgeLockRound(7).url).toBe(
            '/api/v1/judge/rounds/7/lock',
        );
        expect(routes.judgeMyScores(7).url).toBe(
            '/api/v1/judge/rounds/7/my-scores',
        );
        expect(routes.health().url).toBe('/api/v1/health');
        expect(routes.showBranding().url).toBe('/api/v1/branding');
        expect(routes.publicStandings().url).toBe('/api/v1/public/standings');
        expect(routes.boardStandings().url).toBe('/board/standings.json');
    });

    it('names the methods of the generated routes', () => {
        expect(routes.volunteerLogin().method).toBe('post');
        expect(routes.editResult(1).method).toBe('put');
        expect(routes.judgeSaveScores(1).method).toBe('put');
        expect(routes.judgeAssignments().method).toBe('get');
    });

    it('keeps the unnamed broadcasting route as one constant', () => {
        expect(BROADCASTING_AUTH_PATH).toBe('/broadcasting/auth');
        expect('broadcastingAuth' in routes).toBe(false);
    });

    it('sends the channel authorisation to the constant with the bearer token', async () => {
        const { client, fake } = build(() => jsonResponse({ auth: 'k:s' }));

        await client.broadcasting.authorize({
            socket_id: '1.2',
            channel_name: 'private-user.17',
        });

        expect(fake.last().url).toBe(BROADCASTING_AUTH_PATH);
        expect(fake.last().method).toBe('POST');
        expect(fake.last().headers.get('Authorization')).toBe(
            `Bearer ${TOKEN}`,
        );
    });
});

describe('health', () => {
    it('reads ok', async () => {
        const { client } = build(() => jsonResponse({ status: 'ok' }));

        await expect(client.health()).resolves.toEqual({ status: 'ok' });
    });

    it('reads degraded from a 503 that carries the same body', async () => {
        const { client } = build(() =>
            jsonResponse({ status: 'degraded' }, 503),
        );

        await expect(client.health()).resolves.toEqual({ status: 'degraded' });
    });

    it('treats a 503 maintenance problem as an error with its Retry-After', async () => {
        const { client } = build(() =>
            problemResponse(503, 'server-error', {}, { 'Retry-After': '120' }),
        );

        const error = await failureOf(client.health());

        expect(error).toBeInstanceOf(ProblemError);
        expect(error instanceof ProblemError && error.status).toBe(503);
        expect(retryAfterSecondsOf(error)).toBe(120);
        expect(isRetryable(error)).toBe(true);
    });

    it('treats a 503 gateway page as an error', async () => {
        const { client } = build(() => htmlResponse(503));

        const error = await failureOf(client.health());

        expect(error).toBeInstanceOf(ProblemError);
        expect(error instanceof ProblemError && error.status).toBe(503);
    });

    it('treats a 500 as an error even if it carries a status body', async () => {
        const { client } = build(() =>
            jsonResponse({ status: 'degraded' }, 500),
        );

        expect(await failureOf(client.health())).toBeInstanceOf(ProblemError);
    });

    it.each([['warning'], ['critical'], ['up'], ['']])(
        'refuses the status "%s" that the endpoint does not send',
        async (status) => {
            const { client } = build(() => jsonResponse({ status }));

            expect(await failureOf(client.health())).toBeInstanceOf(
                ResponseShapeError,
            );
        },
    );

    it('sends no Authorization header', async () => {
        const { client, fake } = build(() => jsonResponse({ status: 'ok' }));

        await client.health();

        expect(fake.last().headers.has('Authorization')).toBe(false);
    });
});

describe('public standings', () => {
    it('reads the released payload with its final flag, notes and previous ranks', async () => {
        const { client } = build(() =>
            jsonResponse(
                publicStandingsJson({
                    final: true,
                    notes: [
                        'BC and CEAT are tied on points and every tie-break rule. COA will decide.',
                    ],
                    recent: [
                        {
                            event: 'Chess',
                            category: 'Sports',
                            ranks: [{ rank: 1, code: 'CEAS' }],
                            released_at: '2026-12-14T15:20:00+08:00',
                            corrected: true,
                            previous_ranks: [{ rank: 1, code: 'CHS' }],
                        },
                    ],
                }),
            ),
        );

        const snapshot = await client.publicStandings();

        expect(snapshot.final).toBe(true);
        expect(snapshot.notes).toHaveLength(1);
        expect(snapshot.recent[0]?.previous_ranks).toEqual([
            { rank: 1, code: 'CHS' },
        ]);
        expect(snapshot.recent[0]?.released_at).toBeInstanceOf(Date);
        expect(snapshot.standings[0]?.points).toBe(27);
    });

    it('reads points sent as a fraction of a tenth', async () => {
        const wire = publicStandingsJson();
        const standings = wire['standings'];

        if (!Array.isArray(standings)) {
            throw new Error('fixture');
        }

        standings.push({ ...standings[0], rank: 2, points: 26.5 });

        const { client } = build(() => jsonResponse(wire));

        const snapshot = await client.publicStandings();

        expect(snapshot.standings.map((row) => row.points)).toEqual([27, 26.5]);
    });

    it('refuses a payload without the final flag', async () => {
        const { final: _final, ...rest } = publicStandingsJson();
        const { client } = build(() => jsonResponse(rest));

        expect(await failureOf(client.publicStandings())).toBeInstanceOf(
            ResponseShapeError,
        );
    });

    it('tells that nothing was released yet as a not-found problem', async () => {
        const { client } = build(() =>
            problemResponse(404, 'not-found', {
                detail: 'Standings will appear after the first verified result is released.',
            }),
        );

        const error = await failureOf(client.publicStandings());

        expect(isNotFound(error)).toBe(true);
        expect(error instanceof ProblemError && error.detail).toContain(
            'first verified result',
        );
    });

    it('strips keys the page must not receive', async () => {
        const { client } = build(() =>
            jsonResponse(
                publicStandingsJson({ judge: 'HYS-J03', volunteer: 'Vic' }),
            ),
        );

        const snapshot = await client.publicStandings();

        expect(snapshot).not.toHaveProperty('judge');
        expect(snapshot).not.toHaveProperty('volunteer');
    });
});
