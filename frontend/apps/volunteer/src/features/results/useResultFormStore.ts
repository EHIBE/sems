import { tabulator } from '../../shared/branding';
import type { EventEntry, VolunteerEvent } from '@sems/api-client';
import { PHOTO_MAX_PER_PARENT, type Unsubscribe } from '@sems/offline-queue';
import { defineStore } from 'pinia';
import { computed, ref, shallowRef } from 'vue';
import { describeFailure } from '../../shared/problems';
import type { OwnerRuntime } from '../../shared/runtime';
import { useServices } from '../../shared/services';
import { matchupOf } from '../events/rounds';
import { parseScopeKey, scopeLabel } from '../events/scope';
import { scopesForEvent } from '../events/scopes';
import { useEventStore } from '../events/useEventStore';
import { useStatusStore } from '../events/useStatusStore';
import { failureDetailsOf } from '../outbox/transport';
import { useSyncStore } from '../outbox/useSyncStore';
import {
    draftFromResultEntries,
    draftFromVersion,
    emptyDraft,
    setRank,
    setRawScore,
    setStatus,
    type RankMode,
    type ResultDraft,
} from './draft';
import { codesOf, reconcileDraft, serverFieldMessages } from './draftTools';
import {
    addPeriod,
    isMatchRound,
    matchReadiness,
    removePeriod,
    setMatchOutcome,
    setMatchScore,
    setPeriodScore,
    setWalkover,
    sideEntries,
    validateMatch,
    withPeriodRows,
    withPickedFlag,
    type MatchOutcome,
    type MatchReadiness,
    type MatchSideNumber,
    type PeriodRule,
} from './match';
import {
    parseQueuedResult,
    summarizeDraft,
    type EditTargetRef,
} from './payload';
import {
    loadDraftPhoto,
    readAsDataUrl,
    removeDraftPhoto,
    storeDraftPhoto,
} from './photos';
import { rankInDisplayedOrder, reorder, setTie } from './ranking';
import { submitResult, type SubmitMode } from './submit';
import { describeSubmitFailure } from './submitErrors';
import { validateDraft } from './validation';

export type FormStep = 'form' | 'review' | 'sent';
export type FormLoad = 'idle' | 'loading' | 'ready' | 'error';

export interface OpenParams {
    eventId: number;
    scope: string;
    fix: string | null;
    edit: boolean;
    resubmit: boolean;
}

const SAVE_DELAY_MS = 800;

