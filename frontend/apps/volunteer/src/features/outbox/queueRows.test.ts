import type { OutboxItem } from '@trackbase/offline-queue';
import {
    newItem,
    UUID_A,
    UUID_B,
    UUID_C,
    UUID_D,
} from '@trackbase/offline-queue/testing';
import { describe, expect, it } from 'vite-plus/test';
import { eventDetail } from '../../testing/fixtures';
import { emptyDraft, setRank } from '../results/draft';
import {
    buildQueuedCreate,
    buildQueuedForfeit,
    buildQueuedPhoto,
} from '../results/payload';
import { buildQueueRows } from './queueRows';

const when = new Date('2026-12-14T14:02:11+08:00');
let seq = 0;

function item(overrides: Partial<OutboxItem>): OutboxItem {
    seq += 1;

    return { ...newItem(overrides), seq };
}

function result(overrides: Partial<OutboxItem> = {}): OutboxItem {
    const base = emptyDraft(42, null, eventDetail().entries);
    const entries = setRank(
        setRank(setRank(base.entries, 11, 1), 12, 2),
        13,
        3,
    );

    return item({
        uuid: UUID_A,
        payload: buildQueuedCreate({
            uuid: UUID_A,
            draft: { ...base, entries },
            clientCreatedAt: when,
            photosExpected: 2,
            display: {
                event: 'Basketball',
                scope: 'Final ranking',
                summary: '1 BC, 2 CEAT, 3 CEAS',
            },
        }),
        ...overrides,
    });
}

function photo(uuid: string, overrides: Partial<OutboxItem> = {}): OutboxItem {
    return item({
        uuid,
        kind: 'attachment',
        dependsOn: UUID_A,
        blobRef: uuid,
        payload: buildQueuedPhoto(1, {
            event: 'Basketball',
            scope: 'Final ranking',
        }),
        ...overrides,
    });
}

describe('buildQueueRows', () => {
    it('shows a result with its photo progress and no separate photo rows', () => {
        const rows = buildQueueRows([
            result(),
            photo(UUID_B),
            photo(UUID_C, { state: 'sent' }),
        ]);

        expect(rows).toHaveLength(1);
        expect(rows[0]).toMatchObject({
            title: 'Basketball: Final ranking',
            subtitle: '1 BC, 2 CEAT, 3 CEAS',
            state: 'queued',
            photos: { total: 2, sent: 1, waiting: 1, needsFix: 0 },
        });
    });

    it('lets a queued result that never left the device be edited', () => {
        const [row] = buildQueueRows([result()]);

        expect(row).toMatchObject({ canEdit: true, canDiscard: true });
    });

    it('does not offer an edit once an attempt was made', () => {
        const [row] = buildQueueRows([
            result({ attempts: 1, state: 'failed' }),
        ]);

        expect(row).toMatchObject({
            state: 'failed',
            canEdit: false,
            canDiscard: true,
        });
    });

    it('offers a fix for a validation problem and keeps the server reason', () => {
        const [row] = buildQueueRows([
            result({
                state: 'needs_fix',
                attempts: 1,
                lastError: 'Ranks must be a valid ordering with no gaps.',
                lastErrorDetails: { category: 'validation' },
            }),
        ]);

        expect(row).toMatchObject({
            state: 'needs_fix',
            canEdit: true,
            category: 'validation',
            reason: 'Ranks must be a valid ordering with no gaps.',
        });
    });

    it.each(['conflict', 'edit-window', 'forbidden', 'not-found'])(
        'does not offer a fix for a %s',
        (category) => {
            const [row] = buildQueueRows([
                result({
                    state: 'needs_fix',
                    attempts: 1,
                    lastError: 'No',
                    lastErrorDetails: { category },
                }),
            ]);

            expect(row?.canEdit).toBe(false);
            expect(row?.canDiscard).toBe(true);
        },
    );

    it('cannot discard what is being sent right now', () => {
        const [row] = buildQueueRows([result({ state: 'sending' })]);

        expect(row?.canDiscard).toBe(false);
    });

    it('shows a sent result with a photo that needs a fix, and lets the photo be retried', () => {
        const [row] = buildQueueRows([
            result({ state: 'sent', sentAt: 5 }),
            photo(UUID_B, {
                state: 'needs_fix',
                lastError: 'The photo is larger than 1.5 MB.',
                lastErrorDetails: { category: 'photo' },
            }),
        ]);

        expect(row).toMatchObject({
            state: 'needs_fix',
            reason: 'The photo is larger than 1.5 MB.',
            retryUuid: UUID_B,
        });
    });

    it('shows a fully sent result as sent', () => {
        const [row] = buildQueueRows([
            result({ state: 'sent', sentAt: 5 }),
            photo(UUID_B, { state: 'sent' }),
        ]);

        expect(row).toMatchObject({
            state: 'sent',
            canDiscard: false,
            canEdit: false,
        });
    });

    it('describes a forfeit report', () => {
        const [row] = buildQueueRows([
            item({
                uuid: UUID_D,
                kind: 'forfeit',
                payload: buildQueuedForfeit({
                    entryId: 13,
                    reason: 'Team did not show',
                    display: { event: 'Basketball', department: 'CEAS' },
                }),
            }),
        ]);

        expect(row).toMatchObject({
            kind: 'forfeit',
            title: 'Forfeit report: Basketball',
            subtitle: 'CEAS: Team did not show',
            canEdit: false,
        });
    });

    it('lists unsent work oldest first and sent work after it, newest first', () => {
        const rows = buildQueueRows([
            result({ uuid: UUID_A, state: 'sent', sentAt: 10, createdAt: 1 }),
            result({ uuid: UUID_B, createdAt: 3 }),
            result({ uuid: UUID_C, createdAt: 2 }),
            result({ uuid: UUID_D, state: 'sent', sentAt: 20, createdAt: 4 }),
        ]);

        expect(rows.map((row) => row.uuid)).toEqual([
            UUID_C,
            UUID_B,
            UUID_D,
            UUID_A,
        ]);
    });

    it('survives a payload it cannot read', () => {
        const [row] = buildQueueRows([result({ payload: { nonsense: true } })]);

        expect(row?.title).toBe('Result');
        expect(row?.subtitle).toBe('This result could not be read.');
    });
});
