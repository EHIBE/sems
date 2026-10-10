import {
    CloudCheck,
    CloudOff,
    CloudUpload,
    CirclePause,
    RefreshCw,
} from 'lucide-vue-next';
import type { Component } from 'vue';
import type { Tone } from '../../lib/tone';

export type SyncState = 'synced' | 'syncing' | 'pending' | 'offline' | 'paused';

export interface SyncDefinition {
    tone: Tone;
    icon: Component;
    label: string;
}

export const syncDefinitions: Record<SyncState, SyncDefinition> = {
    synced: { tone: 'success', icon: CloudCheck, label: 'All sent' },
    syncing: { tone: 'info', icon: RefreshCw, label: 'Sending' },
    pending: { tone: 'warning', icon: CloudUpload, label: 'Waiting to send' },
    offline: { tone: 'neutral', icon: CloudOff, label: 'Offline' },
    paused: { tone: 'danger', icon: CirclePause, label: 'Sync paused' },
};

export function syncLabel(state: SyncState, pending: number): string {
    const definition = syncDefinitions[state];

    return state === 'pending' && pending > 0
        ? `${definition.label} (${pending})`
        : definition.label;
}
