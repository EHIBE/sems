<script setup lang="ts">
import { SyncPill } from '@sems/ui';
import { RotateCw } from 'lucide-vue-next';
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { useSyncStore } from '../../features/outbox/useSyncStore';
import { useRoundsStore } from '../../features/rounds/useRoundsStore';
import { syncStatusOf } from '../syncStatus';

const sync = useSyncStore();
const rounds = useRoundsStore();

const status = computed(() =>
    syncStatusOf({
        syncState: sync.syncState,
        unsent: sync.unsentRows.length,
        needsFix: sync.needsFixCount,
        failed: sync.rows.filter((row) => row.state === 'failed').length,
    }),
);

const short = computed(() => {
    const { state, count } = status.value;

    switch (state) {
        case 'conflict':
            return `${count} to fix`;
        case 'failed':
            return sync.syncState === 'paused' ? 'Signed out' : 'Will retry';
        case 'sending':
            return 'Sending';
        case 'queued':
            return sync.syncState === 'offline'
                ? `${count} saved`
                : `${count} waiting`;
        default:
            return 'All sent';
    }
});

const retrying = computed(
    () => status.value.state === 'failed' && sync.syncState !== 'paused',
);

const linkNote = computed(() =>
    rounds.link === 'connected'
        ? 'Live updates are on.'
        : 'Live updates are off. Checking often instead.',
);
</script>

<template>
    <RouterLink
        :to="{ name: 'outbox' }"
        class="min-h-tap focus-visible:outline-focus inline-flex items-center"
        :title="status.label"
        data-testid="sync-status"
        :data-link="rounds.link"
        :data-sync="status.state"
    >
        <SyncPill
            :state="status.state"
            :label="short"
            :icon="retrying ? RotateCw : undefined"
            :class="retrying ? 'bg-warning-bg text-warning-ink' : undefined"
            :data-tone="retrying ? 'warning' : undefined"
        />
        <span class="sr-only"
            >. {{ status.label }}. {{ linkNote }} Open unsent scores.</span
        >
    </RouterLink>
</template>
