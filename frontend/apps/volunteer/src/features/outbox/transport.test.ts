import {
    NetworkError,
    PayloadBuildError,
    ProblemError,
    type Attachment,
    type ForfeitReport,
    type ResultVersion,
} from '@sems/api-client';
import {
    fakePhoto,
    newItem,
    UUID_A,
    UUID_B,
} from '@sems/offline-queue/testing';
import type { OutboxItem } from '@sems/offline-queue';
import { describe, expect, it } from 'vite-plus/test';
import type { SubmissionApi } from '../../api/gateway';
import { version } from '../../testing/fixtures';
import { eventDetail } from '../../testing/fixtures';
import { emptyDraft, setRank } from '../results/draft';
import {
    buildQueuedCreate,
    buildQueuedEdit,
    buildQueuedForfeit,
    buildQueuedPhoto,
} from '../results/payload';
import { createVolunteerTransport, sendResultForFailure } from './transport';

const controller = new AbortController();
const when = new Date('2026-12-14T14:02:11+08:00');
const display = {
    event: 'Basketball',
    scope: 'Final ranking',
    summary: '1 BC',
};

function problem(
    status: number,
    extra: Partial<ConstructorParameters<typeof ProblemError>[0]> = {},
): ProblemError {
    return new ProblemError({
        type: 'https://sems.example/problems/x',
        title: 'Problem',
        status,
        detail: '',
        endpoint: 'test',
        ...extra,
    });
}

function item(overrides: Partial<OutboxItem> = {}): OutboxItem {
    return { ...newItem(overrides), seq: 1 };
}

function createPayload() {
    const base = emptyDraft(42, null, eventDetail().entries);
    const entries = setRank(
        setRank(setRank(base.entries, 11, 1), 12, 2),
        13,
        3,
    );

    return buildQueuedCreate({
        uuid: UUID_A,
        draft: { ...base, entries },
        clientCreatedAt: when,
        photosExpected: 1,
        display,
    });
}

interface Calls {
    submit: unknown[][];
    edit: unknown[][];
    photo: unknown[][];
    forfeit: unknown[][];
    forfeitPhoto: unknown[][];
}

function fakeApi(behaviour: { fail?: unknown } = {}): {
    api: SubmissionApi;
    calls: Calls;
} {
    const calls: Calls = {
        submit: [],
        edit: [],
        photo: [],
        forfeit: [],
        forfeitPhoto: [],
    };

    function run<T>(list: unknown[][], args: unknown[], value: T): Promise<T> {
        list.push(args);

        return behaviour.fail === undefined
            ? Promise.resolve(value)
            : Promise.reject(behaviour.fail);
    }

    const api: SubmissionApi = {
        submitResult: (...args) =>
            run<ResultVersion>(calls.submit, args, version({ id: 600 })),
        editResult: (...args) =>
            run<ResultVersion>(
                calls.edit,
                args,
                version({ id: 601, version_number: 2 }),
            ),
        attachResultPhoto: (...args) =>
            run<Attachment>(calls.photo, args, {
                id: 9,
                result_version_id: 600,
                forfeit_report_id: null,
                kind: 'score_sheet',
                mime: 'image/jpeg',
                size: 100,
                created_at: when,
            }),
        reportForfeit: (...args) =>
            run<ForfeitReport>(calls.forfeit, args, {
                id: 77,
                event_id: 42,
                event_entry_id: 13,
                reason: 'x',
                status: 'reported',
                created_at: when,
            }),
        attachForfeitPhoto: (...args) =>
            run<Attachment>(calls.forfeitPhoto, args, {
                id: 10,
                result_version_id: null,
                forfeit_report_id: 77,
                kind: 'forfeit_photo',
                mime: 'image/jpeg',
                size: 100,
                created_at: when,
            }),
    };

    return { api, calls };
}

const context = { parent: null, signal: controller.signal };