export const useResultFormStore = defineStore('result-form', () => {
    const services = useServices();
    const sync = useSyncStore();
    const events = useEventStore();
    const statuses = useStatusStore();
    const load = ref<FormLoad>('idle');
    const message = ref<string | null>(null);
    const event = shallowRef<VolunteerEvent | null>(null);
    const draft = ref<ResultDraft | null>(null);
    const mode = shallowRef<SubmitMode>({ kind: 'create' });
    const step = ref<FormStep>('form');
    const showErrors = ref(false);
    const serverErrors = ref<Record<number, string[]>>({});
    const busy = ref(false);
    const submitError = ref<string | null>(null);
    const photoError = ref<string | null>(null);
    const restoredAt = ref<number | null>(null);
    const existingPhotos = ref(0);
    const rejectionReason = ref<string | null>(null);
    let cancelSave: Unsubscribe | null = null;
    let pendingSave = false;
    let generation = 0;

    const waitingFor = ref<string | null>(null);

    const round = computed(
        () =>
            event.value?.rounds.find(
                (candidate) => candidate.id === draft.value?.roundId,
            ) ?? null,
    );
    const isMatch = computed(() => isMatchRound(round.value));
    const periodRule = computed<PeriodRule | null>(() => {
        const settings = event.value?.periods ?? null;

        return isMatch.value && round.value !== null && settings !== null
            ? { settings, deciding: round.value.is_deciding_match }
            : null;
    });
    const sideLabels = computed(
        () => event.value?.side_labels ?? { first: 'Home', second: 'Away' },
    );
    const matchSides = computed(() =>
        round.value === null || event.value === null
            ? []
            : matchupOf(round.value.sides, event.value.entries),
    );
    const validation = computed(() => {
        if (draft.value === null) {
            return null;
        }

        const options = { existingPhotos: existingPhotos.value };

        return isMatch.value
            ? validateMatch(draft.value, {
                  ...options,
                  periods: periodRule.value,
              })
            : validateDraft(draft.value, options);
    });
    const scope = computed(() =>
        draft.value === null || event.value === null
            ? ''
            : scopeLabel(draft.value.roundId, event.value.rounds),
    );
    const codes = computed(() =>
        codesOf(event.value === null ? [] : event.value.entries),
    );
    const photoSlots = computed(
        () =>
            PHOTO_MAX_PER_PARENT -
            existingPhotos.value -
            (draft.value?.photos.length ?? 0),
    );

    function hasFailed(): boolean {
        return load.value === 'error';
    }

    function fail(text: string): void {
        load.value = 'error';
        message.value = text;
    }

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
        mode.value = { kind: 'create' };
        step.value = 'form';
        showErrors.value = false;
        serverErrors.value = {};
        busy.value = false;
        submitError.value = null;
        photoError.value = null;
        restoredAt.value = null;
        existingPhotos.value = 0;
        rejectionReason.value = null;
        waitingFor.value = null;
    }

    function readinessFor(
        current: VolunteerEvent,
        roundId: number | null,
    ): MatchReadiness | null {
        const found = current.rounds.find(
            (candidate) => candidate.id === roundId,
        );

        return found !== undefined && isMatchRound(found)
            ? matchReadiness(found)
            : null;
    }

    function formEntries(
        current: VolunteerEvent,
        roundId: number | null,
    ): EventEntry[] {
        const readiness = readinessFor(current, roundId);

        return readiness?.ready === true
            ? sideEntries(current.entries, readiness.entryIds)
            : current.entries;
    }

    function scopeStateFor(roundId: number | null) {
        const current = event.value;

        if (current === null) {
            return null;
        }

        const states = scopesForEvent({
            event: current,
            locked: events.stateOf(current.id).assignment?.locked ?? false,
            versions: statuses.versions,
            versionsLoaded: statuses.versionsLoaded,
            outbox: sync.items,
            now: new Date(services.env.clock.now()),
        });

        return states.find((state) => state.roundId === roundId) ?? null;
    }

    function persist(): void {
        const runtime = sync.runtime;
        const current = draft.value;

        pendingSave = false;

        if (
            runtime === null ||
            current === null ||
            mode.value.kind !== 'create'
        ) {
            return;
        }

        void runtime.drafts.saveResult(current).catch(() => undefined);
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

    function change(next: ResultDraft): void {
        draft.value = next;
        save();
    }

    async function openFix(
        uuid: string,
        current: VolunteerEvent,
        mine: number,
    ): Promise<void> {
        const runtime = sync.runtime;
        const item = runtime === null ? null : await runtime.outbox.get(uuid);

        if (mine !== generation) {
            return;
        }

        const queued =
            item === null || item.kind !== 'result'
                ? null
                : parseQueuedResult(item.payload);

        if (runtime === null || item === null || queued === null) {
            fail('This queued result is no longer on the device.');

            return;
        }

        const children = (await runtime.outbox.list()).filter(
            (candidate) =>
                candidate.dependsOn === uuid && candidate.kind === 'attachment',
        );

        if (!isCurrent(runtime, mine)) {
            return;
        }

        const edit: EditTargetRef | null =
            queued.op === 'edit'
                ? {
                      versionId: queued.version_id,
                      versionNumber: queued.expected_version_number,
                  }
                : null;
        const details = failureDetailsOf(item.lastErrorDetails);

        draft.value = draftFromResultEntries(
            current.id,
            queued.round_id,
            formEntries(current, queued.round_id),
            queued.entries,
            queued.remarks,
        );
        existingPhotos.value = children.length;
        mode.value = {
            kind: 'fix',
            uuid,
            edit,
            existingPhotos: children.length,
        };
        serverErrors.value =
            details === null
                ? {}
                : serverFieldMessages(
                      details.raw,
                      queued.entries.map((entry) => entry.event_entry_id),
                  );
        submitError.value = item.lastError;
    }

    async function openEdit(
        roundId: number | null,
        current: VolunteerEvent,
    ): Promise<void> {
        const state = scopeStateFor(roundId);

        if (state === null || state.edit === null) {
            fail(
                `The edit window has closed. Ask ${tabulator()} to correct the result.`,
            );

            return;
        }

        draft.value = draftFromResultEntries(
            current.id,
            roundId,
            formEntries(current, roundId),
            state.edit.version.entries,
            state.edit.version.remarks,
        );
        mode.value = {
            kind: 'edit',
            target: {
                versionId: state.edit.versionId,
                versionNumber: state.edit.versionNumber,
            },
        };
    }

    function openResubmit(
        roundId: number | null,
        current: VolunteerEvent,
    ): void {
        const state = scopeStateFor(roundId);

        if (state === null || !state.canResubmit) {
            fail(
                'This result was not sent back, so there is nothing to resend.',
            );

            return;
        }

        const rejected = statuses.versions.find(
            (version) =>
                version.event_id === current.id &&
                version.round_id === roundId &&
                version.version_number === state.versionNumber,
        );

        draft.value =
            rejected === undefined
                ? emptyDraft(current.id, roundId, formEntries(current, roundId))
                : draftFromVersion(rejected, formEntries(current, roundId));
        rejectionReason.value = state.reason;
    }

    async function openNew(
        roundId: number | null,
        current: VolunteerEvent,
        mine: number,
    ): Promise<void> {
        const runtime = sync.runtime;
        const state = scopeStateFor(roundId);

        if (runtime === null || state === null) {
            fail('Sign in to enter a result.');

            return;
        }

        if (!state.canEnter) {
            fail(
                state.status === 'automatic'
                    ? 'The judges score this round. There is nothing to enter.'
                    : 'A result is already on its way for this. Open the event to follow it.',
            );

            return;
        }

        const saved = await runtime.drafts.loadResult(current.id, roundId);

        if (!isCurrent(runtime, mine)) {
            return;
        }

        if (saved === null) {
            draft.value = emptyDraft(
                current.id,
                roundId,
                formEntries(current, roundId),
            );

            return;
        }

        draft.value = reconcileDraft(
            saved.draft,
            formEntries(current, roundId),
        );
        restoredAt.value = saved.savedAt;
    }

    async function open(params: OpenParams): Promise<void> {
        flush();
        reset();
        load.value = 'loading';

        const runtime = sync.runtime;
        const parsed = parseScopeKey(params.scope);

        if (runtime === null) {
            fail('Sign in to enter a result.');

            return;
        }

        if (!parsed.ok) {
            fail('This result form does not exist.');

            return;
        }

        const mine = generation;

        try {
            await events.load(params.eventId);

            if (!isCurrent(runtime, mine)) {
                return;
            }

            const state = events.stateOf(params.eventId);

            if (state.event === null) {
                fail(state.message ?? 'This event is not available.');

                return;
            }

            event.value = state.event;
            await statuses.loadVersions();

            if (!isCurrent(runtime, mine)) {
                return;
            }

            if (
                parsed.roundId !== null &&
                !state.event.rounds.some((round) => round.id === parsed.roundId)
            ) {
                fail('This round does not belong to the event.');

                return;
            }

            if (parsed.roundId === null && !state.event.whole_event) {
                fail(
                    `The final ranking is not assigned to you. Ask ${tabulator()} if it should be.`,
                );

                return;
            }

            const readiness = readinessFor(state.event, parsed.roundId);

            if (readiness !== null && !readiness.ready) {
                waitingFor.value = readiness.waitingFor;
                load.value = 'ready';

                return;
            }

            if (params.fix !== null) {
                await openFix(params.fix, state.event, mine);
            } else if (params.edit) {
                await openEdit(parsed.roundId, state.event);
            } else if (params.resubmit) {
                openResubmit(parsed.roundId, state.event);
            } else {
                await openNew(parsed.roundId, state.event, mine);
            }

            if (!isCurrent(runtime, mine)) {
                return;
            }

            if (readiness !== null && draft.value !== null) {
                draft.value = withPeriodRows(
                    withPickedFlag(draft.value, periodRule.value),
                    periodRule.value,
                );
            }

            if (!hasFailed()) {
                load.value = 'ready';
            }
        } catch (error) {
            if (isCurrent(runtime, mine)) {
                fail(describeFailure(error).message);
            }
        }
    }

    function updateStatus(
        entryId: number,
        status: Parameters<typeof setStatus>[2],
    ): void {
        const current = draft.value;

        if (current !== null) {
            change({
                ...current,
                entries: setStatus(current.entries, entryId, status),
                checked: false,
            });
        }
    }

    function updateRank(entryId: number, rank: number | null): void {
        const current = draft.value;

        if (current !== null) {
            change({
                ...current,
                entries: setRank(current.entries, entryId, rank),
                checked: false,
            });
        }
    }

    function updateRawScore(entryId: number, text: string): void {
        const current = draft.value;

        if (current !== null) {
            change({
                ...current,
                entries: setRawScore(current.entries, entryId, text),
            });
        }
    }

    function updateRemarks(text: string): void {
        const current = draft.value;

        if (current !== null) {
            change({ ...current, remarks: text });
        }
    }

    function updateRankMode(rankMode: RankMode): void {
        const current = draft.value;

        if (current !== null) {
            change({ ...current, rankMode });
        }
    }

    function moveCompeting(orderedIds: readonly number[]): void {
        const current = draft.value;

        if (current !== null) {
            change({
                ...current,
                entries: reorder(current.entries, orderedIds),
                checked: false,
            });
        }
    }

    function updateTie(entryId: number, tied: boolean): void {
        const current = draft.value;

        if (current !== null) {
            change({
                ...current,
                entries: setTie(current.entries, entryId, tied),
                checked: false,
            });
        }
    }

    function rankAsShown(): void {
        const current = draft.value;

        if (current !== null) {
            change({
                ...current,
                entries: rankInDisplayedOrder(current.entries),
                checked: false,
            });
        }
    }

    function updateMatchScore(side: MatchSideNumber, text: string): void {
        if (draft.value !== null) {
            change(setMatchScore(draft.value, side, text));
        }
    }

    function updateMatchOutcome(outcome: MatchOutcome): void {
        if (draft.value !== null) {
            change(setMatchOutcome(draft.value, outcome));
        }
    }

    function updateWalkover(absent: MatchSideNumber | null): void {
        if (draft.value !== null) {
            change(
                withPeriodRows(
                    setWalkover(draft.value, absent),
                    periodRule.value,
                ),
            );
        }
    }

    function updatePeriodScore(
        side: MatchSideNumber,
        index: number,
        text: string,
    ): void {
        if (draft.value !== null && periodRule.value !== null) {
            change(
                setPeriodScore(
                    draft.value,
                    periodRule.value,
                    side,
                    index,
                    text,
                ),
            );
        }
    }

    function addMatchPeriod(): void {
        if (draft.value !== null && periodRule.value !== null) {
            change(addPeriod(draft.value, periodRule.value));
        }
    }

    function removeMatchPeriod(): void {
        if (draft.value !== null && periodRule.value !== null) {
            change(removePeriod(draft.value, periodRule.value));
        }
    }

    function updateChecked(checked: boolean): void {
        const current = draft.value;

        if (current !== null) {
            draft.value = { ...current, checked };
        }
    }

    async function addPhotos(files: readonly File[]): Promise<void> {
        const runtime = sync.runtime;
        const current = draft.value;

        if (runtime === null || current === null) {
            return;
        }

        photoError.value = null;

        let next = current;

        for (const file of files) {
            if (
                PHOTO_MAX_PER_PARENT -
                    existingPhotos.value -
                    next.photos.length <=
                0
            ) {
                photoError.value = `You can attach at most ${PHOTO_MAX_PER_PARENT} photos.`;

                break;
            }

            try {
                const photo = await storeDraftPhoto(runtime.photoDeps, file);

                next = {
                    ...next,
                    photos: [...next.photos, photo],
                    checked: false,
                };
            } catch (error) {
                photoError.value = describeSubmitFailure(error);
            }
        }

        change(next);
    }

    async function removePhoto(photoId: string): Promise<void> {
        const runtime = sync.runtime;
        const current = draft.value;
        const photo = current?.photos.find(
            (candidate) => candidate.id === photoId,
        );

        if (runtime === null || current === null || photo === undefined) {
            return;
        }

        await removeDraftPhoto(runtime.photoDeps, photo).catch(() => undefined);
        change({
            ...current,
            photos: current.photos.filter(
                (candidate) => candidate.id !== photoId,
            ),
        });
    }

    async function previewOf(photoId: string): Promise<string | null> {
        const runtime = sync.runtime;
        const photo = draft.value?.photos.find(
            (candidate) => candidate.id === photoId,
        );

        if (runtime === null || photo === undefined) {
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

    function review(): boolean {
        showErrors.value = true;

        if (validation.value?.ok !== true) {
            return false;
        }

        step.value = 'review';
        submitError.value = null;

        return true;
    }

    function backToForm(): void {
        step.value = 'form';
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

        if (validation.value?.ok !== true) {
            step.value = 'form';
            showErrors.value = true;

            return false;
        }

        if (!current.checked) {
            submitError.value =
                'Tick the box to confirm you checked the names and ranks against the sheet.';

            return false;
        }

        busy.value = true;
        submitError.value = null;
        cancelSave?.();
        cancelSave = null;
        pendingSave = false;

        try {
            await submitResult(runtime.submitDeps, {
                draft: current,
                mode: mode.value,
                display: {
                    event: loaded.name,
                    scope: scope.value,
                    summary: summarizeDraft(current, codes.value),
                },
                now: new Date(services.env.clock.now()),
            });

            for (const photo of current.photos) {
                await removeDraftPhoto(runtime.photoDeps, photo).catch(
                    () => undefined,
                );
            }

            if (mode.value.kind === 'create') {
                await runtime.drafts
                    .removeResult(current.eventId, current.roundId)
                    .catch(() => undefined);
            }

            step.value = 'sent';

            return true;
        } catch (error) {
            submitError.value = describeSubmitFailure(error);

            return false;
        } finally {
            busy.value = false;
        }
    }

    return {
        load,
        message,
        event,
        draft,
        mode,
        step,
        showErrors,
        serverErrors,
        busy,
        submitError,
        photoError,
        restoredAt,
        existingPhotos,
        rejectionReason,
        waitingFor,
        isMatch,
        periodRule,
        sideLabels,
        matchSides,
        validation,
        scope,
        codes,
        photoSlots,
        open,
        reset,
        flush,
        updateStatus,
        updateRank,
        updateRawScore,
        updateRemarks,
        updateRankMode,
        moveCompeting,
        updateTie,
        rankAsShown,
        updateMatchScore,
        updateMatchOutcome,
        updateWalkover,
        updatePeriodScore,
        addMatchPeriod,
        removeMatchPeriod,
        updateChecked,
        addPhotos,
        removePhoto,
        previewOf,
        review,
        backToForm,
        send,
    };
});
