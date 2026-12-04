<script setup lang="ts">
import { Banner, Button, buttonVariants } from '@sems/ui';
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { useSessionStore } from '../../features/auth/useSessionStore';
import { useSyncStore } from '../../features/outbox/useSyncStore';
import { buildBanners, type BannerSpec } from '../banners';
import { maintenanceBanner } from '../branding';
import { useServices } from '../services';

const services = useServices();
const sync = useSyncStore();
const session = useSessionStore();
const route = useRoute();

const routesWithoutOutboxBanner = new Set<unknown>(['outbox', 'entry']);

function shown(banner: BannerSpec): boolean {
    if (banner.id === 'session') {
        return route.name !== 'login';
    }

    if (banner.id === 'outbox') {
        return !routesWithoutOutboxBanner.has(route.name);
    }

    return true;
}

const banners = computed<BannerSpec[]>(() =>
    buildBanners({
        maintenance: maintenanceBanner.value,
        online: sync.online,
        updateAvailable: services.updates.available.value,
        sessionExpired: session.needsSignIn,
        unsent: sync.unsentRows.length,
        needsFix: sync.needsFixCount,
        failing: sync.rows.filter((row) => row.state === 'failed').length,
        warnings: sync.warnings,
    }).filter(shown),
);

function runSync(): void {
    void sync.syncNow();
}

function applyUpdate(): void {
    services.updates.apply();
}
</script>

<template>
    <div v-if="banners.length > 0" class="grid">
        <Banner
            v-for="banner in banners"
            :key="banner.id"
            :kind="banner.kind ?? undefined"
            :tone="banner.tone"
            :message="banner.message"
            :data-banner="banner.id"
        >
            <template v-if="banner.action !== null" #action>
                <RouterLink
                    v-if="banner.action.type === 'sign-in'"
                    :to="{
                        name: 'login',
                        query: { reauth: '1', redirect: route.fullPath },
                    }"
                    :class="buttonVariants({ variant: 'primary' })"
                >
                    {{ banner.action.label }}
                </RouterLink>
                <RouterLink
                    v-else-if="banner.action.type === 'queue'"
                    :to="{ name: 'outbox' }"
                    :class="buttonVariants({ variant: 'secondary' })"
                >
                    {{ banner.action.label }}
                </RouterLink>
                <Button
                    v-else-if="banner.action.type === 'sync'"
                    variant="secondary"
                    @click="runSync"
                >
                    {{ banner.action.label }}
                </Button>
                <Button v-else variant="primary" @click="applyUpdate">
                    {{ banner.action.label }}
                </Button>
            </template>
        </Banner>
    </div>
</template>