describe('sending a queued result', () => {
    it('posts the result with the item uuid as idempotency key and client_uuid', async () => {
        const { api, calls } = fakeApi();
        const result = await createVolunteerTransport(api).send(
            item({ payload: createPayload() }),
            null,
            context,
        );
        const [eventId, payload, options] = calls.submit[0] ?? [];

        expect(eventId).toBe(42);
        expect(payload).toMatchObject({
            client_uuid: UUID_A,
            round_id: null,
            photos_expected: 1,
        });
        expect(options).toMatchObject({ idempotencyKey: UUID_A });
        expect(result).toMatchObject({
            outcome: 'sent',
            response: { id: 600, version_number: 1 },
        });
    });

    it('still delivers a result queued before per-round assignments, unchanged (SEMS-67)', async () => {
        const { api, calls } = fakeApi();
        const queued = {
            op: 'create',
            round_id: 8,
            client_created_at: '2026-12-14T14:02:11+08:00',
            entries: [
                {
                    event_entry_id: 11,
                    status: 'competing',
                    rank: 1,
                    raw_score: 3,
                },
                {
                    event_entry_id: 12,
                    status: 'forfeit',
                    rank: null,
                    raw_score: null,
                },
            ],
            remarks: null,
            photos_expected: 0,
            display,
        };
        const result = await createVolunteerTransport(api).send(
            item({ payload: queued }),
            null,
            context,
        );

        expect(calls.submit[0]?.[1]).toEqual({
            client_uuid: UUID_A,
            round_id: 8,
            client_created_at: '2026-12-14T14:02:11+08:00',
            entries: queued.entries,
            remarks: null,
            photos_expected: 0,
        });
        expect(result).toMatchObject({ outcome: 'sent' });
    });

    it('puts an edit with the expected version number', async () => {
        const { api, calls } = fakeApi();
        const payload = buildQueuedEdit({
            uuid: UUID_A,
            draft: emptyDraft(42, null, eventDetail().entries),
            clientCreatedAt: when,
            photosExpected: 0,
            display,
            target: { versionId: 502, versionNumber: 4 },
        });

        const result = await createVolunteerTransport(api).send(
            item({ payload }),
            null,
            context,
        );
        const [versionId, body] = calls.edit[0] ?? [];

        expect(versionId).toBe(502);
        expect(body).toMatchObject({
            expected_version_number: 4,
            client_uuid: UUID_A,
        });
        expect(result).toMatchObject({
            outcome: 'sent',
            response: { id: 601 },
        });
    });

    it('needs a fix when the saved payload is damaged', async () => {
        const { api, calls } = fakeApi();
        const result = await createVolunteerTransport(api).send(
            item({ payload: { op: 'create' } }),
            null,
            context,
        );

        expect(result.outcome).toBe('needs_fix');
        expect(calls.submit).toEqual([]);
    });

    it('refuses items that belong to the judge app', async () => {
        const { api } = fakeApi();
        const result = await createVolunteerTransport(api).send(
            item({ kind: 'judge_scores' }),
            null,
            context,
        );

        expect(result.outcome).toBe('needs_fix');
    });
});

describe('sending photos and forfeit reports', () => {
    it('attaches a photo to the version the parent returned', async () => {
        const { api, calls } = fakeApi();
        const result = await createVolunteerTransport(api).send(
            item({
                uuid: UUID_B,
                kind: 'attachment',
                payload: buildQueuedPhoto(1, {
                    event: 'Basketball',
                    scope: 'Final ranking',
                }),
            }),
            fakePhoto(500),
            {
                parent: { uuid: UUID_A, kind: 'result', response: { id: 600 } },
                signal: controller.signal,
            },
        );
        const [versionId, , options] = calls.photo[0] ?? [];

        expect(versionId).toBe(600);
        expect(options).toMatchObject({ idempotencyKey: UUID_B });
        expect(result).toMatchObject({ outcome: 'sent', response: { id: 9 } });
    });

    it('needs a fix when there is no sent parent to attach to', async () => {
        const { api, calls } = fakeApi();
        const result = await createVolunteerTransport(api).send(
            item({
                kind: 'attachment',
                payload: { position: 1, display: { event: 'a', scope: 'b' } },
            }),
            fakePhoto(500),
            context,
        );

        expect(result.outcome).toBe('needs_fix');
        expect(calls.photo).toEqual([]);
    });

    it('reports a forfeit with the item uuid as key, then attaches its photo', async () => {
        const { api, calls } = fakeApi();
        const transport = createVolunteerTransport(api);
        const sent = await transport.send(
            item({
                kind: 'forfeit',
                payload: buildQueuedForfeit({
                    entryId: 13,
                    reason: 'Team did not show',
                    display: { event: 'Basketball', team: 'CEAS' },
                }),
            }),
            null,
            context,
        );
        const photo = await transport.send(
            item({
                uuid: UUID_B,
                kind: 'forfeit_attachment',
                payload: buildQueuedPhoto(1, {
                    event: 'Basketball',
                    scope: 'CEAS',
                }),
            }),
            fakePhoto(500),
            {
                parent: { uuid: UUID_A, kind: 'forfeit', response: { id: 77 } },
                signal: controller.signal,
            },
        );

        expect(calls.forfeit[0]?.[0]).toBe(42);
        expect(calls.forfeit[0]?.[2]).toMatchObject({ idempotencyKey: UUID_A });
        expect(sent).toMatchObject({ outcome: 'sent', response: { id: 77 } });
        expect(calls.forfeitPhoto[0]?.[0]).toBe(77);
        expect(photo.outcome).toBe('sent');
    });
});

