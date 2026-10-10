<script setup lang="ts">
import { Alert, Button, buttonVariants, Card, Skeleton } from '@trackbase/ui';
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
            <Card
                v-if="privacy.status === 'loading' || privacy.status === 'idle'"
                aria-busy="true"
            >
                <Skeleton :lines="5" />
            </Card>

            <template v-else-if="privacy.status === 'ready'">
                <Alert v-if="privacy.fromCache" tone="info">
                    This is the copy saved on your device.
                </Alert>
                <Card>
                    <p
                        class="text-base whitespace-pre-line"
                        data-testid="notice"
                    >
                        {{ privacy.text }}
                    </p>
                </Card>
            </template>

            <Alert v-else tone="danger">
                {{ privacy.message }}
                <template #action>
                    <Button variant="secondary" @click="load">Try again</Button>
                </template>
            </Alert>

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
                :class="buttonVariants({ variant: 'secondary', block: true })"
            >
                Back
            </RouterLink>
        </div>
    </AuthFrame>
</template>
