<script setup lang="ts">
import {
    Button,
    buttonVariants,
    ConfirmDialog,
    InstallPrompt,
    ThemeToggle,
} from '@sems/ui';
import { computed, onMounted, ref, shallowRef } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import AppFrame from '../../shared/chrome/AppFrame.vue';
import { formatBytes, formatWhen, plural } from '../../shared/format';
import {
    useInstallPrompt,
    type InstallPrompt as InstallControl,
} from '../../shared/installPrompt';
import { useServices } from '../../shared/services';
import { useSyncStore } from '../outbox/useSyncStore';
import { useSessionStore } from './useSessionStore';

const services = useServices();
const session = useSessionStore();
const sync = useSyncStore();
const router = useRouter();
const installControl = shallowRef<InstallControl | null>(null);
const canInstall = computed(
    () => installControl.value?.canInstall.value ?? false,
);

const confirming = ref(false);
const profile = computed(() => session.profile);
const unsent = computed(() => sync.unsentRows.length);
const persistence = computed(() => {
    const report = sync.storage;

    if (report?.persisted === true) {
        return 'Protected: the browser will not clear your saved work.';
    }

    if (sync.persistence === 'denied') {
        return 'The browser did not promise to keep your saved work. Add the app to your home screen.';
    }

    if (sync.persistence === 'unsupported' || report?.persisted === null) {
        return 'This browser cannot promise to keep saved work. Add the app to your home screen.';
    }

    return 'The browser may clear saved work if the device runs low on space.';
});

async function signOut(): Promise<void> {
    confirming.value = false;
    await session.signOut();
    await router.replace({ name: 'login' });
}

function ask(): void {
    confirming.value = true;
}

function install(): void {
    void installControl.value?.install();
}

function dismissInstall(): void {
    installControl.value?.dismiss();
}

onMounted(() => {
    installControl.value = useInstallPrompt();
});

const consequences = computed(() => {
    const list = ['Sign you out of SEMS on this phone.'];

    if (unsent.value > 0) {
        list.push(
            `Keep ${plural(unsent.value, 'unsent item', 'unsent items')} on this phone. They are sent after you sign in again.`,
        );
    }

    return list;
});
</script>

<template>
    <AppFrame title="Account">
        <div class="grid gap-6">
            <div class="border-lane divide-lane divide-y border-y">
                <section
                    v-if="profile !== null"
                    class="grid gap-3 px-1 py-4"
                    aria-labelledby="you-heading"
                >
                    <h2
                        id="you-heading"
                        class="text-xl font-extrabold tracking-tight"
                    >
                        You
                    </h2>
                    <dl class="grid gap-2 text-base">
                        <div>
                            <dt class="text-fg-muted text-base">Name</dt>
                            <dd class="font-semibold" data-testid="name">
                                {{ profile.name }}
                            </dd>
                        </div>
                        <div v-if="profile.username !== null">
                            <dt class="text-fg-muted text-base">Username</dt>
                            <dd>{{ profile.username }}</dd>
                        </div>
                        <div v-if="profile.departmentName !== null">
                            <dt class="text-fg-muted text-base">Department</dt>
                            <dd>{{ profile.departmentName }}</dd>
                        </div>
                    </dl>
                </section>

                <section
                    class="grid gap-3 px-1 py-4"
                    aria-labelledby="appearance-heading"
                >
                    <h2
                        id="appearance-heading"
                        class="text-xl font-extrabold tracking-tight"
                    >
                        Appearance
                    </h2>
                    <ThemeToggle />
                </section>

                <section
                    class="grid gap-3 px-1 py-4"
                    aria-labelledby="saved-heading"
                >
                    <h2
                        id="saved-heading"
                        class="text-xl font-extrabold tracking-tight"
                    >
                        Saved work
                    </h2>
                    <div class="grid gap-1">
                        <p class="text-base">
                            {{ plural(unsent, 'item is', 'items are') }} waiting
                            to be sent.
                        </p>
                        <p
                            v-if="sync.storage !== null"
                            class="text-fg-muted text-base"
                        >
                            Photos waiting:
                            {{ formatBytes(sync.storage.queuedBytes) }}
                        </p>
                        <p
                            v-if="sync.lastSyncedAt !== null"
                            class="text-fg-muted text-base"
                        >
                            Last synced
                            {{ formatWhen(new Date(sync.lastSyncedAt)) }}
                        </p>
                        <p
                            class="text-fg-muted text-base"
                            data-testid="persistence"
                        >
                            {{ persistence }}
                        </p>
                    </div>
                </section>

                <section
                    v-if="services.updates.available.value"
                    class="grid gap-3 px-1 py-4"
                    aria-labelledby="update-heading"
                >
                    <h2
                        id="update-heading"
                        class="text-xl font-extrabold tracking-tight"
                    >
                        Update
                    </h2>
                    <p class="text-base">A new version of the app is ready.</p>
                    <div>
                        <Button @click="services.updates.apply()"
                            >Update now</Button
                        >
                    </div>
                </section>

                <InstallPrompt
                    compact
                    :can-install="canInstall"
                    class="border-y-0 px-1"
                    @install="install"
                    @dismiss="dismissInstall"
                />
            </div>

            <div class="grid gap-2">
                <RouterLink
                    :to="{ name: 'privacy' }"
                    :class="
                        buttonVariants({ variant: 'secondary', block: true })
                    "
                >
                    Privacy notice
                </RouterLink>
                <RouterLink
                    :to="{ name: 'change-password' }"
                    :class="
                        buttonVariants({ variant: 'secondary', block: true })
                    "
                >
                    Change password
                </RouterLink>
                <Button variant="danger-outline" size="lg" block @click="ask"
                    >Sign out</Button
                >
            </div>
        </div>

        <ConfirmDialog
            v-model:open="confirming"
            title="Sign out?"
            description="You can sign in again at any time."
            :consequences="consequences"
            confirm-label="Sign out"
            cancel-label="Stay signed in"
            destructive
            :busy="session.busy"
            @confirm="signOut"
        />
    </AppFrame>
</template>
