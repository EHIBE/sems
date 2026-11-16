<script setup lang="ts">
import { tabulator } from '../../shared/branding';
import {
    Alert,
    Button,
    EmptyState,
    ErrorState,
    LaneList,
    LaneRow,
    ResultPath,
    SkeletonRows,
    StatusBadge,
} from '@sems/ui';
import { History, WifiOff } from 'lucide-vue-next';
import { computed, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { formatWhen } from '../../shared/format';
import { useSyncStore } from '../outbox/useSyncStore';
import { resultPathFor } from '../results/resultPath';
import { useHistoryStore } from './useHistoryStore';

const history = useHistoryStore();
const sync = useSyncStore();
const rows = computed(() =>
    history.rows.map((row) => ({ row, path: resultPathFor(row.status) })),
);

function reload(): void {
    void history.load();
}

function more(): void {
    void history.loadMore();
}

onMounted(reload);
</script>

<template>
    <AppFrame title="History" subtitle="Results you sent">
        <div class="grid gap-4">
            <Alert
                v-if="history.source === 'cache'"
                tone="info"
                data-testid="history-cache"
            >
                Showing the copy saved on this device. It updates when you are
                online.
            </Alert>

            <SkeletonRows
                v-if="history.status === 'loading' || history.status === 'idle'"
                :rows="4"
                label="Loading your results"
            />

            <ErrorState
                v-else-if="history.status === 'error'"
                data-testid="history-error"
                :title="
                    sync.online
                        ? 'Could not load your results'
                        : 'You are offline'
                "
                :description="history.message ?? undefined"
                :icon="sync.online ? undefined : WifiOff"
                action-label="Try again"
                @action="reload"
            />

            <LaneList
                v-else-if="history.rows.length > 0"
                label="Finished results"
            >
                <LaneRow
                    v-for="{ row, path } in rows"
                    :key="row.id"
                    :data-version="row.id"
                    align="start"
                >
                    <span class="grid gap-2 py-1">
                        <span
                            class="flex flex-wrap items-start justify-between gap-2"
                        >
                            <span class="grid min-w-0 gap-1">
                                <h3
                                    class="text-lg leading-tight font-extrabold"
                                >
                                    <RouterLink
                                        :to="{
                                            name: 'event',
                                            params: { eventId: row.eventId },
                                        }"
                                        class="underline-offset-4 hover:underline"
                                    >
                                        {{ row.title }}
                                    </RouterLink>
                                </h3>
                                <p class="text-fg-muted text-base">
                                    {{
                                        `${row.scope}, version ${row.versionNumber}`
                                    }}
                                </p>
                            </span>
                            <StatusBadge :status="row.status" />
                        </span>
                        <ResultPath
                            v-if="path !== null"
                            :complete="path.complete"
                            :active="path.active"
                            :label="`Result path for ${row.title}`"
                        />
                        <p
                            v-if="row.summary !== ''"
                            class="text-base font-semibold"
                        >
                            {{ row.summary }}
                        </p>
                        <blockquote
                            v-if="row.reason !== null"
                            class="border-danger/50 bg-danger-bg text-fg rounded-control border p-3 text-base break-words"
                            data-testid="reason"
                        >
                            <span class="text-danger-ink font-bold"
                                >{{ tabulator() }}'s reason:</span
                            >
                            {{ row.reason }}
                        </blockquote>
                        <p
                            v-if="row.photosPending"
                            class="text-fg-muted text-base"
                        >
                            Some photos have not reached {{ tabulator() }} yet.
                        </p>
                        <p class="text-fg-muted text-base">
                            Sent {{ formatWhen(row.submittedAt) }}
                        </p>
                    </span>
                </LaneRow>
            </LaneList>

            <EmptyState
                v-else
                title="No results yet"
                :description="`Results you send show up here, with ${tabulator()}'s decision.`"
                :icon="History"
            >
                <template #instruction>
                    Open an event and tap Enter result.
                </template>
            </EmptyState>

            <Button
                v-if="history.nextCursor !== null"
                variant="secondary"
                block
                :loading="history.loadingMore"
                loading-label="Loading more"
                @click="more"
            >
                Show older results
            </Button>
            <Alert
                v-if="history.status === 'ready' && history.message !== null"
                tone="danger"
            >
                {{ history.message }}
            </Alert>
        </div>
    </AppFrame>
</template>
