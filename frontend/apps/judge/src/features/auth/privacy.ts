import type { CacheStore, Clock, ReadSource } from '@trackbase/offline-queue';
import type { ApiGateway } from '../../api/gateway';
import { cachedNoticeSchema } from '../../shared/cacheSchemas';
import { DEVICE_OWNER } from '../../shared/config';

const NOTICE_KEY = 'privacy_notice';
const ACKNOWLEDGED_KEY = 'privacy_acknowledged';

export interface LoadedNotice {
    text: string;
    source: ReadSource;
}

export interface PrivacyService {
    load(): Promise<LoadedNotice>;
    isAcknowledged(owner: string): Promise<boolean>;
    acknowledge(owner: string): Promise<void>;
}

export function createPrivacyService(
    api: Pick<ApiGateway, 'privacyNotice'>,
    cache: CacheStore,
    clock: Clock,
): PrivacyService {
    async function cached(): Promise<string | null> {
        const record = await cache.get('meta', DEVICE_OWNER, NOTICE_KEY);
        const parsed =
            record === null ? null : cachedNoticeSchema.safeParse(record.value);

        return parsed !== null && parsed.success ? parsed.data.text : null;
    }

    return {
        async load() {
            try {
                const notice = await api.privacyNotice();

                await cache
                    .put(
                        'meta',
                        DEVICE_OWNER,
                        NOTICE_KEY,
                        { text: notice.notice },
                        clock.now(),
                    )
                    .catch(() => undefined);

                return { text: notice.notice, source: 'network' };
            } catch (error) {
                const text = await cached();

                if (text === null) {
                    throw error;
                }

                return { text, source: 'cache' };
            }
        },

        async isAcknowledged(owner) {
            const record = await cache.get('meta', owner, ACKNOWLEDGED_KEY);

            return record !== null && record.value === true;
        },

        async acknowledge(owner) {
            await cache.put('meta', owner, ACKNOWLEDGED_KEY, true, clock.now());
        },
    };
}
