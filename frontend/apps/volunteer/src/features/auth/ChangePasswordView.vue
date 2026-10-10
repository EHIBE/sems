<script setup lang="ts">
import { Alert, Button, FormField, Input } from '@trackbase/ui';
import { Check, Circle } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { buttonVariants } from '@trackbase/ui';
import AuthFrame from '../../shared/chrome/AuthFrame.vue';
import type { PasswordFormErrors } from './messages';
import { checkPassword, passwordsMatch } from './passwordRules';
import { useSessionStore } from './useSessionStore';

const session = useSessionStore();
const router = useRouter();

const current = ref('');
const next = ref('');
const confirmation = ref('');
const errors = ref<PasswordFormErrors>({
    current: null,
    password: null,
    general: null,
});

const forced = computed(() => session.mustChangePassword);
const checks = computed(() => checkPassword(next.value, current.value));
const matches = computed(() => passwordsMatch(next.value, confirmation.value));
const mismatch = computed(() =>
    confirmation.value !== '' && !matches.value
        ? 'The two new passwords are not the same.'
        : null,
);
const ready = computed(
    () => current.value !== '' && next.value !== '' && matches.value,
);

async function submit(): Promise<void> {
    if (!ready.value || session.busy) {
        return;
    }

    const failure = await session.changePassword(current.value, next.value);

    if (failure !== null) {
        errors.value = failure;

        return;
    }

    current.value = '';
    next.value = '';
    confirmation.value = '';
    errors.value = { current: null, password: null, general: null };
    await router.replace({ name: 'home' });
}
</script>

<template>
    <AuthFrame
        title="Change password"
        :subtitle="forced ? 'Required before you continue' : undefined"
    >
        <form class="grid gap-4" novalidate @submit.prevent="submit">
            <Alert v-if="forced" tone="info" title="Choose your own password">
                Your first password was generated for you. Choose a new one to
                continue.
            </Alert>

            <FormField
                label="Current password"
                :error="errors.current"
                required
            >
                <Input
                    v-model="current"
                    type="password"
                    autocomplete="current-password"
                    name="current_password"
                    required
                />
            </FormField>

            <FormField label="New password" :error="errors.password" required>
                <Input
                    v-model="next"
                    type="password"
                    autocomplete="new-password"
                    name="password"
                    required
                />
            </FormField>

            <ul
                class="grid gap-1 text-base"
                aria-label="Password rules"
                data-testid="password-checks"
            >
                <li
                    v-for="check in checks"
                    :key="check.id"
                    class="flex items-center gap-2"
                    :data-met="check.met ? 'true' : 'false'"
                >
                    <Check
                        v-if="check.met"
                        aria-hidden="true"
                        class="text-success-ink size-5 shrink-0"
                    />
                    <Circle
                        v-else
                        aria-hidden="true"
                        class="text-fg-muted size-5 shrink-0"
                    />
                    <span>{{ check.label }}</span>
                    <span class="sr-only">{{
                        check.met ? '(done)' : '(not yet)'
                    }}</span>
                </li>
            </ul>

            <FormField
                label="Repeat the new password"
                :error="mismatch"
                required
            >
                <Input
                    v-model="confirmation"
                    type="password"
                    autocomplete="new-password"
                    name="password_confirmation"
                    required
                />
            </FormField>

            <Alert v-if="errors.general !== null" tone="danger">
                {{ errors.general }}
            </Alert>

            <Button
                type="submit"
                size="lg"
                block
                :loading="session.busy"
                loading-label="Saving"
                :disabled="!ready"
            >
                Save new password
            </Button>
            <RouterLink
                v-if="!forced"
                :to="{ name: 'account' }"
                :class="buttonVariants({ variant: 'ghost', block: true })"
            >
                Cancel
            </RouterLink>
        </form>
    </AuthFrame>
</template>
