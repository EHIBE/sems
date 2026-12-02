import type { VolunteerEvent } from '@sems/api-client';
import type { Unsubscribe } from '@sems/offline-queue';
import { defineStore } from 'pinia';
import { computed, ref, shallowRef } from 'vue';
import {
    MAX_FORFEIT_REASON_LENGTH,
    MIN_FORFEIT_REASON_LENGTH,
} from '../../shared/config';
import { describeFailure } from '../../shared/problems';
import type { OwnerRuntime } from '../../shared/runtime';
import { useServices } from '../../shared/services';
import { useEventStore } from '../events/useEventStore';
import { useSyncStore } from '../outbox/useSyncStore';
import { entryCode, entryLabel } from './draft';
import type { ForfeitDraft } from './drafts';
import {
    loadDraftPhoto,
    readAsDataUrl,
    removeDraftPhoto,
    storeDraftPhoto,
} from './photos';
import { submitForfeit } from './submit';
import { describeSubmitFailure } from './submitErrors';

export interface ForfeitErrors {
    entry: string | null;
    reason: string | null;
}

export function validateForfeit(draft: ForfeitDraft): ForfeitErrors {
    const length = Array.from(draft.reason.trim()).length;
    let reason: string | null = null;

    if (length < MIN_FORFEIT_REASON_LENGTH) {
        reason = `Write at least ${MIN_FORFEIT_REASON_LENGTH} characters.`;
    } else if (length > MAX_FORFEIT_REASON_LENGTH) {
        reason = `Write at most ${MAX_FORFEIT_REASON_LENGTH} characters.`;
    }

    return {
        entry: draft.entryId === null ? 'Choose the team.' : null,
        reason,
    };
}

const SAVE_DELAY_MS = 800;

