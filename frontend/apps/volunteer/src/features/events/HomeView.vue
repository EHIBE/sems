<script setup lang="ts">
import { tabulator } from '../../shared/branding';
import type { VolunteerBucket } from '@sems/api-client';
import {
    EmptyState,
    ErrorState,
    IconButton,
    laneGridClasses,
    LaneList,
    SkeletonRows,
    Tabs,
    TabsContent,
    TabsList,
    TabsTrigger,
} from '@sems/ui';
import {
    CalendarCheck,
    CalendarDays,
    RefreshCw,
    WifiOff,
} from 'lucide-vue-next';
import { computed, onMounted, watch } from 'vue';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import ConnectionBadge from '../../shared/chrome/ConnectionBadge.vue';
import { formatWhen } from '../../shared/format';
import { useSyncStore } from '../outbox/useSyncStore';
import EventCard from './EventCard.vue';
import RoundCard from './RoundCard.vue';
import { useStatusStore } from './useStatusStore';
import { BUCKETS, useHomeStore } from './useHomeStore';

const home = useHomeStore();
const sync = useSyncStore();
const statuses = useStatusStore();

const updatedLine = computed(() => {
    const bucket = home.buckets[home.active];

    if (bucket.storedAt === null) {
        return null;
    }

    const prefix = bucket.source === 'cache' ? 'Saved copy from' : 'Updated';

    return `${prefix} ${formatWhen(new Date(bucket.storedAt))}`;
});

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
        next: `Ask ${tabulator()} if you expected an event here.`,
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

watch(
    () => home.active,
    (bucket) => {
        if (home.buckets[bucket].status === 'idle') {
            void home.load(bucket);
        }
    },
);

onMounted(() => {
    void home.load(home.active);
});
</script>

<template>
    <AppFrame title="My events">
        <div class="grid gap-4">
            <div class="flex items-center justify-between gap-2">
                <p
                    class="text-fg-muted min-w-0 flex-1 text-base"
                    data-testid="updated"
                >
                    <template v-if="updatedLine !== null"
                        >{{ updatedLine }}<span aria-hidden="true"> · </span
                        ><span class="sr-only">. </span></template
                    ><ConnectionBadge :state="statuses.link" />
                </p>
                <IconButton
                    :icon="RefreshCw"
                    label="Refresh the lists"
                    variant="secondary"
                    :loading="home.refreshing"
                    :disabled="!sync.online"
                    class="shrink-0"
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
                            v-else-if="home.cards[bucket].length > 0"
                            :label="`${LABELS[bucket]} events`"
                            :class="laneGridClasses"
                        >
                            <template
                                v-for="card in home.cards[bucket]"
                                :key="card.key"
                            >
                                <EventCard
                                    v-if="card.kind === 'event'"
                                    :item="card.item"
                                    :schedule-changed="
                                        home.changed.includes(card.item.id)
                                    "
                                />
                                <RoundCard
                                    v-else
                                    :item="card.item"
                                    :round="card.round"
                                />
                            </template>
                        </LaneList>

                        <EmptyState
                            v-else-if="home.buckets[bucket].status === 'ready'"
                            class="border-t-0"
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
