import {
    createMemoryTokenProvider,
    type MemoryTokenProvider,
} from '@sems/api-client';
import {
    createInProcessLocks,
    InMemoryBlobStore,
    InMemoryCacheStore,
    InMemoryOutboxStore,
} from '@sems/offline-queue';
import {
    FakeOnline,
    FakeScheduler,
    FakeVisibility,
    ManualClock,
    fakePhoto,
} from '@sems/offline-queue/testing';
import type { Pinia } from 'pinia';
import { createSSRApp, ref, type Ref } from 'vue';
import { createMemoryHistory, type Router } from 'vue-router';
import { renderToString } from 'vue/server-renderer';
import App from '../App.vue';
import { installApp } from '../app';
import type { ApiGateway } from '../api/gateway';
import { createPrivacyService } from '../features/auth/privacy';
import { createSessionController } from '../features/auth/session';
import { createSessionVault } from '../features/auth/vault';
import { useSessionStore } from '../features/auth/useSessionStore';
import type {
    RealtimeConnector,
    RealtimeHandlers,
} from '../features/realtime/link';
import { useSyncStore } from '../features/outbox/useSyncStore';
import {
    createOwnerRuntime,
    type OwnerRuntime,
    type RuntimeEnv,
} from '../shared/runtime';
import type { Services } from '../shared/services';
import { fakeGateway } from './fakes';
import { at, loginResponse } from './fixtures';

export interface World {
    services: Services;
    cache: InMemoryCacheStore;
    blobs: InMemoryBlobStore;
    outboxStore: InMemoryOutboxStore;
    clock: ManualClock;
    online: FakeOnline;
    scheduler: FakeScheduler;
    tokens: MemoryTokenProvider;
    updates: { available: Ref<boolean> };
    link: { handlers: RealtimeHandlers | null };
}

let counter = 0;

function sequence(): string {
    counter += 1;

    return `b0000000-0000-4000-8000-${counter.toString(16).padStart(12, '0')}`;
}

export function createWorld(gateway: ApiGateway = fakeGateway()): World {
    const clock = new ManualClock(at('2026-12-14T14:00:00+08:00').getTime());
    const cache = new InMemoryCacheStore();
    const blobs = new InMemoryBlobStore();
    const outboxStore = new InMemoryOutboxStore();
    const online = new FakeOnline();
    const scheduler = new FakeScheduler(clock);
    const tokens = createMemoryTokenProvider();
    const updates = { available: ref(false) };
    const link: World['link'] = { handlers: null };
    const env: RuntimeEnv = {
        outboxStore,
        blobs,
        cache,
        clock,
        scheduler,
        online,
        visibility: new FakeVisibility(),
        locks: createInProcessLocks(),
        storage: null,
        newUuid: sequence,
        photos: { process: async () => fakePhoto(300_000) },
    };
    const connector: RealtimeConnector = (_userId, handlers) => {
        link.handlers = handlers;

        return { stop: () => undefined };
    };

    return {
        cache,
        blobs,
        outboxStore,
        clock,
        online,
        scheduler,
        tokens,
        updates,
        link,
        services: {
            env,
            api: gateway,
            tokens,
            session: createSessionController({
                api: gateway,
                tokens,
                vault: createSessionVault(cache, clock),
                clock,
            }),
            privacy: createPrivacyService(gateway, cache, clock),
            connector,
            updates: { available: updates.available, apply: () => undefined },
            createRuntime: (owner) =>
                createOwnerRuntime(env, gateway, tokens, owner),
        },
    };
}

export function signedInGateway(
    overrides: Parameters<typeof fakeGateway>[0] = {},
): ApiGateway {
    return fakeGateway({
        ...overrides,
        auth: {
            loginVolunteer: async () => loginResponse(),
            ...overrides.auth,
        },
    });
}

export async function settle(): Promise<void> {
    for (let index = 0; index < 8; index += 1) {
        await new Promise((resolve) => {
            setTimeout(resolve, 0);
        });
    }
}

export interface Rendered {
    html: string;
    pinia: Pinia;
    router: Router;
    text: string;
}

export interface RenderOptions {
    signedIn?: boolean;
    acknowledged?: boolean;
    prepare?: (pinia: Pinia) => Promise<void>;
}

export function clean(html: string): string {
    return html.replace(/<!--[\s\S]*?-->/g, '');
}

export function textOf(html: string): string {
    return clean(html)
        .replace(/<[^>]+>/g, ' ')
        .replace(/&#39;/g, "'")
        .replace(/&quot;/g, '"')
        .replace(/&amp;/g, '&')
        .replace(/\s+/g, ' ')
        .trim();
}

export async function renderPath(
    world: World,
    path: string,
    options: RenderOptions = {},
): Promise<Rendered> {
    const app = createSSRApp(App);
    const { pinia, router } = await installApp(
        app,
        world.services,
        createMemoryHistory(),
        async (created) => {
            const session = useSessionStore(created);

            if (options.signedIn !== false) {
                await session.signIn('vic', 'secret');

                if (options.acknowledged !== false) {
                    await session.acknowledgePrivacy();
                }
            } else {
                await session.restore();
            }

            await settle();
            await options.prepare?.(created);
            await settle();
        },
    );

    await router.push(path);
    await router.isReady();

    const html = await renderToString(app);

    return { html, pinia, router, text: textOf(html) };
}

export function runtimeOf(pinia: Pinia): OwnerRuntime {
    const runtime = useSyncStore(pinia).runtime;

    if (runtime === null) {
        throw new Error('The test expected a signed-in person.');
    }

    return runtime;
}

export function inlineTextOf(html: string, testId: string): string | null {
    const source = clean(html);
    const marker = source.indexOf(`data-testid="${testId}"`);

    if (marker === -1) {
        return null;
    }

    const start = source.lastIndexOf('<', marker);
    const tag = /^<([a-z0-9]+)/i.exec(source.slice(start))?.[1] ?? 'div';
    const end = source.indexOf(`</${tag}>`, marker);
    const fragment = source.slice(
        source.indexOf('>', marker) + 1,
        end === -1 ? undefined : end,
    );

    return fragment
        .replace(/<[^>]+>/g, '')
        .replace(/&#39;/g, "'")
        .replace(/&amp;/g, '&')
        .replace(/\s+/g, ' ')
        .trim();
}

export function buttonTag(html: string, label: string): string | null {
    const parts = clean(html).split('<button').slice(1);

    for (const part of parts) {
        const opening = part.indexOf('>');
        const closing = part.indexOf('</button>');
        const body = part.slice(
            opening + 1,
            closing === -1 ? undefined : closing,
        );

        if (textOf(body).includes(label)) {
            return part.slice(0, opening);
        }
    }

    return null;
}

export function isDisabled(html: string, label: string): boolean {
    const tag = buttonTag(html, label);

    return tag !== null && /\sdisabled(?=\s|=|$)/.test(tag);
}

export function tagsWith(html: string, marker: string): string[] {
    const tags: string[] = [];

    for (const match of clean(html).matchAll(/<[a-z][^>]*>/g)) {
        if (match[0].includes(marker)) {
            tags.push(match[0]);
        }
    }

    return tags;
}
