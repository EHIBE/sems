<script setup lang="ts">
import {
    CircleAlert,
    CircleCheck,
    Info,
    TriangleAlert,
    X,
} from 'lucide-vue-next';
import type { Component, HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import { toneSoftClasses } from '../../lib/tone';
import { useToasts } from '../../logic/toast';
import type { ToastStore, ToastTone } from '../../logic/toast';
import IconButton from '../button/IconButton.vue';

interface Props {
    store?: ToastStore;
    label?: string;
    dismissLabel?: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    store: undefined,
    label: 'Notifications',
    dismissLabel: 'Dismiss notification',
    class: undefined,
});

const active = props.store ?? useToasts();

const icons: Record<ToastTone, Component> = {
    info: Info,
    success: CircleCheck,
    warning: TriangleAlert,
    danger: CircleAlert,
};
</script>

<template>
    <section
        :aria-label="label"
        :class="
            cn(
                'pointer-events-none fixed inset-x-0 bottom-0 z-60 pt-4 pr-[max(1rem,env(safe-area-inset-right))] pb-[max(1rem,env(safe-area-inset-bottom))] pl-[max(1rem,env(safe-area-inset-left))]',
                props.class,
            )
        "
    >
        <ol
            aria-live="polite"
            aria-relevant="additions text"
            class="mx-auto flex w-full max-w-md min-w-0 flex-col gap-2"
        >
            <li
                v-for="toast in active.toasts.value"
                :key="toast.id"
                :role="toast.tone === 'danger' ? 'alert' : 'status'"
                :data-tone="toast.tone"
                :class="
                    cn(
                        'rounded-card shadow-dialog motion-safe:animate-fade-in pointer-events-auto flex items-start gap-3 border border-current/40 p-3 text-base',
                        toneSoftClasses[toast.tone],
                    )
                "
                @mouseenter="active.pause(toast.id)"
                @mouseleave="active.resume(toast.id)"
                @focusin="active.pause(toast.id)"
                @focusout="active.resume(toast.id)"
            >
                <component
                    :is="icons[toast.tone]"
                    aria-hidden="true"
                    class="mt-2.5 size-6 shrink-0"
                />
                <div class="grid min-w-0 flex-1 gap-0.5 py-2 break-words">
                    <p class="font-semibold">{{ toast.title }}</p>
                    <p v-if="toast.description !== null">
                        {{ toast.description }}
                    </p>
                </div>
                <IconButton
                    :icon="X"
                    :label="dismissLabel"
                    @click="active.dismiss(toast.id)"
                />
            </li>
        </ol>
    </section>
</template>
