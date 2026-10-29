<script setup lang="ts">
import { AppShell, buttonVariants, cn, PageHeader } from '@sems/ui';
import { ArrowLeft } from 'lucide-vue-next';
import type { RouteLocationRaw } from 'vue-router';
import { RouterLink } from 'vue-router';
import GlobalBanners from './GlobalBanners.vue';
import MainNav from './MainNav.vue';
import SyncStatus from './SyncStatus.vue';

withDefaults(
    defineProps<{
        title: string;
        subtitle?: string;
        back?: RouteLocationRaw | null;
        backLabel?: string;
        nav?: boolean;
    }>(),
    { subtitle: undefined, back: null, backLabel: 'Back', nav: true },
);
</script>

<template>
    <AppShell
        :title="title"
        :subtitle="subtitle"
        :brand="back === null"
        app-label="Judge"
        nav-label="Main"
        :class="
            back === null
                ? '[&_header_h1]:sr-only [&_header_h1~p]:sr-only'
                : undefined
        "
    >
        <template v-if="back !== null" #leading>
            <RouterLink
                :to="back"
                :title="backLabel"
                :class="
                    cn(
                        buttonVariants({ variant: 'ghost', size: 'icon' }),
                        'text-infield-ink hover:bg-infield-deep -ml-2',
                    )
                "
                data-testid="back"
            >
                <ArrowLeft aria-hidden="true" class="size-6" />
                <span class="sr-only">{{ backLabel }}</span>
            </RouterLink>
        </template>
        <template #actions>
            <SyncStatus />
        </template>
        <template #banners>
            <GlobalBanners />
        </template>
        <template v-if="nav" #nav>
            <MainNav />
        </template>
        <PageHeader
            v-if="back === null"
            :title="title"
            :subtitle="subtitle"
            aria-hidden="true"
            class="mb-4"
        />
        <slot />
    </AppShell>
</template>
