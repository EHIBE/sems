<script setup lang="ts">
import {
    computed,
    defineAsyncComponent,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import {
    categoryFromSearch,
    categoryStandings,
    searchWithCategory,
} from '@/components/public/categoryView';
import Leaderboard from '@/components/public/Leaderboard.vue';
import LeaderboardSkeleton from '@/components/public/LeaderboardSkeleton.vue';
import '@/components/public/public-theme.css';
import RecentResults from '@/components/public/RecentResults.vue';
import {
    formatAgo,
    formatClock,
    formatStamp,
    movementFor,
    raceSummary,
    staleMinutes,
} from '@/components/public/snapshot';
import StandingsCurtain from '@/components/public/StandingsCurtain.vue';
import StatusBanners from '@/components/public/StatusBanners.vue';
import TvControls from '@/components/public/TvControls.vue';
import TvSlideView from '@/components/public/TvSlide.vue';
import {
    slideKey,
    type TvSlide,
    type UpcomingSession,
} from '@/components/public/tvSlides';
import type { Team, Snapshot } from '@/components/public/types';
import { calm } from '@/components/public/motion';
import { usePageMotion } from '@/components/public/usePageMotion';
import { useSlideshow } from '@/components/public/useSlideshow';
import { useSnapshotPolling } from '@/components/public/useSnapshotPolling';
import { useTheme } from '@/components/public/useTheme';
import { schedule } from '@/routes';
import Wordmark from '@/components/public/Wordmark.vue';
import { DEFAULT_PAGE_BRANDING, type PageBranding } from './branding';
import { NAV_LINKS } from './content';
import FaqSection from './FaqSection.vue';
import LandingFooter from './LandingFooter.vue';
import LandingNav from './LandingNav.vue';
import OrganisationsSection from './OrganisationsSection.vue';

const RaceChart = defineAsyncComponent(
    () => import('@/components/public/RaceChart.vue'),
);

const AWAKE_MS = 3000;
const RACE_MS = 2200;
const JUST_NOW_MS = 60_000;

const props = withDefaults(
    defineProps<{
        initial: Snapshot | null;
        endpoint: string;
        branding?: PageBranding;
        now?: number;
        tv?: boolean;
        slides?: TvSlide[];
        upcoming?: UpcomingSession[];
    }>(),
    {
        branding: () => DEFAULT_PAGE_BRANDING,
        slides: () => [],
        upcoming: () => [],
    },
);

const polling = useSnapshotPolling({
    endpoint: props.endpoint,
    initial: props.initial,
});
const theme = useTheme();
const nowMs = ref(props.now ?? Date.now());
const mounted = ref(false);
const mountedAt = ref<number | null>(null);
const tv = ref(props.tv ?? false);
const awake = ref(false);
const movement = ref<Record<string, number>>({});
const racing = ref(false);
const search = ref('');
let ticker: ReturnType<typeof setInterval> | null = null;
let sleeper: ReturnType<typeof setTimeout> | null = null;
let finisher: ReturnType<typeof setTimeout> | null = null;

const snapshot = polling.snapshot;
const {
    current: slide,
    index: slideIndex,
    count: slideCount,
    cycle: slideCycle,
    isPaused: isSlidePaused,
    isRunning: isSlideRunning,
    isFullscreen,
    ...slideshow
} = useSlideshow({
    slides: () => props.slides,
    hasResults: () =>
        snapshot.value !== null &&
        snapshot.value.curtain === null &&
        (snapshot.value.recent.length > 0 || snapshot.value.awards.length > 0),
    onExit: () => setTv(false),
});
const online = polling.online;
const status = polling.status;
const isDark = theme.isDark;

const showStandings = computed(
    () => !tv.value || slide.value.kind === 'standings',
);
const categories = computed(() =>
    tv.value ? [] : (snapshot.value?.categories ?? []),
);
const activeCategory = computed(() =>
    categoryFromSearch(search.value, categories.value),
);
const categoryRows = computed(() =>
    snapshot.value === null
        ? null
        : categoryStandings(snapshot.value, activeCategory.value),
);
const shownRows = computed(
    () => categoryRows.value ?? snapshot.value?.standings ?? [],
);
const hasRace = computed(
    () =>
        activeCategory.value === null &&
        (snapshot.value?.history.length ?? 0) >= 2,
);
const links = computed(() =>
    NAV_LINKS.filter(
        (link) =>
            (link.href !== '#results' || snapshot.value !== null) &&
            (link.href !== '#race' || hasRace.value),
    ),
);
const navLinks = computed(() => [
    ...links.value,
    { href: schedule.url(), label: 'Schedule' },
]);
const motion = usePageMotion(() =>
    links.value.map((link) => link.href.slice(1)),
);

const title = computed(
    () => snapshot.value?.edition.name ?? props.branding.public.title,
);
const updatedAt = computed(() =>
    snapshot.value === null
        ? ''
        : formatStamp(snapshot.value.generated_at, nowMs.value),
);
const checked = computed(() => {
    const at = polling.lastCheckedAt.value;

    if (at === null) {
        return '';
    }

    return nowMs.value - at < JUST_NOW_MS
        ? 'just now'
        : formatAgo(at, nowMs.value);
});
const stale = computed(() =>
    staleMinutes(nowMs.value, polling.lastCheckedAt.value ?? mountedAt.value),
);
const clock = computed(() => formatClock(new Date(nowMs.value).toISOString()));
const loading = computed(
    () => mounted.value && snapshot.value === null && status.value === 'idle',
);
const failure = computed<'offline' | 'error' | null>(() => {
    if (snapshot.value !== null) {
        return null;
    }

    if (!online.value || status.value === 'offline') {
        return 'offline';
    }

    return status.value === 'error' ? 'error' : null;
});
const live = computed<'live' | 'paused' | 'away'>(() => {
    if (!online.value || status.value === 'offline') {
        return 'away';
    }

    return status.value === 'error' || stale.value !== null ? 'paused' : 'live';
});
const liveLabel = computed(() => {
    if (live.value === 'away') {
        return 'No connection';
    }

    return live.value === 'paused' ? 'Reconnecting' : 'Live';
});
const scoringMethod = computed(
    () => snapshot.value?.scoring_method ?? 'accumulated',
);
const shownMethod = computed(() =>
    categoryRows.value === null ? scoringMethod.value : 'accumulated',
);
const raceLine = computed(() =>
    raceSummary(shownRows.value, shownMethod.value),
);
const teams = computed(() => {
    const byCode: Record<string, Team> = {};

    for (const row of snapshot.value?.standings ?? []) {
        if (row.team !== null) {
            byCode[row.team.code] = row.team;
        }
    }

    return byCode;
});

watch(slideCycle, () => {
    if (tv.value && slide.value.kind === 'standings') {
        startRace();
    }
});

watch(polling.snapshot, (next, previous) => {
    if (next !== null) {
        movement.value = movementFor(previous, next);
    }

    if (next !== null && next.curtain === null && previous?.curtain) {
        startRace();
    }
});

function startRace(): void {
    if (calm() || snapshot.value === null) {
        return;
    }

    racing.value = true;

    if (finisher !== null) {
        clearTimeout(finisher);
    }

    finisher = setTimeout(() => {
        racing.value = false;
    }, RACE_MS);
}

function selectCategory(name: string | null): void {
    search.value = searchWithCategory(search.value, name);

    try {
        const url = new URL(window.location.href);

        url.search = search.value;
        window.history.replaceState(window.history.state, '', url);
    } catch {
        return;
    }
}

function tick(): void {
    nowMs.value = Date.now();
}

function wake(): void {
    if (!tv.value) {
        return;
    }

    awake.value = true;

    if (sleeper !== null) {
        clearTimeout(sleeper);
    }

    sleeper = setTimeout(() => {
        awake.value = false;
    }, AWAKE_MS);
}

function setTv(value: boolean): void {
    tv.value = value;
    awake.value = false;

    if (value) {
        slideshow.start();
    } else {
        slideshow.stop();
    }

    try {
        const url = new URL(window.location.href);

        if (value) {
            url.searchParams.set('tv', '1');
        } else {
            url.searchParams.delete('tv');
        }

        window.history.replaceState(window.history.state, '', url);
        window.scrollTo(0, 0);
    } catch {
        return;
    }

    startRace();
}

onMounted(() => {
    theme.restore();
    mounted.value = true;
    mountedAt.value = Date.now();
    tick();

    try {
        search.value = window.location.search;

        if (new URLSearchParams(window.location.search).get('tv') === '1') {
            tv.value = true;
        }
    } catch {
        tv.value = props.tv ?? false;
    }

    if (tv.value) {
        slideshow.start();
    }

    ticker = setInterval(tick, 1000);
    polling.start();
    startRace();
});

onBeforeUnmount(() => {
    polling.stop();

    if (ticker !== null) {
        clearInterval(ticker);
    }

    if (sleeper !== null) {
        clearTimeout(sleeper);
    }

    if (finisher !== null) {
        clearTimeout(finisher);
    }
});
</script>

<template>
    <div
        id="top"
        class="pub-root"
        :class="{ 'pub-tv': tv }"
        :data-awake="awake ? '' : undefined"
        :data-race="racing ? '' : undefined"
        @pointermove="wake"
    >
        <a href="#content" class="pub-skip">Skip to the standings</a>
        <LandingNav
            v-if="!tv"
            :is-dark="isDark"
            :links="navLinks"
            :active="motion.active.value"
            @toggle-theme="theme.toggle"
            @toggle-tv="setTv(true)"
        />

        <main id="content" tabindex="-1">
            <Transition name="pub-slide">
                <section
                    v-if="showStandings"
                    id="standings"
                    aria-labelledby="standings-heading"
                    class="pub-field"
                    :aria-busy="loading"
                >
                    <div class="pub-wrap pub-field-grid">
                        <div class="pub-field-head">
                            <Wordmark v-if="tv" />
                            <div class="pub-title">
                                <h1 class="pub-h1">{{ title }}</h1>
                                <span
                                    v-if="snapshot?.final"
                                    class="pub-tag pub-tag-final"
                                    >Final</span
                                >
                            </div>
                            <p v-if="snapshot !== null" class="pub-stamp">
                                <span aria-live="polite"
                                    >Updated
                                    <time :datetime="snapshot.generated_at">{{
                                        updatedAt
                                    }}</time>
                                    Manila time.</span
                                ><template v-if="checked !== ''">
                                    Checked {{ checked }}.</template
                                >
                            </p>
                            <p
                                v-if="snapshot !== null"
                                class="pub-live"
                                :data-state="live"
                            >
                                <span
                                    class="pub-live-dot"
                                    aria-hidden="true"
                                ></span
                                >{{ liveLabel }}
                            </p>
                            <p v-if="raceLine !== ''" class="pub-race-line">
                                {{ raceLine }}
                            </p>
                            <p
                                v-if="scoringMethod === 'percentage'"
                                class="pub-method"
                                data-method
                            >
                                Percentage-based standings. Each category is
                                worth a set share of 100 percent, and the
                                category winner earns all of it.
                            </p>
                            <p v-if="tv" class="pub-clock" data-clock>
                                <span class="sr-only">Time now </span
                                >{{ clock }}
                            </p>
                        </div>

                        <div class="pub-board">
                            <h2 id="standings-heading" class="sr-only">
                                Standings
                            </h2>
                            <StatusBanners
                                v-if="snapshot !== null"
                                :online="online"
                                :status="status"
                                :updated-at="updatedAt"
                                :has-snapshot="true"
                                :stale-minutes="stale"
                            />

                            <LeaderboardSkeleton v-if="loading" />
                            <div
                                v-else-if="snapshot === null"
                                class="pub-empty"
                                role="status"
                                :data-tone="failure ?? 'empty'"
                            >
                                <div class="pub-empty-text">
                                    <template v-if="failure === 'offline'">
                                        <p class="pub-empty-title">
                                            You are offline.
                                        </p>
                                        <p>
                                            The standings load when your
                                            connection returns.
                                        </p>
                                    </template>
                                    <template v-else-if="failure === 'error'">
                                        <p class="pub-empty-title">
                                            Could not load the standings.
                                        </p>
                                        <p>Trying again shortly.</p>
                                    </template>
                                    <template v-else>
                                        <p class="pub-empty-title">
                                            No standings yet
                                        </p>
                                        <p>
                                            Standings will appear after the
                                            first verified result is released
                                        </p>
                                    </template>
                                </div>
                                <ol class="pub-empty-lanes" aria-hidden="true">
                                    <li v-for="lane in 5" :key="lane">
                                        {{ lane }}
                                    </li>
                                </ol>
                            </div>
                            <template v-else>
                                <StandingsCurtain
                                    v-if="snapshot.curtain !== null"
                                    :curtain="snapshot.curtain"
                                    :now-ms="nowMs"
                                />
                                <div
                                    v-if="categories.length > 0"
                                    class="pub-race-modes pub-categories"
                                    role="group"
                                    aria-label="Rank the teams by category"
                                    data-categories
                                >
                                    <button
                                        type="button"
                                        class="pub-race-mode"
                                        :aria-pressed="activeCategory === null"
                                        @click="selectCategory(null)"
                                    >
                                        All categories
                                    </button>
                                    <button
                                        v-for="category in categories"
                                        :key="category.name"
                                        type="button"
                                        class="pub-race-mode"
                                        :aria-pressed="
                                            activeCategory === category.name
                                        "
                                        @click="selectCategory(category.name)"
                                    >
                                        {{ category.name }}
                                    </button>
                                </div>
                                <p
                                    v-if="activeCategory !== null"
                                    class="pub-category-note"
                                    data-category-note
                                >
                                    Ranked by released
                                    {{ activeCategory }} points only, after
                                    deductions. Special awards and daily
                                    rankings are not counted here.
                                </p>
                                <Leaderboard
                                    v-if="shownRows.length > 0"
                                    :key="activeCategory ?? 'all'"
                                    :rows="shownRows"
                                    :movement="
                                        categoryRows === null ? movement : {}
                                    "
                                    :race="racing"
                                    :method="shownMethod"
                                    :brief="categoryRows !== null"
                                />
                                <p
                                    v-else-if="snapshot.curtain === null"
                                    class="pub-empty pub-empty-title"
                                >
                                    No team has points yet.
                                </p>
                                <ul
                                    v-if="snapshot.notes.length > 0"
                                    class="pub-notes"
                                >
                                    <li
                                        v-for="note in snapshot.notes"
                                        :key="note"
                                    >
                                        <svg
                                            width="18"
                                            height="18"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            aria-hidden="true"
                                        >
                                            <circle cx="12" cy="12" r="9" />
                                            <path d="M12 11v5.5M12 7.5h.01" />
                                        </svg>
                                        <span>{{ note }}</span>
                                    </li>
                                </ul>
                            </template>
                        </div>
                    </div>
                </section>
                <TvSlideView
                    v-else
                    :key="slideKey(slide)"
                    :slide="slide"
                    :branding="branding"
                    :title="title"
                    :results="snapshot?.recent ?? []"
                    :awards="snapshot?.awards ?? []"
                    :upcoming="upcoming"
                    :teams="teams"
                    :now-ms="nowMs"
                    @failed="slideshow.imageFailed"
                />
            </Transition>

            <template v-if="!tv">
                <section
                    v-if="snapshot !== null && hasRace"
                    id="race"
                    class="pub-section"
                >
                    <div class="pub-wrap">
                        <RaceChart :history="snapshot.history" :teams="teams" />
                    </div>
                </section>
                <section
                    v-if="snapshot !== null"
                    id="results"
                    aria-labelledby="results-heading"
                    class="pub-section"
                >
                    <div class="pub-wrap pub-results-grid">
                        <h2 id="results-heading" class="pub-h2">
                            Latest results
                        </h2>
                        <RecentResults
                            v-if="
                                snapshot.recent.length > 0 ||
                                snapshot.awards.length > 0
                            "
                            :results="snapshot.recent"
                            :awards="snapshot.awards"
                            :teams="teams"
                            :now-ms="nowMs"
                        />
                        <p v-else class="pub-lede">
                            No result has been released yet.
                        </p>
                    </div>
                </section>
                <OrganisationsSection :branding="branding" />
                <FaqSection :branding="branding" />
            </template>
        </main>

        <template v-if="tv">
            <span
                :key="slideCycle"
                class="pub-tv-progress"
                aria-hidden="true"
                :style="{ animationDuration: `${slide.durationMs}ms` }"
                :data-paused="isSlideRunning ? undefined : ''"
            ></span>
            <TvControls
                :position="slideIndex + 1"
                :count="slideCount"
                :is-paused="isSlidePaused"
                :is-fullscreen="isFullscreen"
                @previous="slideshow.previous"
                @toggle="slideshow.togglePause"
                @next="slideshow.next"
                @fullscreen="slideshow.toggleFullscreen"
                @exit="setTv(false)"
                @hold="slideshow.setHeld"
            />
        </template>
        <LandingFooter v-else :title="title" :branding="branding" />
    </div>
</template>
