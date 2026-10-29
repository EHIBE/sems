import { describe, expect, it } from 'vite-plus/test';
import {
    LEGACY_THEME_STORAGE_KEY,
    THEME_ATTRIBUTE,
    THEME_STORAGE_KEY,
    createThemeController,
    createThemeStorage,
    nextThemePreference,
    parseThemePreference,
    resolveTheme,
    syncThemeColor,
    themePreferences,
} from './theme';
import type {
    KeyValueStore,
    SystemThemeQuery,
    ThemeColorMeta,
    ThemeRoot,
} from './theme';

class MemoryStore implements KeyValueStore {
    readonly values = new Map<string, string>();

    getItem(key: string): string | null {
        return this.values.get(key) ?? null;
    }

    setItem(key: string, value: string): void {
        this.values.set(key, value);
    }

    removeItem(key: string): void {
        this.values.delete(key);
    }
}

class FakeMeta implements ThemeColorMeta {
    readonly attributes: Map<string, string>;

    constructor(
        readonly media: string,
        light: string,
        dark: string,
    ) {
        this.attributes = new Map([
            ['data-light', light],
            ['data-dark', dark],
            ['content', media.includes('dark') ? dark : light],
        ]);
    }

    getAttribute(name: string): string | null {
        return this.attributes.get(name) ?? null;
    }

    setAttribute(name: string, value: string): void {
        this.attributes.set(name, value);
    }
}

function schemeMetas(): FakeMeta[] {
    return [
        new FakeMeta('(prefers-color-scheme: light)', '#0b5d33', '#0e3f26'),
        new FakeMeta('(prefers-color-scheme: dark)', '#0b5d33', '#0e3f26'),
    ];
}

class FakeQuery implements SystemThemeQuery {
    matches: boolean;
    readonly listeners = new Set<() => void>();

    constructor(matches: boolean) {
        this.matches = matches;
    }

    addEventListener(_type: 'change', listener: () => void): void {
        this.listeners.add(listener);
    }

    removeEventListener(_type: 'change', listener: () => void): void {
        this.listeners.delete(listener);
    }

    change(matches: boolean): void {
        this.matches = matches;
        this.listeners.forEach((listener) => {
            listener();
        });
    }
}

class FakeRoot implements ThemeRoot {
    readonly attributes = new Map<string, string>();

    setAttribute(name: string, value: string): void {
        this.attributes.set(name, value);
    }

    removeAttribute(name: string): void {
        this.attributes.delete(name);
    }
}

describe('parseThemePreference', () => {
    it('accepts the three preferences', () => {
        expect(parseThemePreference('light')).toBe('light');
        expect(parseThemePreference('dark')).toBe('dark');
        expect(parseThemePreference('system')).toBe('system');
    });

    it.each([[null], [undefined], [''], ['Dark'], ['blue'], ['{"x":1}']])(
        'falls back to system for %j',
        (raw) => {
            expect(parseThemePreference(raw)).toBe('system');
        },
    );
});

describe('resolveTheme', () => {
    it('follows the system only for the system preference', () => {
        expect(resolveTheme('system', true)).toBe('dark');
        expect(resolveTheme('system', false)).toBe('light');
        expect(resolveTheme('light', true)).toBe('light');
        expect(resolveTheme('dark', false)).toBe('dark');
    });
});

describe('nextThemePreference', () => {
    it('cycles through every preference and returns to the start', () => {
        expect(nextThemePreference('system')).toBe('light');
        expect(nextThemePreference('light')).toBe('dark');
        expect(nextThemePreference('dark')).toBe('system');
        expect(themePreferences).toEqual(['system', 'light', 'dark']);
    });
});

describe('createThemeStorage', () => {
    it('reads and writes under the storage key', () => {
        const store = new MemoryStore();
        const storage = createThemeStorage(store);

        expect(storage.read()).toBeNull();
        storage.write('dark');
        expect(store.values.get(THEME_STORAGE_KEY)).toBe('dark');
        expect(storage.read()).toBe('dark');
    });

    it('survives a store that throws', () => {
        const broken: KeyValueStore = {
            getItem: () => {
                throw new Error('blocked');
            },
            setItem: () => {
                throw new Error('quota');
            },
        };
        const storage = createThemeStorage(broken);

        expect(storage.read()).toBeNull();
        expect(() => {
            storage.write('light');
        }).not.toThrow();
    });

    it('does nothing without a store', () => {
        const storage = createThemeStorage(null);

        expect(storage.read()).toBeNull();
        expect(() => {
            storage.write('dark');
        }).not.toThrow();
    });
});

