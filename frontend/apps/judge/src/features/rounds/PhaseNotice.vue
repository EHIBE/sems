<script setup lang="ts">
import { Alert, SyncPill } from '@trackbase/ui';
import { computed } from 'vue';
import { plural } from '../../shared/format';
import { useRoundStore } from './useRoundStore';

const round = useRoundStore();

const waiting = computed(() => round.scoresQueue.waiting);
const anyScored = computed(
    () => round.progress?.entries.some((item) => item.scored > 0) ?? false,
);
</script>

<template>
    <div class="grid gap-3">
        <Alert v-if="round.fromCache" tone="info" data-testid="from-cache">
            This is the copy of the round saved on your device. It updates when
            you are online.
        </Alert>
        <Alert
            v-if="round.phase === 'locked'"
            tone="success"
            title="Locked"
            data-testid="phase-locked"
        >
            Your scores for this round are locked and cannot be changed. Only
            COA can reopen a round.
        </Alert>
        <Alert
            v-else-if="round.phase === 'locking'"
            tone="info"
            title="Locking"
            data-testid="phase-locking"
        >
            Your lock is saved on this device and is sent as soon as you are
            online. You cannot change your scores meanwhile.
        </Alert>
        <Alert
            v-else-if="round.phase === 'lock_failed'"
            tone="danger"
            title="The lock was refused"
            data-testid="phase-lock-failed"
        >
            {{
                round.lockFailureReason ?? 'The server did not accept the lock.'
            }}
            Fix your scores, then lock the round again from the review screen.
        </Alert>

        <Alert
            v-if="round.scoresQueue.needsFix > 0"
            tone="danger"
            title="Some scores were not saved"
            data-testid="scores-needs-fix"
        >
            {{
                round.scoresQueue.reason ??
                'The server did not accept some scores.'
            }}
            Open the queue to see them.
        </Alert>

        <div
            v-if="round.phase !== 'locked'"
            class="border-lane flex flex-wrap items-center gap-x-3 gap-y-2 border-y-2 py-3"
        >
            <SyncPill
                v-if="waiting > 0"
                state="queued"
                label="Saved on this device"
            />
            <SyncPill v-else-if="anyScored" state="synced" label="Sent" />
            <p
                v-if="waiting > 0"
                class="text-fg min-w-0 flex-1 text-base"
                data-testid="save-state"
            >
                {{ plural(waiting, 'change is', 'changes are') }} saved on this
                device and waiting to be sent.
            </p>
            <p
                v-else
                class="text-fg min-w-0 flex-1 text-base"
                data-testid="save-state"
            >
                Your scores are saved.
            </p>
        </div>
    </div>
</template>
