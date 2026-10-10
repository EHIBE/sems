import { describe, expect, it } from 'vite-plus/test';
import { eventDetail } from '../../testing/fixtures';
import { emptyDraft, setRank } from './draft';
import { describeRanking } from './rankSummary';

const entries = () => emptyDraft(42, null, eventDetail().entries).entries;

describe('describeRanking', () => {
    it('asks for a rank for every entry before anything is picked', () => {
        expect(describeRanking(entries())).toEqual({
            tone: 'neutral',
            text: 'Pick a rank for each of the 3 entries.',
        });
    });

    it('counts the entries ranked so far', () => {
        expect(describeRanking(setRank(entries(), 11, 1)).text).toBe(
            '1 of 3 entries ranked.',
        );
    });

    it('says every entry has a rank', () => {
        const ranked = setRank(
            setRank(setRank(entries(), 11, 1), 12, 2),
            13,
            3,
        );

        expect(describeRanking(ranked).text).toBe('Every entry has a rank.');
    });

    it('explains a shared rank as a tie', () => {
        const ranked = setRank(
            setRank(setRank(entries(), 11, 1), 12, 2),
            13,
            2,
        );

        expect(describeRanking(ranked)).toEqual({
            tone: 'neutral',
            text: 'Rank 2 is used by 2 entries. That counts as a tie. Move one entry if they did not tie.',
        });
    });

    it('warns about a gap and says how ties are written', () => {
        const ranked = setRank(
            setRank(setRank(entries(), 11, 1), 12, 2),
            13,
            5,
        );
        const summary = describeRanking(ranked);

        expect(summary.tone).toBe('warning');
        expect(summary.text).toContain('skip a number');
        expect(summary.text).toContain('(1, 2, 2, 4)');
    });
});
