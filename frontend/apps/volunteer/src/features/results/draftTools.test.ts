import { InMemoryCacheStore } from '@sems/offline-queue';
import { ManualClock } from '@sems/offline-queue/testing';
import { describe, expect, it } from 'vite-plus/test';
import { eventDetail } from '../../testing/fixtures';
import { emptyDraft, setRank } from './draft';
import { codesOf, reconcileDraft, serverFieldMessages } from './draftTools';
import { createDraftStore } from './drafts';

describe('reconcileDraft', () => {
    it('keeps what was typed for entries that still exist and drops the rest', () => {
        const entries = eventDetail().entries;
        const saved = emptyDraft(42, null, entries);
        const ranked = {
            ...saved,
            entries: setRank(saved.entries, 13, 2),
            remarks: 'Kept',
        };
        const reconciled = reconcileDraft(ranked, entries.slice(1));

        expect(reconciled.remarks).toBe('Kept');
        expect(
            reconciled.entries.map((entry) => [entry.entryId, entry.rank]),
        ).toEqual([
            [12, null],
            [13, 2],
        ]);
    });

    it('adds entries the event gained since the draft was saved', () => {
        const entries = eventDetail().entries;
        const saved = emptyDraft(42, null, entries.slice(0, 1));
        const reconciled = reconcileDraft(saved, entries);

        expect(reconciled.entries.map((entry) => entry.entryId)).toEqual([
            11, 12, 13,
        ]);
    });
});

describe('server field messages', () => {
    it('maps entries.N.field errors to the entry at position N', () => {
        const messages = serverFieldMessages(
            {
                errors: {
                    'entries.1.rank': ['Bad rank'],
                    'entries.1.raw_score': ['Bad score'],
                    'entries.0.rank': ['First'],
                    remarks: ['Ignored here'],
                    'entries.9.rank': ['No such entry'],
                },
            },
            [11, 12, 13],
        );

        expect(messages).toEqual({
            11: ['First'],
            12: ['Bad rank', 'Bad score'],
        });
    });

    it('is empty for anything else', () => {
        expect(serverFieldMessages({}, [1])).toEqual({});
        expect(serverFieldMessages({ errors: 'x' }, [1])).toEqual({});
        expect(
            serverFieldMessages({ errors: { 'entries.0.rank': 'x' } }, [1]),
        ).toEqual({});
    });

    it('lists codes by entry', () => {
        expect(codesOf(eventDetail().entries).get(12)).toBe('CEAT');
    });
});

describe('draft store', () => {
    function store() {
        return createDraftStore(
            new InMemoryCacheStore(),
            'volunteer:7',
            new ManualClock(5000),
        );
    }

    it('saves and restores a result draft with its save time', async () => {
        const drafts = store();
        const draft = {
            ...emptyDraft(42, 8, eventDetail().entries),
            remarks: 'Hello',
        };

        await drafts.saveResult(draft);

        const loaded = await drafts.loadResult(42, 8);

        expect(loaded?.draft.remarks).toBe('Hello');
        expect(loaded?.savedAt).toBe(5000);
        expect(await drafts.loadResult(42, null)).toBeNull();
    });

    it('keeps period scores and still loads a draft saved before them', async () => {
        const cache = new InMemoryCacheStore();
        const drafts = createDraftStore(
            cache,
            'volunteer:7',
            new ManualClock(),
        );
        const base = emptyDraft(42, 9, eventDetail().entries.slice(0, 2));
        const [first, second] = base.entries;

        if (first === undefined || second === undefined) {
            throw new Error('fixture');
        }

        await drafts.saveResult({
            ...base,
            entries: [
                { ...first, periodScores: ['25', '20'] },
                { ...second, periodScores: ['20', '25'] },
            ],
        });

        expect(
            (await drafts.loadResult(42, 9))?.draft.entries.map(
                (entry) => entry.periodScores,
            ),
        ).toEqual([
            ['25', '20'],
            ['20', '25'],
        ]);

        await cache.put('meta', 'volunteer:7', 'draft:42:round-9', base, 1);

        expect(
            (await drafts.loadResult(42, 9))?.draft.entries[0]?.periodScores,
        ).toBeUndefined();
    });

    it('removes a draft', async () => {
        const drafts = store();

        await drafts.saveResult(emptyDraft(42, null, eventDetail().entries));
        await drafts.removeResult(42, null);

        expect(await drafts.loadResult(42, null)).toBeNull();
    });

    it('saves a forfeit draft per event', async () => {
        const drafts = store();

        await drafts.saveForfeit({
            eventId: 42,
            entryId: 13,
            reason: 'No show',
            photo: null,
        });

        expect((await drafts.loadForfeit(42))?.draft.reason).toBe('No show');
        expect(await drafts.loadForfeit(43)).toBeNull();
    });

    it('ignores a damaged draft', async () => {
        const cache = new InMemoryCacheStore();
        const drafts = createDraftStore(
            cache,
            'volunteer:7',
            new ManualClock(),
        );

        await cache.put(
            'meta',
            'volunteer:7',
            'draft:42:final',
            { eventId: 'x' },
            1,
        );

        expect(await drafts.loadResult(42, null)).toBeNull();
        expect(
            await cache.get('meta', 'volunteer:7', 'draft:42:final'),
        ).toBeNull();
    });
});
