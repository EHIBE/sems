<script setup lang="ts">
import { AppShell, buttonVariants } from '@trackbase/ui';
import { ArrowLeft } from 'lucide-vue-next';
import type { RouteLocationRaw } from 'vue-router';
import { RouterLink } from 'vue-router';
import GlobalBanners from './GlobalBanners.vue';
import MainNav from './MainNav.vue';
import StatusStrip from './StatusStrip.vue';

withDefaults(
    defineProps<{
        title: string;
        subtitle?: string;
        back?: RouteLocationRaw | null;
        nav?: boolean;
    }>(),
    { subtitle: undefined, back: null, nav: true },
);
</script>

<template>
    <AppShell
        :title="title"
        :subtitle="subtitle"
        nav-label="Main"
        :brand="back === null"
        app-label="Judge"
    >
        <template v-if="back !== null" #leading>
            <RouterLink
                :to="back"
                :class="buttonVariants({ variant: 'ghost', size: 'icon' })"
                data-testid="back"
            >
                <ArrowLeft aria-hidden="true" class="size-6" />
                <span class="sr-only">Back</span>
            </RouterLink>
        </template>
        <template #banners>
            <StatusStrip />
            <GlobalBanners />
        </template>
        <template v-if="nav" #nav>
            <MainNav />
        </template>
        <slot />
    </AppShell>
</template>
