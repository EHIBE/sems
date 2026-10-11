import {
    createMemoryTokenProvider,
    type MemoryTokenProvider,
} from '@trackbase/api-client';
import {
    createInProcessLocks,
    InMemoryBlobStore,
    InMemoryCacheStore,
    InMemoryOutboxStore,
} from '@trackbase/offline-queue';
import {
    FakeOnline,
    FakeScheduler,
    FakeVisibility,
    ManualClock,
} from '@trackbase/offline-queue/testing';
import type { Pinia } from 'pinia';
import { createSSRApp, ref, type App as VueApp, type Ref } from 'vue';
import { createMemoryHistory, type Router } from 'vue-router';
import { renderToString, type SSRContext } from 'vue/server-renderer';
import App from '../App.vue';
import { installApp } from '../app';
import { withUnauthorizedHook } from '../api/authFetch';
import { createApiGateway, type ApiGateway } from '../api/gateway';
import { createPrivacyService } from '../features/auth/privacy';
import { createSessionController } from '../features/auth/session';
import { useSessionStore } from '../features/auth/useSessionStore';
import { createSessionVault } from '../features/auth/vault';
import { useSyncStore } from '../features/outbox/useSyncStore';
import type {
    RealtimeConnector,
    RealtimeHandlers,
} from '../features/realtime/types';
import {
    createOwnerRuntime,
    type OwnerRuntime,
    type RuntimeEnv,
} from '../shared/runtime';
import type { Services } from '../shared/services';
import { FakeBackend, HANDLE, PIN } from './backend';

export interface LinkRecord {
    assignmentId: number;
    handlers: RealtimeHandlers;
    stopped: boolean;
}

export interface World {
    backend: FakeBackend;
    api: ApiGateway;
    services: Services;
    cache: InMemoryCacheStore;
    blobs: InMemoryBlobStore;
    outboxStore: InMemoryOutboxStore;
    clock: ManualClock;
    online: FakeOnline;
    visibility: FakeVisibility;
    scheduler: FakeScheduler;
    tokens: MemoryTokenProvider;
    updates: { available: Ref<boolean> };
    links: LinkRecord[];
    hooks: { onUnauthorized: () => void };
    setOnline(online: boolean): void;
}

let counter = 0;

function sequence(): string {
    counter += 1;

    return `b0000000-0000-4000-8000-${counter.toString(16).padStart(12, '0')}`;
}

export function createWorld(backend: FakeBackend = new FakeBackend()): World {
    const clock = new ManualClock(Date.parse('2026-12-14T14:00:00+08:00'));
    const cache = new InMemoryCacheStore();
    const blobs = new InMemoryBlobStore();
    const outboxStore = new InMemoryOutboxStore();
    const online = new FakeOnline();
    const visibility = new FakeVisibility();
    const scheduler = new FakeScheduler(clock);
    const tokens = createMemoryTokenProvider();
    const updates = { available: ref(false) };
    const links: LinkRecord[] = [];
    const hooks = { onUnauthorized: () => undefined };
    const api = createApiGateway({
        tokens,
        fetch: withUnauthorizedHook(backend.fetch, tokens, () => {
            hooks.onUnauthorized();
        }),
        now: () => new Date(clock.now()),
    });
    const env: RuntimeEnv = {
        outboxStore,
        blobs,
        cache,
        clock,
        scheduler,
        online,
        visibility,
        locks: createInProcessLocks(),
        storage: null,
        newUuid: sequence,
    };
    const connector: RealtimeConnector = (assignmentId, handlers) => {
        const record: LinkRecord = { assignmentId, handlers, stopped: false };

        links.push(record);

        return {
            stop: () => {
                record.stopped = true;
            },
        };
    };

    return {
        backend,
        api,
        cache,
        blobs,
        outboxStore,
        clock,
        online,
        visibility,
        scheduler,
        tokens,
        updates,
        links,
        hooks,
        setOnline(value) {
            backend.online = value;
            online.set(value);
        },
        services: {
            env,
            api,
            tokens,
            session: createSessionController({
                api,
                tokens,
                vault: createSessionVault(cache, clock),
                clock,
            }),
            privacy: createPrivacyService(api, cache, clock),
            connector,
            updates: { available: updates.available, apply: () => undefined },
            createRuntime: (owner, eventId) =>
                createOwnerRuntime(env, api, tokens, owner, eventId),
        },
    };
}

export async function settle(): Promise<void> {
    for (let index = 0; index < 10; index += 1) {
        await new Promise((resolve) => {
            setTimeout(resolve, 0);
        });
    }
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

export interface Booted {
    app: VueApp;
    pinia: Pinia;
    router: Router;
}

export interface BootOptions {
    signedIn?: boolean;
    acknowledged?: boolean;
    prepare?: (pinia: Pinia) => Promise<void>;
}

export async function boot(
    world: World,
    options: BootOptions = {},
): Promise<Booted> {
    const app = createSSRApp(App);
    const { pinia, router } = await installApp(
        app,
        world.services,
        createMemoryHistory(),
        async (created) => {
            const session = useSessionStore(created);

            world.hooks.onUnauthorized = () => {
                void session.expire();
            };

            if (options.signedIn !== false) {
                await session.signIn(HANDLE, PIN);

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

    return { app, pinia, router };
}

export interface Rendered extends Booted {
    html: string;
    text: string;
    overlays: string;
}

export async function renderPath(
    world: World,
    path: string,
    options: BootOptions = {},
): Promise<Rendered> {
    const booted = await boot(world, options);

    await booted.router.push(path);
    await booted.router.isReady();

    const context: SSRContext = {};
    const html = await renderToString(booted.app, context);
    const teleports: unknown = context['teleports'];
    const overlays =
        typeof teleports === 'object' && teleports !== null
            ? Object.values(teleports).join('')
            : '';

    return { ...booted, html, text: textOf(html), overlays: textOf(overlays) };
}

export function runtimeOf(pinia: Pinia): OwnerRuntime {
    const runtime = useSyncStore(pinia).runtime;

    if (runtime === null) {
        throw new Error('The test expected a signed-in judge.');
    }

    return runtime;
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

export function hasAttribute(tag: string, name: string): boolean {
    const bare = tag.replace(/="[^"]*"/g, '');

    return new RegExp(`\\s${name}(?=[\\s/>])`).test(bare);
}
