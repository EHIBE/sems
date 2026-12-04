<script setup lang="ts">
import { Banner, Button, buttonVariants, OfflineBanner } from '@sems/ui';
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { useSessionStore } from '../../features/auth/useSessionStore';
import { useEventStore } from '../../features/events/useEventStore';
import { useHomeStore } from '../../features/events/useHomeStore';
import { useSyncStore } from '../../features/outbox/useSyncStore';
import { buildBanners, type BannerSpec } from '../banners';
import { maintenanceBanner } from '../branding';
import { useServices } from '../services';

const services = useServices();
const sync = useSyncStore();
const session = useSessionStore();
const home = useHomeStore();
const events = useEventStore();
const route = useRoute();

const eventRehearsal = computed(() => {
    const id = Number(route.params['eventId']);

    return Number.isSafeInteger(id) && id > 0
        ? events.stateOf(id).event?.rehearsal === true
        : false;
});

const banners = computed<BannerSpec[]>(() =>
    buildBanners({
        maintenance: maintenanceBanner.value,
        online: sync.online,
        updateAvailable: services.updates.available.value,
        rehearsal: home.rehearsal || eventRehearsal.value,
        sessionExpired: session.needsSignIn,
        unsent: sync.unsentRows.length,
        needsFix: sync.needsFixCount,
        warnings: sync.warnings,
    }),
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
        <template v-for="banner in banners" :key="banner.id">
            <OfflineBanner
                v-if="banner.kind === 'offline'"
                :message="banner.message"
                :data-banner="banner.id"
            />
            <Banner
                v-else
                :kind="banner.kind ?? undefined"
                :tone="banner.tone"
                :message="banner.message"
                :data-banner="banner.id"
            >
                <template v-if="banner.action !== null" #action>
                    <RouterLink
                        v-if="banner.action.type === 'sign-in'"
                        :to="{ name: 'login', query: { reauth: '1' } }"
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
        </template>
    </div>
</template>
