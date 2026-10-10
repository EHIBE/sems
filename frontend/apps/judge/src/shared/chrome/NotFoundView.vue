<script setup lang="ts">
import { buttonVariants, ErrorState } from '@trackbase/ui';
import { SearchX } from 'lucide-vue-next';
import { RouterLink } from 'vue-router';
import AuthFrame from './AuthFrame.vue';
</script>

<template>
    <AuthFrame title="Not found">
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
                        block: true,
                    })
                "
            >
                Go to my rounds
            </RouterLink>
        </ErrorState>
    </AuthFrame>
</template>
