<script setup lang="ts">
import { buttonVariants, EmptyState } from '@trackbase/ui';
import { RouterLink } from 'vue-router';
import AppFrame from './AppFrame.vue';
</script>

<template>
    <AppFrame title="Not found">
        <EmptyState
            title="This page does not exist"
            description="The link may be old. Go back to your events."
        >
            <RouterLink
                :to="{ name: 'home' }"
                :class="buttonVariants({ variant: 'primary' })"
            >
                My events
            </RouterLink>
        </EmptyState>
    </AppFrame>
</template>
