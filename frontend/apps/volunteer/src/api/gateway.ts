import {
    createApiClient,
    type ApiClient,
    type ApiClientOptions,
} from '@sems/api-client';

export interface ApiGateway {
    readonly auth: Pick<
        ApiClient['auth'],
        'loginVolunteer' | 'logout' | 'changePassword'
    >;
    readonly me: ApiClient['me'];
    readonly privacyNotice: ApiClient['privacyNotice'];
    readonly branding: ApiClient['branding'];
    readonly maintenanceBanner: ApiClient['maintenanceBanner'];
    readonly volunteer: ApiClient['volunteer'];
}

export type SubmissionApi = Pick<
    ApiClient['volunteer'],
    | 'submitResult'
    | 'editResult'
    | 'attachResultPhoto'
    | 'reportForfeit'
    | 'attachForfeitPhoto'
>;

export function createApiGateway(options: ApiClientOptions): ApiGateway {
    const client = createApiClient(options);

    return {
        auth: { ...client.auth },
        me: (call) => client.me(call),
        privacyNotice: (call) => client.privacyNotice(call),
        branding: (call) => client.branding(call),
        maintenanceBanner: (call) => client.maintenanceBanner(call),
        volunteer: { ...client.volunteer },
    };
}
