<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import '@/components/public/public-theme.css';
import RecentResults from '@/components/public/RecentResults.vue';
import { formatStamp } from '@/components/public/snapshot';
import StandingCard from '@/components/public/StandingCard.vue';
import StatusBanners from '@/components/public/StatusBanners.vue';
import type { ColorTokens, Snapshot } from '@/components/public/types';
import { useSnapshotPolling } from '@/components/public/useSnapshotPolling';
import { useTheme } from '@/components/public/useTheme';
import DepartmentsSection from './DepartmentsSection.vue';
import FaqSection from './FaqSection.vue';
import HowItWorks from './HowItWorks.vue';
import LandingFooter from './LandingFooter.vue';
import LandingNav from './LandingNav.vue';
import PartnersSection from './PartnersSection.vue';

const props = defineProps<{
    initial: Snapshot | null;
    endpoint: string;
    now?: number;
}>();

const polling = useSnapshotPolling({
    endpoint: props.endpoint,
    initial: props.initial,
});
const theme = useTheme();
const nowMs = ref(props.now ?? Date.now());

const snapshot = polling.snapshot;
const online = polling.online;
const status = polling.status;
const isDark = theme.isDark;

const title = computed(
    () => snapshot.value?.edition.name ?? 'NDDU Intramurals',
);
const updatedAt = computed(() =>
    snapshot.value === null
        ? ''
        : formatStamp(snapshot.value.generated_at, nowMs.value),
);
const colorsByCode = computed(() => {
    const colors: Record<string, ColorTokens> = {};

    for (const row of snapshot.value?.standings ?? []) {
        colors[row.department.code] = row.department.colors;
    }

    return colors;
});

watch([polling.snapshot, polling.lastCheckedAt], () => {
    nowMs.value = Date.now();
});

onMounted(() => {
    theme.restore();
    polling.start();
});

onBeforeUnmount(() => {
    polling.stop();
});
</script>

<template>
    <div id="top" class="pub-root min-h-dvh">
        <a
            href="#content"
            class="pub-skip sr-only rounded-lg px-4 py-2 focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-30 focus:inline-flex focus:min-h-11 focus:items-center"
            >Skip to the standings</a
        >
        <LandingNav
            :is-dark="isDark"
            :title="title"
            @toggle-theme="theme.toggle"
        />

        <div class="pub-hero border-b">
            <div
                class="mx-auto flex w-full max-w-6xl flex-col gap-4 px-4 py-10 sm:px-6 sm:py-16"
            >
                <p
                    class="pub-muted text-sm font-semibold tracking-wide uppercase"
                >
                    Notre Dame of Dadiangas University
                </p>
                <h1
                    class="max-w-3xl text-3xl leading-tight font-bold sm:text-5xl"
                >
                    {{ title }}
                </h1>
                <p class="pub-muted max-w-2xl text-lg">
                    Department standings and results, released after COA has
                    verified them.
                </p>
                <p
                    v-if="snapshot?.final"
                    class="pub-tag pub-tag-final inline-block w-fit rounded-full px-3 py-0.5 text-sm font-semibold"
                >
                    Final
                </p>
                <div class="flex flex-wrap gap-3">
                    <a
                        href="#standings"
                        class="pub-cta inline-flex min-h-11 items-center rounded-lg px-5 font-semibold"
                        >See the standings</a
                    >
                    <a
                        href="#how-it-works"
                        class="pub-button inline-flex min-h-11 items-center rounded-lg px-5 font-semibold"
                        >How results are verified</a
                    >
                </div>
            </div>
        </div>

        <main
            id="content"
            class="mx-auto flex w-full max-w-6xl flex-col gap-14 px-4 py-10 sm:px-6"
            tabindex="-1"
        >
            <StatusBanners
                :online="online"
                :status="status"
                :updated-at="updatedAt"
                :has-snapshot="snapshot !== null"
            />

            <section
                v-if="snapshot === null"
                id="standings"
                aria-labelledby="empty-heading"
                class="pub-surface scroll-mt-20 rounded-xl p-6"
            >
                <h2 id="empty-heading" class="text-xl font-semibold">
                    No standings yet
                </h2>
                <p class="pub-muted mt-1">
                    Standings will appear after the first verified result is
                    released
                </p>
            </section>

            <template v-else>
                <section
                    id="standings"
                    aria-labelledby="standings-heading"
                    class="flex scroll-mt-20 flex-col gap-3"
                >
                    <div
                        class="flex flex-wrap items-baseline justify-between gap-x-4"
                    >
                        <h2 id="standings-heading" class="text-2xl font-bold">
                            Standings
                        </h2>
                        <p class="pub-muted text-sm">
                            Last updated
                            <time :datetime="snapshot.generated_at">{{
                                updatedAt
                            }}</time>
                            Manila time
                        </p>
                    </div>
                    <ol
                        v-if="snapshot.standings.length > 0"
                        class="grid grid-cols-1 gap-3 md:grid-cols-2"
                    >
                        <StandingCard
                            v-for="row in snapshot.standings"
                            :key="row.department.code"
                            :row="row"
                        />
                    </ol>
                    <p v-else class="pub-muted">
                        No department has points yet.
                    </p>
                    <ul
                        v-if="snapshot.notes.length > 0"
                        class="flex flex-col gap-2"
                    >
                        <li
                            v-for="note in snapshot.notes"
                            :key="note"
                            class="pub-note rounded-lg px-3 py-2 text-sm"
                        >
                            {{ note }}
                        </li>
                    </ul>
                </section>

                <section
                    id="results"
                    aria-labelledby="recent-heading"
                    class="flex scroll-mt-20 flex-col gap-3"
                >
                    <h2 id="recent-heading" class="text-2xl font-bold">
                        Recent results
                    </h2>
                    <RecentResults
                        v-if="snapshot.recent.length > 0"
                        :results="snapshot.recent"
                        :colors="colorsByCode"
                        :now-ms="nowMs"
                    />
                    <p v-else class="pub-muted">
                        No result has been released yet.
                    </p>
                </section>

                <DepartmentsSection :rows="snapshot.standings" />
            </template>

            <HowItWorks />
            <PartnersSection />
            <FaqSection />
        </main>

        <LandingFooter :title="title" />
    </div>
</template>
