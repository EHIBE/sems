import { describe, expect, it } from 'vite-plus/test';
import { eventDetail } from '../../testing/fixtures';
import {
    draftFromResultEntries,
    emptyDraft,
    setRank,
    setRawScore,
    setStatus,
    type ResultDraft,
} from './draft';
import { parseRawScore, validateDraft } from './validation';

function filled(): ResultDraft {
    const base = emptyDraft(42, null, eventDetail().entries);
    const ranked = setRank(setRank(setRank(base.entries, 11, 1), 12, 2), 13, 3);

    return { ...base, entries: ranked };
}

describe('validateDraft', () => {
    it('accepts a complete ranking and warns about a missing photo', () => {
        const result = validateDraft(filled());

        expect(result.ok).toBe(true);
        expect(result.warnings).toContain(
            'No photo of the score sheet is attached. COA may ask you for one.',
        );
    });

    it('asks for a rank on every competing entry', () => {
        const draft = emptyDraft(42, null, eventDetail().entries);
        const result = validateDraft(draft);

        expect(result.ok).toBe(false);
        expect(result.errors.entries[11]?.rank).toBe(
            'Pick a rank for this entry.',
        );
    });

    it('accepts ties written 1, 2, 2', () => {
        const base = filled();
        const entries = setRank(base.entries, 13, 2);

        expect(validateDraft({ ...base, entries }).ok).toBe(true);
    });

    it('marks a gap that nothing explains', () => {
        const base = filled();
        const entries = setRank(base.entries, 13, 5);
        const result = validateDraft({ ...base, entries });

        expect(result.ok).toBe(false);
        expect(result.errors.entries[13]?.rank).toContain('leave a gap');
    });

    it('lets an entry that did not compete explain a gap', () => {
        const base = filled();
        const entries = setRank(setStatus(base.entries, 12, 'forfeit'), 13, 3);

        expect(validateDraft({ ...base, entries }).ok).toBe(true);
    });

    it('clears the rank and the score when an entry stops competing', () => {
        const base = filled();
        const scored = setRawScore(base.entries, 11, '78');
        const changed = setStatus(scored, 11, 'disqualified');

        expect(changed[0]).toEqual({
            entryId: 11,
            status: 'disqualified',
            rank: null,
            rawScore: '',
        });
        expect(setRank(changed, 11, 1)[0]?.rank).toBeNull();
    });

    it('rejects a score with too many decimals or a bad shape', () => {
        const base = filled();
        const bad = setRawScore(base.entries, 11, '1.2345');
        const result = validateDraft({ ...base, entries: bad });

        expect(result.ok).toBe(false);
        expect(result.errors.entries[11]?.rawScore).toContain('3 decimals');
    });

    it('limits remarks and photos', () => {
        const base = filled();
        const long = validateDraft({ ...base, remarks: 'x'.repeat(2001) });
        const crowded = validateDraft(
            {
                ...base,
                photos: [1, 2].map((id) => ({
                    id: String(id),
                    ref: `r${id}`,
                    size: 10,
                })),
            },
            { existingPhotos: 2 },
        );

        expect(long.errors.remarks).toContain('2000');
        expect(crowded.errors.photos).toContain('at most 3');
    });

    it('counts remarks by characters, not bytes', () => {
        const base = filled();

        expect(
            validateDraft({ ...base, remarks: '\u{1F600}'.repeat(2000) }).ok,
        ).toBe(true);
    });

    it('warns when nobody competed', () => {
        const base = emptyDraft(42, null, eventDetail().entries);
        const entries = base.entries.map((item) => ({
            ...item,
            status: 'no_show' as const,
        }));

        expect(validateDraft({ ...base, entries }).warnings).toContain(
            'No entry is marked as competing.',
        );
    });
});

describe('parseRawScore', () => {
    it.each([
        ['', { ok: true, value: null }],
        ['  ', { ok: true, value: null }],
        ['78', { ok: true, value: 78 }],
        ['78.125', { ok: true, value: 78.125 }],
        ['99999.999', { ok: true, value: 99999.999 }],
        ['100000', { ok: false }],
        ['-1', { ok: false }],
        ['1e3', { ok: false }],
        ['1,5', { ok: false }],
        ['1.2345', { ok: false }],
    ])('%j', (text, expected) => {
        expect(parseRawScore(text)).toEqual(expected);
    });
});

describe('draftFromResultEntries', () => {
    it('prefills from a sent result and ignores ranks on non-competing entries', () => {
        const draft = draftFromResultEntries(
            42,
            null,
            eventDetail().entries,
            [
                {
                    event_entry_id: 11,
                    status: 'competing',
                    rank: 1,
                    raw_score: 78.5,
                },
                {
                    event_entry_id: 12,
                    status: 'forfeit',
                    rank: 2,
                    raw_score: null,
                },
            ],
            'Close game',
        );

        expect(draft.remarks).toBe('Close game');
        expect(
            draft.entries.map((item) => [
                item.entryId,
                item.status,
                item.rank,
                item.rawScore,
            ]),
        ).toEqual([
            [11, 'competing', 1, '78.5'],
            [12, 'forfeit', null, ''],
            [13, 'competing', null, ''],
        ]);
    });
});
