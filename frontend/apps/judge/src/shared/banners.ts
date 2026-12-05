import type { StorageWarning } from '@sems/offline-queue';
import type { BannerKind } from '@sems/ui';
import { formatBytes, formatDuration } from './format';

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
    sessionExpired: boolean;
    unsent: number;
    needsFix: number;
    failing: number;
    warnings: readonly StorageWarning[];
}

function warningMessage(warning: StorageWarning): string {
    if (warning.kind === 'queue-size') {
        return `Unsent scores use ${formatBytes(warning.queuedBytes)} on this device. Connect and send them soon.`;
    }

    return `Nothing has been sent for ${formatDuration(warning.unsyncedForMs)} and scores are still waiting. Open the app with a connection so they can be sent.`;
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
                'You are signed out. Your saved scores are safe. Sign in to send them.',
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
            message: 'You are offline. Your scores are saved on this device.',
            action: null,
        });
    }

    for (const warning of input.warnings) {
        banners.push({
            id: `storage-${warning.kind}`,
            kind: null,
            tone: 'warning',
            message: warningMessage(warning),
            action: { type: 'queue', label: 'See unsent scores' },
        });
    }

    if (input.needsFix > 0) {
        banners.push({
            id: 'needs-fix',
            kind: null,
            tone: 'danger',
            message: 'Some scores need your attention before they can be sent.',
            action: { type: 'queue', label: 'See unsent scores' },
        });
    }

    if (
        input.unsent > 0 &&
        !input.sessionExpired &&
        (!input.online || input.failing > 0)
    ) {
        banners.push({
            id: 'outbox',
            kind: null,
            tone: input.online ? 'warning' : 'info',
            message: input.online
                ? 'Some scores were not sent yet. The app keeps trying.'
                : 'Your scores are waiting to be sent.',
            action: input.online ? { type: 'sync', label: 'Send now' } : null,
        });
    }

    return banners;
}
