import { clickTarget, noticeForPush } from './features/push/pushLogic';
import type { WorkerScopeLike } from './sw-scope';
import {
    isStaleShellCache,
    precacheUrls,
    shellCacheName,
    shellRoute,
    SKIP_WAITING_MESSAGE,
} from './sw-logic';

declare const self: WorkerScopeLike;

const entries = self.__WB_MANIFEST;
const cacheName = shellCacheName(entries);
const scope = self.registration.scope;
const scopePath = new URL(scope).pathname;
const urls = precacheUrls(entries, scope);
const precached: ReadonlySet<string> = new Set(urls);
const indexUrl = new URL('index.html', scope).href;

async function precache(): Promise<void> {
    const cache = await caches.open(cacheName);

    await Promise.all(
        urls.map(async (url) => {
            const response = await fetch(new Request(url, { cache: 'reload' }));

            if (!response.ok) {
                throw new Error(`Could not precache ${url}`);
            }

            await cache.put(url, response);
        }),
    );
}

async function removeStaleCaches(): Promise<void> {
    const names = await caches.keys();

    await Promise.all(
        names
            .filter((name) => isStaleShellCache(name, cacheName))
            .map((name) => caches.delete(name)),
    );
}

async function respondFromShell(
    request: Request,
    route: 'asset' | 'navigation',
): Promise<Response> {
    const cache = await caches.open(cacheName);
    const key = route === 'navigation' ? indexUrl : request.url;
    const cached = await cache.match(key);

    return cached ?? fetch(request);
}

self.addEventListener('install', (event) => {
    event.waitUntil(precache());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(removeStaleCaches().then(() => self.clients.claim()));
});

self.addEventListener('message', (event) => {
    const data: unknown = event.data;

    if (
        typeof data === 'object' &&
        data !== null &&
        Reflect.get(data, 'type') === SKIP_WAITING_MESSAGE
    ) {
        void self.skipWaiting();
    }
});

function readPushData(data: { json(): unknown } | null): unknown {
    try {
        return data === null ? null : data.json();
    } catch {
        return null;
    }
}

self.addEventListener('push', (event) => {
    const notice = noticeForPush(
        readPushData(event.data),
        self.location.origin,
        scopePath,
    );

    event.waitUntil(
        self.registration.showNotification(notice.title, {
            body: notice.body,
            data: { url: notice.url },
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const target = clickTarget(
        event.notification.data,
        self.location.origin,
        scopePath,
    );

    event.waitUntil(
        self.clients
            .matchAll({ type: 'window', includeUncontrolled: true })
            .then((open) => {
                const existing = open.find((client) => client.url === target);

                return existing === undefined
                    ? self.clients.openWindow(target)
                    : existing.focus();
            }),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const route = shellRoute(
        request,
        new URL(request.url),
        self.location.origin,
        scopePath,
        precached,
    );

    if (route !== null) {
        event.respondWith(respondFromShell(request, route));
    }
});
