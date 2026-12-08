<template>
    <ol class="pub-lanes" aria-hidden="true" data-skeleton>
        <li
            v-for="index in 5"
            :key="index"
            class="pub-lane pub-skeleton-lane"
            :style="{ '--p': (1 - (index - 1) * 0.18).toFixed(2) }"
        >
            <span class="pub-lane-rank">{{ index }}</span>
            <div class="pub-track">
                <span class="pub-run">
                    <span class="pub-lane-bar pub-skeleton"></span>
                </span>
                <span class="pub-skeleton pub-skeleton-points"></span>
            </div>
            <span class="pub-skeleton pub-skeleton-line"></span>
        </li>
    </ol>
</template>
