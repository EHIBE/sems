import { describe, expect, it, vi } from 'vite-plus/test';
import {
    clickTarget,
    noticeForPush,
    parsePushNotice,
    urlBase64ToBytes,
} from './pushLogic';
import {
    createPushService,
    type PushApi,
    type PushBrowser,
    type PushDevice,
} from './pushService';

const ORIGIN = 'https://sems.example';

describe('push notice', () => {
    it('keeps a title, a short body and a same-origin link', () => {
        expect(
            parsePushNotice(
                {
                    title: 'Result verified',
                    body: 'Basketball verified.',
                    url: `${ORIGIN}/volunteer/events/4`,
                },
                ORIGIN,
                '/volunteer/',
            ),
        ).toEqual({
            title: 'Result verified',
            body: 'Basketball verified.',
            url: `${ORIGIN}/volunteer/events/4`,
        });
    });

    it('sends a link to another site back to the app', () => {
        const notice = parsePushNotice(
            { title: 'A', body: 'B', url: 'https://evil.example/x' },
            ORIGIN,
            '/volunteer/',
        );

        expect(notice?.url).toBe(`${ORIGIN}/volunteer/`);
        expect(
            clickTarget(
                { url: 'https://evil.example/x' },
                ORIGIN,
                '/volunteer/',
            ),
        ).toBe(`${ORIGIN}/volunteer/`);
        expect(
            clickTarget({ url: '/volunteer/events/2' }, ORIGIN, '/volunteer/'),
        ).toBe(`${ORIGIN}/volunteer/events/2`);
    });

    it('still shows a generic notice for a payload it cannot read', () => {
        expect(noticeForPush(null, ORIGIN, '/volunteer/')).toEqual({
            title: 'SEMS',
            body: 'You have a new notice.',
            url: `${ORIGIN}/volunteer/`,
        });
        expect(
            parsePushNotice({ title: '', body: 'x' }, ORIGIN, '/'),
        ).toBeNull();
    });

    it('decodes a base64url key', () => {
        expect([...urlBase64ToBytes('AQID_w')]).toEqual([1, 2, 3, 255]);
    });
});

function fakeDevice(unsubscribed: { done: boolean }): PushDevice {
    return {
        endpoint: 'https://push.example/1',
        toPayload: () => ({
            endpoint: 'https://push.example/1',
            keys: { p256dh: 'k', auth: 'a' },
        }),
        unsubscribe: () => {
            unsubscribed.done = true;

            return Promise.resolve(true);
        },
    };
}

function fakes(options: {
    permission?: 'default' | 'granted' | 'denied';
    key?: string | null;
    existing?: PushDevice | null;
}): {
    api: PushApi;
    browser: PushBrowser;
    subscribe: ReturnType<typeof vi.fn>;
} {
    const subscribe = vi.fn(() => Promise.resolve({ id: 1 }));
    const unsubscribe = vi.fn(() => Promise.resolve());
    const device = { done: false };
    let current: PushDevice | null = options.existing ?? null;
    const browser: PushBrowser = {
        isSupported: () => true,
        permission: () => options.permission ?? 'default',
        requestPermission: () =>
            Promise.resolve(options.permission ?? 'granted'),
        current: () => Promise.resolve(current),
        subscribe: () => {
            current = fakeDevice(device);

            return Promise.resolve(current);
        },
    };

    return {
        api: {
            pushKey: () =>
                Promise.resolve({
                    public_key:
                        options.key === undefined ? 'AQID' : options.key,
                }),
            subscribePush: subscribe,
            unsubscribePush: unsubscribe,
        },
        browser,
        subscribe,
    };
}

describe('push service', () => {
    it('subscribes only after the person allows notices and sends the keys to the server', async () => {
        const { api, browser, subscribe } = fakes({});

        expect(await createPushService(api, browser).enable()).toBe('on');
        expect(subscribe).toHaveBeenCalledWith({
            endpoint: 'https://push.example/1',
            keys: { p256dh: 'k', auth: 'a' },
        });
    });

    it('does not subscribe when the permission is refused', async () => {
        const { api, browser, subscribe } = fakes({ permission: 'denied' });

        expect(await createPushService(api, browser).enable()).toBe('blocked');
        expect(subscribe).not.toHaveBeenCalled();
    });

    it('says unavailable when the server has no keys', async () => {
        const { api, browser, subscribe } = fakes({ key: null });

        expect(await createPushService(api, browser).enable()).toBe(
            'unavailable',
        );
        expect(subscribe).not.toHaveBeenCalled();
    });

    it('removes the device on the server and in the browser when turned off', async () => {
        const unsubscribed = { done: false };
        const { api, browser } = fakes({ existing: fakeDevice(unsubscribed) });
        const service = createPushService(api, browser);

        expect(await service.status()).toBe('on');
        expect(await service.disable()).toBe('off');
        expect(api.unsubscribePush).toHaveBeenCalledWith(
            'https://push.example/1',
        );
        expect(unsubscribed.done).toBe(true);
    });
});
