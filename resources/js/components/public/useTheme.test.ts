import { describe, expect, it } from 'vitest';
import { THEME_STORAGE_KEY, useTheme, type ThemeStorage } from './useTheme';

function memoryStorage(
    initial: Record<string, string> = {},
): ThemeStorage & { values: Record<string, string> } {
    const values = { ...initial };

    return {
        values,
        getItem: (key) => values[key] ?? null,
        setItem: (key, value) => {
            values[key] = value;
        },
    };
}

function recordingRoot(): {
    attributes: Record<string, string>;
    setAttribute(name: string, value: string): void;
} {
    const attributes: Record<string, string> = {};

    return {
        attributes,
        setAttribute: (name, value) => {
            attributes[name] = value;
        },
    };
}

describe('useTheme', () => {
    it('follows the system until the viewer chooses', () => {
        const dark = useTheme({
            storage: () => memoryStorage(),
            root: () => recordingRoot(),
            prefersDark: () => true,
        });
        const light = useTheme({
            storage: () => memoryStorage(),
            root: () => recordingRoot(),
            prefersDark: () => false,
        });

        dark.restore();
        light.restore();

        expect(dark.choice.value).toBeNull();
        expect(dark.effective.value).toBe('dark');
        expect(dark.isDark.value).toBe(true);
        expect(light.effective.value).toBe('light');
        expect(light.isDark.value).toBe(false);
    });

    it('restores a stored choice and applies it to the root', () => {
        const root = recordingRoot();
        const theme = useTheme({
            storage: () => memoryStorage({ [THEME_STORAGE_KEY]: 'dark' }),
            root: () => root,
            prefersDark: () => false,
        });

        theme.restore();

        expect(theme.choice.value).toBe('dark');
        expect(theme.isDark.value).toBe(true);
        expect(root.attributes['data-theme']).toBe('dark');
    });

    it('ignores a stored value that is not a theme', () => {
        const root = recordingRoot();
        const theme = useTheme({
            storage: () => memoryStorage({ [THEME_STORAGE_KEY]: 'purple' }),
            root: () => root,
            prefersDark: () => false,
        });

        theme.restore();

        expect(theme.choice.value).toBeNull();
        expect(root.attributes).toEqual({});
    });

    it('toggles against what is shown and remembers it', () => {
        const storage = memoryStorage();
        const root = recordingRoot();
        const theme = useTheme({
            storage: () => storage,
            root: () => root,
            prefersDark: () => true,
        });
        theme.restore();

        theme.toggle();

        expect(theme.choice.value).toBe('light');
        expect(theme.isDark.value).toBe(false);
        expect(root.attributes['data-theme']).toBe('light');
        expect(storage.values[THEME_STORAGE_KEY]).toBe('light');

        theme.toggle();

        expect(theme.choice.value).toBe('dark');
        expect(storage.values[THEME_STORAGE_KEY]).toBe('dark');
    });

    it('keeps working when the storage throws', () => {
        const root = recordingRoot();
        const theme = useTheme({
            storage: () => {
                throw new Error('blocked');
            },
            root: () => root,
            prefersDark: () => false,
        });

        expect(() => theme.restore()).not.toThrow();
        expect(() => theme.toggle()).not.toThrow();
        expect(theme.isDark.value).toBe(true);
        expect(root.attributes['data-theme']).toBe('dark');
    });

    it('keeps working when the storage refuses a write', () => {
        const theme = useTheme({
            storage: () => ({
                getItem: () => null,
                setItem: () => {
                    throw new Error('quota');
                },
            }),
            root: () => recordingRoot(),
            prefersDark: () => false,
        });
        theme.restore();

        expect(() => theme.toggle()).not.toThrow();
        expect(theme.isDark.value).toBe(true);
    });

    it('keeps working when the media query is not available', () => {
        const theme = useTheme({
            storage: () => memoryStorage(),
            root: () => recordingRoot(),
            prefersDark: () => {
                throw new Error('no matchMedia');
            },
        });

        theme.restore();

        expect(theme.effective.value).toBe('light');
    });
});
