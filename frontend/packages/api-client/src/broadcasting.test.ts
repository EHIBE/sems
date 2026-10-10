import { describe, expect, it } from 'vite-plus/test';
import { BROADCASTING_AUTH_PATH } from './broadcasting';

describe('the broadcasting auth path', () => {
    it('is an absolute path on the same origin', () => {
        expect(BROADCASTING_AUTH_PATH.startsWith('/')).toBe(true);
        expect(BROADCASTING_AUTH_PATH.startsWith('//')).toBe(false);
        expect(BROADCASTING_AUTH_PATH).not.toContain('://');
    });

    it('has no query, fragment or trailing slash, so it matches the framework route exactly', () => {
        expect(BROADCASTING_AUTH_PATH).not.toContain('?');
        expect(BROADCASTING_AUTH_PATH).not.toContain('#');
        expect(BROADCASTING_AUTH_PATH.endsWith('/')).toBe(false);
        expect(BROADCASTING_AUTH_PATH).toBe(BROADCASTING_AUTH_PATH.trim());
    });
});
