import { describe, expect, it } from 'vite-plus/test';
import {
    isStaleShellCache,
    precacheUrls,
    SHELL_CACHE_PREFIX,
    shellCacheName,
    shellRoute,
    type PrecacheEntry,
} from './sw-logic';

const SCOPE = 'https://uss.example/judge/';
const ORIGIN = 'https://uss.example';

const entries: PrecacheEntry[] = [
    { url: 'index.html', revision: 'abc' },
    { url: 'assets/index-1.js', revision: null },
    { url: 'assets/index-1.js', revision: null },
    { url: 'manifest.webmanifest', revision: 'def' },
];

function route(path: string, mode = 'cors', method = 'GET', origin = ORIGIN) {
    const url = new URL(path, origin);
    const urls = new Set(precacheUrls(entries, SCOPE));

    return shellRoute({ method, mode }, url, ORIGIN, '/judge/', urls);
}

describe('the service worker shell', () => {
    it('precaches each file once, under the judge scope', () => {
        expect(precacheUrls(entries, SCOPE)).toEqual([
            'https://uss.example/judge/index.html',
            'https://uss.example/judge/assets/index-1.js',
            'https://uss.example/judge/manifest.webmanifest',
        ]);
    });

    it('names the cache after the files and their revisions, apart from the volunteer app', () => {
        const name = shellCacheName(entries);

        expect(name.startsWith(SHELL_CACHE_PREFIX)).toBe(true);
        expect(SHELL_CACHE_PREFIX).toBe('trackbase-judge-shell-');
        expect(shellCacheName([...entries].reverse())).toBe(name);
        expect(
            shellCacheName([{ url: 'index.html', revision: 'changed' }]),
        ).not.toBe(name);
    });

    it('serves precached files and navigations inside the scope from the shell', () => {
        expect(route('/judge/assets/index-1.js')).toBe('asset');
        expect(route('/judge/rounds/7', 'navigate')).toBe('navigation');
        expect(route('/judge/', 'navigate')).toBe('navigation');
    });

    it('leaves the API, other apps, other origins and writes alone', () => {
        expect(route('/api/v1/judge/rounds/7')).toBeNull();
        expect(route('/api/v1/judge/rounds/7', 'navigate')).toBeNull();
        expect(route('/volunteer/assets/x.js')).toBeNull();
        expect(route('/broadcasting/auth')).toBeNull();
        expect(route('/judge/assets/index-1.js', 'cors', 'POST')).toBeNull();
        expect(
            route(
                '/judge/assets/index-1.js',
                'cors',
                'GET',
                'https://cdn.example',
            ),
        ).toBeNull();
        expect(route('/judge/unknown.png')).toBeNull();
    });

    it('removes only the stale caches of this app', () => {
        const current = shellCacheName(entries);

        expect(
            isStaleShellCache(`${SHELL_CACHE_PREFIX}00000000`, current),
        ).toBe(true);
        expect(isStaleShellCache(current, current)).toBe(false);
        expect(
            isStaleShellCache('trackbase-volunteer-shell-00000000', current),
        ).toBe(false);
        expect(isStaleShellCache('something-else', current)).toBe(false);
    });
});
