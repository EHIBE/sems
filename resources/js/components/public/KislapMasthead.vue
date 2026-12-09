<script setup lang="ts">
import { EVENT_IDENTITY } from '@/components/landing/content';

defineProps<{ compact?: boolean }>();
</script>

<template>
    <header class="pub-poster" :data-compact="compact || undefined">
        <div class="pub-burst" aria-hidden="true">
            <span class="pub-burst-rays"></span>
            <span class="pub-burst-prism"></span>
        </div>
        <p class="pub-poster-edition">Vivomarista 2026</p>
        <p class="pub-poster-mark">
            {{ EVENT_IDENTITY.mark }}<span>{{ EVENT_IDENTITY.year }}</span>
        </p>
        <p class="pub-poster-line">{{ EVENT_IDENTITY.tagline }}</p>
        <p class="pub-poster-dates">
            <time :datetime="EVENT_IDENTITY.startsOn">{{
                EVENT_IDENTITY.dates
            }}</time>
        </p>
    </header>
</template>
