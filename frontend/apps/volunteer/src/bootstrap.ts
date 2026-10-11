import {
    BROADCASTING_AUTH_PATH,
    createMemoryTokenProvider,
} from '@trackbase/api-client';
import {
    browserLocks,
    browserOnlineSource,
    browserStorage,
    browserVisibilitySource,
    newUuid,
    systemClock,
    systemScheduler,
} from '@trackbase/offline-queue';
import { withUnauthorizedHook } from './api/authFetch';
import { createApiGateway } from './api/gateway';
import { createPrivacyService } from './features/auth/privacy';
import { createSessionController } from './features/auth/session';
import { createSessionVault } from './features/auth/vault';
import { createLazyConnector } from './features/realtime/lazy';
import { createCanvasPhotoProcessor } from './features/results/photos';
import { VOLUNTEER_DATABASE_NAME } from './shared/config';
import { createOwnerRuntime, type RuntimeEnv } from './shared/runtime';
import { openVolunteerStorage } from './shared/storage';
import type { Services } from './shared/services';
import { createUpdateControl, type RegisteringUpdates } from './updates';

function envText(value: unknown): string | undefined {
    return typeof value === 'string' ? value : undefined;
}

export interface BrowserHooks {
    onUnauthorized: () => void;
}

export interface BrowserServices {
    services: Services;
    updates: RegisteringUpdates;
}

export function createBrowserServices(hooks: BrowserHooks): BrowserServices {
    const storage = openVolunteerStorage(VOLUNTEER_DATABASE_NAME);
    const tokens = createMemoryTokenProvider();
    const notify = (): void => {
        hooks.onUnauthorized();
    };
    const api = createApiGateway({
        tokens,
        fetch: withUnauthorizedHook(
            (input, init) => globalThis.fetch(input, init),
            tokens,
            notify,
        ),
    });
    const env: RuntimeEnv = {
        outboxStore: storage.outbox,
        blobs: storage.blobs,
        cache: storage.cache,
        clock: systemClock,
        scheduler: systemScheduler,
        online: browserOnlineSource(),
        visibility: browserVisibilitySource(),
        locks: browserLocks(),
        storage: browserStorage(),
        newUuid: () => newUuid(),
        photos: createCanvasPhotoProcessor(),
    };
    const updates = createUpdateControl();

    return {
        updates,
        services: {
            env,
            api,
            tokens,
            session: createSessionController({
                api,
                tokens,
                vault: createSessionVault(storage.cache, systemClock),
                clock: systemClock,
            }),
            privacy: createPrivacyService(api, storage.cache, systemClock),
            connector: createLazyConnector(async () => {
                const { createEchoConnector } =
                    await import('./features/realtime/link');

                return createEchoConnector({
                    environment: {
                        VITE_REVERB_APP_KEY: envText(
                            import.meta.env.VITE_REVERB_APP_KEY,
                        ),
                        VITE_REVERB_HOST: envText(
                            import.meta.env.VITE_REVERB_HOST,
                        ),
                        VITE_REVERB_PORT: envText(
                            import.meta.env.VITE_REVERB_PORT,
                        ),
                        VITE_REVERB_SCHEME: envText(
                            import.meta.env.VITE_REVERB_SCHEME,
                        ),
                    },
                    authEndpoint: BROADCASTING_AUTH_PATH,
                    tokens,
                    onUnauthenticated: notify,
                });
            }),
            updates,
            createRuntime: (owner) =>
                createOwnerRuntime(env, api, tokens, owner),
        },
    };
}
