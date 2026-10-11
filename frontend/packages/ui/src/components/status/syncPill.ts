import {
    CircleX,
    Clock,
    CloudCheck,
    RefreshCw,
    TriangleAlert,
} from 'lucide-vue-next';
import type { Component } from 'vue';
import type { Tone } from '../../lib/tone';

export type SyncPillState =
    | 'queued'
    | 'sending'
    | 'synced'
    | 'failed'
    | 'conflict';

export interface SyncPillDefinition {
    tone: Tone;
    icon: Component;
    label: string;
}

export const syncPillStates: readonly SyncPillState[] = [
    'queued',
    'sending',
    'synced',
    'failed',
    'conflict',
];

export const syncPillDefinitions: Record<SyncPillState, SyncPillDefinition> = {
    queued: { tone: 'warning', icon: Clock, label: 'Waiting to send' },
    sending: { tone: 'info', icon: RefreshCw, label: 'Sending' },
    synced: { tone: 'success', icon: CloudCheck, label: 'Sent' },
    failed: { tone: 'danger', icon: CircleX, label: 'Not sent' },
    conflict: {
        tone: 'danger',
        icon: TriangleAlert,
        label: 'Needs a decision',
    },
};

export function syncPillLabel(state: SyncPillState, count: number): string {
    const definition = syncPillDefinitions[state];

    return count > 1 ? `${definition.label} (${count})` : definition.label;
}
