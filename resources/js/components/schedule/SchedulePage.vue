<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import {
    DEFAULT_PAGE_BRANDING,
    type PageBranding,
} from '@/components/landing/branding';
import LandingFooter from '@/components/landing/LandingFooter.vue';
import LandingNav from '@/components/landing/LandingNav.vue';
import KislapMasthead from '@/components/public/KislapMasthead.vue';
import MaintenanceBanner from '@/components/public/MaintenanceBanner.vue';
import '@/components/public/public-theme.css';
import type { Team } from '@/components/public/types';
import { useTheme } from '@/components/public/useTheme';
import { home, schedule as scheduleRoute } from '@/routes';
import {
    categories,
    dayDate,
    dayTitle,
    groupByDay,
    initialDay,
    matches,
    nextStart,
    readQuery,
    sessionState,
    type Schedule,
} from './schedule';
import './schedule.css';
import ScheduleRow from './ScheduleRow.vue';

const TICK_MS = 60_000;

const props = withDefaults(
    defineProps<{
        schedule: Schedule | null;
        title: string;
        branding?: PageBranding;
        now?: number;
        maintenance?: string;
    }>(),
    { branding: () => DEFAULT_PAGE_BRANDING, maintenance: '' },
);

const theme = useTheme();
const nowMs = ref(props.now ?? Date.now());
const sessions = computed(() => props.schedule?.sessions ?? []);
const days = computed(() => groupByDay(sessions.value));
const day = ref(initialDay(days.value, nowMs.value));
const team = ref('');
const category = ref('');
let ticker: ReturnType<typeof setInterval> | null = null;
const strip = ref<HTMLElement | null>(null);

const links = [
    { href: `${home.url()}#standings`, label: 'Standings' },
    { href: scheduleRoute.url(), label: 'Schedule' },
];
const teams = computed(() => props.schedule?.teams ?? []);
const teamsByCode = computed(() => {
    const byCode: Record<string, Team> = {};

    for (const item of teams.value) {
        byCode[item.code] = item;
    }

    return byCode;
});
const categoryOptions = computed(() => categories(sessions.value));
const current = computed(
    () => days.value.find((item) => item.key === day.value) ?? null,
);
const visible = computed(() =>
    (current.value?.sessions ?? []).filter((session) =>
        matches(session, { team: team.value, category: category.value }),
    ),
);
const next = computed(() => nextStart(sessions.value, nowMs.value));
const isFiltered = computed(() => team.value !== '' || category.value !== '');
const heading = computed(() => {
    if (current.value === null) {
        return '';
    }

    const number = dayTitle(current.value);
    const date = dayDate(current.value.key, 'long');

    return number === '' ? date : `${number}, ${date}`;
});

function remember(): void {
    try {
        const url = new URL(window.location.href);
        const values: Record<string, string> = {
            day:
                day.value === initialDay(days.value, nowMs.value)
                    ? ''
                    : day.value,
            team: team.value,
            category: category.value,
        };

        for (const [key, value] of Object.entries(values)) {
            if (value === '') {
                url.searchParams.delete(key);
            } else {
                url.searchParams.set(key, value);
            }
        }

        window.history.replaceState(window.history.state, '', url);
    } catch {
        return;
    }
}

function choose(key: string): void {
    day.value = key;
    remember();
}

function clearFilters(): void {
    team.value = '';
    category.value = '';
    remember();
}

function restore(): void {
    try {
        const chosen = readQuery(window.location.search, {
            days: days.value.map((item) => item.key),
            teams: teams.value.map((item) => item.code),
            categories: categoryOptions.value,
        });

        day.value = chosen.day === '' ? day.value : chosen.day;
        team.value = chosen.team;
        category.value = chosen.category;
    } catch {
        return;
    }
}

onMounted(() => {
    theme.restore();
    nowMs.value = props.now ?? Date.now();
    day.value = initialDay(days.value, nowMs.value);
    restore();
    void nextTick(() => {
        strip.value
            ?.querySelector('[aria-pressed="true"]')
            ?.scrollIntoView({ block: 'nearest', inline: 'center' });
    });
    ticker = setInterval(() => {
        nowMs.value = Date.now();
    }, TICK_MS);
});

