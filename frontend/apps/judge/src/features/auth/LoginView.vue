<script setup lang="ts">
import { Alert, Button, FormField, Input } from '@sems/ui';
import { LogIn } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AuthFrame from '../../shared/chrome/AuthFrame.vue';
import { PIN_LENGTH } from '../../shared/config';
import { formatDuration } from '../../shared/format';
import { useServices } from '../../shared/services';
import { useCountdown } from '../../shared/useCountdown';
import { safeRedirectTarget } from './guards';
import {
    isCompletePin,
    normaliseHandleInput,
    SIGN_IN_INPUT_HINT,
} from './messages';
import PinInput from './PinInput.vue';
import { useSessionStore } from './useSessionStore';

const services = useServices();
const session = useSessionStore();
const route = useRoute();
const router = useRouter();

const typedHandle = ref(session.handle ?? '');
const pin = ref('');
const localError = ref<string | null>(null);
const remaining = useCountdown(
    computed(() => session.lockedUntil),
    () => services.env.clock.now(),
);

const handle = computed({
    get: () => typedHandle.value,
    set: (next: string) => {
        typedHandle.value = normaliseHandleInput(next);
    },
});

const returning = computed(
    () => session.needsSignIn || route.query['reauth'] === '1',
);
const locked = computed(() => remaining.value > 0);
const lockMessage = computed(() =>
    locked.value
        ? `Too many attempts. Try again in ${formatDuration(remaining.value * 1000)}.`
        : null,
);
const errorMessage = computed(() => {
    if (localError.value !== null) {
        return localError.value;
    }

    return session.lockedUntil === null ? session.signInError : null;
});

async function submit(): Promise<void> {
    if (locked.value || session.busy) {
        return;
    }

    if (typedHandle.value === '' || !isCompletePin(pin.value)) {
        localError.value = SIGN_IN_INPUT_HINT;

        return;
    }

    localError.value = null;

    const signedIn = await session.signIn(typedHandle.value, pin.value);

    pin.value = '';

    if (signedIn) {
        const target = safeRedirectTarget(route.query['redirect']);

        await router.replace(target ?? { name: 'home' });
    }
}
</script>

<template>
    <AuthFrame title="Sign in">
        <form class="grid gap-5" novalidate @submit.prevent="submit">
            <p class="text-fg text-lg">
                Use the handle and PIN printed on your judge card.
            </p>

            <Alert v-if="returning" tone="info" title="Sign in again">
                Your session ended. Scores saved on this device stay here and
                are sent after you sign in.
            </Alert>

            <FormField
                label="Judge handle"
                required
                hint="For example HYS-J03"
                class="[&>p]:text-fg [&>label]:text-lg [&>p]:text-base"
            >
                <Input
                    v-model="handle"
                    name="handle"
                    autocomplete="username"
                    autocapitalize="characters"
                    autocorrect="off"
                    spellcheck="false"
                    inputmode="text"
                    enterkeyhint="next"
                    required
                    class="min-h-16 text-xl font-extrabold uppercase sm:text-2xl"
                />
            </FormField>

            <FormField
                label="PIN"
                required
                :hint="`The ${PIN_LENGTH}-digit PIN on your card`"
                class="[&>p]:text-fg [&>label]:text-lg [&>p]:text-base"
            >
                <PinInput v-model="pin" />
            </FormField>

            <Alert
                v-if="lockMessage !== null"
                tone="warning"
                title="Sign-in is paused"
                data-testid="sign-in-locked"
            >
                {{ lockMessage }}
            </Alert>
            <Alert
                v-else-if="errorMessage !== null"
                tone="danger"
                data-testid="sign-in-error"
            >
                {{ errorMessage }}
            </Alert>

            <Button
                type="submit"
                size="lg"
                block
                :loading="session.busy"
                loading-label="Signing in"
                :disabled="locked"
            >
                <LogIn aria-hidden="true" class="size-5" />
                Sign in
            </Button>
        </form>
    </AuthFrame>
</template>
