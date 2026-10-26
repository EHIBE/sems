<script setup lang="ts">
import { formatPoints } from './snapshot';

defineProps<{
    value: number;
}>();
</script>

<template>
    <span class="pub-points" data-points>{{ formatPoints(value) }}</span>
</template>
