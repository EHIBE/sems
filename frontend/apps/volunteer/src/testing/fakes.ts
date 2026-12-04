import type { ResultHistoryPage } from '@sems/api-client';
import type { ApiGateway } from '../api/gateway';

type VolunteerApi = ApiGateway['volunteer'];

function unexpected(name: string): () => Promise<never> {
    return () => Promise.reject(new Error(`Unexpected call: ${name}`));
}

async function* unexpectedPages(): AsyncGenerator<
    ResultHistoryPage,
    void,
    undefined
> {
    yield await Promise.reject(new Error('Unexpected call: historyPages'));
}

export function fakeVolunteerApi(
    overrides: Partial<VolunteerApi> = {},
): VolunteerApi {
    return {
        assignments: unexpected('assignments'),
        event: unexpected('event'),
        pushKey: unexpected('pushKey'),
        subscribePush: unexpected('subscribePush'),
        unsubscribePush: unexpected('unsubscribePush'),
        submitResult: unexpected('submitResult'),
        editResult: unexpected('editResult'),
        attachResultPhoto: unexpected('attachResultPhoto'),
        reportForfeit: unexpected('reportForfeit'),
        attachForfeitPhoto: unexpected('attachForfeitPhoto'),
        history: unexpected('history'),
        historyPages: unexpectedPages,
        changesSince: unexpected('changesSince'),
        attachment: unexpected('attachment'),
        ...overrides,
    };
}

export function fakeGateway(
    overrides: {
        auth?: Partial<ApiGateway['auth']>;
        me?: ApiGateway['me'];
        privacyNotice?: ApiGateway['privacyNotice'];
        branding?: ApiGateway['branding'];
        maintenanceBanner?: ApiGateway['maintenanceBanner'];
        volunteer?: Partial<VolunteerApi>;
    } = {},
): ApiGateway {
    return {
        auth: {
            loginVolunteer: unexpected('loginVolunteer'),
            logout: () => Promise.resolve(),
            changePassword: unexpected('changePassword'),
            ...overrides.auth,
        },
        me: overrides.me ?? unexpected('me'),
        privacyNotice: overrides.privacyNotice ?? unexpected('privacyNotice'),
        branding: overrides.branding ?? unexpected('branding'),
        maintenanceBanner:
            overrides.maintenanceBanner ?? unexpected('maintenanceBanner'),
        volunteer: fakeVolunteerApi(overrides.volunteer),
    };
}
