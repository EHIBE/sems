import { computed, ref } from 'vue';
import type { Ref } from 'vue';

export type ThemePreference = 'system' | 'light' | 'dark';
export type ResolvedTheme = 'light' | 'dark';

export const THEME_STORAGE_KEY = 'sems.theme';
export const LEGACY_THEME_STORAGE_KEY = 'sems.public.theme';
export const THEME_COLOR_SELECTOR = 'meta[name="theme-color"]';
export const THEME_ATTRIBUTE = 'data-theme';
export const THEME_MEDIA_QUERY = '(prefers-color-scheme: dark)';
export const themePreferences: readonly ThemePreference[] = [
    'system',
    'light',
    'dark',
];

export interface KeyValueStore {
    getItem(key: string): string | null;
    setItem(key: string, value: string): void;
    removeItem?(key: string): void;
}

export interface ThemeColorMeta {
    readonly media: string;
    getAttribute(name: string): string | null;
    setAttribute(name: string, value: string): void;
}

export interface ThemeStorage {
    read(): string | null;
    write(value: ThemePreference): void;
}

export interface SystemThemeQuery {
    readonly matches: boolean;
    addEventListener(type: 'change', listener: () => void): void;
    removeEventListener(type: 'change', listener: () => void): void;
}

export interface ThemeRoot {
    setAttribute(name: string, value: string): void;
    removeAttribute(name: string): void;
}

export interface ThemeDependencies {
    storage: ThemeStorage;
    query: SystemThemeQuery | null;
    root: ThemeRoot | null;
    metas?: () => Iterable<ThemeColorMeta>;
}

export interface ThemeController {
    readonly preference: Readonly<Ref<ThemePreference>>;
    readonly resolved: Readonly<Ref<ResolvedTheme>>;
    setPreference: (preference: ThemePreference) => void;
    cycle: () => void;
    dispose: () => void;
}

export function parseThemePreference(
    raw: string | null | undefined,
): ThemePreference {
    return raw === 'light' || raw === 'dark' || raw === 'system'
        ? raw
        : 'system';
}

export function resolveTheme(
    preference: ThemePreference,
    systemPrefersDark: boolean,
): ResolvedTheme {
    if (preference === 'system') {
        return systemPrefersDark ? 'dark' : 'light';
    }

    return preference;
}

export function nextThemePreference(
    preference: ThemePreference,
): ThemePreference {
    switch (preference) {
        case 'system':
            return 'light';
        case 'light':
            return 'dark';
        case 'dark':
            return 'system';
    }
}

export function themeColorFor(
    meta: ThemeColorMeta,
    preference: ThemePreference,
    resolved: ResolvedTheme,
): string | null {
    const scheme =
        preference === 'system'
            ? meta.media.includes('dark')
                ? 'dark'
                : 'light'
            : resolved;

    return meta.getAttribute(`data-${scheme}`);
}

export function syncThemeColor(
    metas: Iterable<ThemeColorMeta>,
    preference: ThemePreference,
    resolved: ResolvedTheme,
): void {
    for (const meta of metas) {
        const colour = themeColorFor(meta, preference, resolved);

        if (colour !== null) {
            meta.setAttribute('content', colour);
        }
    }
}

function migrateLegacyPreference(
    store: KeyValueStore,
    key: string,
): string | null {
    const legacy = store.getItem(LEGACY_THEME_STORAGE_KEY);

    if (legacy === null) {
        return null;
    }

    store.removeItem?.(LEGACY_THEME_STORAGE_KEY);

    if (legacy !== 'light' && legacy !== 'dark') {
        return null;
    }

    store.setItem(key, legacy);

    return legacy;
}

export function createThemeStorage(
    store: KeyValueStore | null,
    key: string = THEME_STORAGE_KEY,
): ThemeStorage {
    return {
        read(): string | null {
            if (store === null) {
                return null;
            }

            try {
                return (
                    store.getItem(key) ?? migrateLegacyPreference(store, key)
                );
            } catch {
                return null;
            }
        },
        write(value: ThemePreference): void {
            if (store === null) {
                return;
            }

            try {
                store.setItem(key, value);
            } catch {
                return;
            }
        },
    };
}

export function createThemeController(
    dependencies: ThemeDependencies,
): ThemeController {
    const { storage, query, root, metas } = dependencies;
    const preference = ref<ThemePreference>(
        parseThemePreference(storage.read()),
    );
    const resolved = ref<ResolvedTheme>('light');

    function apply(): void {
        resolved.value = resolveTheme(
            preference.value,
            query?.matches ?? false,
        );

        syncThemeColor(metas?.() ?? [], preference.value, resolved.value);

        if (root === null) {
            return;
        }

        if (preference.value === 'system') {
            root.removeAttribute(THEME_ATTRIBUTE);

            return;
        }

        root.setAttribute(THEME_ATTRIBUTE, preference.value);
    }

    function onSystemChange(): void {
        apply();
    }

    function setPreference(next: ThemePreference): void {
        preference.value = next;
        storage.write(next);
        apply();
    }

    query?.addEventListener('change', onSystemChange);
    apply();

    return {
        preference: computed(() => preference.value),
        resolved: computed(() => resolved.value),
        setPreference,
        cycle(): void {
            setPreference(nextThemePreference(preference.value));
        },
        dispose(): void {
            query?.removeEventListener('change', onSystemChange);
        },
    };
}

export function browserKeyValueStore(): KeyValueStore | null {
    try {
        return typeof window === 'undefined' ? null : window.localStorage;
    } catch {
        return null;
    }
}

let sharedController: ThemeController | null = null;

export function initTheme(): ThemeController {
    if (sharedController !== null) {
        return sharedController;
    }

    const hasWindow = typeof window !== 'undefined';
    const query =
        hasWindow && typeof window.matchMedia === 'function'
            ? window.matchMedia(THEME_MEDIA_QUERY)
            : null;

    sharedController = createThemeController({
        storage: createThemeStorage(browserKeyValueStore()),
        query,
        root: hasWindow ? document.documentElement : null,
        metas: () =>
            hasWindow
                ? Array.from(
                      document.querySelectorAll<HTMLMetaElement>(
                          THEME_COLOR_SELECTOR,
                      ),
                  )
                : [],
    });

    return sharedController;
}

export function useTheme(): ThemeController {
    return initTheme();
}
