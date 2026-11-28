import { describe, expect, it } from 'vite-plus/test';
import { eventDetail, matchRound } from '../../testing/fixtures';
import { emptyDraft, type ResultDraft } from './draft';
import {
    BOTH_SIDES_REQUIRED,
    matchOutcome,
    matchReadiness,
    OUTCOME_REQUIRED,
    setMatchOutcome,
    setMatchScore,
    setWalkover,
    sideEntries,
    validateMatch,
    winnerFromScores,
    withPickedFlag,
} from './match';
import { buildQueuedCreate } from './payload';

function matchDraft(): ResultDraft {
    return emptyDraft(42, 9, sideEntries(eventDetail().entries, [11, 12]));
}

function queuedEntries(draft: ResultDraft): unknown {
    return buildQueuedCreate({
        uuid: '0f8fad5b-d9cb-469f-a165-70867728950e',
        draft,
        clientCreatedAt: new Date('2026-12-14T15:00:00+08:00'),
        photosExpected: 0,
        display: { event: 'Chess', scope: 'Round 1', summary: '' },
    })['entries'];
}

describe('match results', () => {
    it('picks the winner from the higher score and never guesses a draw', () => {
        expect(winnerFromScores('3', '1')).toBe('side_1');
        expect(winnerFromScores('0.5', '1.5')).toBe('side_2');
        expect(winnerFromScores('2', '2')).toBeNull();
        expect(winnerFromScores('2', '')).toBeNull();
        expect(winnerFromScores('2', 'abc')).toBeNull();

        const scored = setMatchScore(
            setMatchScore(matchDraft(), 1, '2'),
            2,
            '2',
        );

        expect(matchOutcome(scored.entries)).toBeNull();
        expect(matchOutcome(setMatchScore(scored, 2, '3').entries)).toBe(
            'side_2',
        );
    });

    it('keeps a winner picked by hand when the scores change', () => {
        const picked = setMatchOutcome(
            setMatchScore(matchDraft(), 1, '3'),
            'side_2',
        );
        const rescored = setMatchScore(picked, 2, '1');

        expect(rescored.outcomePicked).toBe(true);
        expect(matchOutcome(rescored.entries)).toBe('side_2');
    });

    it('builds a win, an explicit draw and a walkover as the server expects', () => {
        const win = setMatchScore(
            setMatchScore(matchDraft(), 1, '21'),
            2,
            '18.5',
        );
        const draw = setMatchOutcome(matchDraft(), 'draw');
        const walkover = setWalkover(setMatchScore(win, 1, '5'), 2);

        expect(queuedEntries(win)).toEqual([
            { event_entry_id: 11, status: 'competing', rank: 1, raw_score: 21 },
            {
                event_entry_id: 12,
                status: 'competing',
                rank: 2,
                raw_score: 18.5,
            },
        ]);
        expect(queuedEntries(draw)).toEqual([
            {
                event_entry_id: 11,
                status: 'competing',
                rank: 1,
                raw_score: null,
            },
            {
                event_entry_id: 12,
                status: 'competing',
                rank: 1,
                raw_score: null,
            },
        ]);
        expect(queuedEntries(walkover)).toEqual([
            {
                event_entry_id: 11,
                status: 'competing',
                rank: 1,
                raw_score: null,
            },
            {
                event_entry_id: 12,
                status: 'forfeit',
                rank: null,
                raw_score: null,
            },
        ]);
        expect(matchOutcome(setWalkover(walkover, null).entries)).toBeNull();
    });

    it('asks for an outcome and both sides before review', () => {
        expect(validateMatch(matchDraft()).errors.form).toEqual([
            OUTCOME_REQUIRED,
        ]);
        expect(validateMatch(matchDraft()).errors.entries).toEqual({});
        expect(
            validateMatch({ ...matchDraft(), entries: [] }).errors.form,
        ).toEqual([BOTH_SIDES_REQUIRED]);
        expect(validateMatch(setMatchOutcome(matchDraft(), 'draw')).ok).toBe(
            true,
        );
        expect(
            validateMatch(setMatchScore(matchDraft(), 1, '1.2345')).errors
                .entries[11]?.rawScore,
        ).toContain('up to 3 decimals');
    });

    it('waits while a side is still unresolved', () => {
        expect(matchReadiness(matchRound())).toEqual({
            ready: true,
            entryIds: [11, 12],
        });
        expect(
            matchReadiness(
                matchRound({
                    sides: [
                        {
                            side: 2,
                            entry_id: null,
                            team_code: null,
                            label: 'Winner of Round 1',
                        },
                        { side: 1, entry_id: 11, team_code: null, label: 'BC' },
                    ],
                }),
            ),
        ).toEqual({ ready: false, waitingFor: 'Winner of Round 1' });
        expect(matchReadiness(matchRound({ sides: [] }))).toEqual({
            ready: false,
            waitingFor: 'both sides',
        });
    });

    it('treats a loaded outcome as picked only when the scores disagree', () => {
        const agreeing = setMatchScore(matchDraft(), 1, '2');
        const draw = setMatchOutcome(matchDraft(), 'draw');

        expect(
            withPickedFlag({ ...agreeing, outcomePicked: undefined })
                .outcomePicked,
        ).toBe(false);
        expect(
            withPickedFlag({ ...draw, outcomePicked: undefined }).outcomePicked,
        ).toBe(true);
    });
});