onBeforeUnmount(() => {
    if (ticker !== null) {
        clearInterval(ticker);
    }
});
</script>

<template>
    <div id="top" class="pub-root">
        <a href="#content" class="pub-skip">Skip to the schedule</a>
        <LandingNav
            :is-dark="theme.isDark.value"
            :links="links"
            active="schedule"
            :has-tv-mode="false"
            @toggle-theme="theme.toggle"
        />
        <MaintenanceBanner :text="maintenance" />
        <KislapMasthead compact />

        <main id="content" tabindex="-1">
            <section
                class="pub-field sch-field"
                aria-labelledby="schedule-heading"
            >
                <div class="pub-wrap">
                    <div class="pub-title">
                        <h1 id="schedule-heading" class="pub-h1">
                            {{ title }}
                        </h1>
                        <span
                            v-if="schedule?.edition.final"
                            class="pub-tag pub-tag-final"
                            >Final</span
                        >
                    </div>
                    <p class="pub-stamp">
                        Times are in Manila time. Reload the page to see the
                        latest changes.
                    </p>
                    <div
                        v-if="days.length > 0"
                        ref="strip"
                        class="sch-days"
                        role="group"
                        aria-label="Days"
                    >
                        <button
                            v-for="item in days"
                            :key="item.key"
                            type="button"
                            class="sch-day"
                            :aria-pressed="item.key === day"
                            @click="choose(item.key)"
                        >
                            <span class="sch-day-name">{{
                                dayTitle(item) || dayDate(item.key, 'short')
                            }}</span>
                            <time
                                v-if="dayTitle(item) !== ''"
                                class="sch-day-date"
                                :datetime="item.key"
                                >{{ dayDate(item.key, 'short') }}</time
                            >
                        </button>
                    </div>
                    <div v-else class="pub-empty" role="status">
                        <div class="pub-empty-text">
                            <p class="pub-empty-title">No schedule yet</p>
                            <p>
                                The schedule appears here once
                                {{ branding.panels.organizer.label }} adds the
                                event sessions.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <section
                v-if="current !== null"
                class="pub-section sch-board"
                aria-labelledby="day-heading"
            >
                <div class="pub-wrap pub-card sch-card">
                    <div class="sch-board-head">
                        <h2 id="day-heading" class="pub-h2 sch-h2">
                            {{ heading }}
                        </h2>
                        <div class="sch-filters">
                            <label class="sch-filter">
                                <span>Team</span>
                                <select v-model="team" @change="remember">
                                    <option value="">All teams</option>
                                    <option
                                        v-for="item in teams"
                                        :key="item.code"
                                        :value="item.code"
                                    >
                                        {{ item.code }}, {{ item.squad_name }}
                                    </option>
                                </select>
                            </label>
                            <label class="sch-filter">
                                <span>Category</span>
                                <select v-model="category" @change="remember">
                                    <option value="">All categories</option>
                                    <option
                                        v-for="item in categoryOptions"
                                        :key="item"
                                        :value="item"
                                    >
                                        {{ item }}
                                    </option>
                                </select>
                            </label>
                        </div>
                    </div>

                    <p v-if="teams.length > 1" class="sch-lede">
                        All {{ teams.length }} teams take part unless a session
                        lists its teams.
                    </p>
                    <ol v-if="visible.length > 0" class="sch-lanes">
                        <ScheduleRow
                            v-for="(session, index) in visible"
                            :key="`${session.starts_at}-${session.event}-${index}`"
                            :session="session"
                            :state="sessionState(session, nowMs, next)"
                            :teams="teamsByCode"
                            :team-count="teams.length"
                            :now-ms="nowMs"
                        />
                    </ol>
                    <div v-else class="sch-none" role="status">
                        <p class="sch-none-title">
                            No session on this day matches the filters.
                        </p>
                        <button
                            v-if="isFiltered"
                            type="button"
                            class="pub-button"
                            @click="clearFilters"
                        >
                            Show every session
                        </button>
                    </div>

                    <p class="sch-note">
                        The schedule can change. A session whose time or venue
                        moved is marked Rescheduled with the time of the change.
                    </p>
                </div>
            </section>
        </main>

        <LandingFooter :title="title" :branding="branding" />
    </div>
</template>
