<script setup lang="ts">
import { Monitor, Moon, Sun } from 'lucide-vue-next';
import { RadioGroupItem, RadioGroupRoot } from 'reka-ui';
import { computed } from 'vue';
import type { Component, HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import {
    parseThemePreference,
    themePreferences,
    useTheme,
} from '../../theme/theme';
import type { ThemePreference } from '../../theme/theme';

interface Props {
    label?: string;
    labels?: Partial<Record<ThemePreference, string>>;
    compact?: boolean;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    label: 'Theme',
    labels: undefined,
    compact: false,
    class: undefined,
});

const theme = useTheme();

const icons: Record<ThemePreference, Component> = {
    system: Monitor,
    light: Sun,
    dark: Moon,
};
const defaultLabels: Record<ThemePreference, string> = {
    system: 'System',
    light: 'Light',
    dark: 'Dark',
};
const options = computed(() =>
    themePreferences.map((value) => ({
        value,
        icon: icons[value],
        text: props.labels?.[value] ?? defaultLabels[value],
    })),
);

function onUpdate(value: unknown): void {
    if (typeof value === 'string') {
        theme.setPreference(parseThemePreference(value));
    }
}
</script>

<template>
    <RadioGroupRoot
        :model-value="theme.preference.value"
        :aria-label="label"
        orientation="horizontal"
        :class="
            cn(
                'rounded-control border-border bg-page inline-flex gap-1 border p-1',
                props.class,
            )
        "
        @update:model-value="onUpdate"
    >
        <RadioGroupItem
            v-for="option in options"
            :key="option.value"
            :value="option.value"
            class="min-h-tap min-w-tap rounded-control text-fg data-[state=checked]:bg-primary data-[state=checked]:text-primary-fg data-[state=unchecked]:hover:bg-sunken inline-flex cursor-pointer items-center justify-center gap-2 px-3 text-base font-medium data-[state=checked]:font-semibold"
        >
            <component :is="option.icon" aria-hidden="true" class="size-5" />
            <span :class="compact ? 'sr-only' : undefined">{{
                option.text
            }}</span>
        </RadioGroupItem>
    </RadioGroupRoot>
</template>
