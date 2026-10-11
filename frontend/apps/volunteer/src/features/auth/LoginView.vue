<script setup lang="ts">
import { Alert, Button, FormField, Input } from '@trackbase/ui';
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AuthFrame from '../../shared/chrome/AuthFrame.vue';
import { formatDuration } from '../../shared/format';
import { useServices } from '../../shared/services';
import { useCountdown } from '../../shared/useCountdown';
import { useSyncStore } from '../outbox/useSyncStore';
import { safeRedirectTarget } from './guards';
import { useSessionStore } from './useSessionStore';

const services = useServices();
const session = useSessionStore();
const sync = useSyncStore();
const route = useRoute();
const router = useRouter();

const username = ref('');
const password = ref('');
const remaining = useCountdown(
    computed(() => session.lockedUntil),
    () => services.env.clock.now(),
);

const returning = computed(
    () => session.needsSignIn || route.query['reauth'] === '1',
);
const locked = computed(() => remaining.value > 0);
const lockMessage = computed(() =>
    locked.value
        ? `Too many attempts. Try again in ${formatDuration(remaining.value * 1000)}.`
        : null,
);

async function submit(): Promise<void> {
    if (locked.value || session.busy) {
        return;
    }

    const signedIn = await session.signIn(username.value, password.value);

    password.value = '';

    if (signedIn) {
        const target = safeRedirectTarget(route.query['redirect']);

        await router.replace(target ?? { name: 'home' });

        return;
    }
}
</script>

<template>
    <AuthFrame title="Sign in" subtitle="TrackBase Volunteer">
        <form class="grid gap-4" novalidate @submit.prevent="submit">
            <Alert v-if="returning" tone="info" title="Sign in again">
                Your session ended. Work saved on this device stays here and is
                sent after you sign in.
            </Alert>

            <Alert
                v-if="!sync.online"
                tone="warning"
                title="You are offline"
                data-testid="login-offline"
            >
                Signing in needs a connection. Work saved on this device is
                safe.
            </Alert>

            <FormField label="Username" required>
                <Input
                    v-model="username"
                    autocomplete="username"
                    autocapitalize="none"
                    autocorrect="off"
                    spellcheck="false"
                    inputmode="text"
                    name="username"
                    required
                />
            </FormField>

            <FormField label="Password" required>
                <Input
                    v-model="password"
                    type="password"
                    autocomplete="current-password"
                    name="password"
                    required
                />
            </FormField>

            <Alert v-if="lockMessage !== null" tone="warning">
                {{ lockMessage }}
            </Alert>
            <Alert
                v-else-if="session.signInError !== null"
                tone="danger"
                data-testid="sign-in-error"
            >
                {{ session.signInError }}
            </Alert>

            <Button
                type="submit"
                size="lg"
                block
                :loading="session.busy"
                loading-label="Signing in"
                :disabled="locked"
            >
                Sign in
            </Button>
        </form>
    </AuthFrame>
</template>
