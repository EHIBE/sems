import {
    createApiClient,
    type ApiClient,
    type ApiClientOptions,
} from '@trackbase/api-client';

export type JudgeApi = ApiClient['judge'];

export interface ApiGateway {
    readonly auth: Pick<ApiClient['auth'], 'loginJudge' | 'logout'>;
    readonly privacyNotice: ApiClient['privacyNotice'];
    readonly judge: JudgeApi;
}

export type ScoringApi = Pick<JudgeApi, 'saveScores' | 'lockRound'>;

export function createApiGateway(options: ApiClientOptions): ApiGateway {
    const client = createApiClient(options);

    return {
        auth: {
            loginJudge: (payload, call) =>
                client.auth.loginJudge(payload, call),
            logout: (call) => client.auth.logout(call),
        },
        privacyNotice: (call) => client.privacyNotice(call),
        judge: { ...client.judge },
    };
}
