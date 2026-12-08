<script setup lang="ts">
import { computed, ref } from 'vue';
import {
    awardPointsText,
    describeRanks,
    formatStamp,
    isFreshRelease,
    previousRanksFor,
} from './snapshot';
import TeamChip from './TeamChip.vue';
import type { AwardWinner, Team, RecentResult } from './types';

const FIRST_SHOWN = 6;
const PODIUM = 3;

const props = withDefaults(
    defineProps<{
        results: RecentResult[];
        teams: Record<string, Team>;
        nowMs: number;
        awards?: AwardWinner[];
    }>(),
    { awards: () => [] },
);

const showAll = ref(false);

const shown = computed(() =>
    showAll.value ? props.results : props.results.slice(0, FIRST_SHOWN),
);
const hidden = computed(() => props.results.length - FIRST_SHOWN);

function barHeight(rank: number, result: RecentResult): string {
    const lowest = Math.max(...result.ranks.map((line) => line.rank), 1);

    return ((lowest - rank + 1) / lowest).toFixed(3);
}

function isFresh(result: RecentResult): boolean {
    return isFreshRelease(result.released_at, props.nowMs);
}
</script>

<template>
    <div class="pub-results-list">
        <template v-if="awards.length > 0">
            <h3 class="pub-h3">Awards</h3>
            <ol class="pub-results" aria-label="Awards">
                <li
                    v-for="winner in awards"
                    :key="`${winner.event}-${winner.award}`"
                    class="pub-result"
                >
                    <span class="pub-result-dot" aria-hidden="true"></span>
                    <div class="pub-result-head">
                        <h4 class="pub-h3">{{ winner.award }}</h4>
                        <p class="pub-meta">{{ winner.event }}</p>
                        <span
                            v-if="awardPointsText(winner.points) !== null"
                            class="pub-tag"
                            >{{ awardPointsText(winner.points) }}</span
                        >
                    </div>
                    <ol class="pub-places">
                        <li class="pub-place">
                            <TeamChip
                                v-if="winner.code !== null"
                                :code="winner.code"
                                :colors="teams[winner.code]?.colors ?? null"
                            />
                            <span class="pub-place-team">{{
                                [
                                    winner.name,
                                    winner.code === null
                                        ? null
                                        : (teams[winner.code]?.squad_name ??
                                          winner.code),
                                ]
                                    .filter((part) => part !== null)
                                    .join(', ')
                            }}</span>
                        </li>
                    </ol>
                </li>
            </ol>
        </template>
        <ol id="results-list" class="pub-results">
            <li
                v-for="result in shown"
                :key="`${result.event}-${result.released_at}`"
                class="pub-result"
                :data-fresh="isFresh(result) ? '' : undefined"
            >
                <span class="pub-result-dot" aria-hidden="true"></span>
                <div class="pub-result-head">
                    <h3 class="pub-h3">{{ result.event }}</h3>
                    <p class="pub-meta">
                        {{ result.category }}. Released
                        <time :datetime="result.released_at">{{
                            formatStamp(result.released_at, nowMs)
                        }}</time>
                    </p>
                    <span v-if="isFresh(result)" class="pub-tag pub-tag-fresh"
                        >Just released</span
                    >
                    <span
                        v-if="result.corrected"
                        class="pub-tag pub-tag-corrected"
                        >Corrected
                        <time :datetime="result.released_at">{{
                            formatStamp(result.released_at, nowMs)
                        }}</time></span
                    >
                </div>
                <ol
                    class="pub-places pub-chart"
                    :aria-label="`Final ranks for ${result.event}`"
                >
                    <li
                        v-for="(line, index) in result.ranks"
                        :key="`${line.rank}-${line.code}`"
                        class="pub-place"
                        :data-podium="index < PODIUM ? index + 1 : undefined"
                        :style="{ '--h': barHeight(line.rank, result) }"
                    >
                        <span class="pub-place-rank"
                            ><span class="sr-only">Rank </span
                            >{{ line.rank }}</span
                        >
                        <span class="pub-place-bar" aria-hidden="true"></span>
                        <TeamChip
                            :code="line.code"
                            :colors="teams[line.code]?.colors ?? null"
                        />
                        <span class="pub-place-team">{{
                            teams[line.code]?.squad_name ?? line.code
                        }}</span>
                    </li>
                </ol>
                <p
                    v-if="previousRanksFor(result, nowMs).length > 0"
                    class="pub-previous"
                >
                    Previous ranks:
                    {{ describeRanks(previousRanksFor(result, nowMs)) }}
                </p>
            </li>
        </ol>
        <button
            v-if="hidden > 0"
            type="button"
            class="pub-button pub-more"
            aria-controls="results-list"
            :aria-expanded="showAll"
            @click="showAll = !showAll"
        >
            {{
                showAll
                    ? 'Show the latest 6 only'
                    : `Show ${hidden} earlier ${hidden === 1 ? 'result' : 'results'}`
            }}
        </button>
    </div>
</template>
