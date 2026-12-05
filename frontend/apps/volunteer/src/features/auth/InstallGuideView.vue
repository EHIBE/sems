<script setup lang="ts">
import { buttonVariants, InstallGuide } from '@sems/ui';
import { RouterLink } from 'vue-router';
import AuthFrame from '../../shared/chrome/AuthFrame.vue';
</script>

<template>
    <AuthFrame
        wide
        title="Install the app"
        subtitle="Put SEMS Volunteer on your home screen"
    >
        <div class="grid gap-6">
            <InstallGuide app-name="SEMS Volunteer" />
            <RouterLink
                :to="{ name: 'account' }"
                :class="buttonVariants({ variant: 'secondary', block: true })"
            >
                Back
            </RouterLink>
        </div>
    </AuthFrame>
</template>
