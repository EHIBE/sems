import { describe, expect, it } from 'vite-plus/test';
import { InvalidDimensionsError } from './errors';
import { PHOTO_MAX_BYTES, checkPhoto, planResize } from './photos';
import { fakePhoto } from './testing';

describe('planResize', () => {
    it('leaves a small image alone', () => {
        expect(planResize(800, 600)).toEqual({
            width: 800,
            height: 600,
            scale: 1,
            resized: false,
        });
    });

    it('leaves an image exactly at the limit alone', () => {
        expect(planResize(1600, 900).resized).toBe(false);
        expect(planResize(900, 1600).resized).toBe(false);
    });

    it('scales a landscape image so the longest edge is 1600', () => {
        const plan = planResize(4000, 3000);

        expect(plan).toEqual({
            width: 1600,
            height: 1200,
            scale: 0.4,
            resized: true,
        });
    });

    it('scales a portrait image so the longest edge is 1600', () => {
        const plan = planResize(3024, 4032);

        expect(plan.height).toBe(1600);
        expect(plan.width).toBe(1200);
        expect(plan.resized).toBe(true);
    });

    it('keeps a square image square', () => {
        const plan = planResize(3000, 3000);

        expect(plan).toMatchObject({
            width: 1600,
            height: 1600,
            resized: true,
        });
    });

    it('never produces a zero-pixel edge for an extreme aspect ratio', () => {
        const plan = planResize(100_000, 10);

        expect(plan.width).toBe(1600);
        expect(plan.height).toBe(1);
    });

    it('accepts a custom maximum edge', () => {
        expect(planResize(1000, 500, 400)).toMatchObject({
            width: 400,
            height: 200,
        });
    });

    it('rejects dimensions that are not positive whole numbers', () => {
        expect(() => planResize(0, 100)).toThrow(InvalidDimensionsError);
        expect(() => planResize(100, -5)).toThrow(InvalidDimensionsError);
        expect(() => planResize(10.5, 100)).toThrow(InvalidDimensionsError);
        expect(() => planResize(Number.NaN, 100)).toThrow(
            InvalidDimensionsError,
        );
        expect(() => planResize(Number.POSITIVE_INFINITY, 100)).toThrow(
            InvalidDimensionsError,
        );
        expect(() => planResize(100, 100, 0)).toThrow(InvalidDimensionsError);
    });
});

describe('checkPhoto', () => {
    it('accepts JPEG and WebP up to 1.5 MB', () => {
        expect(checkPhoto(fakePhoto(400_000, 'image/jpeg'))).toEqual({
            acceptable: true,
        });
        expect(checkPhoto(fakePhoto(PHOTO_MAX_BYTES, 'image/webp'))).toEqual({
            acceptable: true,
        });
    });

    it('rejects other types, empty files and files over the limit', () => {
        expect(checkPhoto(fakePhoto(10, 'image/png'))).toEqual({
            acceptable: false,
            reason: 'type',
        });
        expect(checkPhoto(fakePhoto(10, ''))).toEqual({
            acceptable: false,
            reason: 'type',
        });
        expect(checkPhoto(fakePhoto(0))).toEqual({
            acceptable: false,
            reason: 'empty',
        });
        expect(checkPhoto(fakePhoto(PHOTO_MAX_BYTES + 1))).toEqual({
            acceptable: false,
            reason: 'too-large',
        });
    });
});
