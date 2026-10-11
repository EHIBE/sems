import type { MemoryTokenProvider } from '@trackbase/api-client';
import { inject, type InjectionKey, type Ref } from 'vue';
import type { ApiGateway } from '../api/gateway';
import type { PrivacyService } from '../features/auth/privacy';
import type { SessionController } from '../features/auth/session';
import type { RealtimeConnector } from '../features/realtime/types';
import type { OwnerRuntime, RuntimeEnv } from './runtime';

export interface UpdateControl {
    readonly available: Readonly<Ref<boolean>>;
    apply(): void;
}

export interface Services {
    env: RuntimeEnv;
    api: ApiGateway;
    tokens: MemoryTokenProvider;
    session: SessionController;
    privacy: PrivacyService;
    connector: RealtimeConnector;
    updates: UpdateControl;
    createRuntime(owner: string, eventId: number): OwnerRuntime;
}

export const servicesKey: InjectionKey<Services> = Symbol(
    'trackbase-judge-services',
);

export function useServices(): Services {
    const services = inject(servicesKey);

    if (services === undefined) {
        throw new Error('The app services have not been provided.');
    }

    return services;
}
