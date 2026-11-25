<script setup lang="ts">
import { ref, watch } from 'vue';
import type { Team } from './types';

const props = defineProps<{
    team: Team;
}>();

const isBroken = ref(false);

watch(
    () => props.team.logo,
    () => {
        isBroken.value = false;
    },
);
</script>

<template>
    <span class="pub-crest" aria-hidden="true"
        ><img
            v-if="team.logo && !isBroken"
            class="pub-crest-art"
            :src="team.logo"
            alt=""
            width="128"
            height="128"
            decoding="async"
            @error="isBroken = true"
        /><span v-else class="pub-crest-code">{{ team.code }}</span></span
    >
</template>
