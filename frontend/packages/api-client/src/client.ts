import { BROADCASTING_AUTH_PATH } from './broadcasting';
import { parsePayload } from './builders';
import { PayloadBuildError } from './errors';
import {
    createHttp,
    type CallOptions,
    type HttpOptions,
    type RequestSpec,
    type RouteLike,
} from './http';
import { isUuidV4, newIdempotencyKey } from './idempotency';
import {
    collectPages,
    dedupeById,
    iteratePages,
    type IteratePagesOptions,
} from './pagination';
import { photoForm } from './photo';
import { routes } from './routes';
import {
    healthSchema,
    guardedJudgeLoginResponseSchema,
    privacyNoticeSchema,
    profileSchema,
    volunteerLoginResponseSchema,
    type Health,
    type JudgeLoginResponse,
    type PrivacyNotice,
    type Profile,
    type VolunteerLoginResponse,
} from './schemas/auth';
import {
    brandingSchema,
    maintenanceBannerSchema,
    type Branding,
    type MaintenanceBanner,
} from './schemas/branding';
import { idSchema, type VolunteerBucket } from './schemas/common';
import {
    judgeAssignmentsSchema,
    judgeLockResultSchema,
    judgeMyScoresSchema,
    judgeRoundSchema,
    judgeScoresSavedSchema,
    type JudgeAssignments,
    type JudgeLockResult,
    type JudgeMyScores,
    type JudgeRound,
    type JudgeScoresSaved,
} from './schemas/judge';
import {
    broadcastAuthResponseSchema,
    publicStandingsSchema,
    type BroadcastAuthResponse,
    type PublicStandings,
} from './schemas/public';
import {
    broadcastAuthPayloadSchema,
    changePasswordPayloadSchema,
    editResultPayloadSchema,
    forfeitPayloadSchema,
    historyQuerySchema,
    judgeLoginPayloadSchema,
    judgeScoresPayloadSchema,
    newResultPayloadSchema,
    volunteerLoginPayloadSchema,
    type BroadcastAuthPayload,
    type ChangePasswordPayload,
    type EditResultPayload,
    type ForfeitPayload,
    type JudgeLoginPayload,
    type JudgeScoresPayload,
    type NewResultPayload,
    type VolunteerLoginPayload,
} from './schemas/requests';
import {
    assignmentListSchema,
    attachmentSchema,
    forfeitReportSchema,
    resultHistoryPageSchema,
    resultVersionSchema,
    volunteerEventSchema,
    type AssignmentList,
    type Attachment,
    type ForfeitReport,
    type ResultHistoryPage,
    type ResultVersion,
    type VolunteerEvent,
} from './schemas/volunteer';
import {
    pushKeySchema,
    pushSubscribePayloadSchema,
    pushSubscriptionSchema,
    pushUnsubscribePayloadSchema,
    type PushKey,
    type PushSubscribePayload,
    type PushSubscriptionRecord,
} from './schemas/push';
import { toManilaIso } from './time';

export type ApiClientOptions = HttpOptions;

export type AssignmentsQuery = {
    bucket?: VolunteerBucket;
};

export type HistoryQuery = {
    limit?: number;
    cursor?: string;
    since?: Date;
};

export type ResultChanges = {
    items: ResultVersion[];
    latest: Date | null;
    complete: boolean;
};

