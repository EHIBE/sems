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

export interface WorkerScopeLike {
    readonly __WB_MANIFEST: PrecacheEntry[];
    readonly registration: { readonly scope: string };
    readonly location: { readonly origin: string };
    readonly clients: { claim(): Promise<void> };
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
}
