<script setup lang="ts">
import { CircleAlert } from 'lucide-vue-next';
import type { Component, HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import Button from '../button/Button.vue';

interface Props {
    title: string;
    description?: string;
    actionLabel?: string;
    icon?: Component;
    actionLoading?: boolean;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    description: undefined,
    actionLabel: undefined,
    icon: () => CircleAlert,
    actionLoading: false,
    class: undefined,
});

const emit = defineEmits<{ action: [] }>();
</script>

<template>
    <div
        role="alert"
        :class="
            cn(
                'border-lane flex flex-col items-center gap-3 border-y px-6 py-10 text-center [[data-page-header]+&]:border-t-0',
                props.class,
            )
        "
    >
        <component
            :is="icon"
            aria-hidden="true"
            class="text-danger-ink size-12"
        />
        <h2 class="text-fg text-2xl font-extrabold tracking-tight break-words">
            {{ title }}
        </h2>
        <p
            v-if="description !== undefined"
            class="text-fg-muted max-w-sm text-lg"
        >
            {{ description }}
        </p>
        <slot />
        <Button
            v-if="actionLabel !== undefined"
            size="lg"
            class="mt-2 w-full max-w-xs"
            :loading="actionLoading"
            @click="emit('action')"
        >
            {{ actionLabel }}
        </Button>
    </div>
</template>