export type ApiClient = {
    readonly auth: {
        loginVolunteer(
            payload: VolunteerLoginPayload,
            options?: CallOptions,
        ): Promise<VolunteerLoginResponse>;
        loginJudge(
            payload: JudgeLoginPayload,
            options?: CallOptions,
        ): Promise<JudgeLoginResponse>;
        logout(options?: CallOptions): Promise<void>;
        changePassword(
            payload: ChangePasswordPayload,
            options?: CallOptions,
        ): Promise<void>;
    };
    me(options?: CallOptions): Promise<Profile>;
    readonly volunteer: {
        assignments(
            query?: AssignmentsQuery,
            options?: CallOptions,
        ): Promise<AssignmentList>;
        event(eventId: number, options?: CallOptions): Promise<VolunteerEvent>;
        pushKey(options?: CallOptions): Promise<PushKey>;
        subscribePush(
            payload: PushSubscribePayload,
            options?: CallOptions,
        ): Promise<PushSubscriptionRecord>;
        unsubscribePush(endpoint: string, options?: CallOptions): Promise<void>;
        submitResult(
            eventId: number,
            payload: NewResultPayload,
            options?: CallOptions,
        ): Promise<ResultVersion>;
        editResult(
            versionId: number,
            payload: EditResultPayload,
            options?: CallOptions,
        ): Promise<ResultVersion>;
        attachResultPhoto(
            versionId: number,
            photo: Blob,
            options?: CallOptions,
        ): Promise<Attachment>;
        reportForfeit(
            eventId: number,
            payload: ForfeitPayload,
            options?: CallOptions,
        ): Promise<ForfeitReport>;
        attachForfeitPhoto(
            reportId: number,
            photo: Blob,
            options?: CallOptions,
        ): Promise<Attachment>;
        history(
            query?: HistoryQuery,
            options?: CallOptions,
        ): Promise<ResultHistoryPage>;
        historyPages(
            query?: Omit<HistoryQuery, 'cursor'>,
            options?: CallOptions & IteratePagesOptions,
        ): AsyncGenerator<ResultHistoryPage, void, undefined>;
        changesSince(
            since: Date,
            options?: CallOptions & IteratePagesOptions,
        ): Promise<ResultChanges>;
        attachment(attachmentId: number, options?: CallOptions): Promise<Blob>;
    };
    readonly judge: {
        assignments(options?: CallOptions): Promise<JudgeAssignments>;
        round(roundId: number, options?: CallOptions): Promise<JudgeRound>;
        saveScores(
            roundId: number,
            payload: JudgeScoresPayload,
            options?: CallOptions,
        ): Promise<JudgeScoresSaved>;
        lockRound(
            roundId: number,
            options?: CallOptions,
        ): Promise<JudgeLockResult>;
        myScores(
            roundId: number,
            options?: CallOptions,
        ): Promise<JudgeMyScores>;
    };
    privacyNotice(options?: CallOptions): Promise<PrivacyNotice>;
    branding(options?: CallOptions): Promise<Branding>;
    maintenanceBanner(options?: CallOptions): Promise<MaintenanceBanner>;
    publicStandings(options?: CallOptions): Promise<PublicStandings>;
    health(options?: CallOptions): Promise<Health>;
    readonly broadcasting: {
        authorize(
            payload: BroadcastAuthPayload,
            options?: CallOptions,
        ): Promise<BroadcastAuthResponse>;
    };
};

function idArg(field: string, value: number): number {
    const checked = idSchema.safeParse(value);

    if (!checked.success) {
        throw new PayloadBuildError(field, 'Expected a positive integer id');
    }

    return checked.data;
}

function keyFor(options: CallOptions | undefined, fallback: string): string {
    const key = options?.idempotencyKey ?? fallback;

    if (!isUuidV4(key)) {
        throw new PayloadBuildError(
            'Idempotency-Key',
            'Expected a UUID version 4',
        );
    }

    return key;
}

function optionalKeyFor(options: CallOptions | undefined): string | undefined {
    return options?.idempotencyKey === undefined
        ? undefined
        : keyFor(options, options.idempotencyKey);
}

function callFields(
    options: CallOptions | undefined,
): Pick<RequestSpec, 'signal' | 'timeoutMs'> {
    return { signal: options?.signal, timeoutMs: options?.timeoutMs };
}

function historyQueryOf(query: HistoryQuery): Record<string, string | number> {
    const checked = parsePayload(historyQuerySchema, {
        limit: query.limit,
        cursor: query.cursor,
    });
    const params: Record<string, string | number> = {};

    if (checked.limit !== undefined) {
        params['limit'] = checked.limit;
    }

    if (checked.cursor !== undefined) {
        params['cursor'] = checked.cursor;
    }

    if (query.since !== undefined) {
        params['since'] = toManilaIso(query.since);
    }

    return params;
}

function latestOf(pages: readonly ResultHistoryPage[]): Date | null {
    let latest: Date | null = null;

    for (const page of pages) {
        if (
            page.latest !== null &&
            (latest === null || page.latest.getTime() > latest.getTime())
        ) {
            latest = page.latest;
        }
    }

    return latest;
}

