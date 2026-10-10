<script setup lang="ts">
import { computed, defineAsyncComponent } from 'vue';
import { RouterView } from 'vue-router';
import { useSyncStore } from './features/outbox/useSyncStore';
import { useRouteFailure } from './shared/useRouteFailure';

const RouteFailure = defineAsyncComponent(
    () => import('./shared/chrome/RouteFailure.vue'),
);
const sync = useSyncStore();
const { failedPath, retry } = useRouteFailure();

const offline = computed(() => !sync.online);
const title = computed(() =>
    offline.value ? 'You are offline' : 'This screen did not load',
);
const description = computed(() =>
    offline.value
        ? 'This screen is not on your phone yet. Your scores are saved here and are sent when the signal is back.'
        : 'The screen could not be loaded. Your scores are saved on this device. Check your signal and try again.',
);

function onRetry(): void {
    void retry();
}
</script>

<template>
    <RouteFailure
        v-if="failedPath !== null"
        :title="title"
        :description="description"
        @retry="onRetry"
    />
    <RouterView v-else />
</template>
