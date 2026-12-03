import { isProblemError } from '@sems/api-client';
import type { Unsubscribe } from '@sems/offline-queue';
import { defineStore } from 'pinia';
import { computed, ref, shallowRef, watch } from 'vue';
import { SAVE_DEBOUNCE_MS } from '../../shared/config';
import { describeFailure } from '../../shared/problems';
import { useServices } from '../../shared/services';
import { useSyncStore } from '../outbox/useSyncStore';
import {
    cellKey,
    differingCells,
    mergeCells,
    type CellValues,
} from '../scoring/cells';
import { emptyDraft, type RoundDraft } from '../scoring/drafts';
import {
    buildLockPayload,
    buildScoresChunks,
    lockCoalesceKey,
    parseQueuedScores,
    scoresCoalesceKey,
} from '../scoring/payload';
import { checkScore, type ScoreIssue } from '../scoring/scale';
import { lockFlowOf } from './lockFlow';
import {
    isEditablePhase,
    latestLockItem,
    lockPhase,
    scoresQueueState,
    type LockPhase,
    type ScoresQueueState,
} from './lockPhase';
import type { RoundModel, ServerScores } from './model';
import { roundProgressOf, type RoundProgress } from './progress';

export type RoundStatus = 'idle' | 'loading' | 'ready' | 'error';

const REFRESH_MIN_MS = 10_000;

export type SetScoreResult =
    | { readonly ok: true }
    | {
          readonly ok: false;
          readonly reason: 'not_editable' | 'unknown_cell' | ScoreIssue;
      };

export type LockOutcome =
    | { readonly ok: true }
    | { readonly ok: false; readonly reason: 'not_ready' | 'failed' };

const NO_QUEUE: ScoresQueueState = { waiting: 0, needsFix: 0, reason: null };

