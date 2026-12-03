<script setup lang="ts">
import { computed } from 'vue';
import type { PageBranding, PanelKey } from '@/components/landing/branding';
import { credits } from '@/components/landing/content';
import { awardPointsText, formatClock, formatStamp, ordinal } from './snapshot';
import TeamChip from './TeamChip.vue';
import TeamLogo from './TeamLogo.vue';
import type { TvSlide, UpcomingSession } from './tvSlides';
import type { AwardWinner, RecentResult, Team } from './types';
import Wordmark from './Wordmark.vue';

const PARTNERS: PanelKey[] = ['admin', 'organizer', 'tabulator', 'publication'];
const RESULTS_SHOWN = 4;
const AWARDS_SHOWN = 2;
const UPCOMING_SHOWN = 6;
const PODIUM = 3;

const props = withDefaults(
    defineProps<{
        slide: TvSlide;
        branding: PageBranding;
        title: string;
        results: RecentResult[];
        teams: Record<string, Team>;
        nowMs: number;
        awards?: AwardWinner[];
        upcoming?: UpcomingSession[];
    }>(),
    { awards: () => [], upcoming: () => [] },
);

const emit = defineEmits<{ failed: [url: string] }>();

const clock = computed(() => formatClock(new Date(props.nowMs).toISOString()));
const partners = computed(() =>
    PARTNERS.map((key) => ({ key, ...props.branding.panels[key] })),
);
const maker = computed(() => props.branding.panels.admin);
const makerRole = computed(
    () =>
        credits(props.branding).find((credit) => credit.code === 'admin')
            ?.role ?? '',
);
const steps = computed(() => [
    'Volunteers submit results.',
    `${props.branding.panels.tabulator.label} alone verifies them.`,
    'The public ranking shows only verified results, released after a delay.',
]);
const awardees = computed(() =>
    props.awards.slice(0, AWARDS_SHOWN).map((winner) => ({
        winner,
        team: winner.code === null ? null : (props.teams[winner.code] ?? null),
        points: awardPointsText(winner.points),
    })),
);
const latest = computed(() =>
    props.results
        .slice(0, RESULTS_SHOWN - awardees.value.length)
        .map((result) => ({
            result,
            released: formatStamp(result.released_at, props.nowMs),
            podium: result.ranks.slice(0, PODIUM).map((line) => ({
                ...line,
                team: props.teams[line.code] ?? null,
            })),
        })),
);

const coming = computed(() =>
    props.upcoming
        .filter(
            (session) =>
                Date.parse(session.endsAt ?? session.startsAt) > props.nowMs,
        )
        .slice(0, UPCOMING_SHOWN)
        .map((session) => ({
            session,
            time: formatStamp(session.startsAt, props.nowMs),
            isUnderWay: Date.parse(session.startsAt) <= props.nowMs,
            details: [session.label, session.venue]
                .filter((part) => part !== null)
                .join(', '),
        })),
);

function failed(): void {
    if (props.slide.imageUrl !== null) {
        emit('failed', props.slide.imageUrl);
    }
}
</script>

