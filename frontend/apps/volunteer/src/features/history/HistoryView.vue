<script setup lang="ts">
import {
    Alert,
    Button,
    Card,
    EmptyState,
    Skeleton,
    StatusBadge,
} from '@trackbase/ui';
import { onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { formatWhen } from '../../shared/format';
import { useHistoryStore } from './useHistoryStore';

const history = useHistoryStore();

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

            <div
                v-if="history.status === 'loading' || history.status === 'idle'"
                aria-busy="true"
            >
                <Skeleton :lines="4" class="h-6" />
            </div>

            <Alert
                v-else-if="history.status === 'error'"
                tone="danger"
                data-testid="history-error"
            >
                {{ history.message }}
                <template #action>
                    <Button variant="secondary" @click="reload"
                        >Try again</Button
                    >
                </template>
            </Alert>

            <ul
                v-else-if="history.rows.length > 0"
                class="grid gap-3"
                aria-label="Finished results"
            >
                <Card
                    v-for="row in history.rows"
                    :key="row.id"
                    as="li"
                    class="list-none"
                    :data-version="row.id"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-2"
                    >
                        <div class="grid min-w-0 gap-1">
                            <h3 class="text-lg font-semibold">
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
                                {{ row.scope }}, version {{ row.versionNumber }}
                            </p>
                        </div>
                        <StatusBadge :status="row.status" />
                    </div>
                    <p v-if="row.summary !== ''" class="text-base">
                        {{ row.summary }}
                    </p>
                    <p v-if="row.reason !== null" class="text-base">
                        <span class="font-semibold">COA's reason:</span>
                        {{ row.reason }}
                    </p>
                    <p v-if="row.photosPending" class="text-fg-muted text-sm">
                        Some photos have not reached COA yet.
                    </p>
                    <p class="text-fg-muted text-sm">
                        Sent {{ formatWhen(row.submittedAt) }}
                    </p>
                </Card>
            </ul>

            <EmptyState
                v-else
                title="No results yet"
                description="Results you send show up here, with COA's decision."
            />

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
