import {
    createHttp,
    idSchema,
    judgeIdentitySchema,
    judgeLoginPayloadSchema,
    judgeLoginResponseSchema,
    parsePayload,
    type ApiClientOptions,
    type CallOptions,
    type JudgeLoginPayload,
} from '@trackbase/api-client';
import type { z } from 'zod';
import { login } from '../../../../packages/api-client/src/generated/routes/api/auth/judge';

export const judgeSignInSchema = judgeLoginResponseSchema.extend({
    judge: judgeIdentitySchema.extend({
        assignment_id: idSchema.optional(),
    }),
});

export type JudgeSignIn = z.output<typeof judgeSignInSchema>;

export interface ExtendedAuth {
    loginJudge(
        payload: JudgeLoginPayload,
        options?: CallOptions,
    ): Promise<JudgeSignIn>;
}

export function createExtendedAuth(options: ApiClientOptions): ExtendedAuth {
    const http = createHttp(options);

    return {
        loginJudge: (payload, call) =>
            http.json(
                {
                    endpoint: 'api.auth.judge.login',
                    route: login(),
                    auth: false,
                    json: parsePayload(judgeLoginPayloadSchema, payload),
                    signal: call?.signal,
                    timeoutMs: call?.timeoutMs,
                },
                judgeSignInSchema,
            ),
    };
}
