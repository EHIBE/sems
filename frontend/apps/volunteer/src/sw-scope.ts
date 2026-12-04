import type { PrecacheEntry } from './sw-logic';

export interface ExtendableEventLike {
    waitUntil(work: Promise<unknown>): void;
}

export interface FetchEventLike {
    readonly request: Request;
    respondWith(response: Promise<Response> | Response): void;
}

export interface MessageEventLike {
    readonly data: unknown;
}

export interface PushEventLike extends ExtendableEventLike {
    readonly data: { json(): unknown } | null;
}

export interface NotificationClickEventLike extends ExtendableEventLike {
    readonly notification: { readonly data: unknown; close(): void };
}

export interface WindowClientLike {
    readonly url: string;
    focus(): Promise<unknown>;
}

export interface WorkerScopeLike {
    readonly __WB_MANIFEST: PrecacheEntry[];
    readonly registration: {
        readonly scope: string;
        showNotification(
            title: string,
            options: { body: string; data: { url: string } },
        ): Promise<void>;
    };
    readonly location: { readonly origin: string };
    readonly clients: {
        claim(): Promise<void>;
        matchAll(options: {
            type: 'window';
            includeUncontrolled: boolean;
        }): Promise<readonly WindowClientLike[]>;
        openWindow(url: string): Promise<unknown>;
    };
    skipWaiting(): Promise<void>;
    addEventListener(
        type: 'install' | 'activate',
        listener: (event: ExtendableEventLike) => void,
    ): void;
    addEventListener(
        type: 'fetch',
        listener: (event: FetchEventLike) => void,
    ): void;
    addEventListener(
        type: 'message',
        listener: (event: MessageEventLike) => void,
    ): void;
    addEventListener(
        type: 'push',
        listener: (event: PushEventLike) => void,
    ): void;
    addEventListener(
        type: 'notificationclick',
        listener: (event: NotificationClickEventLike) => void,
    ): void;
}
