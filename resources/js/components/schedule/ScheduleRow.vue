<script setup lang="ts">
import { computed } from 'vue';
import { formatClock12, formatStamp } from '@/components/public/snapshot';
import TeamChip from '@/components/public/TeamChip.vue';
import TeamLogo from '@/components/public/TeamLogo.vue';
import type { Team } from '@/components/public/types';
import {
    durationLabel,
    type ScheduleSession,
    type SessionState,
} from './schedule';

const STATE_LABELS: Record<SessionState, string> = {
    done: 'Done',
    now: 'Now',
    started: 'Started',
    next: 'Up next',
    later: '',
};

const props = defineProps<{
    session: ScheduleSession;
    state: SessionState;
    teams: Record<string, Team>;
    teamCount: number;
    nowMs: number;
}>();

const duration = computed(() => durationLabel(props.session));
const isEveryTeam = computed(
    () => props.teamCount > 1 && props.session.teams.length === props.teamCount,
);
const entered = computed(() =>
    props.session.teams.flatMap((code) => {
        const team = props.teams[code];

        return team === undefined ? [] : [team];
    }),
);
const headToHead = computed(() => {
    const sides = props.session.sides ?? [];

    if (sides.length === 2) {
        return sides.map((side) => ({
            label: side.label,
            team: side.team === null ? undefined : props.teams[side.team],
        }));
    }

    return props.session.matchup === true && entered.value.length === 2
        ? entered.value.map((team) => ({ label: team.code, team }))
        : null;
});
const spansDays = computed(() => (props.session.days ?? '').includes(' to '));
</script>

<template>
    <li class="sch-lane" :data-state="state">
        <p class="sch-when">
            <time class="sch-start" :datetime="session.starts_at">{{
                formatClock12(session.starts_at)
            }}</time>
            <span v-if="session.ends_at !== null" class="sch-until"
                >to
                <time :datetime="session.ends_at">{{
                    formatClock12(session.ends_at)
                }}</time></span
            >
            <span v-if="duration !== ''" class="sch-length">{{
                duration
            }}</span>
            <span v-else class="sch-length">End time to be announced</span>
        </p>
        <div class="sch-what">
            <h3 class="sch-event">
                {{ session.event
                }}<span v-if="session.label !== null" class="sch-label">{{
                    session.label
                }}</span>
            </h3>
            <p class="sch-meta">
                <span class="sch-venue">
                    <svg
                        width="16"
                        height="16"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path
                            d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"
                        />
                        <circle cx="12" cy="9.5" r="2.5" />
                    </svg>
                    <span class="sr-only">Venue: </span
                    >{{ session.venue ?? 'Venue to be announced' }}</span
                ><span class="sch-kind"
                    >{{
                        session.scored
                            ? session.category
                            : `${session.category}, not scored`
                    }}<template v-if="spansDays">
                        · {{ session.days }}</template
                    ></span
                >
            </p>
            <p v-if="headToHead !== null" class="sch-match">
                <template
                    v-for="(entry, side) in headToHead"
                    :key="`${side}-${entry.label}`"
                    ><span v-if="side === 1" class="sch-vs"
                        ><span aria-hidden="true">vs</span
                        ><span class="sr-only"> against </span></span
                    ><span
                        class="sch-side"
                        :data-side="side === 0 ? 'home' : 'away'"
                        :data-pending="entry.team === undefined ? '' : null"
                        ><TeamLogo
                            v-if="entry.team !== undefined"
                            :team="entry.team"
                        /><span class="sch-side-name"
                            ><span class="sch-side-code">{{
                                entry.team?.code ?? entry.label
                            }}</span
                            ><span
                                v-if="entry.team !== undefined"
                                class="sch-side-squad"
                                >{{ entry.team.squad_name }}</span
                            ></span
                        ></span
                    ></template
                >
            </p>
            <ul
                v-else-if="!isEveryTeam && entered.length > 0"
                class="sch-teams"
                aria-label="Teams"
            >
                <li v-for="team in entered" :key="team.code" class="sch-team">
                    <TeamLogo :team="team" />
                    <TeamChip :code="team.code" :colors="team.colors" />
                    <span>{{ team.squad_name }}</span>
                </li>
            </ul>
            <p v-else-if="!isEveryTeam && session.scored" class="sch-all">
                Teams to be announced
            </p>
        </div>
        <p
            v-if="
                state !== 'later' ||
                session.rescheduled_at !== null ||
                session.open_to_public === false
            "
            class="sch-status"
        >
            <span
                v-if="session.open_to_public === false"
                class="pub-tag sch-tag"
                data-state="closed"
                ><svg
                    width="14"
                    height="14"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <rect x="5" y="11" width="14" height="10" rx="2" />
                    <path d="M8 11V7a4 4 0 0 1 8 0v4" /></svg
                >Closed to the public</span
            >
            <span
                v-if="state !== 'later'"
                class="pub-tag sch-tag"
                :data-state="state"
                >{{ STATE_LABELS[state] }}</span
            >
            <span
                v-if="session.rescheduled_at !== null"
                class="pub-tag sch-tag"
                data-state="rescheduled"
                >Rescheduled
                <time :datetime="session.rescheduled_at">{{
                    formatStamp(session.rescheduled_at, nowMs)
                }}</time></span
            >
        </p>
    </li>
</template>
