import type { NewOutboxItem } from '../types';

export const UUID_A = '0f8fad5b-d9cb-469f-a165-70867728950e';
export const UUID_B = '1b4e28ba-2fa1-41d2-883f-0016d3cca427';
export const UUID_C = '6ba7b810-9dad-41d1-80b4-00c04fd430c8';
export const UUID_D = '7c9e6679-7425-40de-944b-e07fc1f90ae7';
export const UUID_E = '886313e1-3b8a-4372-9b90-0c9aee199e5d';

export function newItem(overrides: Partial<NewOutboxItem> = {}): NewOutboxItem {
    return {
        uuid: UUID_A,
        owner: 'volunteer:1',
        kind: 'result',
        eventId: 42,
        payload: { round_id: null, entries: [{ event_entry_id: 11, rank: 1 }] },
        blobRef: null,
        dependsOn: null,
        coalesceKey: null,
        state: 'queued',
        attempts: 0,
        lastError: null,
        lastErrorDetails: null,
        nextAttemptAt: null,
        response: null,
        createdAt: 1_800_000_000_000,
        updatedAt: 1_800_000_000_000,
        sentAt: null,
        ...overrides,
    };
}
