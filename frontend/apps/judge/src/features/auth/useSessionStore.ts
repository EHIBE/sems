import { isRateLimited, retryAfterSecondsOf } from '@sems/api-client';
import { defineStore } from 'pinia';
import { computed, ref, shallowRef } from 'vue';
import { useServices } from '../../shared/services';
import { useSyncStore } from '../outbox/useSyncStore';
import { useRoundsStore } from '../rounds/useRoundsStore';
import { useRoundStore } from '../rounds/useRoundStore';
import type { GuardState } from './guards';
import { describeLoginFailure } from './messages';
import type { SessionSnapshot } from './session';

export const useSessionStore = defineStore('session', () => {
    const services = useServices();
    const sync = useSyncStore();
    const rounds = useRoundsStore();
    const round = useRoundStore();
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
    const owner = computed(() => session.value?.owner ?? null);
    const handle = computed(() => session.value?.handle ?? null);
    const judgeName = computed(() => session.value?.name ?? null);
    const isSignedIn = computed(() => status.value === 'signed_in');
    const needsSignIn = computed(() => status.value === 'expired');
    const guardState = computed<GuardState>(() => ({
        status: status.value,
        privacyAcknowledged: privacyAcknowledged.value,
    }));

    async function loadPrivacyState(): Promise<void> {
        privacyAcknowledged.value =
            owner.value !== null &&
            (await services.privacy.isAcknowledged(owner.value));
    }

    function resetData(): void {
        round.reset();
        rounds.reset();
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

        sync.attach(
            next.session.owner,
            next.session.eventId,
            next.status === 'signed_in',
        );
        await loadPrivacyState();

        if (next.status !== 'signed_in') {
            rounds.stop();
            void rounds.load();

            return;
        }

        void sync.requestPersistence();
        rounds.start(next.session.assignmentId, (assignmentId) => {
            void rememberAssignment(assignmentId);
        });
        void round.refreshServer();
    }

    async function rememberAssignment(assignmentId: number): Promise<void> {
        const current = snapshot.value;

        if (current.session === null) {
            return;
        }

        const updated = await services.session.rememberAssignment(
            current.session,
            assignmentId,
        );

        if (snapshot.value !== current) {
            return;
        }

        snapshot.value = { status: current.status, session: updated };
    }

    async function restore(): Promise<void> {
        await settle(await services.session.restore());
    }

    async function signIn(handleText: string, pin: string): Promise<boolean> {
        busy.value = true;
        signInError.value = null;
        lockedUntil.value = null;

        try {
            await settle(await services.session.signIn(handleText, pin));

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
        rounds.stop();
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
        owner,
        handle,
        judgeName,
        isSignedIn,
        needsSignIn,
        guardState,
        restore,
        signIn,
        signOut,
        expire,
        acknowledgePrivacy,
        loadPrivacyState,
    };
});
