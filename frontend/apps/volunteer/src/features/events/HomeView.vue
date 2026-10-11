<script setup lang="ts">
import type { VolunteerBucket } from '@trackbase/api-client';
import {
    EmptyState,
    ErrorState,
    IconButton,
    InstallPrompt,
    LaneList,
    SkeletonRows,
    Tabs,
    TabsContent,
    TabsList,
    TabsTrigger,
} from '@trackbase/ui';
import {
    CalendarCheck,
    CalendarDays,
    RefreshCw,
    WifiOff,
} from 'lucide-vue-next';
import { computed, onMounted, shallowRef, watch } from 'vue';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import ConnectionBadge from '../../shared/chrome/ConnectionBadge.vue';
import { formatWhen } from '../../shared/format';
import {
    useInstallPrompt,
    type InstallPrompt as InstallControl,
} from '../../shared/installPrompt';
import { useSyncStore } from '../outbox/useSyncStore';
import EventCard from './EventCard.vue';
import { useStatusStore } from './useStatusStore';
import { BUCKETS, useHomeStore } from './useHomeStore';

const home = useHomeStore();
const sync = useSyncStore();
const statuses = useStatusStore();
const installControl = shallowRef<InstallControl | null>(null);
const canInstall = computed(
    () => installControl.value?.canInstall.value ?? false,
);

const LABELS: Record<VolunteerBucket, string> = {
    today: 'Today',
    upcoming: 'Upcoming',
    finished: 'Finished',
};

const EMPTY: Record<
    VolunteerBucket,
    { title: string; text: string; next: string }
> = {
    today: {
        title: 'No events today',
        text: 'Events assigned to you for today show up here.',
        next: 'Check Upcoming for your next event.',
    },
    upcoming: {
        title: 'Nothing coming up',
        text: 'Your later events show up here once they are scheduled.',
        next: 'Ask JPG if you expected an event here.',
    },
    finished: {
        title: 'Nothing finished yet',
        text: 'Events that are over show up here.',
        next: 'Results you sent are in History.',
    },
};

function select(value: string | undefined): void {
    const bucket = BUCKETS.find((candidate) => candidate === value);

    if (bucket !== undefined) {
        home.active = bucket;
    }
}

function refresh(): void {
    void home.refreshAll();
}

function install(): void {
    void installControl.value?.install();
}

function dismissInstall(): void {
    installControl.value?.dismiss();
}

watch(
    () => home.active,
    (bucket) => {
        if (home.buckets[bucket].status === 'idle') {
            void home.load(bucket);
        }
    },
);

onMounted(() => {
    installControl.value = useInstallPrompt();
    void home.load(home.active);
});
</script>

<template>
    <AppFrame title="My events">
        <div class="grid gap-4">
            <InstallPrompt
                :can-install="canInstall"
                @install="install"
                @dismiss="dismissInstall"
            />

            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="grid min-w-0 gap-1">
                    <ConnectionBadge :state="statuses.link" />
                    <p class="text-fg-muted text-base" data-testid="updated">
                        <template
                            v-if="home.buckets[home.active].storedAt !== null"
                        >
                            {{
                                home.buckets[home.active].source === 'cache'
                                    ? 'Saved copy from'
                                    : 'Updated'
                            }}
                            {{
                                formatWhen(
                                    new Date(
                                        home.buckets[home.active].storedAt ?? 0,
                                    ),
                                )
                            }}
                        </template>
                    </p>
                </div>
                <IconButton
                    :icon="RefreshCw"
                    label="Refresh the lists"
                    variant="secondary"
                    :loading="home.refreshing"
                    :disabled="!sync.online"
                    @click="refresh"
                />
            </div>

            <Tabs :model-value="home.active" @update:model-value="select">
                <TabsList label="Events by day">
                    <TabsTrigger
                        v-for="bucket in BUCKETS"
                        :key="bucket"
                        :value="bucket"
                    >
                        {{ LABELS[bucket] }}
                    </TabsTrigger>
                </TabsList>

                <TabsContent
                    v-for="bucket in BUCKETS"
                    :key="bucket"
                    :value="bucket"
                >
                    <div class="grid gap-3">
                        <ErrorState
                            v-if="home.buckets[bucket].status === 'error'"
                            data-testid="list-error"
                            :title="
                                sync.online
                                    ? 'Could not load your events'
                                    : 'You are offline'
                            "
                            :description="
                                home.buckets[bucket].message ?? undefined
                            "
                            :icon="sync.online ? undefined : WifiOff"
                            action-label="Try again"
                            @action="home.load(bucket)"
                        />

                        <SkeletonRows
                            v-else-if="
                                home.buckets[bucket].status === 'loading' ||
                                home.buckets[bucket].status === 'idle'
                            "
                            :rows="3"
                            label="Loading your events"
                        />

                        <LaneList
                            v-else-if="home.buckets[bucket].items.length > 0"
                            :label="`${LABELS[bucket]} events`"
                        >
                            <EventCard
                                v-for="item in home.buckets[bucket].items"
                                :key="item.id"
                                :item="item"
                                :schedule-changed="
                                    home.changed.includes(item.id)
                                "
                            />
                        </LaneList>

                        <EmptyState
                            v-else-if="home.buckets[bucket].status === 'ready'"
                            :title="EMPTY[bucket].title"
                            :description="EMPTY[bucket].text"
                            :icon="
                                bucket === 'finished'
                                    ? CalendarCheck
                                    : CalendarDays
                            "
                        >
                            <template #instruction>{{
                                EMPTY[bucket].next
                            }}</template>
                        </EmptyState>
                    </div>
                </TabsContent>
            </Tabs>
        </div>
    </AppFrame>
</template>
