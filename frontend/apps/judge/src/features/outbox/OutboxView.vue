<script setup lang="ts">
import { Alert, Button, ConfirmDialog, LaneList, useToasts } from '@sems/ui';
import { CircleCheck } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { formatBytes, formatWhen } from '../../shared/format';
import { describeFailure } from '../../shared/problems';
import { useServices } from '../../shared/services';
import { useNow } from '../../shared/useNow';
import QueueRow from './QueueRow.vue';
import { useSyncStore } from './useSyncStore';

const services = useServices();
const sync = useSyncStore();
const toasts = useToasts();
const now = useNow(services.env.clock);

const syncing = ref(false);
const discarding = ref<string | null>(null);
const confirmOpen = computed({
    get: () => discarding.value !== null,
    set: (open: boolean) => {
        if (!open) {
            discarding.value = null;
        }
    },
});

const unsent = computed(() => sync.rows.filter((row) => row.state !== 'sent'));
const sent = computed(() => sync.rows.filter((row) => row.state === 'sent'));
const storage = computed(() => sync.storage);
const discardingLock = computed(
    () =>
        sync.rows.find((row) => row.uuid === discarding.value)?.kind === 'lock',
);

async function syncNow(): Promise<void> {
    syncing.value = true;

    try {
        const summary = await sync.syncNow();

        if (summary === null) {
            return;
        }

        if (summary.status === 'offline') {
            toasts.push({
                tone: 'warning',
                title: 'You are offline',
                description: 'Everything stays saved and is sent later.',
            });
        } else if (summary.status === 'paused') {
            toasts.push({
                tone: 'warning',
                title: 'Sending is paused',
                description: 'Sign in again to continue.',
            });
        }
    } finally {
        syncing.value = false;
    }
}

function askDiscard(uuid: string): void {
    discarding.value = uuid;
}

async function confirmDiscard(): Promise<void> {
    const uuid = discarding.value;
    const runtime = sync.runtime;

    discarding.value = null;

    if (uuid === null || runtime === null) {
        return;
    }

    try {
        await runtime.outbox.discard(uuid);
    } catch (error) {
        toasts.push({
            tone: 'danger',
            title: 'Could not discard it',
            description:
                error instanceof Error
                    ? error.message
                    : describeFailure(error).message,
        });
    }
}

async function retry(uuid: string): Promise<void> {
    const runtime = sync.runtime;

    if (runtime === null) {
        return;
    }

    try {
        await runtime.outbox.requeue(uuid);
    } catch (error) {
        toasts.push({
            tone: 'danger',
            title: 'Could not try again',
            description: error instanceof Error ? error.message : 'Try again.',
        });
    }
}

onMounted(() => {
    void sync.refreshStorage();
});
</script>

<template>
    <AppFrame title="Unsent scores" subtitle="Scores saved on this device">
        <div class="grid gap-5">
            <div
                class="border-lane flex flex-wrap items-center justify-between gap-3 border-b pb-4"
            >
                <p class="text-fg text-base" data-testid="last-sync">
                    <template v-if="sync.lastSyncedAt !== null">
                        Last sent
                        {{ formatWhen(new Date(sync.lastSyncedAt)) }}
                    </template>
                    <template v-else>Nothing has been sent yet.</template>
                </p>
                <Button
                    size="lg"
                    :variant="unsent.length > 0 ? 'primary' : 'outline'"
                    :loading="syncing"
                    loading-label="Sending"
                    :disabled="!sync.online || sync.syncState === 'paused'"
                    @click="syncNow"
                >
                    Send now
                </Button>
            </div>

            <Alert v-if="sync.syncState === 'paused'" tone="warning">
                Sending is paused because you are signed out. Sign in again to
                continue.
            </Alert>

            <Alert v-if="sync.failure !== null" tone="danger">
                {{ sync.failure }}
            </Alert>

            <Alert
                v-for="warning in sync.warnings"
                :key="warning.kind"
                tone="warning"
                :data-warning="warning.kind"
            >
                <template v-if="warning.kind === 'queue-size'">
                    Unsent scores use
                    {{ formatBytes(warning.queuedBytes) }}. Connect and send
                    them soon so this device does not run out of room.
                </template>
                <template v-else>
                    Nothing has been sent for a long time and scores are still
                    waiting here. Open the app with a connection.
                </template>
            </Alert>

            <p
                v-if="storage !== null && storage.persisted === false"
                class="text-fg-muted text-base"
            >
                This browser may clear saved scores if the device runs low on
                space. Add the app to your home screen to keep them safer.
            </p>

            <section aria-labelledby="unsent-heading" class="grid gap-3">
                <h2
                    id="unsent-heading"
                    class="text-xl font-extrabold tracking-tight"
                >
                    Waiting to be sent
                </h2>
                <LaneList v-if="unsent.length > 0" label="Waiting to be sent">
                    <QueueRow
                        v-for="row in unsent"
                        :key="row.uuid"
                        :row="row"
                        :now="now.getTime()"
                        @discard="askDiscard"
                        @retry="retry"
                    />
                </LaneList>
                <p
                    v-else
                    class="border-lane flex items-center gap-2 border-y py-4 text-base"
                    data-testid="queue-empty"
                >
                    <CircleCheck
                        aria-hidden="true"
                        class="text-success-ink size-5 shrink-0"
                    />
                    Nothing is waiting. Everything you scored has been sent.
                </p>
            </section>

            <section
                v-if="sent.length > 0"
                aria-labelledby="sent-heading"
                class="grid gap-3"
            >
                <h2
                    id="sent-heading"
                    class="text-xl font-extrabold tracking-tight"
                >
                    Sent recently
                </h2>
                <LaneList label="Sent recently">
                    <QueueRow
                        v-for="row in sent"
                        :key="row.uuid"
                        :row="row"
                        :now="now.getTime()"
                        @discard="askDiscard"
                        @retry="retry"
                    />
                </LaneList>
            </section>
        </div>

        <ConfirmDialog
            v-model:open="confirmOpen"
            :title="
                discardingLock ? 'Discard this lock?' : 'Discard these scores?'
            "
            description="They will not be sent. This cannot be undone."
            :consequences="['Remove them from this device.', 'Not send them.']"
            confirm-label="Discard"
            cancel-label="Keep it"
            destructive
            @confirm="confirmDiscard"
        />
    </AppFrame>
</template>
