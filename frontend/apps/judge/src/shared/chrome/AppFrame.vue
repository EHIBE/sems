<script setup lang="ts">
import { AppShell, buttonVariants, PageHeader } from '@trackbase/ui';
import { ArrowLeft } from 'lucide-vue-next';
import type { RouteLocationRaw } from 'vue-router';
import { RouterLink } from 'vue-router';
import { useRoundsStore } from '../../features/rounds/useRoundsStore';
import ConnectionBadge from './ConnectionBadge.vue';
import GlobalBanners from './GlobalBanners.vue';
import MainNav from './MainNav.vue';
import SyncStatus from './SyncStatus.vue';

withDefaults(
    defineProps<{
        title: string;
        subtitle?: string;
        back?: RouteLocationRaw | null;
        nav?: boolean;
    }>(),
    { subtitle: undefined, back: null, nav: true },
);

const rounds = useRoundsStore();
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
                :class="
                    buttonVariants({
                        variant: 'ghost',
                        size: 'icon',
                        class: '-ml-2',
                    })
                "
                data-testid="back"
            >
                <ArrowLeft aria-hidden="true" class="size-6" />
                <span class="sr-only">Back</span>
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
        >
            <template #actions>
                <ConnectionBadge :state="rounds.link" />
            </template>
        </PageHeader>
        <slot />
    </AppShell>
</template>
