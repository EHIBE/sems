import { describe, expect, it } from 'vite-plus/test';
import { eventDetail, version } from '../../testing/fixtures';
import { draftFromVersion, emptyDraft, setRank, setRawScore } from './draft';
import {
    buildQueuedCreate,
    buildQueuedEdit,
    buildQueuedForfeit,
    buildQueuedPhoto,
    parseQueuedForfeit,
    parseQueuedPhoto,
    parseQueuedResult,
    parseSentVersion,
    summarizeEntries,
    toEditResultPayload,
    toForfeitPayload,
    toNewResultPayload,
} from './payload';
import { versionToJson } from '../outbox/transport';

const UUID = '0f8fad5b-d9cb-469f-a165-70867728950e';
const display = {
    event: 'Basketball',
    scope: 'Final ranking',
    summary: '1 BC',
};
const when = new Date('2026-12-14T14:02:11+08:00');

function ranked() {
    const base = emptyDraft(42, null, eventDetail().entries);
    const entries = setRawScore(
        setRank(setRank(base.entries, 11, 1), 12, 2),
        11,
        '78',
    );

    return { ...base, entries, remarks: '  Match ended on time  ' };
}

describe('queued result payloads', () => {
    it('builds a create payload that matches the API shape', () => {
        const payload = buildQueuedCreate({
            uuid: UUID,
            draft: ranked(),
            clientCreatedAt: when,
            photosExpected: 2,
            display,
        });
        const queued = parseQueuedResult(payload);

        expect(queued).toMatchObject({
            op: 'create',
            round_id: null,
            client_created_at: '2026-12-14T14:02:11+08:00',
            remarks: 'Match ended on time',
            photos_expected: 2,
        });
        expect(queued?.entries[0]).toEqual({
            event_entry_id: 11,
            status: 'competing',
            rank: 1,
            raw_score: 78,
        });
    });

    it('turns a stored create into the API request with the item uuid', () => {
        const payload = buildQueuedCreate({
            uuid: UUID,
            draft: ranked(),
            clientCreatedAt: when,
            photosExpected: 0,
            display,
        });
        const queued = parseQueuedResult(payload);

        if (queued?.op !== 'create') {
            throw new Error('Expected a create payload.');
        }

        expect(
            toNewResultPayload('1b4e28ba-2fa1-41d2-883f-0016d3cca427', queued),
        ).toMatchObject({
            client_uuid: '1b4e28ba-2fa1-41d2-883f-0016d3cca427',
            round_id: null,
            photos_expected: 0,
        });
    });

    it('builds an edit that carries the version and the expected number', () => {
        const payload = buildQueuedEdit({
            uuid: UUID,
            draft: draftFromVersion(version(), eventDetail().entries),
            clientCreatedAt: when,
            photosExpected: 0,
            display,
            target: { versionId: 502, versionNumber: 3 },
        });
        const queued = parseQueuedResult(payload);

        if (queued?.op !== 'edit') {
            throw new Error('Expected an edit payload.');
        }

        expect(queued.version_id).toBe(502);
        expect(toEditResultPayload(UUID, queued)).toMatchObject({
            expected_version_number: 3,
            client_uuid: UUID,
        });
    });

    it('refuses a draft whose score cannot be sent', () => {
        const base = ranked();
        const draft = {
            ...base,
            entries: setRawScore(base.entries, 11, '1.23456'),
        };

        expect(() =>
            buildQueuedCreate({
                uuid: UUID,
                draft,
                clientCreatedAt: when,
                photosExpected: 0,
                display,
            }),
        ).toThrow();
    });

    it('does not trust a damaged stored payload', () => {
        expect(parseQueuedResult({ op: 'create' })).toBeNull();
        expect(parseQueuedResult({ op: 'delete' })).toBeNull();
        expect(parseQueuedForfeit({ reason: 'x' })).toBeNull();
        expect(parseQueuedPhoto({})).toBeNull();
    });
});

describe('forfeit and photo payloads', () => {
    it('reads a forfeit queued on the phone before teams replaced departments', () => {
        expect(
            parseQueuedForfeit({
                event_entry_id: 13,
                reason: 'No show',
                display: { event: 'Chess', department: 'BC' },
            }),
        ).toEqual({
            event_entry_id: 13,
            reason: 'No show',
            display: { event: 'Chess', team: 'BC' },
        });
    });

    it('round-trips a forfeit report', () => {
        const payload = buildQueuedForfeit({
            entryId: 13,
            reason: '  Team did not show  ',
            display: { event: 'Basketball', team: 'CEAS' },
        });
        const queued = parseQueuedForfeit(payload);

        expect(queued).toMatchObject({
            event_entry_id: 13,
            reason: 'Team did not show',
        });
        expect(queued === null ? null : toForfeitPayload(queued)).toEqual({
            event_entry_id: 13,
            reason: 'Team did not show',
        });
    });

    it('rejects a too short reason', () => {
        expect(() =>
            buildQueuedForfeit({
                entryId: 13,
                reason: 'no',
                display: { event: 'Basketball', team: 'CEAS' },
            }),
        ).toThrow();
    });

    it('stores where a photo belongs', () => {
        const payload = buildQueuedPhoto(2, {
            event: 'Basketball',
            scope: 'Final ranking',
        });

        expect(parseQueuedPhoto(payload)?.position).toBe(2);
    });
});

describe('sent version response', () => {
    it('can be read back from the stored response', () => {
        const stored = versionToJson(version({ version_number: 2 }));
        const parsed = parseSentVersion(stored);

        expect(parsed?.versionNumber).toBe(2);
        expect(parsed?.state).toBe('submitted');
        expect(parsed?.submittedAt?.toISOString()).toBe(
            '2026-12-14T05:55:00.000Z',
        );
    });

    it('is null for something that is not a version', () => {
        expect(parseSentVersion({ id: 4 })).toBeNull();
        expect(parseSentVersion(null)).toBeNull();
    });
});

describe('summarizeEntries', () => {
    it('lists ranks first, then the entries that did not compete', () => {
        const text = summarizeEntries(
            [
                { entryId: 13, status: 'forfeit', rank: null },
                { entryId: 12, status: 'competing', rank: 2 },
                { entryId: 11, status: 'competing', rank: 1 },
            ],
            new Map([
                [11, 'BC'],
                [12, 'CEAT'],
                [13, 'CEAS'],
            ]),
        );

        expect(text).toBe('1 BC, 2 CEAT, CEAS forfeit');
    });

    it('falls back to the entry number', () => {
        expect(
            summarizeEntries(
                [{ entryId: 9, status: 'competing', rank: 1 }],
                new Map(),
            ),
        ).toBe('1 Entry 9');
    });
});
