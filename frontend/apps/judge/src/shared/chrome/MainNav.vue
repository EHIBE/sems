<script setup lang="ts">
import { BottomNavItem } from '@sems/ui';
import { Inbox, ListChecks, User } from 'lucide-vue-next';
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import { useSyncStore } from '../../features/outbox/useSyncStore';

const route = useRoute();
const sync = useSyncStore();

const current = computed(() => route.name);
const badge = computed(() =>
    sync.unsentRows.length > 0 ? sync.unsentRows.length : undefined,
);
const inRounds = computed(
    () =>
        current.value === 'home' ||
        current.value === 'round' ||
        current.value === 'entry' ||
        current.value === 'review',
);
</script>

<template>
    <BottomNavItem
        :as="RouterLink"
        :to="{ name: 'home', query: { list: '1' } }"
        label="Rounds"
        :icon="ListChecks"
        :active="inRounds"
    />
    <BottomNavItem
        :as="RouterLink"
        :to="{ name: 'outbox' }"
        label="Unsent scores"
        :icon="Inbox"
        :badge="badge"
        :active="current === 'outbox'"
    />
    <BottomNavItem
        :as="RouterLink"
        :to="{ name: 'account' }"
        label="Account"
        :icon="User"
        :active="current === 'account'"
    />
</template>
