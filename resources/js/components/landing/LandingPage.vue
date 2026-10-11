<script setup lang="ts">
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import EventResults from '@/components/public/EventResults.vue';
import Leaderboard from '@/components/public/Leaderboard.vue';
import LeaderboardSkeleton from '@/components/public/LeaderboardSkeleton.vue';
import '@/components/public/public-theme.css';
import RecentResults from '@/components/public/RecentResults.vue';
import ResultTicker from '@/components/public/ResultTicker.vue';
import {
    formatAgo,
    formatClock,
    formatStamp,
    movementFor,
    staleMinutes,
} from '@/components/public/snapshot';
import StatusBanners from '@/components/public/StatusBanners.vue';
import type { Department, Snapshot } from '@/components/public/types';
import { useSnapshotPolling } from '@/components/public/useSnapshotPolling';
import { usePageMotion } from '@/components/public/usePageMotion';
import { useTheme } from '@/components/public/useTheme';
import Wordmark from '@/components/public/Wordmark.vue';
import { NAV_LINKS } from './content';
import FaqSection from './FaqSection.vue';
import HowItWorks from './HowItWorks.vue';
import LandingFooter from './LandingFooter.vue';
import LandingNav from './LandingNav.vue';
import PartnersSection from './PartnersSection.vue';

type BoardView = 'overall' | 'events';

const props = defineProps<{
    initial: Snapshot | null;
    endpoint: string;
    now?: number;
    tv?: boolean;
}>();

const polling = useSnapshotPolling({
    endpoint: props.endpoint,
    initial: props.initial,
});
const theme = useTheme();
const nowMs = ref(props.now ?? Date.now());
const mounted = ref(false);
const mountedAt = ref<number | null>(null);
const tv = ref(props.tv ?? false);
const view = ref<BoardView>('overall');
const movement = ref<Record<string, number>>({});
let ticker: ReturnType<typeof setInterval> | null = null;

const snapshot = polling.snapshot;
const links = computed(() =>
    snapshot.value === null
        ? NAV_LINKS.filter((link) => link.href !== '#results')
        : NAV_LINKS,
);
const motion = usePageMotion(() =>
    links.value.map((link) => link.href.slice(1)),
);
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
const checkedAgo = computed(() =>
    polling.lastCheckedAt.value === null
        ? ''
        : formatAgo(polling.lastCheckedAt.value, nowMs.value),
);
const stale = computed(() =>
    staleMinutes(nowMs.value, polling.lastCheckedAt.value ?? mountedAt.value),
);
const clock = computed(() => formatClock(new Date(nowMs.value).toISOString()));
const loading = computed(
    () => mounted.value && snapshot.value === null && status.value === 'idle',
);
const loadFailed = computed(
    () =>
        snapshot.value === null &&
        (status.value === 'error' || status.value === 'offline'),
);
const departments = computed(() => {
    const byCode: Record<string, Department> = {};

    for (const row of snapshot.value?.standings ?? []) {
        byCode[row.department.code] = row.department;
    }

    return byCode;
});

watch(polling.snapshot, (next, previous) => {
    if (next !== null) {
        movement.value = movementFor(previous, next);
    }

    void nextTick(motion.refresh);
});

watch(tv, () => {
    void nextTick(motion.refresh);
});

function tick(): void {
    nowMs.value = Date.now();
}

function setTv(value: boolean): void {
    tv.value = value;

    try {
        const url = new URL(window.location.href);

        if (value) {
            url.searchParams.set('tv', '1');
        } else {
            url.searchParams.delete('tv');
        }

        window.history.replaceState(window.history.state, '', url);
    } catch {
        return;
    }
}

onMounted(() => {
    theme.restore();
    mounted.value = true;
    mountedAt.value = Date.now();
    tick();

    try {
        if (new URLSearchParams(window.location.search).get('tv') === '1') {
            tv.value = true;
        }
    } catch {
        tv.value = props.tv ?? false;
    }

    ticker = setInterval(tick, 1000);
    polling.start();
});

onBeforeUnmount(() => {
    polling.stop();

    if (ticker !== null) {
        clearInterval(ticker);
    }
});
</script>

