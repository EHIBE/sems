<script setup lang="ts">
import { SyncPill } from '@trackbase/ui';
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { useSyncStore } from '../../features/outbox/useSyncStore';
import { describeSyncStatus } from './syncStatus';

const sync = useSyncStore();

const view = computed(() =>
    describeSyncStatus({
        syncState: sync.syncState,
        unsent: sync.unsentRows.length,
        needsFix: sync.rows.filter(
            (row) => row.state === 'needs_fix' && row.category !== 'conflict',
        ).length,
        conflicts: sync.rows.filter(
            (row) => row.state === 'needs_fix' && row.category === 'conflict',
        ).length,
        retrying: sync.rows.filter((row) => row.state === 'failed').length,
    }),
);
</script>

<template>
    <RouterLink
        :to="{ name: 'outbox' }"
        class="min-h-tap focus-visible:outline-focus inline-flex items-center"
        :title="view.hint"
        data-testid="sync-status"
        :data-sync="view.state"
    >
        <SyncPill :state="view.state" :label="view.label" />
        <span class="sr-only">. {{ view.hint }}</span>
    </RouterLink>
</template>
