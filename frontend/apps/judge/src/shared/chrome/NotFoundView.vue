<script setup lang="ts">
import { buttonVariants, ErrorState } from '@trackbase/ui';
import { SearchX } from 'lucide-vue-next';
import { RouterLink } from 'vue-router';
import AppFrame from './AppFrame.vue';
</script>

<template>
    <AppFrame title="Not found">
        <ErrorState
            title="This page does not exist"
            description="Check the address, or go back to your rounds."
            :icon="SearchX"
        >
            <RouterLink
                :to="{ name: 'home', query: { list: '1' } }"
                :class="
                    buttonVariants({
                        variant: 'primary',
                        size: 'lg',
                        class: 'w-full max-w-xs',
                    })
                "
            >
                Go to my rounds
            </RouterLink>
        </ErrorState>
    </AppFrame>
</template>
