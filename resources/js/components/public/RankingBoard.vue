<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import './public-theme.css';
import RecentResults from './RecentResults.vue';
import { formatStamp } from './snapshot';
import StandingCard from './StandingCard.vue';
import StatusBanners from './StatusBanners.vue';
import ThemeToggle from './ThemeToggle.vue';
import type { ColorTokens, Snapshot } from './types';
import { useSnapshotPolling } from './useSnapshotPolling';
import { useTheme } from './useTheme';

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
    <div class="pub-root min-h-dvh">
        <a
            href="#content"
            class="pub-skip sr-only rounded-lg px-4 py-2 focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-10 focus:inline-flex focus:min-h-11 focus:items-center"
            >Skip to the standings</a
        >
        <div
            class="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-6 sm:px-6"
        >
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="pub-muted text-sm font-medium">
                        Department standings
                    </p>
                    <h1 class="text-2xl leading-tight font-bold sm:text-3xl">
                        {{ title }}
                    </h1>
                    <p
                        v-if="snapshot?.final"
                        class="pub-tag pub-tag-final mt-2 inline-block rounded-full px-3 py-0.5 text-sm font-semibold"
                    >
                        Final
                    </p>
                </div>
                <ThemeToggle :is-dark="isDark" @toggle="theme.toggle" />
            </header>

            <StatusBanners
                :online="online"
                :status="status"
                :updated-at="updatedAt"
                :has-snapshot="snapshot !== null"
            />

            <main id="content" class="flex flex-col gap-8" tabindex="-1">
                <section
                    v-if="snapshot === null"
                    aria-labelledby="empty-heading"
                    class="pub-surface rounded-xl p-6"
                >
                    <h2 id="empty-heading" class="text-lg font-semibold">
                        No standings yet
                    </h2>
                    <p class="pub-muted mt-1">
                        Standings will appear after the first verified result is
                        released
                    </p>
                </section>

                <template v-else>
                    <section
                        aria-labelledby="standings-heading"
                        class="flex flex-col gap-3"
                    >
                        <div
                            class="flex flex-wrap items-baseline justify-between gap-x-4"
                        >
                            <h2
                                id="standings-heading"
                                class="text-xl font-semibold"
                            >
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
                        aria-labelledby="recent-heading"
                        class="flex flex-col gap-3"
                    >
                        <h2 id="recent-heading" class="text-xl font-semibold">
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
                </template>
            </main>

            <footer class="pub-rule border-t pt-4">
                <p class="pub-muted text-sm">
                    This page shows department standings only. It sets no
                    cookies and collects no personal data.
                </p>
            </footer>
        </div>
    </div>
</template>
