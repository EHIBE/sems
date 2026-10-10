<script setup lang="ts">
import {
    Alert,
    Button,
    buttonVariants,
    ErrorState,
    SkeletonRows,
} from '@trackbase/ui';
import { onMounted } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AuthFrame from '../../shared/chrome/AuthFrame.vue';
import { usePrivacyStore } from './usePrivacyStore';
import { useSessionStore } from './useSessionStore';

const privacy = usePrivacyStore();
const session = useSessionStore();
const router = useRouter();

function load(): void {
    void privacy.load();
}

async function accept(): Promise<void> {
    await session.acknowledgePrivacy();
    await router.replace({ name: 'home' });
}

onMounted(load);
</script>

<template>
    <AuthFrame
        title="Privacy notice"
        :subtitle="
            session.privacyAcknowledged
                ? undefined
                : 'Please read before you continue'
        "
    >
        <div class="grid gap-4">
            <SkeletonRows
                v-if="privacy.status === 'loading' || privacy.status === 'idle'"
                :rows="5"
                :plates="false"
                label="Loading the privacy notice"
                data-testid="privacy-loading"
            />

            <template v-else-if="privacy.status === 'ready'">
                <Alert v-if="privacy.fromCache" tone="info">
                    This is the copy saved on your device.
                </Alert>
                <article class="border-lane border-y-2 px-1 py-4">
                    <p
                        class="text-fg text-lg whitespace-pre-line"
                        data-testid="notice"
                    >
                        {{ privacy.text }}
                    </p>
                </article>
            </template>

            <ErrorState
                v-else
                title="The notice did not load"
                :description="privacy.message ?? undefined"
                action-label="Try again"
                @action="load"
            />

            <Button
                v-if="!session.privacyAcknowledged"
                size="lg"
                block
                :disabled="privacy.status !== 'ready'"
                @click="accept"
            >
                I have read this
            </Button>
            <RouterLink
                v-else
                :to="{ name: 'account' }"
                :class="
                    buttonVariants({
                        variant: 'secondary',
                        size: 'lg',
                        block: true,
                    })
                "
            >
                Back
            </RouterLink>
        </div>
    </AuthFrame>
</template>
