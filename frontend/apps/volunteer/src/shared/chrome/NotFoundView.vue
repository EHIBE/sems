<script setup lang="ts">
import { buttonVariants, ErrorState } from '@trackbase/ui';
import { MapPinOff } from 'lucide-vue-next';
import { RouterLink } from 'vue-router';
import AppFrame from './AppFrame.vue';
</script>

<template>
    <AppFrame title="Not found">
        <ErrorState
            title="This page does not exist"
            description="The link may be old. Go back to your events."
            :icon="MapPinOff"
        >
            <RouterLink
                :to="{ name: 'home' }"
                :class="
                    buttonVariants({
                        variant: 'primary',
                        size: 'lg',
                        class: 'w-full max-w-xs',
                    })
                "
            >
                My events
            </RouterLink>
        </ErrorState>
    </AppFrame>
</template>
