<script setup lang="ts">
import type { VolunteerBucket } from '@trackbase/api-client';
import {
    Alert,
    Button,
    EmptyState,
    IconButton,
    Skeleton,
    Tabs,
    TabsContent,
    TabsList,
    TabsTrigger,
} from '@trackbase/ui';
import { RefreshCw } from 'lucide-vue-next';
import { onMounted, watch } from 'vue';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { formatWhen } from '../../shared/format';
import { useSyncStore } from '../outbox/useSyncStore';
import EventCard from './EventCard.vue';
import { BUCKETS, useHomeStore } from './useHomeStore';

const home = useHomeStore();
const sync = useSyncStore();

const LABELS: Record<VolunteerBucket, string> = {
    today: 'Today',
    upcoming: 'Upcoming',
    finished: 'Finished',
};

const EMPTY: Record<VolunteerBucket, { title: string; text: string }> = {
    today: {
        title: 'No events today',
        text: 'Events assigned to you for today show up here.',
    },
    upcoming: {
        title: 'Nothing coming up',
        text: 'Your later events show up here once they are scheduled.',
    },
    finished: {
        title: 'Nothing finished yet',
        text: 'Events that are over show up here.',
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
                        <Alert
                            v-if="home.buckets[bucket].status === 'error'"
                            tone="danger"
                            data-testid="list-error"
                        >
                            {{ home.buckets[bucket].message }}
                            <template #action>
                                <Button
                                    variant="secondary"
                                    @click="home.load(bucket)"
                                >
                                    Try again
                                </Button>
                            </template>
                        </Alert>

                        <div
                            v-if="
                                home.buckets[bucket].status === 'loading' ||
                                home.buckets[bucket].status === 'idle'
                            "
                            aria-busy="true"
                            class="grid gap-3"
                        >
                            <Skeleton :lines="3" class="h-20" />
                        </div>

                        <ul
                            v-else-if="home.buckets[bucket].items.length > 0"
                            class="grid gap-3"
                            :aria-label="`${LABELS[bucket]} events`"
                        >
                            <EventCard
                                v-for="item in home.buckets[bucket].items"
                                :key="item.id"
                                :item="item"
                                :schedule-changed="
                                    home.changed.includes(item.id)
                                "
                            />
                        </ul>

                        <EmptyState
                            v-else-if="home.buckets[bucket].status === 'ready'"
                            :title="EMPTY[bucket].title"
                            :description="EMPTY[bucket].text"
                        />
                    </div>
                </TabsContent>
            </Tabs>
        </div>
    </AppFrame>
</template>