<template>
    <section class="pub-slide" :data-kind="slide.kind" aria-live="off">
        <img
            v-if="slide.kind === 'image' && slide.imageUrl !== null"
            class="pub-slide-image"
            :src="slide.imageUrl"
            :alt="slide.imageAlt ?? ''"
            decoding="async"
            @error="failed"
        />
        <template v-else>
            <header class="pub-slide-mast">
                <Wordmark />
                <p class="pub-slide-edition">{{ title }}</p>
                <p class="pub-slide-clock">
                    <span class="sr-only">Time now </span>{{ clock }}
                </p>
            </header>

            <div v-if="slide.kind === 'latest_results'" class="pub-slide-page">
                <h2 class="pub-slide-title pub-rise">Latest results</h2>
                <ol class="pub-slide-results">
                    <li
                        v-for="(row, index) in latest"
                        :key="`${row.result.event}-${row.result.released_at}`"
                        class="pub-rise"
                        :style="{ '--i': index + 1 }"
                    >
                        <div class="pub-slide-event">
                            <h3>{{ row.result.event }}</h3>
                            <p>
                                {{ row.result.category }}. Released
                                {{ row.released
                                }}<template v-if="row.result.corrected"
                                    >.
                                    <span class="pub-tag"
                                        >Corrected</span
                                    ></template
                                >
                            </p>
                        </div>
                        <ol class="pub-slide-podium">
                            <li
                                v-for="place in row.podium"
                                :key="place.code"
                                :data-rank="place.rank"
                            >
                                <span class="pub-slide-place">{{
                                    ordinal(place.rank)
                                }}</span>
                                <TeamLogo
                                    v-if="place.team !== null"
                                    :team="place.team"
                                />
                                <span class="pub-slide-team">
                                    <TeamChip
                                        :code="place.code"
                                        :colors="place.team?.colors ?? null"
                                    />
                                    <span>{{
                                        place.team?.squad_name ?? place.code
                                    }}</span>
                                </span>
                            </li>
                        </ol>
                    </li>
                    <li
                        v-for="(row, index) in awardees"
                        :key="`${row.winner.event}-${row.winner.award}`"
                        class="pub-rise"
                        :style="{ '--i': latest.length + index + 1 }"
                    >
                        <div class="pub-slide-event">
                            <h3>{{ row.winner.award }}</h3>
                            <p>
                                {{ row.winner.event
                                }}<template v-if="row.points !== null"
                                    >.
                                    <span class="pub-tag">{{
                                        row.points
                                    }}</span></template
                                >
                            </p>
                        </div>
                        <ol class="pub-slide-podium">
                            <li>
                                <TeamLogo
                                    v-if="row.team !== null"
                                    :team="row.team"
                                />
                                <span class="pub-slide-team">
                                    <TeamChip
                                        v-if="row.winner.code !== null"
                                        :code="row.winner.code"
                                        :colors="row.team?.colors ?? null"
                                    />
                                    <span v-if="row.winner.name !== null">{{
                                        row.winner.name
                                    }}</span>
                                </span>
                            </li>
                        </ol>
                    </li>
                </ol>
            </div>

            <div
                v-else-if="slide.kind === 'upcoming_events'"
                class="pub-slide-page"
            >
                <h2 class="pub-slide-title pub-rise">Coming up</h2>
                <ol v-if="coming.length > 0" class="pub-slide-upcoming">
                    <li
                        v-for="(row, index) in coming"
                        :key="`${row.session.event}-${row.session.startsAt}-${row.session.label}`"
                        class="pub-rise"
                        :style="{ '--i': index + 1 }"
                    >
                        <time
                            class="pub-slide-time"
                            :datetime="row.session.startsAt"
                            >{{ row.time }}</time
                        >
                        <div class="pub-slide-event">
                            <h3>{{ row.session.event }}</h3>
                            <p
                                v-if="
                                    row.details !== '' ||
                                    row.isUnderWay ||
                                    !row.session.isOpenToPublic
                                "
                            >
                                {{ row.details }}
                                <span v-if="row.isUnderWay" class="pub-tag"
                                    >Under way</span
                                >
                                <span
                                    v-if="!row.session.isOpenToPublic"
                                    class="pub-tag"
                                    >Closed to the public</span
                                >
                            </p>
                        </div>
                    </li>
                </ol>
                <p v-else class="pub-slide-lede pub-rise">
                    Nothing else is scheduled today.
                </p>
            </div>

            <div v-else-if="slide.kind === 'sems_intro'" class="pub-slide-page">
                <h2 class="pub-slide-title pub-slide-title-xl pub-rise">
                    SEMS, the Scoring and Event Monitoring System
                </h2>
                <ol class="pub-slide-steps">
                    <li
                        v-for="(step, index) in steps"
                        :key="index"
                        class="pub-rise"
                        :style="{ '--i': index + 1 }"
                    >
                        <span class="pub-slide-step" aria-hidden="true">{{
                            index + 1
                        }}</span>
                        <p>{{ step }}</p>
                    </li>
                </ol>
            </div>

            <div v-else-if="slide.kind === 'partners'" class="pub-slide-page">
                <h2 class="pub-slide-title pub-rise">
                    An official partnership of
                </h2>
                <ul class="pub-slide-partners">
                    <li
                        v-for="(partner, index) in partners"
                        :key="partner.key"
                        class="pub-rise"
                        :style="{ '--i': index + 1 }"
                    >
                        <span class="pub-slide-plate">
                            <img
                                v-if="partner.logo_url !== null"
                                :src="partner.logo_url"
                                :alt="`${partner.name} logo`"
                                width="160"
                                height="160"
                            />
                        </span>
                        <strong>{{ partner.label }}</strong>
                        <span>{{ partner.name }}</span>
                    </li>
                </ul>
            </div>

            <div
                v-else-if="slide.kind === 'credits'"
                class="pub-slide-page pub-slide-credit"
            >
                <span class="pub-slide-plate pub-rise">
                    <img
                        v-if="maker.logo_url !== null"
                        :src="maker.logo_url"
                        :alt="`${maker.name} logo`"
                        width="160"
                        height="160"
                    />
                </span>
                <div>
                    <h2 class="pub-slide-maker pub-rise" style="--i: 1">
                        <span>Made by</span> {{ maker.label }}
                    </h2>
                    <p class="pub-slide-lede pub-rise" style="--i: 2">
                        {{ maker.name }}
                    </p>
                    <p class="pub-slide-note pub-rise" style="--i: 3">
                        {{ makerRole }}
                    </p>
                </div>
            </div>
        </template>
    </section>
</template>
