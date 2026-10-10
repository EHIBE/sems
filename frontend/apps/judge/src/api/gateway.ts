import {
    createApiClient,
    type ApiClient,
    type ApiClientOptions,
} from '@trackbase/api-client';
import { createExtendedAuth, type ExtendedAuth } from './extended';

export type JudgeApi = ApiClient['judge'];

export interface ApiGateway {
    readonly auth: ExtendedAuth & Pick<ApiClient['auth'], 'logout'>;
    readonly privacyNotice: ApiClient['privacyNotice'];
    readonly judge: JudgeApi;
}

export type ScoringApi = Pick<JudgeApi, 'saveScores' | 'lockRound'>;

export function createApiGateway(options: ApiClientOptions): ApiGateway {
    const client = createApiClient(options);
    const extended = createExtendedAuth(options);

    return {
        auth: {
            loginJudge: (payload, call) => extended.loginJudge(payload, call),
            logout: (call) => client.auth.logout(call),
        },
        privacyNotice: (call) => client.privacyNotice(call),
        judge: { ...client.judge },
    };
}
