import type { LockPhase } from './lockPhase';

export type LockFlowState =
    | 'editing'
    | 'ready'
    | 'confirming'
    | 'locking'
    | 'locked'
    | 'failed';

export interface LockFlow {
    readonly state: LockFlowState;
    readonly phase: LockPhase;
    readonly complete: boolean;
}

export type LockFlowEvent =
    | {
          readonly type: 'evidence';
          readonly phase: LockPhase;
          readonly complete: boolean;
      }
    | { readonly type: 'review' };

export const INITIAL_LOCK_FLOW: LockFlow = {
    state: 'editing',
    phase: 'open',
    complete: false,
};

function restingState(phase: LockPhase, complete: boolean): LockFlowState {
    switch (phase) {
        case 'locked':
            return 'locked';
        case 'locking':
            return 'locking';
        case 'lock_failed':
            return 'failed';
        case 'open':
            return complete ? 'ready' : 'editing';
    }
}

export function lockFlowReducer(
    flow: LockFlow,
    event: LockFlowEvent,
): LockFlow {
    switch (event.type) {
        case 'evidence': {
            const keepsConfirming =
                flow.state === 'confirming' &&
                event.complete &&
                (event.phase === 'open' || event.phase === 'lock_failed');

            return {
                state: keepsConfirming
                    ? 'confirming'
                    : restingState(event.phase, event.complete),
                phase: event.phase,
                complete: event.complete,
            };
        }
        case 'review': {
            const canReview =
                flow.complete &&
                (flow.state === 'ready' || flow.state === 'failed');

            return canReview ? { ...flow, state: 'confirming' } : flow;
        }
    }
}

export function lockFlowOf(
    phase: LockPhase,
    complete: boolean,
    reviewing: boolean,
): LockFlow {
    const resting = lockFlowReducer(INITIAL_LOCK_FLOW, {
        type: 'evidence',
        phase,
        complete,
    });

    return reviewing ? lockFlowReducer(resting, { type: 'review' }) : resting;
}

export function isReadOnlyFlow(flow: LockFlow): boolean {
    return flow.state === 'locking' || flow.state === 'locked';
}
