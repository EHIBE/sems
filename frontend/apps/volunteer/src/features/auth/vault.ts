import type { CacheStore, Clock } from '@trackbase/offline-queue';
import { z } from 'zod';
import { DEVICE_OWNER } from '../../shared/config';

const ACTIVE_OWNER_KEY = 'active_owner';
const SESSION_KEY = 'session';

const storedProfileSchema = z.object({
    id: z.number().int().positive(),
    name: z.string(),
    username: z.string().nullable(),
    departmentCode: z.string().nullable(),
    departmentName: z.string().nullable(),
    mustChangePassword: z.boolean(),
});

const storedSessionSchema = z.object({
    owner: z.string().min(1),
    userId: z.number().int().positive(),
    token: z.string().min(1).nullable(),
    expiresAt: z.string().nullable(),
    profile: storedProfileSchema,
});

export type StoredProfile = z.output<typeof storedProfileSchema>;
export type StoredSession = z.output<typeof storedSessionSchema>;

export interface SessionVault {
    load(): Promise<StoredSession | null>;
    save(session: StoredSession): Promise<void>;
    clear(): Promise<void>;
}

export function createSessionVault(
    cache: CacheStore,
    clock: Clock,
): SessionVault {
    async function activeOwner(): Promise<string | null> {
        const pointer = await cache.get('meta', DEVICE_OWNER, ACTIVE_OWNER_KEY);

        return pointer !== null && typeof pointer.value === 'string'
            ? pointer.value
            : null;
    }

    return {
        async load() {
            const owner = await activeOwner();

            if (owner === null) {
                return null;
            }

            const record = await cache.get('meta', owner, SESSION_KEY);

            if (record === null) {
                return null;
            }

            const parsed = storedSessionSchema.safeParse(record.value);

            return parsed.success && parsed.data.owner === owner
                ? parsed.data
                : null;
        },

        async save(session) {
            await cache.put(
                'meta',
                session.owner,
                SESSION_KEY,
                session,
                clock.now(),
            );
            await cache.put(
                'meta',
                DEVICE_OWNER,
                ACTIVE_OWNER_KEY,
                session.owner,
                clock.now(),
            );
        },

        async clear() {
            const owner = await activeOwner();

            if (owner !== null) {
                await cache.remove('meta', owner, SESSION_KEY);
            }

            await cache.remove('meta', DEVICE_OWNER, ACTIVE_OWNER_KEY);
        },
    };
}
