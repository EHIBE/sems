<script setup lang="ts">
import {
    Alert,
    Button,
    buttonVariants,
    Card,
    DepartmentChip,
    Skeleton,
} from '@trackbase/ui';
import { CalendarClock, FlaskConical } from 'lucide-vue-next';
import { computed, onMounted, watch } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import {
    formatPoints,
    formatSessionRange,
    formatWhen,
    ordinal,
} from '../../shared/format';
import { useServices } from '../../shared/services';
import { useNow } from '../../shared/useNow';
import { useSyncStore } from '../outbox/useSyncStore';
import { scopesForEvent } from './scopes';
import ScopeCard from './ScopeCard.vue';
import { useEventStore } from './useEventStore';
import { useHomeStore } from './useHomeStore';
import { useStatusStore } from './useStatusStore';

const props = defineProps<{ eventId: number }>();

const services = useServices();
const route = useRoute();
const events = useEventStore();
const home = useHomeStore();
const statuses = useStatusStore();
const sync = useSyncStore();
const now = useNow(services.env.clock);

const state = computed(() => events.stateOf(props.eventId));
const event = computed(() => state.value.event);
const scheduleChanged = computed(() => home.changed.includes(props.eventId));
const scopes = computed(() =>
    event.value === null
        ? []
        : scopesForEvent({
              event: event.value,
              locked: state.value.assignment?.locked ?? false,
              versions: statuses.versions,
              versionsLoaded: statuses.versionsLoaded,
              outbox: sync.items,
              now: now.value,
          }),
);
const ranks = computed(() =>
    [...(event.value?.points_table ?? [])].sort(
        (left, right) => left.rank - right.rank,
    ),
);

function load(): void {
    void events.load(props.eventId);
    void statuses.loadVersions();
}

onMounted(() => {
    load();
    void home.acknowledge(props.eventId);
});

watch(
    () => route.params['eventId'],
    () => {
        load();
    },
);
</script>

<template>
    <AppFrame
        :title="event?.name ?? 'Event'"
        :subtitle="event?.category"
        :back="{ name: 'home' }"
    >
        <div class="grid gap-4">
            <div
                v-if="state.status === 'loading' || state.status === 'idle'"
                aria-busy="true"
            >
                <Skeleton :lines="4" class="h-6" />
            </div>

            <Alert
                v-if="state.status === 'error'"
                tone="danger"
                data-testid="event-error"
            >
                {{ state.message }}
                <template #action>
                    <Button variant="secondary" @click="load">Try again</Button>
                    <RouterLink
                        :to="{ name: 'home' }"
                        :class="buttonVariants({ variant: 'ghost' })"
                    >
                        Back to my events
                    </RouterLink>
                </template>
            </Alert>

            <template v-if="event !== null">
                <Alert v-if="state.source === 'cache'" tone="info">
                    Showing the copy saved on this device
                    <template v-if="state.storedAt !== null">
                        at {{ formatWhen(new Date(state.storedAt)) }}
                    </template>
                    .
                </Alert>

                <Alert
                    v-if="event.rehearsal"
                    tone="info"
                    title="Rehearsal"
                    data-testid="rehearsal"
                >
                    <span class="inline-flex items-center gap-2">
                        <FlaskConical aria-hidden="true" class="size-5" />
                        Nothing you send for this event is official.
                    </span>
                </Alert>

                <Alert
                    v-if="scheduleChanged"
                    tone="warning"
                    data-testid="schedule-changed"
                >
                    <span class="inline-flex items-center gap-2">
                        <CalendarClock aria-hidden="true" class="size-5" />
                        The schedule for this event changed. Check the time and
                        the venue below.
                    </span>
                </Alert>

                <section aria-labelledby="results-heading" class="grid gap-3">
                    <h2 id="results-heading" class="text-xl font-semibold">
                        Results
                    </h2>
                    <ul class="grid gap-3">
                        <ScopeCard
                            v-for="scope in scopes"
                            :key="scope.key"
                            :event-id="event.id"
                            :state="scope"
                            :now="now"
                        />
                    </ul>
                    <RouterLink
                        :to="{ name: 'forfeit', params: { eventId: event.id } }"
                        :class="
                            buttonVariants({ variant: 'outline', block: true })
                        "
                    >
                        Report a forfeit
                    </RouterLink>
                </section>

                <section aria-labelledby="when-heading" class="grid gap-2">
                    <h2 id="when-heading" class="text-xl font-semibold">
                        When and where
                    </h2>
                    <Card v-if="event.sessions.length === 0">
                        <p class="text-fg-muted text-base">
                            No time has been set yet.
                        </p>
                    </Card>
                    <Card
                        v-for="session in event.sessions"
                        v-else
                        :key="session.id"
                    >
                        <p class="text-base font-semibold">
                            {{
                                formatSessionRange(
                                    session.starts_at,
                                    session.ends_at,
                                )
                            }}
                        </p>
                        <p
                            v-if="session.venue !== null"
                            class="text-fg-muted text-base"
                        >
                            {{ session.venue }}
                        </p>
                    </Card>
                </section>

                <section aria-labelledby="entries-heading" class="grid gap-2">
                    <h2 id="entries-heading" class="text-xl font-semibold">
                        Entries
                    </h2>
                    <ul class="grid gap-2">
                        <li
                            v-for="entry in event.entries"
                            :key="entry.id"
                            class="flex flex-wrap items-center gap-2"
                        >
                            <DepartmentChip
                                :code="entry.department_code"
                                :name="entry.team_name"
                            />
                            <span
                                v-if="entry.label !== null"
                                class="text-fg-muted text-base"
                            >
                                {{ entry.label }}
                            </span>
                        </li>
                    </ul>
                </section>

                <section aria-labelledby="points-heading" class="grid gap-2">
                    <h2 id="points-heading" class="text-xl font-semibold">
                        Points
                    </h2>
                    <Card v-if="ranks.length === 0">
                        <p class="text-fg-muted text-base">
                            No points table yet.
                        </p>
                    </Card>
                    <Card v-else>
                        <table class="w-full text-base">
                            <caption class="sr-only">
                                Points for each rank
                            </caption>
                            <thead>
                                <tr class="text-fg-muted text-left text-sm">
                                    <th scope="col" class="py-1 font-semibold">
                                        Rank
                                    </th>
                                    <th
                                        scope="col"
                                        class="py-1 text-right font-semibold"
                                    >
                                        Points
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="row in ranks"
                                    :key="row.rank"
                                    class="border-border-subtle border-t"
                                >
                                    <th
                                        scope="row"
                                        class="py-2 text-left font-normal"
                                    >
                                        {{ ordinal(row.rank) }}
                                    </th>
                                    <td class="py-2 text-right font-semibold">
                                        {{ formatPoints(row.points) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </Card>
                </section>
            </template>
        </div>
    </AppFrame>
</template>
