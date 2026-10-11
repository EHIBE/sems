import { describe, expect, it } from 'vite-plus/test';
import {
    isStaleShellCache,
    precacheUrls,
    shellCacheName,
    shellRoute,
    SHELL_CACHE_PREFIX,
} from './sw-logic';

const SCOPE = 'https://uss.example/volunteer/';
const ENTRIES = [
    { url: 'index.html', revision: 'abc' },
    { url: 'assets/index-1.js', revision: null },
    { url: 'manifest.webmanifest', revision: 'def' },
];

describe('shell cache', () => {
    it('is named after the content, so a new build gets a new cache', () => {
        const first = shellCacheName(ENTRIES);
        const second = shellCacheName([
            ...ENTRIES,
            { url: 'assets/index-2.js', revision: null },
        ]);

        expect(first.startsWith(SHELL_CACHE_PREFIX)).toBe(true);
        expect(first).not.toBe(second);
        expect(shellCacheName([...ENTRIES].reverse())).toBe(first);
    });

    it('resolves the precache list against the scope without repeats', () => {
        expect(
            precacheUrls(
                [...ENTRIES, { url: 'index.html', revision: 'abc' }],
                SCOPE,
            ),
        ).toEqual([
            'https://uss.example/volunteer/index.html',
            'https://uss.example/volunteer/assets/index-1.js',
            'https://uss.example/volunteer/manifest.webmanifest',
        ]);
    });

    it('removes only older shell caches, never other caches', () => {
        const current = shellCacheName(ENTRIES);

        expect(isStaleShellCache(`${SHELL_CACHE_PREFIX}old`, current)).toBe(
            true,
        );
        expect(isStaleShellCache(current, current)).toBe(false);
        expect(isStaleShellCache('something-else', current)).toBe(false);
    });
});

describe('what the service worker answers', () => {
    const precached = new Set(precacheUrls(ENTRIES, SCOPE));
    const origin = 'https://uss.example';

    function route(method: string, mode: string, url: string): string | null {
        return shellRoute(
            { method, mode },
            new URL(url),
            origin,
            '/volunteer/',
            precached,
        );
    }

    it('serves precached files from the cache', () => {
        expect(
            route(
                'GET',
                'no-cors',
                'https://uss.example/volunteer/assets/index-1.js',
            ),
        ).toBe('asset');
    });

    it('serves the app shell for any page inside the scope', () => {
        expect(
            route('GET', 'navigate', 'https://uss.example/volunteer/events/4'),
        ).toBe('navigation');
    });

    it('never touches the API, sockets or other pages', () => {
        expect(
            route(
                'GET',
                'cors',
                'https://uss.example/api/v1/volunteer/assignments',
            ),
        ).toBeNull();
        expect(
            route('GET', 'navigate', 'https://uss.example/judge/'),
        ).toBeNull();
        expect(route('GET', 'navigate', 'https://uss.example/')).toBeNull();
        expect(
            route('GET', 'navigate', 'https://evil.example/volunteer/x'),
        ).toBeNull();
    });

    it('never answers writes', () => {
        expect(
            route(
                'POST',
                'cors',
                'https://uss.example/volunteer/assets/index-1.js',
            ),
        ).toBeNull();
    });

    it('does not guess for files it did not precache', () => {
        expect(
            route(
                'GET',
                'no-cors',
                'https://uss.example/volunteer/assets/other.js',
            ),
        ).toBeNull();
    });
});
