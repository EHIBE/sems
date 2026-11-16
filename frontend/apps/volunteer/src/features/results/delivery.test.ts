import { afterEach, describe, expect, it } from 'vite-plus/test';
import { branding } from '../../shared/branding';
import type { QueueRow } from '../outbox/queueRows';
import { describeDelivery, latestDelivery } from './delivery';

function row(overrides: Partial<QueueRow>): QueueRow {
    return {
        uuid: 'a',
        kind: 'result',
        eventId: 42,
        scope: 'final',
        title: 'Basketball',
        subtitle: '',
        isEdit: false,
        state: 'queued',
        reason: null,
        category: null,
        attempts: 0,
        createdAt: 1,
        sentAt: null,
        nextAttemptAt: null,
        photos: { total: 0, sent: 0, waiting: 0, needsFix: 0 },
        canEdit: false,
        canDiscard: false,
        retryUuid: null,
        ...overrides,
    };
}

describe('delivery on the sent screen', () => {
    it('says Sent to COA only once the outbox row was delivered', () => {
        const sent = describeDelivery('sent', true, 'result');

        expect(sent.heading).toBe('Sent to COA');
        expect(sent.state).toBe('synced');
        expect(sent.delivered).toBe(true);
        expect(describeDelivery('queued', true, 'result').heading).not.toBe(
            'Sent to COA',
        );
    });

    it('says plainly that the result waits on the phone while offline', () => {
        const offline = describeDelivery(null, false, 'result');

        expect(offline.heading).toBe(
            'Saved on this phone, sending when the signal is back',
        );
        expect(offline.label).toBe('Saved, offline');
        expect(offline.delivered).toBe(false);
    });

    it('names a failed or blocked send instead of hedging', () => {
        expect(describeDelivery('failed', true, 'result').label).toBe(
            'Failed (retrying)',
        );
        expect(describeDelivery('needs_fix', true, 'result').heading).toBe(
            'Saved on this phone, not sent',
        );
        expect(describeDelivery('sending', true, 'forfeit').detail).toContain(
            'report',
        );
    });

    it('reads the newest row for the same event, kind and scope', () => {
        const rows = [
            row({ uuid: 'old', state: 'sent', createdAt: 1 }),
            row({ uuid: 'new', state: 'queued', createdAt: 5 }),
            row({ uuid: 'other', eventId: 7, createdAt: 9 }),
            row({ uuid: 'forfeit', kind: 'forfeit', createdAt: 9 }),
            row({ uuid: 'round', scope: 'round-8', createdAt: 9 }),
        ];

        expect(latestDelivery(rows, 'result', 42, 'final')?.uuid).toBe('new');
        expect(latestDelivery(rows, 'forfeit', 42, 'final')?.uuid).toBe(
            'forfeit',
        );
        expect(latestDelivery(rows, 'result', 99, 'final')).toBeNull();
    });
});

describe('delivery with another branding', () => {
    const nddu = branding.value;

    afterEach(() => {
        branding.value = nddu;
    });

    it('names the branded tabulator', () => {
        branding.value = {
            ...nddu,
            panels: {
                ...nddu.panels,
                tabulator: { ...nddu.panels.tabulator, label: 'Audit Desk' },
            },
        };

        expect(describeDelivery('sent', true, 'result').heading).toBe(
            'Sent to Audit Desk',
        );
        expect(describeDelivery('sent', true, 'result').detail).toBe(
            'Audit Desk has your result.',
        );
    });
});
