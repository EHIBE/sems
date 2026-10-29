import type { ScopeStatusKey } from '../events/scope';

export interface ResultPathPosition {
    complete: number;
    active: boolean;
}

export function resultPathFor(
    status: ScopeStatusKey,
): ResultPathPosition | null {
    switch (status) {
        case 'not_submitted':
            return { complete: 0, active: false };
        case 'queued':
        case 'sending':
        case 'failed_retrying':
            return { complete: 0, active: true };
        case 'sent':
        case 'under_review':
            return { complete: 1, active: true };
        case 'approved':
        case 'corrected':
        case 'locked':
            return { complete: 2, active: false };
        default:
            return null;
    }
}