describe('createThemeController', () => {
    function setup(options: { stored?: string; dark?: boolean } = {}) {
        const store = new MemoryStore();

        if (options.stored !== undefined) {
            store.setItem(THEME_STORAGE_KEY, options.stored);
        }

        const query = new FakeQuery(options.dark ?? false);
        const root = new FakeRoot();
        const controller = createThemeController({
            storage: createThemeStorage(store),
            query,
            root,
        });

        return { store, query, root, controller };
    }

    it('follows the system by default and leaves the root untouched', () => {
        const { controller, root } = setup({ dark: true });

        expect(controller.preference.value).toBe('system');
        expect(controller.resolved.value).toBe('dark');
        expect(root.attributes.has(THEME_ATTRIBUTE)).toBe(false);
    });

    it('applies a stored preference on creation', () => {
        const { controller, root } = setup({ stored: 'dark' });

        expect(controller.preference.value).toBe('dark');
        expect(controller.resolved.value).toBe('dark');
        expect(root.attributes.get(THEME_ATTRIBUTE)).toBe('dark');
    });

    it('ignores a corrupt stored value', () => {
        const { controller, root } = setup({ stored: 'purple', dark: false });

        expect(controller.preference.value).toBe('system');
        expect(root.attributes.has(THEME_ATTRIBUTE)).toBe(false);
    });

    it('persists and applies a manual choice, then clears it for system', () => {
        const { controller, root, store } = setup();

        controller.setPreference('light');
        expect(root.attributes.get(THEME_ATTRIBUTE)).toBe('light');
        expect(store.values.get(THEME_STORAGE_KEY)).toBe('light');

        controller.setPreference('system');
        expect(root.attributes.has(THEME_ATTRIBUTE)).toBe(false);
        expect(store.values.get(THEME_STORAGE_KEY)).toBe('system');
    });

    it('tracks system changes only while following the system', () => {
        const { controller, query } = setup();

        query.change(true);
        expect(controller.resolved.value).toBe('dark');

        controller.setPreference('light');
        query.change(false);
        query.change(true);
        expect(controller.resolved.value).toBe('light');
    });

    it('cycles from the current preference', () => {
        const { controller } = setup();

        controller.cycle();
        expect(controller.preference.value).toBe('light');
        controller.cycle();
        expect(controller.preference.value).toBe('dark');
        controller.cycle();
        expect(controller.preference.value).toBe('system');
    });

    it('stops listening once disposed', () => {
        const { controller, query } = setup();

        expect(query.listeners.size).toBe(1);
        controller.dispose();
        expect(query.listeners.size).toBe(0);
    });

    it('works with no media query and no root, as on the server', () => {
        const store = new MemoryStore();
        const controller = createThemeController({
            storage: createThemeStorage(store),
            query: null,
            root: null,
        });

        expect(controller.resolved.value).toBe('light');
        controller.setPreference('dark');
        expect(controller.resolved.value).toBe('dark');
        expect(() => {
            controller.dispose();
        }).not.toThrow();
    });

    it('does not rely on the controller as this', () => {
        const { controller } = setup();
        const { cycle, setPreference } = controller;

        cycle();
        expect(controller.preference.value).toBe('light');
        setPreference('dark');
        expect(controller.preference.value).toBe('dark');
    });
});

describe('legacy theme key', () => {
    it('moves a stored public page choice to the shared key once', () => {
        const store = new MemoryStore();
        store.setItem(LEGACY_THEME_STORAGE_KEY, 'dark');

        const storage = createThemeStorage(store);

        expect(storage.read()).toBe('dark');
        expect(store.getItem(THEME_STORAGE_KEY)).toBe('dark');
        expect(store.getItem(LEGACY_THEME_STORAGE_KEY)).toBeNull();
    });

    it('prefers the shared key and drops a forged legacy value', () => {
        const shared = new MemoryStore();
        shared.setItem(THEME_STORAGE_KEY, 'light');
        shared.setItem(LEGACY_THEME_STORAGE_KEY, 'dark');

        const forged = new MemoryStore();
        forged.setItem(LEGACY_THEME_STORAGE_KEY, '<script>');

        expect(createThemeStorage(shared).read()).toBe('light');
        expect(createThemeStorage(forged).read()).toBeNull();
        expect(forged.getItem(THEME_STORAGE_KEY)).toBeNull();
        expect(forged.getItem(LEGACY_THEME_STORAGE_KEY)).toBeNull();
    });
});

describe('theme-color', () => {
    it('follows the chosen theme and returns to the media pair on system', () => {
        const metas = schemeMetas();

        syncThemeColor(metas, 'dark', 'dark');
        expect(metas.map((meta) => meta.getAttribute('content'))).toEqual([
            '#0e3f26',
            '#0e3f26',
        ]);

        syncThemeColor(metas, 'system', 'dark');
        expect(metas.map((meta) => meta.getAttribute('content'))).toEqual([
            '#0b5d33',
            '#0e3f26',
        ]);
    });

    it('is synced by the controller on every change', () => {
        const metas = schemeMetas();
        const controller = createThemeController({
            storage: createThemeStorage(new MemoryStore()),
            query: new FakeQuery(false),
            root: new FakeRoot(),
            metas: () => metas,
        });

        controller.setPreference('dark');

        expect(metas[0]?.getAttribute('content')).toBe('#0e3f26');
    });
});
