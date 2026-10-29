<script setup lang="ts">
import { computed } from 'vue';
import { stripePaint } from './colors';
import type { ColorTokens } from './types';

const props = defineProps<{
    code: string;
    colors: ColorTokens | null;
}>();

const stripe = computed(() => stripePaint(props.colors));
</script>

<template>
    <span class="pub-bib"
        ><span class="pub-bib-stripe" :style="stripe"></span
        ><span class="pub-bib-code">{{ code }}</span></span
    >
</template>
