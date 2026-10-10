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
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    title: 'Install TrackBase on this phone',
    description: 'It opens faster and keeps working without a signal.',
    installLabel: 'Install',
    dismissLabel: 'Not now',
    class: undefined,
});

const emit = defineEmits<{ install: []; dismiss: [] }>();
</script>

<template>
    <section
        v-if="canInstall"
        aria-label="Install"
        :class="
            cn(
                'border-app-accent-edge bg-app-accent-soft text-fg flex flex-col gap-3 border-2 p-4',
                props.class,
            )
        "
    >
        <div class="flex items-start gap-3">
            <Smartphone
                aria-hidden="true"
                class="text-app-accent-text mt-0.5 size-6 shrink-0"
            />
            <div class="grid gap-1">
                <p class="text-lg font-bold">{{ title }}</p>
                <p class="text-base">{{ description }}</p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <Button size="lg" @click="emit('install')">{{
                installLabel
            }}</Button>
            <Button size="lg" variant="ghost" @click="emit('dismiss')">{{
                dismissLabel
            }}</Button>
        </div>
    </section>
</template>
