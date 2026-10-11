import { describe, expect, it } from 'vite-plus/test';
import {
    describeEditWindow,
    editDeadline,
    editWindowRemainingMs,
    isEditWindowOpen,
} from './editWindow';

const submitted = new Date('2026-12-14T14:00:00+08:00');

function after(minutes: number, seconds = 0): Date {
    return new Date(submitted.getTime() + (minutes * 60 + seconds) * 1000);
}

describe('edit window (default 10 minutes)', () => {
    it('closes ten minutes after the server stamped the submission', () => {
        expect(editDeadline(submitted).getTime()).toBe(after(10).getTime());
    });

    it('is open one second before the end and closed at the end', () => {
        expect(isEditWindowOpen(submitted, after(9, 59))).toBe(true);
        expect(isEditWindowOpen(submitted, after(10))).toBe(false);
        expect(isEditWindowOpen(submitted, after(30))).toBe(false);
    });

    it('is closed when the submission time is unknown', () => {
        expect(isEditWindowOpen(null, submitted)).toBe(false);
        expect(editWindowRemainingMs(null, submitted)).toBe(0);
    });

    it('never reports negative time', () => {
        expect(editWindowRemainingMs(submitted, after(60))).toBe(0);
    });

    it('can use another length', () => {
        expect(isEditWindowOpen(submitted, after(12), 15)).toBe(true);
        expect(isEditWindowOpen(submitted, after(16), 15)).toBe(false);
    });

    it('describes the time left, and says nothing once it is closed', () => {
        expect(describeEditWindow(submitted, after(5))).toBe(
            'You can still edit this for about 5 minutes.',
        );
        expect(describeEditWindow(submitted, after(9, 30))).toBe(
            'You can still edit this for about 30 seconds.',
        );
        expect(describeEditWindow(submitted, after(11))).toBeNull();
    });
});
