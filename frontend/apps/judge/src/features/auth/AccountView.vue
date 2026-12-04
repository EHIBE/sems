<script setup lang="ts">
import { parseApiTimestamp } from '@sems/api-client';
import {
    Alert,
    Button,
    buttonVariants,
    Card,
    ConfirmDialog,
    InstallPrompt,
    ThemeToggle,
} from '@sems/ui';
import { LogOut } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { formatWhen } from '../../shared/format';
import { useInstallPrompt } from '../../shared/install';
import { useSyncStore } from '../outbox/useSyncStore';
import { useRoundsStore } from '../rounds/useRoundsStore';
import { useSessionStore } from './useSessionStore';

const session = useSessionStore();
const sync = useSyncStore();
const rounds = useRoundsStore();
const router = useRouter();

const confirmOpen = ref(false);
const installPrompt = useInstallPrompt();

const expiresAt = computed(() => {
    const raw = session.session?.expiresAt ?? null;

    return raw === null ? null : parseApiTimestamp(raw);
});
const unsent = computed(() => sync.unsentRows.length);
const consequences = computed(() =>
    unsent.value > 0
        ? [
              'Sign you out on this device.',
              'Keep your unsent scores on this device. They are sent after you sign in again.',
          ]
        : ['Sign you out on this device.'],
);

async function signOut(): Promise<void> {
    confirmOpen.value = false;
    await session.signOut();
    await router.replace({ name: 'login' });
}
</script>

<template>
    <AppFrame title="Account" subtitle="Your sign-in on this device">
        <div class="grid gap-5 lg:max-w-2xl">
            <div class="grid [&>*]:border-t-0">
                <Card title="You" :title-level="2">
                    <dl class="grid gap-3 text-base">
                        <div>
                            <dt class="text-fg-muted text-base">Name</dt>
                            <dd class="font-semibold" data-testid="judge-name">
                                {{ session.judgeName }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-fg-muted text-base">Handle</dt>
                            <dd
                                class="font-semibold"
                                data-testid="judge-handle"
                            >
                                {{ session.handle }}
                            </dd>
                        </div>
                        <div v-if="rounds.event !== null">
                            <dt class="text-fg-muted text-base">Event</dt>
                            <dd class="font-semibold" data-testid="event-name">
                                {{ rounds.event.name }}
                            </dd>
                        </div>
                        <div v-if="expiresAt !== null">
                            <dt class="text-fg-muted text-base">
                                Signed in until
                            </dt>
                            <dd>{{ formatWhen(expiresAt) }}</dd>
                        </div>
                    </dl>
                </Card>

                <Card title="Appearance" :title-level="2">
                    <ThemeToggle />
                </Card>

                <Card title="Privacy" :title-level="2">
                    <RouterLink
                        :to="{ name: 'privacy' }"
                        :class="buttonVariants({ variant: 'secondary' })"
                    >
                        Read the privacy notice
                    </RouterLink>
                </Card>

                <Card title="Install the app" :title-level="2">
                    <RouterLink
                        :to="{ name: 'install' }"
                        :class="buttonVariants({ variant: 'secondary' })"
                    >
                        How to install the app
                    </RouterLink>
                </Card>

                <InstallPrompt
                    compact
                    :can-install="installPrompt.canInstall.value"
                    title="Install SEMS Judge"
                    description="It opens faster and keeps working without a signal."
                    @install="installPrompt.install()"
                    @dismiss="installPrompt.dismiss()"
                >
                    <template #guide>
                        <RouterLink
                            :to="{ name: 'install' }"
                            :class="buttonVariants({ variant: 'ghost' })"
                        >
                            How to install
                        </RouterLink>
                    </template>
                </InstallPrompt>
            </div>

            <Alert v-if="unsent > 0" tone="warning">
                Some scores are still waiting to be sent. They stay on this
                device and are sent after you sign in again.
            </Alert>

            <Button
                variant="secondary"
                class="text-danger-ink"
                size="lg"
                block
                @click="confirmOpen = true"
            >
                <LogOut aria-hidden="true" class="size-5" />
                Sign out
            </Button>
        </div>

        <ConfirmDialog
            v-model:open="confirmOpen"
            title="Sign out?"
            description="Your saved scores stay on this device. You will need your PIN to sign in again."
            :consequences="consequences"
            confirm-label="Sign out"
            cancel-label="Stay signed in"
            destructive
            :busy="session.busy"
            @confirm="signOut"
        />
    </AppFrame>
</template>
