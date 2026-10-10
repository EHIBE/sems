<script setup lang="ts">
import { useTemplateRef } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import ToastRegion from '../feedback/ToastRegion.vue';

interface Props {
    title: string;
    subtitle?: string;
    skipLabel?: string;
    navLabel?: string;
    toasts?: boolean;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    subtitle: undefined,
    skipLabel: 'Skip to content',
    navLabel: 'Primary',
    toasts: true,
    class: undefined,
});

const main = useTemplateRef<HTMLElement>('main');

function focusMain(): void {
    main.value?.focus();
}
</script>

<template>
    <div :class="cn('bg-page text-fg flex min-h-dvh flex-col', props.class)">
        <a
            href="#main-content"
            class="focus:rounded-control focus:bg-primary focus:text-primary-fg sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-60 focus:px-4 focus:py-3 focus:font-semibold"
            @click.prevent="focusMain"
        >
            {{ skipLabel }}
        </a>
        <div class="sticky top-0 z-30">
            <header
                class="border-border-subtle bg-surface-raised border-b pt-[env(safe-area-inset-top)]"
            >
                <div
                    class="mx-auto flex min-h-14 w-full max-w-3xl items-center gap-2 px-4"
                >
                    <slot name="leading" />
                    <div class="min-w-0 flex-1 py-2">
                        <h1 class="truncate text-lg font-semibold">
                            {{ title }}
                        </h1>
                        <p
                            v-if="subtitle !== undefined"
                            class="text-fg-muted truncate text-sm"
                        >
                            {{ subtitle }}
                        </p>
                    </div>
                    <div v-if="$slots.actions" class="flex items-center gap-2">
                        <slot name="actions" />
                    </div>
                </div>
            </header>
            <slot name="banners" />
        </div>
        <main
            id="main-content"
            ref="main"
            tabindex="-1"
            class="mx-auto w-full max-w-3xl flex-1 px-4 py-4 outline-none"
            :class="$slots.nav ? 'pb-6' : 'pb-10'"
        >
            <slot />
        </main>
        <nav
            v-if="$slots.nav"
            :aria-label="navLabel"
            class="border-border-subtle bg-surface-raised sticky bottom-0 z-30 border-t pb-[env(safe-area-inset-bottom)]"
        >
            <div class="mx-auto flex w-full max-w-3xl">
                <slot name="nav" />
            </div>
        </nav>
        <ToastRegion v-if="toasts" :class="$slots.nav ? 'pb-20' : undefined" />
    </div>
</template>
