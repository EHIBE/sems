import { describe, expect, it } from 'vitest';
import { snapshotFixture } from './fixtures';
import {
    gapLines,
    leadChanges,
    leadersOn,
    raceLines,
    raceScale,
    spreadLabels,
} from './race';

const history = snapshotFixture().history;

describe('race chart logic', () => {
    it('turns the history into one line per team in the order of the last day', () => {
        const lines = raceLines(history);

        expect(lines.map((line) => line.code)).toEqual([
            'BC',
            'CEAT',
            'CEAS',
            'SHS',
            'CHS',
        ]);
        expect(lines[0].values).toEqual([5, 15, 27]);
        expect(raceLines([])).toEqual([]);
    });

    it('rounds the points axis up to a tidy top with even ticks', () => {
        expect(raceScale(raceLines(history))).toEqual({
            top: 30,
            ticks: [0, 10, 20, 30],
        });
        expect(raceScale([{ code: 'BC', values: [0, 0] }])).toEqual({
            top: 0,
            ticks: [],
        });
    });

    it('names the leader of each day and counts the lead changes', () => {
        const lines = raceLines(history);

        expect(leadersOn(lines, 0)).toEqual(['CEAT']);
        expect(leadersOn(lines, 2)).toEqual(['BC']);
        expect(leadChanges(lines, history.length)).toBe(1);
        expect(
            leadersOn(
                [
                    { code: 'BC', values: [3] },
                    { code: 'SHS', values: [3] },
                ],
                0,
            ),
        ).toEqual(['BC', 'SHS']);
    });

    it('keeps end labels apart without changing their order', () => {
        expect(spreadLabels([100, 104, 40], 16)).toEqual([100, 116, 40]);
    });

    it('measures every team as its gap to the leader of each day', () => {
        const gaps = gapLines(raceLines(history));

        expect(gaps[0].values).toEqual([5, 3, 0]);
        expect(gaps[1].values).toEqual([0, 0, 0.7]);
        expect(gapLines([])).toEqual([]);
    });
});
