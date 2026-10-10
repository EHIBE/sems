<script setup lang="ts">
import { AppShell } from '@trackbase/ui';
import GlobalBanners from './GlobalBanners.vue';

defineProps<{ title: string; subtitle?: string }>();
</script>

<template>
    <AppShell :title="title" :subtitle="subtitle" brand app-label="Judge">
        <template #banners>
            <GlobalBanners />
        </template>
        <slot />
    </AppShell>
</template>