export const useForfeitStore = defineStore('forfeit', () => {
    const services = useServices();
    const sync = useSyncStore();
    const events = useEventStore();
    const load = ref<'idle' | 'loading' | 'ready' | 'error'>('idle');
    const message = ref<string | null>(null);
    const event = shallowRef<VolunteerEvent | null>(null);
    const draft = ref<ForfeitDraft | null>(null);
    const step = ref<'form' | 'sent'>('form');
    const showErrors = ref(false);
    const busy = ref(false);
    const submitError = ref<string | null>(null);
    const photoError = ref<string | null>(null);
    let cancelSave: Unsubscribe | null = null;
    let pendingSave = false;
    let generation = 0;

    const errors = computed(() =>
        draft.value === null ? null : validateForfeit(draft.value),
    );
    const isValid = computed(
        () =>
            errors.value !== null &&
            errors.value.entry === null &&
            errors.value.reason === null,
    );

    function isCurrent(runtime: OwnerRuntime, mine: number): boolean {
        return mine === generation && sync.runtime === runtime;
    }

    function reset(): void {
        generation += 1;
        cancelSave?.();
        cancelSave = null;
        pendingSave = false;
        load.value = 'idle';
        message.value = null;
        event.value = null;
        draft.value = null;
        step.value = 'form';
        showErrors.value = false;
        busy.value = false;
        submitError.value = null;
        photoError.value = null;
    }

    function persist(): void {
        const runtime = sync.runtime;
        const current = draft.value;

        pendingSave = false;

        if (runtime !== null && current !== null) {
            void runtime.drafts.saveForfeit(current).catch(() => undefined);
        }
    }

    function save(): void {
        cancelSave?.();
        pendingSave = true;
        cancelSave = services.env.scheduler.after(SAVE_DELAY_MS, () => {
            cancelSave = null;
            persist();
        });
    }

    function flush(): void {
        cancelSave?.();
        cancelSave = null;

        if (pendingSave) {
            persist();
        }
    }

    function change(next: ForfeitDraft): void {
        draft.value = next;
        save();
    }

    async function open(eventId: number): Promise<void> {
        flush();
        reset();
        load.value = 'loading';

        const runtime = sync.runtime;

        if (runtime === null) {
            load.value = 'error';
            message.value = 'Sign in to report a forfeit.';

            return;
        }

        const mine = generation;

        try {
            await events.load(eventId);

            if (!isCurrent(runtime, mine)) {
                return;
            }

            const state = events.stateOf(eventId);

            if (state.event === null) {
                load.value = 'error';
                message.value = state.message ?? 'This event is not available.';

                return;
            }

            event.value = state.event;

            const saved = await runtime.drafts.loadForfeit(eventId);

            if (!isCurrent(runtime, mine)) {
                return;
            }

            const known =
                saved !== null &&
                (saved.draft.entryId === null ||
                    state.event.entries.some(
                        (entry) => entry.id === saved.draft.entryId,
                    ));

            draft.value =
                saved !== null && known
                    ? saved.draft
                    : { eventId, entryId: null, reason: '', photo: null };
            load.value = 'ready';
        } catch (error) {
            if (!isCurrent(runtime, mine)) {
                return;
            }

            load.value = 'error';
            message.value = describeFailure(error).message;
        }
    }

    function chooseEntry(entryId: number | null): void {
        if (draft.value !== null) {
            change({ ...draft.value, entryId });
        }
    }

    function writeReason(reason: string): void {
        if (draft.value !== null) {
            change({ ...draft.value, reason });
        }
    }

    async function attachPhoto(file: File): Promise<void> {
        const runtime = sync.runtime;
        const current = draft.value;

        if (runtime === null || current === null) {
            return;
        }

        photoError.value = null;

        try {
            const photo = await storeDraftPhoto(runtime.photoDeps, file);

            if (current.photo !== null) {
                await removeDraftPhoto(runtime.photoDeps, current.photo).catch(
                    () => undefined,
                );
            }

            change({ ...current, photo });
        } catch (error) {
            photoError.value = describeSubmitFailure(error);
        }
    }

    async function removePhoto(): Promise<void> {
        const runtime = sync.runtime;
        const current = draft.value;

        if (runtime === null || current === null || current.photo === null) {
            return;
        }

        await removeDraftPhoto(runtime.photoDeps, current.photo).catch(
            () => undefined,
        );
        change({ ...current, photo: null });
    }

    async function previewPhoto(): Promise<string | null> {
        const runtime = sync.runtime;
        const photo = draft.value?.photo ?? null;

        if (runtime === null || photo === null) {
            return null;
        }

        try {
            return await readAsDataUrl(
                await loadDraftPhoto(runtime.photoDeps, photo),
            );
        } catch {
            return null;
        }
    }

    async function send(): Promise<boolean> {
        const runtime = sync.runtime;
        const current = draft.value;
        const loaded = event.value;

        if (
            runtime === null ||
            current === null ||
            loaded === null ||
            busy.value
        ) {
            return false;
        }

        showErrors.value = true;

        if (!isValid.value || current.entryId === null) {
            return false;
        }

        const entry = loaded.entries.find(
            (candidate) => candidate.id === current.entryId,
        );

        if (entry === undefined) {
            submitError.value = 'Choose the team again.';

            return false;
        }

        busy.value = true;
        submitError.value = null;
        cancelSave?.();
        cancelSave = null;
        pendingSave = false;

        try {
            await submitForfeit(runtime.submitDeps, {
                eventId: current.eventId,
                entryId: entry.id,
                reason: current.reason,
                photo: current.photo,
                display: {
                    event: loaded.name,
                    team: `${entryCode(entry)} ${entry.squad_name}`,
                },
            });

            if (current.photo !== null) {
                await removeDraftPhoto(runtime.photoDeps, current.photo).catch(
                    () => undefined,
                );
            }

            await runtime.drafts
                .removeForfeit(current.eventId)
                .catch(() => undefined);
            step.value = 'sent';

            return true;
        } catch (error) {
            submitError.value = describeSubmitFailure(error);

            return false;
        } finally {
            busy.value = false;
        }
    }

    const options = computed(() =>
        (event.value?.entries ?? []).map((entry) => ({
            value: String(entry.id),
            label: entryLabel(entry),
        })),
    );

    return {
        load,
        message,
        event,
        draft,
        step,
        showErrors,
        busy,
        submitError,
        photoError,
        errors,
        isValid,
        options,
        open,
        reset,
        flush,
        chooseEntry,
        writeReason,
        attachPhoto,
        removePhoto,
        previewPhoto,
        send,
    };
});
