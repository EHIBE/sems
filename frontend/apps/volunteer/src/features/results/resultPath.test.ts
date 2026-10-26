import { describe, expect, it } from 'vite-plus/test';
import { resultPathFor } from './resultPath';

describe('result path for a volunteer (Sent, Verified, Released)', () => {
    it('leaves every checkpoint ahead for a result not entered yet', () => {
        expect(resultPathFor('not_submitted')).toEqual({
            complete: 0,
            active: false,
        });
    });

    it('puts a result waiting to send at the first checkpoint', () => {
        expect(resultPathFor('queued')).toEqual({ complete: 0, active: true });
        expect(resultPathFor('sending')).toEqual({ complete: 0, active: true });
        expect(resultPathFor('failed_retrying')).toEqual({
            complete: 0,
            active: true,
        });
    });

    it('shows COA verification in progress once the result is sent', () => {
        expect(resultPathFor('sent')).toEqual({ complete: 1, active: true });
        expect(resultPathFor('under_review')).toEqual({
            complete: 1,
            active: true,
        });
    });

    it('never claims a release the volunteer cannot see', () => {
        expect(resultPathFor('approved')).toEqual({
            complete: 2,
            active: false,
        });
        expect(resultPathFor('corrected')).toEqual({
            complete: 2,
            active: false,
        });
    });

    it('shows no path where the result left it', () => {
        for (const status of [
            'draft',
            'rejected',
            'needs_fix',
            'automatic',
            'event_locked',
        ] as const) {
            expect(resultPathFor(status)).toBeNull();
        }
    });
});
