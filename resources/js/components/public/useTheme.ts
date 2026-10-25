import { computed, ref, type ComputedRef, type Ref } from 'vue';

export type ThemeChoice = 'light' | 'dark';

export const THEME_STORAGE_KEY = 'sems.public.theme';

export interface ThemeStorage {
    getItem(key: string): string | null;
    setItem(key: string, value: string): void;
}

export interface ThemeRoot {
    setAttribute(name: string, value: string): void;
}

export interface ThemeDependencies {
    storage?: () => ThemeStorage;
    root?: () => ThemeRoot;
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

export function useTheme(dependencies: ThemeDependencies = {}): Theme {
    const choice = ref<ThemeChoice | null>(null);
    const systemDark = ref(false);

    const effective = computed<ThemeChoice>(
        () => choice.value ?? (systemDark.value ? 'dark' : 'light'),
    );
    const isDark = computed(() => effective.value === 'dark');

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
        try {
            const stored = (
                dependencies.storage ?? (() => window.localStorage)
            )().getItem(THEME_STORAGE_KEY);

            return isChoice(stored) ? stored : null;
        } catch {
            return null;
        }
    }

    function writeStored(value: ThemeChoice): void {
        try {
            (dependencies.storage ?? (() => window.localStorage))().setItem(
                THEME_STORAGE_KEY,
                value,
            );
        } catch {
            return;
        }
    }

    function apply(value: ThemeChoice): void {
        try {
            (
                dependencies.root ?? (() => document.documentElement)
            )().setAttribute('data-theme', value);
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
        writeStored(next);
    }

    return { choice, effective, isDark, restore, toggle };
}
