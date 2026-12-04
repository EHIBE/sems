<script setup lang="ts">
import { Smartphone } from 'lucide-vue-next';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import Button from '../button/Button.vue';

interface Props {
    canInstall: boolean;
    title?: string;
    description?: string;
    installLabel?: string;
    dismissLabel?: string;
    compact?: boolean;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    title: 'Install SEMS on this phone',
    description: 'It opens faster and keeps working without a signal.',
    installLabel: 'Install',
    dismissLabel: 'Not now',
    compact: false,
    class: undefined,
});

const emit = defineEmits<{ install: []; dismiss: [] }>();
</script>

<template>
    <section
        v-if="canInstall && compact"
        aria-label="Install"
        data-compact="true"
        :class="
            cn(
                'border-lane text-fg flex flex-wrap items-center gap-x-3 gap-y-2 border-y py-3',
                props.class,
            )
        "
    >
        <Smartphone
            aria-hidden="true"
            class="text-app-accent-text size-6 shrink-0"
        />
        <div class="grid min-w-0 flex-[1_1_10rem] break-words">
            <p class="text-base font-bold">{{ title }}</p>
            <p class="text-fg text-base">{{ description }}</p>
        </div>
        <div class="flex shrink-0 items-center gap-1">
            <slot name="guide" />
            <Button variant="ghost" @click="emit('dismiss')">{{
                dismissLabel
            }}</Button>
            <Button variant="outline" @click="emit('install')">{{
                installLabel
            }}</Button>
        </div>
    </section>
    <section
        v-else-if="canInstall"
        aria-label="Install"
        :class="
            cn(
                'border-app-accent-edge bg-app-accent-soft text-fg rounded-card flex flex-col gap-3 border p-4',
                props.class,
            )
        "
    >
        <div class="flex items-start gap-3">
            <Smartphone
                aria-hidden="true"
                class="text-app-accent-text mt-0.5 size-6 shrink-0"
            />
            <div class="grid min-w-0 gap-1 break-words">
                <p class="text-lg font-bold">{{ title }}</p>
                <p class="text-base">{{ description }}</p>
            </div>
        </div>
        <div
            class="flex flex-col gap-2 min-[28rem]:flex-row min-[28rem]:flex-wrap"
        >
            <Button size="lg" @click="emit('install')">{{
                installLabel
            }}</Button>
            <slot name="guide" />
            <Button size="lg" variant="ghost" @click="emit('dismiss')">{{
                dismissLabel
            }}</Button>
        </div>
    </section>
</template>
