<script setup lang="ts">
import { useTemplateRef } from 'vue';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import Wordmark from '../brand/Wordmark.vue';
import ToastRegion from '../feedback/ToastRegion.vue';

interface Props {
    title: string;
    subtitle?: string;
    skipLabel?: string;
    navLabel?: string;
    toasts?: boolean;
    brand?: boolean;
    appLabel?: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    subtitle: undefined,
    skipLabel: 'Skip to content',
    navLabel: 'Primary',
    toasts: true,
    brand: false,
    appLabel: undefined,
    class: undefined,
});

const main = useTemplateRef<HTMLElement>('main');

function focusMain(): void {
    main.value?.focus();
}
</script>

<template>
    <div
        :class="
            cn(
                'bg-page text-fg flex min-h-dvh flex-col pr-[env(safe-area-inset-right)] pl-[env(safe-area-inset-left)]',
                $slots.nav &&
                    'md:grid md:grid-cols-[minmax(0,1fr)_15rem_minmax(0,57rem)_minmax(0,1fr)] md:grid-rows-[auto_1fr] lg:grid-cols-[0_15rem_minmax(0,1fr)_0]',
                props.class,
            )
        "
    >
        <a
            href="#main-content"
            class="focus:rounded-control focus:bg-primary focus:text-primary-fg sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-60 focus:px-4 focus:py-3 focus:font-semibold"
            @click.prevent="focusMain"
        >
            {{ skipLabel }}
        </a>
        <div class="sticky top-0 z-30 md:col-span-full">
            <header
                class="bg-infield text-infield-ink border-infield-deep [&_:focus-visible]:outline-infield-ink border-b pt-[env(safe-area-inset-top)]"
            >
                <div
                    class="mx-auto flex min-h-14 w-full max-w-3xl items-center gap-2 px-4 md:px-6 lg:px-10"
                    :class="$slots.nav ? 'lg:max-w-none' : 'lg:max-w-6xl'"
                >
                    <slot name="leading" />
                    <slot v-if="brand || $slots.brand" name="brand">
                        <span
                            class="inline-flex shrink-0 items-center gap-2.5"
                            data-testid="app-brand"
                        >
                            <Wordmark size="md" class="text-infield-ink" />
                            <span
                                v-if="appLabel !== undefined"
                                :class="[
                                    'border-infield-muted/60 text-infield-muted border-l pl-2.5 text-sm leading-none font-semibold',
                                    $slots.actions && 'max-[25rem]:sr-only',
                                ]"
                                >{{ appLabel }}</span
                            >
                        </span>
                    </slot>
                    <div class="min-w-0 flex-1 py-1.5">
                        <h1
                            class="line-clamp-2 text-lg leading-tight font-extrabold tracking-tight break-words"
                        >
                            {{ title }}
                        </h1>
                        <p
                            v-if="subtitle !== undefined"
                            class="text-infield-muted truncate text-sm [@media(max-height:30rem)]:sr-only"
                        >
                            {{ subtitle }}
                        </p>
                    </div>
                    <div
                        v-if="$slots.actions"
                        class="flex max-w-[65%] min-w-0 shrink items-center justify-end gap-2"
                    >
                        <slot name="actions" />
                    </div>
                </div>
                <div
                    aria-hidden="true"
                    class="border-infield-line/25 h-1 w-full border-y"
                ></div>
            </header>
            <slot name="banners" />
        </div>
        <main
            id="main-content"
            ref="main"
            tabindex="-1"
            class="mx-auto w-full max-w-3xl min-w-0 flex-1 px-4 py-4 outline-none md:px-6 md:py-6"
            :class="
                $slots.nav
                    ? 'pb-6 md:col-start-3 md:row-start-2 md:max-w-none lg:px-10 lg:py-8'
                    : 'pb-10 lg:max-w-6xl lg:px-10 lg:py-8'
            "
        >
            <slot />
        </main>
        <nav
            v-if="$slots.nav"
            :aria-label="navLabel"
            class="border-border-subtle bg-surface-raised sticky bottom-0 z-30 border-t pb-[env(safe-area-inset-bottom)] md:static md:z-auto md:col-start-2 md:row-start-2 md:border-t-0 md:border-r md:pb-0"
        >
            <div
                class="mx-auto flex w-full max-w-3xl min-w-0 md:sticky md:top-20 md:mx-0 md:max-w-none md:flex-col md:gap-1 md:p-3"
            >
                <slot name="nav" />
            </div>
        </nav>
        <ToastRegion
            v-if="toasts"
            :class="
                $slots.nav
                    ? 'pb-20 supports-[padding:max(0px)]:pb-[calc(5rem+env(safe-area-inset-bottom))] md:pb-4 md:supports-[padding:max(0px)]:pb-4'
                    : undefined
            "
        />
    </div>
</template>
