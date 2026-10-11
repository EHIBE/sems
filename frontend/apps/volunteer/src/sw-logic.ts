export interface PrecacheEntry {
    readonly url: string;
    readonly revision: string | null;
}

export type ShellRoute = 'asset' | 'navigation';

export const SHELL_CACHE_PREFIX = 'trackbase-volunteer-shell-';

export const SKIP_WAITING_MESSAGE = 'SKIP_WAITING';

const FNV_OFFSET = 0x811c9dc5;
const FNV_PRIME = 0x01000193;

function fnv1a(text: string): string {
    let hash = FNV_OFFSET;

    for (let index = 0; index < text.length; index += 1) {
        hash ^= text.charCodeAt(index);
        hash = Math.imul(hash, FNV_PRIME) >>> 0;
    }

    return hash.toString(16).padStart(8, '0');
}

export function shellCacheName(entries: readonly PrecacheEntry[]): string {
    const fingerprint = entries
        .map((entry) => `${entry.url}@${entry.revision ?? ''}`)
        .sort()
        .join('|');

    return `${SHELL_CACHE_PREFIX}${fnv1a(fingerprint)}`;
}

export function precacheUrls(
    entries: readonly PrecacheEntry[],
    scope: string,
): string[] {
    const urls = entries.map((entry) => new URL(entry.url, scope).href);

    return [...new Set(urls)];
}

export function shellRoute(
    request: { method: string; mode: string },
    url: URL,
    origin: string,
    scopePath: string,
    precached: ReadonlySet<string>,
): ShellRoute | null {
    if (request.method !== 'GET' || url.origin !== origin) {
        return null;
    }

    if (!url.pathname.startsWith(scopePath)) {
        return null;
    }

    if (precached.has(url.href)) {
        return 'asset';
    }

    return request.mode === 'navigate' ? 'navigation' : null;
}

export function isStaleShellCache(name: string, current: string): boolean {
    return name.startsWith(SHELL_CACHE_PREFIX) && name !== current;
}
