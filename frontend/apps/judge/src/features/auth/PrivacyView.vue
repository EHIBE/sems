<script setup lang="ts">
import {
    Alert,
    Button,
    buttonVariants,
    ErrorState,
    SkeletonRows,
} from '@sems/ui';
import { FileX } from 'lucide-vue-next';
import { computed, onMounted } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AuthFrame from '../../shared/chrome/AuthFrame.vue';
import { usePrivacyStore } from './usePrivacyStore';
import { useSessionStore } from './useSessionStore';

const privacy = usePrivacyStore();
const session = useSessionStore();
const router = useRouter();

const hasNotice = computed(
    () => privacy.status === 'ready' && privacy.text.trim() !== '',
);
const blank = computed(
    () => privacy.status === 'ready' && privacy.text.trim() === '',
);

function load(): void {
    void privacy.load();
}

async function accept(): Promise<void> {
    if (!hasNotice.value) {
        return;
    }

    await session.acknowledgePrivacy();
    await router.replace({ name: 'home' });
}

onMounted(load);
</script>

<template>
    <AuthFrame
        wide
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

            <ErrorState
                v-else-if="blank"
                data-testid="notice-blank"
                title="The privacy notice is not available yet"
                description="Ask the event staff."
                :icon="FileX"
                action-label="Try again"
                @action="load"
            />

            <template v-else-if="hasNotice">
                <Alert v-if="privacy.fromCache" tone="info">
                    This is the copy saved on your device.
                </Alert>
                <article class="border-lane max-w-prose border-y px-1 py-4">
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
                :disabled="!hasNotice"
                data-testid="acknowledge"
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
