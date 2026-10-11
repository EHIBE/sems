<script setup lang="ts">
import { OfflinePage } from '@trackbase/ui';

function retry(): void {
    globalThis.location.reload();
}
</script>

<template>
    <OfflinePage
        app-label="Volunteer"
        title="This screen is not on your phone yet"
        description="You are offline and this screen was never opened here. Work you saved is safe. Connect once and try again."
        action-label="Try again"
        @retry="retry"
    />
</template>
