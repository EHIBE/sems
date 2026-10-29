<template>
    <div class="pub-lanes" aria-hidden="true" data-skeleton>
        <div
            v-for="index in 5"
            :key="index"
            class="pub-lane pub-skeleton-lane"
            :style="{ '--p': (1 - (index - 1) * 0.18).toFixed(2) }"
        >
            <span class="pub-lane-rank">{{ index }}</span>
            <span class="pub-run">
                <span class="pub-bibplate pub-skeleton"></span>
            </span>
            <span class="pub-skeleton pub-skeleton-points"></span>
            <span class="pub-skeleton pub-skeleton-line"></span>
        </div>
    </div>
</template>
