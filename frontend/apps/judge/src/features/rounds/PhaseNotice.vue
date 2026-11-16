<script setup lang="ts">
import { tabulatorInFull } from '../../shared/branding';
import { Alert } from '@sems/ui';
import { Lock } from 'lucide-vue-next';
import SaveLine from './SaveLine.vue';
import { useRoundStore } from './useRoundStore';

withDefaults(
    defineProps<{
        saveLine?: boolean;
        lockedNotice?: boolean;
        cacheNotice?: boolean;
    }>(),
    {
        saveLine: true,
        lockedNotice: true,
        cacheNotice: true,
    },
);

const round = useRoundStore();
</script>

<template>
    <div class="grid gap-3">
        <Alert
            v-if="cacheNotice && round.fromCache"
            tone="info"
            data-testid="from-cache"
        >
            This is the copy of the round saved on your device. It updates when
            you are online.
        </Alert>
        <div
            v-if="lockedNotice && round.phase === 'locked'"
            role="status"
            class="border-border bg-sunken text-fg rounded-control flex items-start gap-3 border p-4 text-base"
            data-testid="phase-locked"
        >
            <Lock aria-hidden="true" class="mt-0.5 size-6 shrink-0" />
            <div class="grid min-w-0 gap-1 break-words">
                <p class="text-lg leading-snug font-bold">Locked</p>
                <p>
                    Your scores for this round are locked and cannot be changed.
                    Only the {{ tabulatorInFull() }} can reopen a round.
                </p>
            </div>
        </div>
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
            Open Unsent scores to see them.
        </Alert>

        <SaveLine
            v-if="saveLine && round.phase !== 'locked'"
            class="border-lane not-first:border-t not-first:pt-3"
        />
    </div>
</template>
