<script setup lang="ts">
import { BottomNavItem } from '@trackbase/ui';
import { History, House, Inbox, User } from 'lucide-vue-next';
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { useSyncStore } from '../../features/outbox/useSyncStore';

const route = useRoute();
const sync = useSyncStore();

const current = computed(() => route.name);
const badge = computed(() =>
    sync.unsentRows.length > 0 ? sync.unsentRows.length : undefined,
);
</script>

<template>
    <BottomNavItem
        :as="RouterLink"
        :to="{ name: 'home' }"
        label="Events"
        :icon="House"
        :active="current === 'home' || current === 'event'"
    />
    <BottomNavItem
        :as="RouterLink"
        :to="{ name: 'outbox' }"
        label="Queue"
        :icon="Inbox"
        :badge="badge"
        :active="current === 'outbox'"
    />
    <BottomNavItem
        :as="RouterLink"
        :to="{ name: 'history' }"
        label="History"
        :icon="History"
        :active="current === 'history'"
    />
    <BottomNavItem
        :as="RouterLink"
        :to="{ name: 'account' }"
        label="Account"
        :icon="User"
        :active="current === 'account'"
    />
</template>
