<script setup lang="ts">
import { computed, ref } from 'vue';
import { formatStamp } from './snapshot';
import TeamChip from './TeamChip.vue';
import type { Department, RecentResult } from './types';

const LIMIT = 8;
const MIN_TO_SCROLL = 3;
const SECONDS_PER_ITEM = 9;

const props = defineProps<{
    results: RecentResult[];
    departments: Record<string, Department>;
    nowMs: number;
}>();

const paused = ref(false);

const items = computed(() => props.results.slice(0, LIMIT));
const moving = computed(() => items.value.length >= MIN_TO_SCROLL);
const duration = computed(() => `${items.value.length * SECONDS_PER_ITEM}s`);

function podium(result: RecentResult): RecentResult['ranks'] {
    return result.ranks.slice(0, 3);
}
</script>

<template>
    <section
        aria-label="Latest released results"
        class="pub-ticker pub-rise"
        :class="moving ? 'pub-ticker-animated' : 'pub-ticker-static'"
        :data-paused="paused ? '' : undefined"
        :style="{ '--i': 3, '--pub-ticker-time': duration }"
        data-ticker
    >
        <span class="pub-ticker-label">Latest</span>
        <div class="pub-ticker-view">
            <div class="pub-ticker-track">
                <ul
                    v-for="copy in moving ? 2 : 1"
                    :key="copy"
                    class="pub-ticker-list"
                    :aria-hidden="copy === 2 ? 'true' : undefined"
                >
                    <li
                        v-for="result in items"
                        :key="`${result.event}-${result.released_at}`"
                        class="pub-ticker-item"
                    >
                        <span class="pub-ticker-event">{{ result.event }}</span>
                        <span
                            v-for="line in podium(result)"
                            :key="`${line.rank}-${line.code}`"
                            class="pub-ticker-line"
                        >
                            <span class="pub-ticker-rank"
                                ><span class="sr-only">Rank </span
                                >{{ line.rank }}</span
                            >
                            <TeamChip
                                :code="line.code"
                                :colors="departments[line.code]?.colors ?? null"
                            />
                        </span>
                        <span
                            v-if="result.corrected"
                            class="pub-tag pub-tag-corrected"
                            >Corrected</span
                        >
                        <span class="pub-ticker-when"
                            ><time :datetime="result.released_at">{{
                                formatStamp(result.released_at, nowMs)
                            }}</time></span
                        >
                    </li>
                </ul>
            </div>
        </div>
        <button
            v-if="moving"
            type="button"
            class="pub-button pub-ticker-control"
            :aria-pressed="paused"
            @click="paused = !paused"
        >
            Pause
        </button>
    </section>
</template>
