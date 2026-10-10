import { describe, expect, it } from 'vite-plus/test';
import { InvalidOwnerError } from './errors';
import { isJsonObject, isJsonValue } from './json';
import { judgeOwner, volunteerOwner } from './owner';
import { readServerId } from './types';
import { isUuidV4, newUuid } from './uuid';
import type { UuidSource } from './uuid';

describe('uuid', () => {
    it('generates a valid v4 uuid and a different one each time', () => {
        const first = newUuid();
        const second = newUuid();

        expect(isUuidV4(first)).toBe(true);
        expect(first).not.toBe(second);
    });

    it('builds a valid v4 uuid from random bytes when randomUUID is unavailable', () => {
        const source: UuidSource = {
            getRandomValues: (array) => {
                new Uint8Array(array.buffer).fill(0xff);

                return array;
            },
        };

        const value = newUuid(source);

        expect(isUuidV4(value)).toBe(true);
        expect(value).toBe('ffffffff-ffff-4fff-bfff-ffffffffffff');
    });

    it('recognises only v4 uuids', () => {
        expect(isUuidV4('0f8fad5b-d9cb-469f-a165-70867728950e')).toBe(true);
        expect(isUuidV4('0F8FAD5B-D9CB-469F-A165-70867728950E')).toBe(true);
        expect(isUuidV4('0f8fad5b-d9cb-169f-a165-70867728950e')).toBe(false);
        expect(isUuidV4('0f8fad5b-d9cb-469f-c165-70867728950e')).toBe(false);
        expect(isUuidV4('not-a-uuid')).toBe(false);
        expect(isUuidV4('')).toBe(false);
    });
});

describe('owner keys (OFF-10)', () => {
    it('binds a volunteer to the user id', () => {
        expect(volunteerOwner(42)).toBe('volunteer:42');
        expect(volunteerOwner(42)).not.toBe(volunteerOwner(43));
    });

    it('binds a judge to the handle and the event, ignoring case and spaces', () => {
        expect(judgeOwner(' J01 ', 7)).toBe('judge:7:j01');
        expect(judgeOwner('j01', 7)).not.toBe(judgeOwner('j01', 8));
        expect(judgeOwner('j01', 7)).not.toBe(judgeOwner('j02', 7));
    });

    it('never gives a volunteer and a judge the same key', () => {
        expect(volunteerOwner(7)).not.toBe(judgeOwner('7', 7));
    });

    it('rejects invalid ids and an empty handle', () => {
        expect(() => volunteerOwner(0)).toThrow(InvalidOwnerError);
        expect(() => volunteerOwner(1.5)).toThrow(InvalidOwnerError);
        expect(() => judgeOwner('j01', -1)).toThrow(InvalidOwnerError);
        expect(() => judgeOwner('   ', 1)).toThrow(InvalidOwnerError);
    });
});

describe('json guards', () => {
    it('accepts plain JSON values', () => {
        expect(isJsonValue(null)).toBe(true);
        expect(isJsonValue('a')).toBe(true);
        expect(isJsonValue(1.5)).toBe(true);
        expect(isJsonValue([1, { a: [true, null] }])).toBe(true);
        expect(isJsonObject({ a: 1 })).toBe(true);
    });

    it('rejects values JSON cannot represent', () => {
        expect(isJsonValue(undefined)).toBe(false);
        expect(isJsonValue(Number.NaN)).toBe(false);
        expect(isJsonValue(() => 1)).toBe(false);
        expect(isJsonValue(new Date())).toBe(false);
        expect(isJsonValue(new Map())).toBe(false);
        expect(isJsonValue({ a: undefined })).toBe(false);
        expect(isJsonObject([1])).toBe(false);
        expect(isJsonObject(null)).toBe(false);
        expect(isJsonObject('x')).toBe(false);
    });

    it('rejects absurdly deep structures', () => {
        let deep: unknown = 1;

        for (let level = 0; level < 100; level += 1) {
            deep = [deep];
        }

        expect(isJsonValue(deep)).toBe(false);
    });
});

describe('readServerId', () => {
    it('reads an integer id from an object response', () => {
        expect(readServerId({ id: 502 })).toBe(502);
    });

    it('returns null when there is no usable id', () => {
        expect(readServerId(null)).toBeNull();
        expect(readServerId([1])).toBeNull();
        expect(readServerId('x')).toBeNull();
        expect(readServerId({ id: '502' })).toBeNull();
        expect(readServerId({ id: 1.5 })).toBeNull();
        expect(readServerId({})).toBeNull();
    });
});
