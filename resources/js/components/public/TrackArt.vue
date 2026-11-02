<script setup lang="ts">
const LANES = [0, 1, 2, 3, 4, 5];
const STEP = 22;

function bend(lane: number): string {
    const inset = lane * STEP;
    const top = 20 + inset;
    const radius = 220 - inset;

    return `M 470 ${top} H ${250} A ${radius} ${radius} 0 0 0 ${250} ${top + radius * 2} H 470`;
}
</script>

<template>
    <svg
        class="pub-track-art"
        viewBox="0 0 470 480"
        fill="none"
        aria-hidden="true"
        focusable="false"
    >
        <path
            v-for="lane in LANES"
            :key="lane"
            class="pub-track-line"
            :style="{ '--l': lane }"
            :d="bend(lane)"
            pathLength="1"
        />
        <path class="pub-track-start" d="M 400 20 V 130" pathLength="1" />
    </svg>
</template>
