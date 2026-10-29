<script setup lang="ts">
import { SEMS_WORDMARK } from '@sems/ui/brand';
</script>

<template>
    <svg
        class="pub-wordmark"
        role="img"
        aria-label="SEMS"
        :viewBox="SEMS_WORDMARK.viewBox"
        :width="SEMS_WORDMARK.width"
        :height="SEMS_WORDMARK.height"
    >
        <path fill="currentColor" :d="SEMS_WORDMARK.body" />
        <path class="pub-wordmark-lead" :d="SEMS_WORDMARK.lead" />
    </svg>
</template>
