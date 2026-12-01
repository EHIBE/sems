<script setup lang="ts">
import { computed } from 'vue';
import { formatStamp, revealCountdown } from './snapshot';
import type { Curtain } from './types';

const props = defineProps<{
    curtain: Curtain;
    nowMs: number;
}>();

const isAnonymous = computed(() => props.curtain.mode === 'anonymous');
const revealAt = computed(() =>
    props.curtain.reveal_at === null
        ? ''
        : formatStamp(props.curtain.reveal_at, props.nowMs),
);
const countdown = computed(() =>
    props.curtain.reveal_at === null
        ? ''
        : revealCountdown(props.curtain.reveal_at, props.nowMs),
);
</script>

<template>
    <div class="pub-curtain" :data-mode="curtain.mode" data-curtain>
        <p class="pub-curtain-kicker">
            <svg
                width="18"
                height="18"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path
                    d="M3 3l18 18M10.6 5.1A9.8 9.8 0 0 1 12 5c5 0 9 4.5 10 7a13 13 0 0 1-3 4.2M6.6 6.6A13.3 13.3 0 0 0 2 12c1 2.5 5 7 10 7a9.6 9.6 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2"
                />
            </svg>
            {{
                isAnonymous
                    ? 'Teams hidden for the final reveal'
                    : 'Standings hidden for the final reveal'
            }}
        </p>
        <p class="pub-curtain-headline">{{ curtain.headline }}</p>
        <p v-if="curtain.message !== null" class="pub-curtain-message">
            {{ curtain.message }}
        </p>
        <p
            v-if="curtain.reveal_at !== null"
            class="pub-curtain-reveal"
            data-reveal
        >
            Reveal at
            <time :datetime="curtain.reveal_at">{{ revealAt }}</time
            >, Manila time.
            <span class="pub-curtain-count">{{ countdown }}</span>
        </p>
        <a
            v-if="curtain.follow_url !== undefined"
            class="pub-curtain-follow"
            :href="curtain.follow_url"
            target="_blank"
            rel="noopener noreferrer"
            data-follow
        >
            See the official results on The Voice Publication
            <svg
                width="18"
                height="18"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M7 17 17 7M8 7h9v9" />
            </svg>
            <span class="sr-only">(opens in a new tab)</span>
        </a>
    </div>
</template>
