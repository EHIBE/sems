<script setup lang="ts">
import { AppShell, PageHeader } from '@sems/ui';
import GlobalBanners from './GlobalBanners.vue';

defineProps<{ title: string; subtitle?: string }>();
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
        <PageHeader
            :title="title"
            :subtitle="subtitle"
            aria-hidden="true"
            class="mb-5 border-b-0 pb-0"
        />
        <slot />
    </AppShell>
</template>
