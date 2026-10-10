import { isRateLimited, retryAfterSecondsOf } from '@trackbase/api-client';
import { defineStore } from 'pinia';
import { computed, ref, shallowRef } from 'vue';
import { useServices } from '../../shared/services';
import { useEventStore } from '../events/useEventStore';
import { useHomeStore } from '../events/useHomeStore';
import { useStatusStore } from '../events/useStatusStore';
import { useHistoryStore } from '../history/useHistoryStore';
import { useSyncStore } from '../outbox/useSyncStore';
import type { GuardState } from './guards';
import {
    describeChangePasswordFailure,
    describeLoginFailure,
    type PasswordFormErrors,
} from './messages';
import type { SessionSnapshot } from './session';

export const useSessionStore = defineStore('session', () => {
    const services = useServices();
    const sync = useSyncStore();
    const statuses = useStatusStore();
    const home = useHomeStore();
    const events = useEventStore();
    const history = useHistoryStore();
    const snapshot = shallowRef<SessionSnapshot>({
        status: 'restoring',
        session: null,
    });
    const privacyAcknowledged = ref(false);
    const busy = ref(false);
    const signInError = ref<string | null>(null);
    const lockedUntil = ref<number | null>(null);

    const status = computed(() => snapshot.value.status);
    const session = computed(() => snapshot.value.session);
    const profile = computed(() => session.value?.profile ?? null);
    const owner = computed(() => session.value?.owner ?? null);
    const mustChangePassword = computed(
        () => profile.value?.mustChangePassword === true,
    );
    const isSignedIn = computed(() => status.value === 'signed_in');
    const needsSignIn = computed(() => status.value === 'expired');
    const guardState = computed<GuardState>(() => ({
        status: status.value,
        mustChangePassword: mustChangePassword.value,
        privacyAcknowledged: privacyAcknowledged.value,
    }));

    async function loadPrivacyState(): Promise<void> {
        privacyAcknowledged.value =
            owner.value !== null &&
            (await services.privacy.isAcknowledged(owner.value));
    }

    function resetData(): void {
        statuses.reset();
        home.reset();
        events.reset();
        history.reset();
    }

    async function settle(next: SessionSnapshot): Promise<void> {
        const previousOwner = snapshot.value.session?.owner ?? null;

        snapshot.value = next;

        if (next.session === null) {
            resetData();
            sync.detach();
            privacyAcknowledged.value = false;

            return;
        }

        if (previousOwner !== null && previousOwner !== next.session.owner) {
            resetData();
        }

        sync.attach(next.session.owner, next.status === 'signed_in');
        await loadPrivacyState();
        void statuses.loadVersions();

        if (next.status !== 'signed_in') {
            statuses.stop();

            return;
        }

        void sync.requestPersistence();
        statuses.start(next.session.userId);
        void statuses.refresh();
        void home.refreshAll();
    }

    async function restore(): Promise<void> {
        await settle(await services.session.restore());

        if (snapshot.value.status === 'signed_in') {
            await settle(await services.session.refreshProfile(snapshot.value));
        }
    }

    async function signIn(
        username: string,
        password: string,
    ): Promise<boolean> {
        busy.value = true;
        signInError.value = null;
        lockedUntil.value = null;

        try {
            await settle(await services.session.signIn(username, password));

            return true;
        } catch (error) {
            signInError.value = describeLoginFailure(error);
            const wait = isRateLimited(error)
                ? retryAfterSecondsOf(error)
                : null;

            lockedUntil.value =
                wait === null ? null : services.env.clock.now() + wait * 1000;

            return false;
        } finally {
            busy.value = false;
        }
    }

    async function signOut(): Promise<void> {
        busy.value = true;

        try {
            await settle(await services.session.signOut());
        } finally {
            busy.value = false;
        }
    }

    async function expire(): Promise<void> {
        if (snapshot.value.status !== 'signed_in') {
            return;
        }

        const next = await services.session.expire(snapshot.value.session);

        snapshot.value = next;
        sync.suspend();
        statuses.stop();
    }

    async function changePassword(
        currentPassword: string,
        newPassword: string,
    ): Promise<PasswordFormErrors | null> {
        busy.value = true;

        try {
            const next = await services.session.changePassword(
                snapshot.value,
                currentPassword,
                newPassword,
            );

            snapshot.value = next;

            return null;
        } catch (error) {
            return describeChangePasswordFailure(error);
        } finally {
            busy.value = false;
        }
    }

    async function acknowledgePrivacy(): Promise<void> {
        if (owner.value === null) {
            return;
        }

        await services.privacy.acknowledge(owner.value);
        privacyAcknowledged.value = true;
    }

    return {
        snapshot,
        privacyAcknowledged,
        busy,
        signInError,
        lockedUntil,
        status,
        session,
        profile,
        owner,
        mustChangePassword,
        isSignedIn,
        needsSignIn,
        guardState,
        restore,
        signIn,
        signOut,
        expire,
        changePassword,
        acknowledgePrivacy,
        loadPrivacyState,
    };
});
