import { BROADCASTING_AUTH_PATH, routes } from '@sems/api-client';
import { DEFAULT_DATABASE_NAME } from '@sems/offline-queue';
import { describe, expect, it } from 'vite-plus/test';
import { VOLUNTEER_DATABASE_NAME } from './config';
import { DatabaseNameError, openVolunteerStorage } from './storage';

const JUDGE_DATABASE_NAME = 'sems-judge-offline';

describe('the volunteer offline database name', () => {
    it('is explicit and differs from the judge app and from the package default', () => {
        expect(VOLUNTEER_DATABASE_NAME).toBe('sems-volunteer');
        expect(VOLUNTEER_DATABASE_NAME).not.toBe(JUDGE_DATABASE_NAME);
        expect(VOLUNTEER_DATABASE_NAME).not.toBe(DEFAULT_DATABASE_NAME);
    });

    it('opens the storage under exactly that name', () => {
        const storage = openVolunteerStorage(VOLUNTEER_DATABASE_NAME);

        expect(storage.db.name).toBe('sems-volunteer');

        storage.db.close();
    });

    it.each(['', '   '])(
        'refuses a missing name %j instead of defaulting',
        (name) => {
            expect(() => openVolunteerStorage(name)).toThrow(DatabaseNameError);
        },
    );

    it('refuses the package default name that both apps would share', () => {
        expect(() => openVolunteerStorage(DEFAULT_DATABASE_NAME)).toThrow(
            DatabaseNameError,
        );
    });
});

describe('the broadcast authorisation path', () => {
    it('comes from the api-client, the only route that takes the bearer token', () => {
        expect(BROADCASTING_AUTH_PATH).toBe('/broadcasting/auth');
        expect(typeof routes).toBe('object');
    });
});
