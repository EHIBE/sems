<script setup lang="ts">
import { WifiOff } from 'lucide-vue-next';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import Wordmark from '../brand/Wordmark.vue';
import Button from '../button/Button.vue';

interface Props {
    title?: string;
    description?: string;
    actionLabel?: string;
    appLabel?: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    title: 'You are offline',
    description:
        'Your scores are saved on this phone and will be sent when the signal is back.',
    actionLabel: 'Try again',
    appLabel: undefined,
    class: undefined,
});

const emit = defineEmits<{ retry: [] }>();
</script>

<template>
    <main
        :class="
            cn(
                'bg-page text-fg flex min-h-dvh flex-col items-center justify-center gap-4 px-4 py-10 text-center md:px-6',
                props.class,
            )
        "
    >
        <Wordmark :label="appLabel" size="lg" />
        <WifiOff aria-hidden="true" class="text-fg-muted size-14" />
        <h1
            class="text-2xl font-extrabold tracking-tight break-words sm:text-3xl"
        >
            {{ title }}
        </h1>
        <p class="text-fg-muted max-w-sm text-lg">{{ description }}</p>
        <slot />
        <Button size="lg" class="mt-2 w-full max-w-xs" @click="emit('retry')">
            {{ actionLabel }}
        </Button>
    </main>
</template>