export function createApiClient(options: ApiClientOptions): ApiClient {
    const http = createHttp(options);

    const request = (
        endpoint: string,
        route: RouteLike,
        auth: boolean,
        call: CallOptions | undefined,
        extra: Partial<RequestSpec> = {},
    ): RequestSpec => ({
        endpoint,
        route,
        auth,
        ...callFields(call),
        ...extra,
    });

    async function history(
        query: HistoryQuery = {},
        call?: CallOptions,
    ): Promise<ResultHistoryPage> {
        return http.json(
            request(
                'api.volunteer.results.index',
                routes.resultHistory({ query: historyQueryOf(query) }),
                true,
                call,
            ),
            resultHistoryPageSchema,
        );
    }

    function pagesOf(
        query: Omit<HistoryQuery, 'cursor'>,
        call: (CallOptions & IteratePagesOptions) | undefined,
    ): AsyncGenerator<ResultHistoryPage, void, undefined> {
        return iteratePages<ResultVersion, ResultHistoryPage>(
            (cursor) =>
                history(cursor === null ? query : { ...query, cursor }, call),
            { maxPages: call?.maxPages, signal: call?.signal },
        );
    }

    return {
        auth: {
            loginVolunteer: async (payload, call) =>
                http.json(
                    request(
                        'api.auth.volunteer.login',
                        routes.volunteerLogin(),
                        false,
                        call,
                        {
                            json: parsePayload(
                                volunteerLoginPayloadSchema,
                                payload,
                            ),
                        },
                    ),
                    volunteerLoginResponseSchema,
                ),

            loginJudge: async (payload, call) =>
                http.json(
                    request(
                        'api.auth.judge.login',
                        routes.judgeLogin(),
                        false,
                        call,
                        {
                            json: parsePayload(
                                judgeLoginPayloadSchema,
                                payload,
                            ),
                        },
                    ),
                    guardedJudgeLoginResponseSchema,
                ),

            logout: async (call) =>
                http.empty(
                    request('api.auth.logout', routes.logout(), true, call),
                ),

            changePassword: async (payload, call) =>
                http.empty(
                    request(
                        'api.me.password',
                        routes.changePassword(),
                        true,
                        call,
                        {
                            json: parsePayload(
                                changePasswordPayloadSchema,
                                payload,
                            ),
                        },
                    ),
                ),
        },

        me: async (call) =>
            http.json(
                request('api.me', routes.me(), true, call),
                profileSchema,
            ),

        volunteer: {
            assignments: async (query = {}, call) =>
                http.json(
                    request(
                        'api.volunteer.assignments',
                        routes.assignments({
                            query:
                                query.bucket === undefined
                                    ? {}
                                    : { bucket: query.bucket },
                        }),
                        true,
                        call,
                    ),
                    assignmentListSchema,
                ),

            event: async (eventId, call) =>
                http.json(
                    request(
                        'api.volunteer.events.show',
                        routes.showVolunteerEvent(idArg('eventId', eventId)),
                        true,
                        call,
                    ),
                    volunteerEventSchema,
                ),

            pushKey: async (call) =>
                http.json(
                    request(
                        'api.volunteer.push-key.show',
                        routes.showPushKey(),
                        true,
                        call,
                    ),
                    pushKeySchema,
                ),

            subscribePush: async (payload, call) =>
                http.json(
                    request(
                        'api.volunteer.push-subscriptions.store',
                        routes.subscribePush(),
                        true,
                        call,
                        {
                            json: parsePayload(
                                pushSubscribePayloadSchema,
                                payload,
                            ),
                        },
                    ),
                    pushSubscriptionSchema,
                ),

            unsubscribePush: async (endpoint, call) =>
                http.empty(
                    request(
                        'api.volunteer.push-subscriptions.destroy',
                        routes.unsubscribePush(),
                        true,
                        call,
                        {
                            json: parsePayload(pushUnsubscribePayloadSchema, {
                                endpoint,
                            }),
                        },
                    ),
                ),

            submitResult: async (eventId, payload, call) => {
                const body = parsePayload(newResultPayloadSchema, payload);

                return http.json(
                    request(
                        'api.volunteer.results.store',
                        routes.submitResult(idArg('eventId', eventId)),
                        true,
                        call,
                        {
                            json: body,
                            idempotencyKey: keyFor(call, body.client_uuid),
                        },
                    ),
                    resultVersionSchema,
                );
            },

            editResult: async (versionId, payload, call) =>
                http.json(
                    request(
                        'api.volunteer.results.update',
                        routes.editResult(idArg('versionId', versionId)),
                        true,
                        call,
                        {
                            json: parsePayload(
                                editResultPayloadSchema,
                                payload,
                            ),
                        },
                    ),
                    resultVersionSchema,
                ),

            attachResultPhoto: async (versionId, photo, call) =>
                http.json(
                    request(
                        'api.volunteer.results.attachments.store',
                        routes.attachResultPhoto(idArg('versionId', versionId)),
                        true,
                        call,
                        {
                            form: photoForm(photo),
                            idempotencyKey: keyFor(call, newIdempotencyKey()),
                        },
                    ),
                    attachmentSchema,
                ),

            reportForfeit: async (eventId, payload, call) =>
                http.json(
                    request(
                        'api.volunteer.forfeit-reports.store',
                        routes.reportForfeit(idArg('eventId', eventId)),
                        true,
                        call,
                        {
                            json: parsePayload(forfeitPayloadSchema, payload),
                            idempotencyKey: keyFor(call, newIdempotencyKey()),
                        },
                    ),
                    forfeitReportSchema,
                ),

            attachForfeitPhoto: async (reportId, photo, call) =>
                http.json(
                    request(
                        'api.volunteer.forfeit-reports.attachments.store',
                        routes.attachForfeitPhoto(idArg('reportId', reportId)),
                        true,
                        call,
                        {
                            form: photoForm(photo),
                            idempotencyKey: keyFor(call, newIdempotencyKey()),
                        },
                    ),
                    attachmentSchema,
                ),

            history,

            historyPages: (query = {}, call) => pagesOf(query, call),

            changesSince: async (since, call) => {
                const pages: ResultHistoryPage[] = [];
                const collected = await collectPages<
                    ResultVersion,
                    ResultHistoryPage
                >(
                    async (cursor) => {
                        const page = await history(
                            cursor === null
                                ? { since, limit: 100 }
                                : { since, limit: 100, cursor },
                            call,
                        );

                        pages.push(page);

                        return page;
                    },
                    { maxPages: call?.maxPages, signal: call?.signal },
                );

                return {
                    items: dedupeById(collected.items),
                    latest: latestOf(pages),
                    complete: collected.complete,
                };
            },

            attachment: async (attachmentId, call) =>
                http.blob(
                    request(
                        'api.attachments.show',
                        routes.showAttachment(
                            idArg('attachmentId', attachmentId),
                        ),
                        true,
                        call,
                    ),
                ),
        },

        judge: {
            assignments: async (call) =>
                http.json(
                    request(
                        'api.judge.assignments',
                        routes.judgeAssignments(),
                        true,
                        call,
                    ),
                    judgeAssignmentsSchema,
                ),

            round: async (roundId, call) =>
                http.json(
                    request(
                        'api.judge.rounds.show',
                        routes.judgeRound(idArg('roundId', roundId)),
                        true,
                        call,
                    ),
                    judgeRoundSchema,
                ),

            saveScores: async (roundId, payload, call) =>
                http.json(
                    request(
                        'api.judge.rounds.scores.update',
                        routes.judgeSaveScores(idArg('roundId', roundId)),
                        true,
                        call,
                        {
                            json: parsePayload(
                                judgeScoresPayloadSchema,
                                payload,
                            ),
                            idempotencyKey: optionalKeyFor(call),
                        },
                    ),
                    judgeScoresSavedSchema,
                ),

            lockRound: async (roundId, call) =>
                http.json(
                    request(
                        'api.judge.rounds.lock',
                        routes.judgeLockRound(idArg('roundId', roundId)),
                        true,
                        call,
                        { idempotencyKey: optionalKeyFor(call) },
                    ),
                    judgeLockResultSchema,
                ),

            myScores: async (roundId, call) =>
                http.json(
                    request(
                        'api.judge.rounds.my-scores',
                        routes.judgeMyScores(idArg('roundId', roundId)),
                        true,
                        call,
                    ),
                    judgeMyScoresSchema,
                ),
        },

        privacyNotice: async (call) =>
            http.json(
                request(
                    'privacy-notice.show',
                    routes.showPrivacyNotice(),
                    false,
                    call,
                ),
                privacyNoticeSchema,
            ),

        branding: async (call) =>
            http.json(
                request('branding.show', routes.showBranding(), false, call),
                brandingSchema,
            ),

        maintenanceBanner: async (call) =>
            http.json(
                request(
                    'maintenance-banner.show',
                    routes.showMaintenanceBanner(),
                    false,
                    call,
                ),
                maintenanceBannerSchema,
            ),

        publicStandings: async (call) =>
            http.json(
                request(
                    'api.public.standings',
                    routes.publicStandings(),
                    false,
                    call,
                ),
                publicStandingsSchema,
            ),

        health: async (call) =>
            http.json(
                request('api.health', routes.health(), false, call, {
                    acceptStatuses: [503],
                }),
                healthSchema,
            ),

        broadcasting: {
            authorize: async (payload, call) =>
                http.json(
                    request(
                        'broadcasting.auth',
                        { url: BROADCASTING_AUTH_PATH, method: 'post' },
                        true,
                        call,
                        {
                            json: parsePayload(
                                broadcastAuthPayloadSchema,
                                payload,
                            ),
                        },
                    ),
                    broadcastAuthResponseSchema,
                ),
        },
    };
}
