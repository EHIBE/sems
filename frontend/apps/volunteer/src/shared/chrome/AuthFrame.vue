<script setup lang="ts">
import { AppShell, PageHeader } from '@sems/ui';
import GlobalBanners from './GlobalBanners.vue';

withDefaults(
    defineProps<{ title: string; subtitle?: string; wide?: boolean }>(),
    { subtitle: undefined, wide: false },
);
</script>

<template>
    <AppShell
        :title="title"
        :subtitle="subtitle"
        brand
        app-label="Volunteer"
        class="[&_header_h1]:sr-only [&_header_h1~p]:sr-only"
    >
        <template #banners>
            <GlobalBanners />
        </template>
        <div
            :class="[
                'lg:border-border-subtle lg:bg-surface-raised lg:rounded-card lg:mx-auto lg:mt-6 lg:border lg:p-8',
                wide ? 'lg:max-w-2xl' : 'lg:max-w-md',
            ]"
            data-testid="auth-card"
        >
            <PageHeader
                :title="title"
                :subtitle="subtitle"
                aria-hidden="true"
                class="mb-5 border-b-0 pb-0"
            />
            <slot />
        </div>
    </AppShell>
</template>
