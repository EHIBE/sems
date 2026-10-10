<script setup lang="ts">
import { AppShell, buttonVariants, SyncIndicator } from '@trackbase/ui';
import { ArrowLeft } from 'lucide-vue-next';
import type { RouteLocationRaw } from 'vue-router';
import { RouterLink } from 'vue-router';
import { useStatusStore } from '../../features/events/useStatusStore';
import { useSyncStore } from '../../features/outbox/useSyncStore';
import ConnectionBadge from './ConnectionBadge.vue';
import GlobalBanners from './GlobalBanners.vue';
import MainNav from './MainNav.vue';

withDefaults(
    defineProps<{
        title: string;
        subtitle?: string;
        back?: RouteLocationRaw | null;
        nav?: boolean;
    }>(),
    { subtitle: undefined, back: null, nav: true },
);

const sync = useSyncStore();
const status = useStatusStore();
</script>

<template>
    <AppShell :title="title" :subtitle="subtitle" nav-label="Main">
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
        <template #actions>
            <ConnectionBadge :state="status.link" />
            <SyncIndicator
                :state="sync.syncState"
                :pending="sync.unsentRows.length"
            />
        </template>
        <template #banners>
            <GlobalBanners />
        </template>
        <template v-if="nav" #nav>
            <MainNav />
        </template>
        <slot />
    </AppShell>
</template>
