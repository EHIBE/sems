<script setup lang="ts">
import { OfflinePage } from '@trackbase/ui';

defineProps<{ title: string; description: string }>();

const emit = defineEmits<{ retry: [] }>();
</script>

<template>
    <OfflinePage
        app-label="Judge"
        :title="title"
        :description="description"
        data-testid="route-failure"
        @retry="emit('retry')"
    />
</template>