export const useRoundStore = defineStore('round', () => {
    const services = useServices();
    const sync = useSyncStore();

    const roundId = ref<number | null>(null);
    const round = shallowRef<RoundModel | null>(null);
    const roundAt = ref<number | null>(null);
    const server = shallowRef<ServerScores | null>(null);
    const serverAt = ref<number | null>(null);
    const draft = shallowRef<RoundDraft | null>(null);
    const status = ref<RoundStatus>('idle');
    const message = ref<string | null>(null);
    const fromCache = ref(false);
    const reviewing = ref(false);
    const lockError = ref<string | null>(null);
    let flushTimer: Unsubscribe | null = null;
    let dirty = false;
    let generation = 0;
    let lastRefreshAt = 0;

    const revision = computed(() =>
        Math.max(server.value?.revision ?? 1, draft.value?.revision ?? 1),
    );

    const values = computed<CellValues>(() => {
        const base = server.value?.values ?? {};
        const own =
            draft.value !== null && draft.value.revision === revision.value
                ? draft.value.values
                : {};

        return mergeCells(base, own);
    });

    const progress = computed<RoundProgress | null>(() =>
        round.value === null
            ? null
            : roundProgressOf(round.value, values.value),
    );

    const lockItem = computed(() =>
        roundId.value === null
            ? null
            : latestLockItem(sync.items, roundId.value),
    );

    const phase = computed<LockPhase>(() => {
        const seen =
            server.value !== null && serverAt.value !== null
                ? {
                      locked: server.value.locked,
                      revision: server.value.revision,
                      fetchedAt: serverAt.value,
                  }
                : round.value !== null && roundAt.value !== null
                  ? {
                        locked: round.value.locked,
                        revision: revision.value,
                        fetchedAt: roundAt.value,
                    }
                  : null;
        const item = lockItem.value;

        return lockPhase({
            server: seen,
            lockItem:
                item === null
                    ? null
                    : { state: item.state, sentAt: item.sentAt },
        });
    });

    const scoresQueue = computed<ScoresQueueState>(() =>
        roundId.value === null
            ? NO_QUEUE
            : scoresQueueState(sync.items, roundId.value),
    );

    const flow = computed(() =>
        lockFlowOf(
            phase.value,
            progress.value?.complete === true,
            reviewing.value,
        ),
    );

    const editable = computed(
        () => round.value !== null && isEditablePhase(phase.value),
    );

    const lockFailureReason = computed(() =>
        phase.value === 'lock_failed'
            ? (lockItem.value?.lastError ?? null)
            : null,
    );

    function cancelFlush(): void {
        flushTimer?.();
        flushTimer = null;
    }

    function resetRound(): void {
        cancelFlush();
        dirty = false;
        generation += 1;
        lastRefreshAt = 0;
        roundId.value = null;
        round.value = null;
        roundAt.value = null;
        server.value = null;
        serverAt.value = null;
        draft.value = null;
        status.value = 'idle';
        message.value = null;
        fromCache.value = false;
        reviewing.value = false;
        lockError.value = null;
    }

    async function discardStaleScores(
        id: number,
        current: number,
    ): Promise<void> {
        const runtime = sync.runtime;

        if (runtime === null) {
            return;
        }

        for (const item of await runtime.outbox.list()) {
            const queued =
                item.kind === 'judge_scores'
                    ? parseQueuedScores(item.payload)
                    : null;
            const unsent = item.state !== 'sent' && item.state !== 'sending';

            if (
                queued !== null &&
                unsent &&
                queued.round_id === id &&
                queued.revision < current
            ) {
                await runtime.outbox.discard(item.uuid).catch(() => undefined);
            }
        }
    }

    async function rebase(
        id: number,
        stored: RoundDraft | null,
        baseline: ServerScores | null,
    ): Promise<RoundDraft> {
        const now = services.env.clock.now();
        const target = baseline?.revision ?? stored?.revision ?? 1;

        if (stored === null) {
            return emptyDraft(target, now);
        }

        if (stored.revision >= target) {
            return stored;
        }

        const carried = differingCells(stored.values, baseline?.values ?? {});
        const next: RoundDraft = {
            revision: target,
            values: carried,
            updatedAt: now,
        };

        await discardStaleScores(id, target);
        await sync.runtime?.drafts.save(id, next).catch(() => undefined);
        dirty = Object.keys(carried).length > 0;

        return next;
    }

    async function applyServer(
        id: number,
        next: ServerScores | null,
        at: number | null,
        stored: RoundDraft | null,
    ): Promise<void> {
        const previous = server.value;

        if (next !== null) {
            server.value = next;
            serverAt.value = at;
        }

        if (next !== null && next.locked) {
            draft.value = emptyDraft(next.revision, services.env.clock.now());
            dirty = false;
            await sync.runtime?.drafts.remove(id).catch(() => undefined);

            return;
        }

        const started = draft.value;
        const rebased = await rebase(id, stored ?? started, next ?? previous);
        const latest = draft.value;

        draft.value =
            latest !== started &&
            latest !== null &&
            latest.revision === rebased.revision
                ? {
                      ...rebased,
                      values: { ...rebased.values, ...latest.values },
                  }
                : rebased;
    }

    async function recoverUnsent(): Promise<void> {
        const current = draft.value;

        if (current === null || !editable.value) {
            return;
        }

        const pending = differingCells(
            current.values,
            server.value?.values ?? {},
        );

        if (
            Object.keys(pending).length > 0 &&
            scoresQueue.value.waiting === 0
        ) {
            dirty = true;
            await flush();
        }
    }

    async function load(id: number): Promise<void> {
        const runtime = sync.runtime;

        if (runtime === null) {
            return;
        }

        resetRound();
        roundId.value = id;
        status.value = 'loading';

        const mine = generation;

        try {
            const [loadedRound, loadedScores] = await Promise.all([
                runtime.repo.round(id),
                runtime.repo.scores(id).catch(() => null),
            ]);

            if (mine !== generation) {
                return;
            }

            round.value = loadedRound.value;
            roundAt.value = loadedRound.storedAt;
            fromCache.value = loadedRound.source === 'cache';

            const stored = await runtime.drafts.load(id);

            await applyServer(
                id,
                loadedScores?.value ?? null,
                loadedScores?.storedAt ?? null,
                stored,
            );

            if (mine !== generation) {
                return;
            }

            status.value = 'ready';
            message.value = null;
            await recoverUnsent();
        } catch (error) {
            if (mine !== generation) {
                return;
            }

            message.value = describeFailure(error).message;
            status.value = 'error';
        }
    }

    async function refreshServer(): Promise<void> {
        const runtime = sync.runtime;
        const id = roundId.value;

        if (runtime === null || id === null || !runtime.canFetch()) {
            return;
        }

        const mine = generation;

        try {
            const [loadedRound, loadedScores] = await Promise.all([
                runtime.repo.round(id),
                runtime.repo.scores(id),
            ]);

            if (mine !== generation) {
                return;
            }

            round.value = loadedRound.value;
            roundAt.value = loadedRound.storedAt;
            fromCache.value = loadedRound.source === 'cache';
            await applyServer(
                id,
                loadedScores.value,
                loadedScores.storedAt,
                null,
            );
        } catch (error) {
            if (mine !== generation) {
                return;
            }

            if (
                isProblemError(error) &&
                (error.status === 404 || error.status === 403)
            ) {
                message.value = describeFailure(error).message;
                status.value = 'error';
            }
        }
    }

    async function ensure(id: number): Promise<void> {
        if (roundId.value === id && status.value !== 'error') {
            const now = services.env.clock.now();

            if (
                status.value === 'ready' &&
                now - lastRefreshAt >= REFRESH_MIN_MS
            ) {
                lastRefreshAt = now;
                void refreshServer();
            }

            return;
        }

        lastRefreshAt = services.env.clock.now();
        await load(id);
    }

    async function flush(force = false): Promise<void> {
        cancelFlush();

        const runtime = sync.runtime;
        const current = round.value;
        const working = draft.value;

        if (
            runtime === null ||
            current === null ||
            working === null ||
            (!dirty && !force)
        ) {
            return;
        }

        if (Object.keys(working.values).length === 0) {
            dirty = false;

            return;
        }

        dirty = false;

        for (const chunk of buildScoresChunks(
            current.id,
            working.revision,
            current.name,
            working.values,
        )) {
            const item = await runtime.outbox.enqueue({
                kind: 'judge_scores',
                eventId: runtime.eventId,
                payload: chunk.payload,
                coalesceKey: scoresCoalesceKey(
                    current.id,
                    working.revision,
                    chunk.index,
                ),
            });

            sync.note(item);
        }
    }

    function scheduleFlush(): void {
        cancelFlush();
        flushTimer = services.env.scheduler.after(SAVE_DEBOUNCE_MS, () => {
            flushTimer = null;
            void flush();
        });
    }

    function setScore(
        entryId: number,
        criterionId: number,
        thousandths: number,
    ): SetScoreResult {
        const current = round.value;
        const working = draft.value;

        if (current === null || working === null || !editable.value) {
            return { ok: false, reason: 'not_editable' };
        }

        const criterion = current.criteria.find(
            (candidate) => candidate.id === criterionId,
        );

        if (
            criterion === undefined ||
            !current.entries.some((entry) => entry.id === entryId)
        ) {
            return { ok: false, reason: 'unknown_cell' };
        }

        const issue = checkScore(thousandths, criterion.scale);

        if (issue !== null) {
            return { ok: false, reason: issue };
        }

        const key = cellKey(entryId, criterionId);

        if (values.value[key] === thousandths) {
            return { ok: true };
        }

        const next: RoundDraft = {
            revision: working.revision,
            values: { ...working.values, [key]: thousandths },
            updatedAt: services.env.clock.now(),
        };

        draft.value = next;
        dirty = true;
        void sync.runtime?.drafts.save(current.id, next).catch(() => {
            message.value =
                'Your last score could not be saved on this device.';
        });
        scheduleFlush();

        return { ok: true };
    }

    function requestLock(): void {
        if (progress.value?.complete === true && editable.value) {
            lockError.value = null;
            reviewing.value = true;
        }
    }

    function cancelLock(): void {
        reviewing.value = false;
    }

    async function confirmLock(): Promise<LockOutcome> {
        const runtime = sync.runtime;
        const current = round.value;

        if (
            runtime === null ||
            current === null ||
            !editable.value ||
            progress.value?.complete !== true
        ) {
            reviewing.value = false;

            return { ok: false, reason: 'not_ready' };
        }

        try {
            await flush(true);

            const previous = lockItem.value;

            if (previous !== null && previous.state === 'needs_fix') {
                await runtime.outbox.discard(previous.uuid);
            }

            const item = await runtime.outbox.enqueue({
                kind: 'judge_lock',
                eventId: runtime.eventId,
                payload: buildLockPayload(
                    current.id,
                    revision.value,
                    current.name,
                ),
                coalesceKey: lockCoalesceKey(current.id),
            });

            sync.note(item);
            reviewing.value = false;

            return { ok: true };
        } catch (error) {
            reviewing.value = false;
            lockError.value = describeFailure(error).message;

            return { ok: false, reason: 'failed' };
        }
    }

    async function onReopened(id: number): Promise<void> {
        if (roundId.value === id) {
            await refreshServer();
        }
    }

    watch(
        () => lockItem.value?.state,
        (state, before) => {
            if (state === 'sent' && before !== 'sent') {
                void refreshServer();
            }
        },
    );

    return {
        roundId,
        round,
        server,
        draft,
        status,
        message,
        fromCache,
        reviewing,
        lockError,
        revision,
        values,
        progress,
        phase,
        flow,
        editable,
        scoresQueue,
        lockItem,
        lockFailureReason,
        load,
        ensure,
        refreshServer,
        flush,
        setScore,
        requestLock,
        cancelLock,
        confirmLock,
        onReopened,
        reset: resetRound,
    };
});
