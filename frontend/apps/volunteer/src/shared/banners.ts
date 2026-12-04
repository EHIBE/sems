import type { StorageWarning } from '@sems/offline-queue';
import type { BannerKind } from '@sems/ui';
import { formatBytes, formatDuration, plural } from './format';

export type BannerAction = 'sync' | 'sign-in' | 'update' | 'queue';

export interface BannerSpec {
    id: string;
    kind: BannerKind | null;
    tone: 'warning' | 'danger' | 'info' | 'neutral' | 'accent';
    message: string;
    action: { type: BannerAction; label: string } | null;
}

export interface BannerInput {
    maintenance?: string;
    online: boolean;
    updateAvailable: boolean;
    rehearsal: boolean;
    sessionExpired: boolean;
    unsent: number;
    needsFix: number;
    warnings: readonly StorageWarning[];
}

function warningMessage(warning: StorageWarning): string {
    if (warning.kind === 'queue-size') {
        return `Unsent photos and results use ${formatBytes(warning.queuedBytes)} on this device. Connect and send them soon.`;
    }

    return `Nothing has been sent for ${formatDuration(warning.unsyncedForMs)} and work is still waiting. Open the app with a connection so it can be sent.`;
}

export function buildBanners(input: BannerInput): BannerSpec[] {
    const banners: BannerSpec[] = [];

    if (input.maintenance !== undefined && input.maintenance !== '') {
        banners.push({
            id: 'maintenance',
            kind: null,
            tone: 'warning',
            message: `Maintenance: ${input.maintenance}`,
            action: null,
        });
    }

    if (input.sessionExpired) {
        banners.push({
            id: 'session',
            kind: null,
            tone: 'warning',
            message:
                'You are signed out. Your saved work is safe. Sign in to send it.',
            action: { type: 'sign-in', label: 'Sign in' },
        });
    }

    if (input.updateAvailable) {
        banners.push({
            id: 'update',
            kind: 'update',
            tone: 'info',
            message: 'A new version of the app is ready.',
            action: { type: 'update', label: 'Update now' },
        });
    }

    if (!input.online) {
        banners.push({
            id: 'offline',
            kind: 'offline',
            tone: 'neutral',
            message: 'You are offline. Your work is saved on this device.',
            action: null,
        });
    }

    for (const warning of input.warnings) {
        banners.push({
            id: `storage-${warning.kind}`,
            kind: null,
            tone: 'warning',
            message: warningMessage(warning),
            action: { type: 'queue', label: 'Open queue' },
        });
    }

    if (input.needsFix > 0) {
        banners.push({
            id: 'needs-fix',
            kind: null,
            tone: 'danger',
            message: `${plural(input.needsFix, 'item needs', 'items need')} your attention before it can be sent.`,
            action: { type: 'queue', label: 'Open queue' },
        });
    }

    if (input.unsent > 0 && !input.sessionExpired) {
        banners.push({
            id: 'outbox',
            kind: null,
            tone: 'info',
            message: `${plural(input.unsent, 'item is', 'items are')} waiting to be sent.`,
            action: input.online ? { type: 'sync', label: 'Sync now' } : null,
        });
    }

    if (input.rehearsal) {
        banners.push({
            id: 'rehearsal',
            kind: 'rehearsal',
            tone: 'accent',
            message: 'Rehearsal edition. Nothing here is official.',
            action: null,
        });
    }

    return banners;
}
