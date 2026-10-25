import {
    LEGACY_THEME_STORAGE_KEY,
    THEME_ATTRIBUTE,
    THEME_COLOR_SELECTOR,
    THEME_STORAGE_KEY,
    createThemeStorage,
    syncThemeColor,
    type KeyValueStore,
    type ThemeColorMeta,
} from '@sems/ui/theme';
import { computed, ref, type ComputedRef, type Ref } from 'vue';

export type ThemeChoice = 'light' | 'dark';

export { LEGACY_THEME_STORAGE_KEY, THEME_STORAGE_KEY };

export type ThemeStorage = KeyValueStore;

export interface ThemeRoot {
    setAttribute(name: string, value: string): void;
}

export interface ThemeDependencies {
    storage?: () => ThemeStorage;
    root?: () => ThemeRoot;
    metas?: () => Iterable<ThemeColorMeta>;
    prefersDark?: () => boolean;
}

export interface Theme {
    choice: Ref<ThemeChoice | null>;
    effective: ComputedRef<ThemeChoice>;
    isDark: ComputedRef<boolean>;
    restore(): void;
    toggle(): void;
}

function isChoice(value: string | null): value is ThemeChoice {
    return value === 'light' || value === 'dark';
}

function browserStorage(): ThemeStorage {
    return window.localStorage;
}

function browserMetas(): Iterable<ThemeColorMeta> {
    return Array.from(
        document.querySelectorAll<HTMLMetaElement>(THEME_COLOR_SELECTOR),
    );
}

export function useTheme(dependencies: ThemeDependencies = {}): Theme {
    const choice = ref<ThemeChoice | null>(null);
    const systemDark = ref(false);

    const effective = computed<ThemeChoice>(
        () => choice.value ?? (systemDark.value ? 'dark' : 'light'),
    );
    const isDark = computed(() => effective.value === 'dark');

    function storage(): ThemeStorage | null {
        try {
            return (dependencies.storage ?? browserStorage)();
        } catch {
            return null;
        }
    }

    function readSystem(): boolean {
        try {
            return (
                dependencies.prefersDark ??
                (() =>
                    window.matchMedia('(prefers-color-scheme: dark)').matches)
            )();
        } catch {
            return false;
        }
    }

    function readStored(): ThemeChoice | null {
        const stored = createThemeStorage(storage()).read();

        return isChoice(stored) ? stored : null;
    }

    function apply(value: ThemeChoice): void {
        try {
            (
                dependencies.root ?? (() => document.documentElement)
            )().setAttribute(THEME_ATTRIBUTE, value);
            syncThemeColor(
                (dependencies.metas ?? browserMetas)(),
                value,
                value,
            );
        } catch {
            return;
        }
    }

    function restore(): void {
        systemDark.value = readSystem();
        choice.value = readStored();

        if (choice.value !== null) {
            apply(choice.value);
        }
    }

    function toggle(): void {
        const next: ThemeChoice = effective.value === 'dark' ? 'light' : 'dark';

        choice.value = next;
        apply(next);
        createThemeStorage(storage()).write(next);
    }

    return { choice, effective, isDark, restore, toggle };
}
