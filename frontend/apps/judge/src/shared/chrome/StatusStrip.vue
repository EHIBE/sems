<script setup lang="ts">
import { SyncPill } from '@trackbase/ui';
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { useSyncStore } from '../../features/outbox/useSyncStore';
import { useRoundsStore } from '../../features/rounds/useRoundsStore';
import { syncStatusOf } from '../syncStatus';
import ConnectionBadge from './ConnectionBadge.vue';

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
</script>

<template>
    <div class="border-lane bg-surface border-b">
        <div
            class="mx-auto flex min-h-12 w-full max-w-3xl items-center justify-between gap-3 px-4"
        >
            <RouterLink
                :to="{ name: 'outbox' }"
                class="min-h-tap rounded-control inline-flex items-center"
                data-testid="sync-status"
            >
                <SyncPill
                    :state="status.state"
                    :count="status.count"
                    :label="status.label"
                />
                <span class="sr-only">. Open the queue.</span>
            </RouterLink>
            <ConnectionBadge :state="rounds.link" />
        </div>
    </div>
</template>