describe('mapping failures to outcomes', () => {
    it('401 pauses the queue', () => {
        expect(sendResultForFailure(problem(401))).toEqual({
            outcome: 'unauthenticated',
        });
    });

    it.each([429, 500, 502, 503])('%i is retried', (status) => {
        expect(
            sendResultForFailure(problem(status, { retryAfterSeconds: 7 }))
                .outcome,
        ).toBe('retry');
    });

    it('keeps the Retry-After seconds', () => {
        expect(
            sendResultForFailure(problem(429, { retryAfterSeconds: 12 })),
        ).toMatchObject({
            outcome: 'retry',
            retryAfterSeconds: 12,
        });
    });

    it('a network failure is retried', () => {
        expect(
            sendResultForFailure(new NetworkError('network', 'x')).outcome,
        ).toBe('retry');
        expect(
            sendResultForFailure(new NetworkError('timeout', 'x')).outcome,
        ).toBe('retry');
    });

    it('a 409 that is still being processed is retried', () => {
        const result = sendResultForFailure(
            problem(409, {
                type: 'https://sems.example/problems/version-conflict',
                extensions: { retryable: true },
            }),
        );

        expect(result.outcome).toBe('retry');
    });

    it('any other 409 needs a fix and keeps the current version', () => {
        const result = sendResultForFailure(
            problem(409, {
                type: 'https://sems.example/problems/version-conflict',
                detail: 'The result was already changed.',
                extensions: {
                    retryable: false,
                    current: { version_number: 2, state: 'approved' },
                },
            }),
        );

        expect(result).toMatchObject({
            outcome: 'needs_fix',
            reason: 'The result was already changed.',
            details: {
                category: 'conflict',
                status: 409,
                current: { version_number: 2, state: 'approved' },
            },
        });
    });

    it('422 needs a fix with the field errors', () => {
        const result = sendResultForFailure(
            problem(422, {
                type: 'https://sems.example/problems/validation-failed',
                errors: {
                    'entries.1.rank': [
                        'Ranks must be a valid ordering with no gaps.',
                    ],
                },
            }),
        );

        expect(result).toMatchObject({
            outcome: 'needs_fix',
            reason: 'Ranks must be a valid ordering with no gaps.',
            details: {
                category: 'validation',
                errors: {
                    'entries.1.rank': [
                        'Ranks must be a valid ordering with no gaps.',
                    ],
                },
            },
        });
    });

    it('a closed edit window needs a fix and says why', () => {
        const result = sendResultForFailure(
            problem(403, {
                type: 'https://sems.example/problems/forbidden',
                detail: 'edit-window-closed',
            }),
        );

        expect(result).toMatchObject({
            outcome: 'needs_fix',
            reason: 'The edit window has closed. Ask COA to correct the result.',
            details: { category: 'edit-window' },
        });
    });

    it.each([404, 413, 415])('%i needs a fix', (status) => {
        expect(sendResultForFailure(problem(status)).outcome).toBe('needs_fix');
    });

    it('a request the client could not build needs a fix', () => {
        expect(
            sendResultForFailure(new PayloadBuildError('entries', 'bad'))
                .outcome,
        ).toBe('needs_fix');
    });

    it('something unknown is retried, never lost', () => {
        expect(sendResultForFailure(new Error('boom')).outcome).toBe('retry');
    });

    it('turns a thrown API failure into an outcome through the transport', async () => {
        const { api } = fakeApi({ fail: problem(500) });
        const result = await createVolunteerTransport(api).send(
            item({ payload: createPayload() }),
            null,
            context,
        );

        expect(result.outcome).toBe('retry');
    });
});
