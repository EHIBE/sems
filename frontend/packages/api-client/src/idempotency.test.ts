import { describe, expect, it } from 'vite-plus/test';
import { isUuidV4, newIdempotencyKey } from './idempotency';

describe('newIdempotencyKey', () => {
    it('makes a UUID version 4', () => {
        expect(isUuidV4(newIdempotencyKey())).toBe(true);
    });

    it('does not repeat', () => {
        const keys = new Set(
            Array.from({ length: 1000 }, () => newIdempotencyKey()),
        );

        expect(keys.size).toBe(1000);
    });

    it('sets the version and variant bits on any random input', () => {
        const allZero = newIdempotencyKey((bytes) => bytes.fill(0));
        const allOnes = newIdempotencyKey((bytes) => bytes.fill(255));

        expect(allZero).toBe('00000000-0000-4000-8000-000000000000');
        expect(allOnes).toBe('ffffffff-ffff-4fff-bfff-ffffffffffff');
    });

    it('does not mutate the bytes the random source returned', () => {
        const source = new Uint8Array(16).fill(255);

        newIdempotencyKey(() => source);

        expect(Array.from(source).every((byte) => byte === 255)).toBe(true);
    });
});

describe('isUuidV4', () => {
    it.each([
        ['0f8fad5b-d9cb-469f-a165-70867728950e', true],
        ['0F8FAD5B-D9CB-469F-A165-70867728950E', true],
        ['0f8fad5b-d9cb-169f-a165-70867728950e', false],
        ['0f8fad5b-d9cb-469f-c165-70867728950e', false],
        ['not-a-uuid', false],
        ['', false],
    ])('%s -> %s', (value, expected) => {
        expect(isUuidV4(value)).toBe(expected);
    });
});
