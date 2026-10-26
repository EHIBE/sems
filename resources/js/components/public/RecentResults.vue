<script setup lang="ts">
import { computed, ref } from 'vue';
import { describeRanks, formatStamp, previousRanksFor } from './snapshot';
import TeamChip from './TeamChip.vue';
import type { Department, RecentResult } from './types';

const FIRST_SHOWN = 6;

const props = defineProps<{
    results: RecentResult[];
    departments: Record<string, Department>;
    nowMs: number;
}>();

const showAll = ref(false);

const shown = computed(() =>
    showAll.value ? props.results : props.results.slice(0, FIRST_SHOWN),
);
const hidden = computed(() => props.results.length - FIRST_SHOWN);
</script>

<template>
    <div class="pub-results-list">
        <ol id="results-list" class="pub-results">
            <li
                v-for="result in shown"
                :key="`${result.event}-${result.released_at}`"
                class="pub-result"
            >
                <div class="pub-result-head">
                    <h3 class="pub-h3">{{ result.event }}</h3>
                    <p class="pub-meta">
                        {{ result.category }}. Released
                        <time :datetime="result.released_at">{{
                            formatStamp(result.released_at, nowMs)
                        }}</time>
                    </p>
                    <span
                        v-if="result.corrected"
                        class="pub-tag pub-tag-corrected"
                        >Corrected
                        <time :datetime="result.released_at">{{
                            formatStamp(result.released_at, nowMs)
                        }}</time></span
                    >
                </div>
                <ol class="pub-places">
                    <li
                        v-for="line in result.ranks"
                        :key="`${line.rank}-${line.code}`"
                        class="pub-place"
                    >
                        <span class="pub-place-rank"
                            ><span class="sr-only">Rank </span
                            >{{ line.rank }}</span
                        >
                        <TeamChip
                            :code="line.code"
                            :colors="departments[line.code]?.colors ?? null"
                        />
                        <span class="pub-place-team">{{
                            departments[line.code]?.team_name ?? line.code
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
