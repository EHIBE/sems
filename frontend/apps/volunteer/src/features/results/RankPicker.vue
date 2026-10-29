<script setup lang="ts">
import type { EventEntry } from '@sems/api-client';
import { DepartmentChip, LaneList, LaneRow, RankPlate } from '@sems/ui';
import { computed } from 'vue';
import { ordinal } from '../../shared/format';
import type { EntryDraft } from './draft';
import { buildPlaceBoard } from './places';
import { competingEntries } from './ranking';
import { describeRanking } from './rankSummary';
import type { EntryErrors } from './validation';

const props = defineProps<{
    entries: readonly EventEntry[];
    drafts: readonly EntryDraft[];
    errors: Record<number, EntryErrors>;
    serverErrors: Record<number, string[]>;
}>();

const emit = defineEmits<{
    rank: [entryId: number, rank: number | null];
}>();

interface Team {
    entry: EventEntry;
    rank: number | null;
    name: string;
}

const teams = computed<Team[]>(() => {
    const competing = new Map(
        competingEntries(props.drafts).map((draft) => [draft.entryId, draft]),
    );

    return props.entries.flatMap((entry) => {
        const draft = competing.get(entry.id);

        return draft === undefined
            ? []
            : [
                  {
                      entry,
                      rank: draft.rank,
                      name: `${entry.department_code} ${entry.team_name}`,
                  },
              ];
    });
});
const board = computed(() => buildPlaceBoard(props.drafts));
const summary = computed(() => describeRanking(props.drafts));
const problems = computed(() =>
    teams.value.flatMap((team) => {
        const message = messageOf(team.entry.id);

        return message === null ? [] : [{ team, message }];
    }),
);

function namesAt(rank: number): string {
    return teams.value
        .filter((team) => team.rank === rank)
        .map((team) => team.name)
        .join(' and ');
}

function placeLine(rank: number, skipped: boolean): string {
    const names = namesAt(rank);

    if (names !== '') {
        return names;
    }

    return skipped
        ? 'No team. The tie above uses this place.'
        : `Tap the team that finished ${ordinal(rank)}.`;
}

function plateVariant(
    rank: number,
    filled: boolean,
): 'default' | 'next' | 'open' {
    if (filled) {
        return 'default';
    }

    return board.value.next === rank ? 'next' : 'open';
}

function pick(team: Team, rank: number): void {
    emit('rank', team.entry.id, team.rank === rank ? null : rank);
}

function buttonLabel(team: Team, rank: number): string {
    const base = `${team.name}, ${ordinal(rank)} place`;

    if (team.rank === null || team.rank === rank) {
        return base;
    }

    return `${base}. Now ${ordinal(team.rank)}, tap to move`;
}

function messageOf(entryId: number): string | null {
    return (
        props.errors[entryId]?.rank ?? props.serverErrors[entryId]?.[0] ?? null
    );
}
</script>

<template>
    <div class="grid gap-3">
        <p
            class="text-base font-semibold"
            :class="summary.tone === 'warning' ? 'text-warning-ink' : 'text-fg'"
            data-testid="rank-summary"
            role="status"
        >
            {{ summary.text }}
        </p>
        <p class="text-fg-muted text-base">
            Go down the sheet. For each place, tap the team that finished there.
            Tap two teams on one place for a tie.
        </p>
        <LaneList label="Places">
            <LaneRow
                v-for="place in board.places"
                :key="place.rank"
                :data-place="place.rank"
                :data-next="board.next === place.rank ? 'true' : undefined"
                align="start"
            >
                <template #leading>
                    <RankPlate
                        :rank="ordinal(place.rank)"
                        :label="`${ordinal(place.rank)} place`"
                        :variant="
                            plateVariant(place.rank, place.entryIds.length > 0)
                        "
                        size="lg"
                        class="text-xl"
                    />
                </template>
                <div
                    role="group"
                    :aria-labelledby="`place-${place.rank}`"
                    class="grid gap-2"
                >
                    <p
                        :id="`place-${place.rank}`"
                        class="text-base leading-snug"
                        :class="
                            place.entryIds.length > 0
                                ? 'text-fg font-bold'
                                : 'text-fg-muted'
                        "
                    >
                        <span class="sr-only"
                            >{{ ordinal(place.rank) }} place.
                        </span>
                        {{ placeLine(place.rank, place.skipped) }}
                    </p>
                    <div
                        class="grid grid-cols-[repeat(auto-fill,minmax(4.25rem,1fr))] gap-2"
                    >
                        <button
                            v-for="team in teams"
                            :key="team.entry.id"
                            type="button"
                            :aria-pressed="team.rank === place.rank"
                            :aria-label="buttonLabel(team, place.rank)"
                            :data-rank-option="place.rank"
                            :data-place-entry="team.entry.id"
                            :class="[
                                'ease-sems min-h-14 min-w-14 cursor-pointer rounded-sm border px-2 py-1 text-lg leading-tight font-extrabold tabular-nums transition-colors duration-120',
                                team.rank === place.rank
                                    ? 'border-app-accent-edge bg-app-accent text-app-accent-ink'
                                    : team.rank !== null
                                      ? 'border-border-subtle bg-sunken text-fg-muted'
                                      : 'border-border bg-bib text-bib-ink hover:bg-sunken',
                            ]"
                            @click="pick(team, place.rank)"
                        >
                            <span class="block">{{
                                team.entry.department_code
                            }}</span>
                            <span
                                v-if="
                                    team.rank !== null &&
                                    team.rank !== place.rank
                                "
                                aria-hidden="true"
                                class="text-fg block text-sm font-bold"
                                >{{ ordinal(team.rank) }}</span
                            >
                        </button>
                    </div>
                </div>
            </LaneRow>
        </LaneList>
        <ul
            v-if="problems.length > 0"
            class="grid gap-2"
            aria-label="Teams to fix"
        >
            <li
                v-for="problem in problems"
                :key="problem.team.entry.id"
                :data-entry="problem.team.entry.id"
                class="border-danger/50 bg-danger-bg rounded-control flex flex-wrap items-center gap-x-3 gap-y-1 border p-3"
            >
                <DepartmentChip
                    :code="problem.team.entry.department_code"
                    :name="problem.team.entry.team_name"
                />
                <span class="text-danger-ink text-base font-semibold">{{
                    problem.message
                }}</span>
            </li>
        </ul>
    </div>
</template>