<template>
    <div id="top" class="pub-root min-h-dvh" :class="{ 'pub-tv': tv }">
        <a href="#content" class="pub-skip">Skip to the standings</a>
        <LandingNav
            v-if="!tv"
            :is-dark="isDark"
            :links="links"
            :active="motion.active.value"
            @toggle-theme="theme.toggle"
            @toggle-tv="setTv(true)"
        />
        <header v-else class="pub-nav">
            <div class="pub-wrap pub-bar">
                <span class="pub-brand">
                    <Wordmark />
                    <span class="pub-edition">{{ title }}</span>
                </span>
                <div class="pub-actions">
                    <span class="pub-clock" data-clock>{{ clock }}</span>
                    <button
                        type="button"
                        class="pub-button"
                        aria-pressed="true"
                        @click="setTv(false)"
                    >
                        Exit TV mode
                    </button>
                </div>
            </div>
        </header>

        <main id="content" class="pub-wrap" tabindex="-1">
            <div class="pub-head">
                <div class="pub-rise" style="--i: 2">
                    <h1 class="pub-h1">
                        {{ title }}
                        <span
                            v-if="snapshot?.final"
                            class="pub-tag pub-tag-final"
                            >Final</span
                        >
                    </h1>
                </div>
                <p
                    v-if="snapshot !== null"
                    class="pub-stamp pub-rise"
                    style="--i: 3"
                >
                    <span aria-live="polite"
                        >Updated
                        <strong
                            ><time :datetime="snapshot.generated_at">{{
                                updatedAt
                            }}</time></strong
                        ></span
                    >
                    Manila time<template v-if="checkedAgo !== ''">
                        , checked {{ checkedAgo }}</template
                    >
                </p>
            </div>

            <StatusBanners
                :online="online"
                :status="status"
                :updated-at="updatedAt"
                :has-snapshot="snapshot !== null"
                :stale-minutes="stale"
            />

            <ResultTicker
                v-if="snapshot !== null && snapshot.recent.length > 0"
                :results="snapshot.recent"
                :departments="departments"
                :now-ms="nowMs"
            />

            <section
                id="standings"
                aria-labelledby="standings-heading"
                class="pub-section pub-section-first"
                :aria-busy="loading"
            >
                <div class="pub-section-head">
                    <h2 id="standings-heading" class="pub-h2">
                        {{ view === 'events' ? 'Event results' : 'Standings' }}
                    </h2>
                    <div
                        v-if="snapshot !== null && snapshot.recent.length > 0"
                        class="pub-switch"
                        role="group"
                        aria-label="Show"
                    >
                        <button
                            type="button"
                            class="pub-button"
                            :aria-pressed="view === 'overall'"
                            @click="view = 'overall'"
                        >
                            Overall
                        </button>
                        <button
                            type="button"
                            class="pub-button"
                            :aria-pressed="view === 'events'"
                            @click="view = 'events'"
                        >
                            By event
                        </button>
                    </div>
                </div>

                <template v-if="snapshot === null">
                    <div v-if="!loadFailed" class="pub-empty">
                        <span class="pub-empty-lanes" aria-hidden="true"
                            ><span></span><span></span><span></span
                        ></span>
                        <p class="pub-team">No standings yet</p>
                        <p class="pub-dept">
                            Standings will appear after the first verified
                            result is released
                        </p>
                    </div>
                    <LeaderboardSkeleton v-if="loading" />
                </template>
                <template v-else>
                    <Leaderboard
                        v-if="
                            view === 'overall' && snapshot.standings.length > 0
                        "
                        :rows="snapshot.standings"
                        :movement="movement"
                    />
                    <p
                        v-else-if="
                            view === 'overall' &&
                            snapshot.standings.length === 0
                        "
                        class="pub-empty pub-dept"
                    >
                        No department has points yet.
                    </p>
                    <EventResults
                        v-else
                        :results="snapshot.recent"
                        :departments="departments"
                        :now-ms="nowMs"
                    />
                    <ul v-if="snapshot.notes.length > 0" class="pub-notes">
                        <li
                            v-for="note in snapshot.notes"
                            :key="note"
                            class="pub-note"
                        >
                            {{ note }}
                        </li>
                    </ul>
                </template>
            </section>

            <section
                v-if="snapshot !== null"
                id="results"
                aria-labelledby="recent-heading"
                class="pub-section"
                data-reveal
            >
                <h2 id="recent-heading" class="pub-h2">Recent results</h2>
                <RecentResults
                    v-if="snapshot.recent.length > 0"
                    :results="snapshot.recent"
                    :departments="departments"
                    :now-ms="nowMs"
                />
                <p v-else class="pub-dept pub-body">
                    No result has been released yet.
                </p>
            </section>

            <template v-if="!tv">
                <HowItWorks />
                <PartnersSection />
                <FaqSection />
            </template>
        </main>

        <LandingFooter v-if="!tv" :title="title" />
    </div>
</template>
